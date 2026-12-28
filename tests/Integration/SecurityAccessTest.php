<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Helpers\Csrf;
use App\Models\LearningModule;
use App\Models\Option;
use App\Models\PenerimaProfile;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Role;
use App\Models\User;
use App\Models\WasteBankCategory;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use App\Services\QuizService;
use App\Services\SubmissionService;

TestCase::run('Integrasi: keamanan, RBAC, IDOR, CSRF & header (Tahap 6)', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $routes = require BASE_PATH . '/routes/web.php';
    $createdUserIds = [];
    $createdCategoryIds = [];
    $moduleId = null;
    $quizId = null;

    $resetAuth = static function (): void {
        $ref = new ReflectionClass(Auth::class);
        $ref->getProperty('resolved')->setValue(null, false);
        $ref->getProperty('user')->setValue(null, null);
    };

    $loginAs = static function (int $userId, int $sessionVersion = 0) use ($resetAuth): void {
        Session::put('user_id', $userId);
        Session::put('session_version', $sessionVersion);
        Session::put('last_activity', time());
        $resetAuth();
    };

    $logoutSim = static function () use ($resetAuth): void {
        Session::forget('user_id');
        Session::forget('session_version');
        Session::forget('last_activity');
        $resetAuth();
    };

    $dispatch = static function (string $method, string $path, array $post = []) use ($routes): array {
        $request = new Request();
        $request->method = strtoupper($method);
        $request->path = $path;
        $request->post = $post;
        $request->query = [];
        $request->server = ['REMOTE_ADDR' => '203.0.113.60'];

        try {
            $response = (new Router($routes))->dispatch($request);
            return [
                'status' => $response->status,
                'location' => (string) ($response->headers['Location'] ?? ''),
                'body' => $response->body,
            ];
        } catch (HttpException $e) {
            return ['status' => $e->status, 'location' => '', 'body' => ''];
        }
    };

    try {
        // 1. Tabel route: semua route terlindungi sesuai aturan.
        $unprotected = [];
        $withoutCsrf = [];
        $adminUnsafe = [];
        $learnerUnsafe = [];
        $penerimaUnsafe = [];
        $guruUnsafe = [];
        $publicPaths = ['/', '/login', '/register'];

        foreach ($routes as $route) {
            $method = strtoupper((string) $route[0]);
            $path = (string) $route[1];
            $middleware = is_array($route[3] ?? null) ? $route[3] : [];

            if (!in_array($path, $publicPaths, true) && !in_array('auth', $middleware, true) && !in_array('guest', $middleware, true)) {
                $unprotected[] = $method . ' ' . $path;
            }
            if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && !in_array('csrf', $middleware, true)) {
                $withoutCsrf[] = $method . ' ' . $path;
            }
            if (str_starts_with($path, '/admin') && (!in_array('auth', $middleware, true) || !in_array('role:admin', $middleware, true))) {
                $adminUnsafe[] = $method . ' ' . $path;
            }
            if (
                ($path === '/waste-bank' || str_starts_with($path, '/deposits'))
                && !in_array('role:siswa,masyarakat,guru', $middleware, true)
            ) {
                $learnerUnsafe[] = $method . ' ' . $path;
            }
            if (
                (str_starts_with($path, '/progress') || str_starts_with($path, '/learner'))
                && !in_array('role:siswa,masyarakat', $middleware, true)
            ) {
                $learnerUnsafe[] = $method . ' ' . $path;
            }
            if (str_starts_with($path, '/penerima') && !in_array('role:penerima', $middleware, true)) {
                $penerimaUnsafe[] = $method . ' ' . $path;
            }
            if (str_starts_with($path, '/guru')) {
                $okGuru = $path === '/guru/schools/{school}'
                    ? in_array('role:guru,admin', $middleware, true) && in_array('school', $middleware, true)
                    : in_array('role:guru', $middleware, true);
                if (!$okGuru) {
                    $guruUnsafe[] = $method . ' ' . $path;
                }
            }
        }

        TestCase::assertSame([], $unprotected, 'Semua route privat memakai middleware auth/guest');
        TestCase::assertSame([], $withoutCsrf, 'Semua route POST memakai middleware CSRF');
        TestCase::assertSame([], $adminUnsafe, 'Semua route admin memakai auth + role:admin');
        TestCase::assertSame([], $learnerUnsafe, 'Semua route bank sampah/progres mengikuti role yang benar');
        TestCase::assertSame([], $penerimaUnsafe, 'Semua route penerima dibatasi role:penerima');
        TestCase::assertSame([], $guruUnsafe, 'Semua route guru dibatasi role guru (kecuali akses sekolah)');

        // 2. Header keamanan & konfigurasi upload
        $htaccess = (string) file_get_contents(BASE_PATH . '/public/.htaccess');
        foreach (['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy', 'Content-Security-Policy'] as $header) {
            TestCase::assertContains($header, $htaccess, 'public/.htaccess menetapkan header ' . $header);
        }
        $responseSource = (string) file_get_contents(BASE_PATH . '/app/Core/Response.php');
        foreach (['X-Content-Type-Options: nosniff', 'X-Frame-Options: DENY', 'Referrer-Policy', 'Content-Security-Policy'] as $header) {
            TestCase::assertContains($header, $responseSource, 'Response PHP menetapkan header ' . $header);
        }
        TestCase::assertContains("script-src 'self'", $responseSource, 'CSP melarang inline script');

        $uploadsHtaccess = (string) file_get_contents(BASE_PATH . '/public/uploads/.htaccess');
        TestCase::assertContains('Require all denied', $uploadsHtaccess, 'Folder uploads menolak eksekusi file skrip');
        TestCase::assertContains('php_flag engine off', $uploadsHtaccess, 'Mesin PHP dimatikan di folder uploads');

        // 3. Pemisahan data demo
        $installerSource = (string) file_get_contents(BASE_PATH . '/scripts/install.php');
        TestCase::assertContains("'demo'", $installerSource, 'Installer mendukung flag --demo');
        TestCase::assertContains("production", $installerSource, 'Installer menolak data demo saat produksi');
        $seedBase = (string) file_get_contents(BASE_PATH . '/database/seed.sql');
        $seedDemo = (string) file_get_contents(BASE_PATH . '/database/seed_demo.sql');
        TestCase::assertNotContains('@demo.ecocycle.test', $seedBase, 'seed.sql tidak memuat akun demo');
        TestCase::assertContains('@demo.ecocycle.test', $seedDemo, 'seed_demo.sql memuat akun demo terpisah');
        TestCase::assertContains('is_demo', $seedDemo, 'seed_demo.sql menandai data demo dengan is_demo');

        $wrongDemoStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE email LIKE '%@demo.ecocycle.test' AND is_demo = 0");
        TestCase::assertSame(0, (int) $wrongDemoStmt->fetchColumn(), 'Tidak ada akun domain demo yang tidak bertanda is_demo');

        // Siapkan akun & data uji sementara
        $role = [];
        foreach (['admin', 'guru', 'siswa', 'masyarakat', 'penerima'] as $roleName) {
            $found = Role::findByName($roleName);
            TestCase::assertTrue($found !== null, 'Role ' . $roleName . ' tersedia');
            $role[$roleName] = (int) ($found['id'] ?? 0);
        }

        $makeUser = static function (string $roleName, string $prefix, int $schoolId = 0) use (&$createdUserIds, $role): int {
            $id = User::create([
                'role_id' => $role[$roleName],
                'school_id' => $schoolId > 0 ? $schoolId : null,
                'class_id' => null,
                'name' => ucfirst($prefix) . ' Keamanan',
                'email' => $prefix . '_' . bin2hex(random_bytes(4)) . '@example.test',
                'password_hash' => password_hash('SecurityPass123!', PASSWORD_DEFAULT),
                'phone' => null,
                'is_active' => 1,
                'is_demo' => 0,
            ]);
            $createdUserIds[] = $id;
            return $id;
        };

        $adminId = $makeUser('admin', 'secadmin');
        $guruId = $makeUser('guru', 'secguru');
        $siswa1Id = $makeUser('siswa', 'secsiswa1');
        $siswa2Id = $makeUser('siswa', 'secsiswa2');

        $activeReceivers = PenerimaProfile::activeReceivers();
        TestCase::assertTrue($activeReceivers !== [], 'Penerima aktif tersedia untuk pengujian');
        $receiverId = (int) ($activeReceivers[0]['id'] ?? 0);
        $receiverRow = User::findWithRole($receiverId);
        TestCase::assertTrue($receiverRow !== null && $receiverRow['role_name'] === 'penerima', 'Akun penerima aktif ditemukan');
        $seedBankId = (int) ($activeReceivers[0]['waste_bank_id'] ?? 0);
        $seedBankCategories = $seedBankId > 0 ? WasteBankCategory::acceptedByBank($seedBankId) : [];
        TestCase::assertTrue($seedBankCategories !== [], 'Lokasi penerima aktif punya kategori diterima');
        $seedCategoryId = (int) ($seedBankCategories[0]['category_id'] ?? 0);

        // 4. Tanpa login: diarahkan ke halaman login
        $logoutSim();
        $guest = $dispatch('GET', '/admin/users');
        TestCase::assertSame(302, $guest['status'], 'Admin tanpa login dialihkan');
        TestCase::assertContains('/login', $guest['location'], 'Pengalihan tanpa login menuju /login');
        $guestProfile = $dispatch('GET', '/profile');
        TestCase::assertSame(302, $guestProfile['status'], 'Profil tanpa login dialihkan');

        // 5. RBAC siswa
        $loginAs($siswa1Id);
        TestCase::assertSame(403, $dispatch('GET', '/admin/users')['status'], 'Siswa ditolak membuka /admin/users');
        TestCase::assertSame(403, $dispatch('GET', '/admin/deposits')['status'], 'Siswa ditolak membuka /admin/deposits');
        TestCase::assertSame(403, $dispatch('GET', '/admin/waste-banks')['status'], 'Siswa ditolak membuka /admin/waste-banks');
        TestCase::assertSame(403, $dispatch('GET', '/admin/waste-banks/' . $seedBankId . '/categories')['status'], 'Siswa ditolak membuka kategori bank sampah admin');
        TestCase::assertSame(403, $dispatch('GET', '/admin/analytics')['status'], 'Siswa ditolak membuka /admin/analytics');
        TestCase::assertSame(403, $dispatch('GET', '/admin/audit-logs')['status'], 'Siswa ditolak membuka /admin/audit-logs');
        TestCase::assertSame(403, $dispatch('GET', '/guru/students')['status'], 'Siswa ditolak membuka /guru/students');
        TestCase::assertSame(403, $dispatch('GET', '/guru/deposits')['status'], 'Siswa ditolak membuka /guru/deposits');
        TestCase::assertSame(200, $dispatch('GET', '/profile')['status'], 'Siswa boleh membuka /profile');
        TestCase::assertSame(200, $dispatch('GET', '/waste-bank')['status'], 'Siswa boleh membuka /waste-bank');
        TestCase::assertSame(200, $dispatch('GET', '/waste-banks')['status'], 'Siswa boleh membuka /waste-banks');
        TestCase::assertSame(200, $dispatch('GET', '/waste-banks/' . $seedBankId)['status'], 'Siswa boleh membuka detail bank sampah');
        TestCase::assertSame(200, $dispatch('GET', '/deposits')['status'], 'Siswa boleh membuka /deposits');
        TestCase::assertSame(200, $dispatch('GET', '/deposits/create')['status'], 'Siswa boleh membuka /deposits/create');
        TestCase::assertSame(200, $dispatch('GET', '/progress')['status'], 'Siswa boleh membuka /progress');

        // 6. RBAC guru
        $loginAs($guruId);
        TestCase::assertSame(403, $dispatch('GET', '/admin/users')['status'], 'Guru ditolak membuka /admin/users');
        TestCase::assertSame(403, $dispatch('GET', '/admin/deposits')['status'], 'Guru ditolak membuka /admin/deposits');
        TestCase::assertSame(403, $dispatch('GET', '/admin/waste-banks')['status'], 'Guru ditolak membuka /admin/waste-banks');
        TestCase::assertSame(404, $dispatch('POST', '/admin/deposits/1/approve', ['_token' => Csrf::token(), 'actual_weights' => [1 => '1']])['status'], 'Route admin menyetujui pengajuan sudah dihapus (guru tidak dapat memberi koin)');
        TestCase::assertSame(404, $dispatch('POST', '/admin/deposits/1/complete', ['_token' => Csrf::token()])['status'], 'Route admin menyelesaikan pengajuan sudah dihapus');
        TestCase::assertSame(403, $dispatch('GET', '/penerima/deposits')['status'], 'Guru ditolak membuka menu penerima');
        TestCase::assertSame(403, $dispatch('POST', '/admin/waste-banks', ['_token' => Csrf::token(), 'name' => 'Bank Guru'])['status'], 'Guru ditolak mengelola bank sampah');
        TestCase::assertSame(200, $dispatch('GET', '/waste-banks')['status'], 'Guru boleh melihat daftar bank sampah');
        TestCase::assertSame(200, $dispatch('GET', '/waste-bank')['status'], 'Guru boleh membuka /waste-bank (koin & tarik koin)');
        TestCase::assertSame(200, $dispatch('GET', '/deposits')['status'], 'Guru boleh membuka /deposits');
        TestCase::assertSame(200, $dispatch('GET', '/deposits/create')['status'], 'Guru boleh membuka /deposits/create');
        TestCase::assertSame(302, $dispatch('POST', '/deposits', ['_token' => Csrf::token()])['status'], 'Guru boleh mengirim pengajuan setoran (validasi mengalihkan kembali)');
        TestCase::assertSame(200, $dispatch('GET', '/profile')['status'], 'Guru boleh membuka /profile');
        TestCase::assertSame(200, $dispatch('GET', '/guru/students')['status'], 'Guru boleh membuka /guru/students');
        TestCase::assertSame(200, $dispatch('GET', '/guru/deposits')['status'], 'Guru boleh membuka /guru/deposits');

        // 7. CSRF: POST tanpa token / token salah ditolak
        $loginAs($siswa1Id);
        TestCase::assertSame(403, $dispatch('POST', '/profile', ['name' => 'Tanpa Token', 'phone' => ''])['status'], 'POST /profile tanpa token CSRF ditolak');
        TestCase::assertSame(403, $dispatch('POST', '/profile', ['_token' => 'token-salah', 'name' => 'Token Salah', 'phone' => ''])['status'], 'POST /profile dengan token salah ditolak');
        $validToken = Csrf::token();
        $profileOk = $dispatch('POST', '/profile', ['_token' => $validToken, 'name' => 'Siswa Keamanan', 'phone' => '']);
        TestCase::assertSame(302, $profileOk['status'], 'POST /profile dengan token CSRF valid diterima');

        $loginAs($adminId);
        TestCase::assertSame(403, $dispatch('POST', '/admin/users', ['name' => 'X', 'email' => 'x@example.test'])['status'], 'POST /admin/users tanpa token ditolak');
        TestCase::assertSame(403, $dispatch('POST', '/admin/users', ['_token' => 'salah'])['status'], 'POST /admin/users dengan token salah ditolak');

        // 8. IDOR pengajuan setoran & alur verifikasi lewat router: pemilik boleh, pengguna lain 403,
        //    hanya penerima tujuan yang dapat memberi koin, admin tidak dapat memberi koin.
        $loginAs($siswa1Id);
        $create = (new SubmissionService())->create($siswa1Id, 'siswa', [
            'receiver_id' => (string) $receiverId,
            'note' => 'Uji keamanan IDOR ' . $suffix,
            'items' => [['category_id' => (string) $seedCategoryId, 'estimated_weight' => '1']],
        ], null, '203.0.113.60');
        TestCase::assertTrue(($create['ok'] ?? false) === true, 'Pengajuan uji IDOR berhasil dibuat');
        $submissionId = (int) ($create['submission_id'] ?? 0);
        $submissionItems = WasteSubmissionItem::bySubmission($submissionId);
        $submissionItemId = (int) ($submissionItems[0]['id'] ?? 0);

        TestCase::assertSame(200, $dispatch('GET', '/deposits/' . $submissionId)['status'], 'Pemilik boleh membuka detail pengajuan setorannya');
        $loginAs($siswa2Id);
        TestCase::assertSame(403, $dispatch('GET', '/deposits/' . $submissionId)['status'], 'Pengguna lain ditolak membuka pengajuan setoran (IDOR)');

        $loginAs($adminId);
        TestCase::assertSame(404, $dispatch('POST', '/admin/deposits/' . $submissionId . '/approve', ['_token' => Csrf::token(), 'actual_weights' => [$submissionItemId => '1']])['status'], 'Admin tidak dapat menyetujui pengajuan (route dihapus)');
        TestCase::assertSame(200, $dispatch('GET', '/admin/deposits/' . $submissionId)['status'], 'Admin hanya dapat melihat detail pengajuan setoran');

        $loginAs($guruId);
        TestCase::assertSame(403, $dispatch('POST', '/penerima/deposits/' . $submissionId . '/approve', ['_token' => Csrf::token(), 'actual_weights' => [$submissionItemId => '1']])['status'], 'Guru ditolak menyetujui pengajuan setoran');

        $loginAs($siswa2Id);
        TestCase::assertSame(403, $dispatch('POST', '/penerima/deposits/' . $submissionId . '/complete', ['_token' => Csrf::token()])['status'], 'Pengguna lain ditolak menyelesaikan pengajuan');

        $loginAs($receiverId);
        TestCase::assertSame(403, $dispatch('POST', '/penerima/deposits/' . $submissionId . '/approve', [])['status'], 'Approve pengajuan tanpa token CSRF ditolak');
        $approve = $dispatch('POST', '/penerima/deposits/' . $submissionId . '/approve', [
            '_token' => Csrf::token(),
            'actual_weights' => [$submissionItemId => '1'],
        ]);
        TestCase::assertSame(302, $approve['status'], 'Penerima tujuan dapat menyetujui pengajuan dengan berat aktual');
        TestCase::assertSame('approved', WasteSubmission::find($submissionId)['status'] ?? null, 'Status pengajuan menjadi approved setelah disetujui penerima');

        $complete = $dispatch('POST', '/penerima/deposits/' . $submissionId . '/complete', ['_token' => Csrf::token()]);
        TestCase::assertSame(302, $complete['status'], 'Penerima tujuan dapat menyelesaikan pengajuan dan memberi koin');
        TestCase::assertSame('completed', WasteSubmission::find($submissionId)['status'] ?? null, 'Status pengajuan menjadi completed setelah diselesaikan');
        $completeAgain = $dispatch('POST', '/penerima/deposits/' . $submissionId . '/complete', ['_token' => Csrf::token()]);
        TestCase::assertSame(302, $completeAgain['status'], 'Permintaan selesaikan ulang dialihkan kembali dengan pesan');
        $ledgerCount = $pdo->prepare("SELECT COUNT(*) FROM eco_point_transactions WHERE reference_type = 'waste_submission' AND reference_id = ?");
        $ledgerCount->execute([$submissionId]);
        TestCase::assertSame(1, (int) $ledgerCount->fetchColumn(), 'Koin pengajuan hanya tercatat satu kali di buku besar');

        // 9. IDOR attempt kuis
        $moduleId = LearningModule::create([
            'created_by' => $adminId,
            'title' => 'Modul Keamanan ' . $suffix,
            'slug' => 'modul-keamanan-' . $suffix,
            'category' => 'Organik',
            'summary' => 'Modul uji keamanan.',
            'content' => '<p>Isi modul uji keamanan.</p>',
            'estimated_minutes' => 3,
            'cover_image' => null,
            'order_position' => 991,
            'is_published' => 1,
            'is_demo' => 0,
        ]);
        $quizId = Quiz::create([
            'module_id' => $moduleId,
            'created_by' => $adminId,
            'title' => 'Kuis Keamanan ' . $suffix,
            'description' => 'Kuis uji keamanan',
            'passing_score' => 70,
            'time_limit_minutes' => null,
            'is_published' => 1,
            'is_demo' => 0,
        ]);
        $q1 = Question::create($quizId, 'Soal keamanan?', 'Pembahasan.', 1);
        $opt1 = Option::create($q1, 'Benar', 1, 1);
        Option::create($q1, 'Salah', 0, 2);

        $start = (new QuizService())->startAttempt($quizId, $siswa1Id, 'siswa');
        TestCase::assertTrue(($start['ok'] ?? false) === true, 'Siswa memulai attempt uji IDOR');
        $attemptId = (int) ($start['attempt_id'] ?? 0);

        $loginAs($siswa1Id);
        TestCase::assertSame(200, $dispatch('GET', '/attempts/' . $attemptId)['status'], 'Pemilik boleh membuka attempt miliknya');

        $loginAs($siswa2Id);
        TestCase::assertSame(403, $dispatch('GET', '/attempts/' . $attemptId)['status'], 'Pengguna lain ditolak membuka attempt (IDOR)');
        TestCase::assertSame(403, $dispatch('GET', '/attempts/' . $attemptId . '/result')['status'], 'Pengguna lain ditolak membuka hasil attempt (IDOR)');
        $otherSubmit = $dispatch('POST', '/attempts/' . $attemptId . '/submit', [
            '_token' => Csrf::token(),
            'answers' => [$q1 => $opt1],
        ]);
        TestCase::assertSame(403, $otherSubmit['status'], 'Pengguna lain ditolak submit attempt milik orang lain (IDOR)');

        // 10. Halaman admin dapat dibuka admin
        $loginAs($adminId);
        foreach (['/admin/dashboard', '/admin/users', '/admin/penerima', '/admin/withdrawals', '/admin/waste-banks', '/admin/waste-banks/' . $seedBankId . '/categories', '/admin/waste-categories', '/admin/materials', '/admin/quizzes', '/admin/deposits', '/admin/deposits/' . $submissionId, '/admin/analytics', '/admin/audit-logs', '/profile'] as $adminPath) {
            TestCase::assertSame(200, $dispatch('GET', $adminPath)['status'], 'Admin dapat membuka ' . $adminPath);
        }

        // 11. Halaman publik tetap dapat dibuka tanpa login
        $logoutSim();
        TestCase::assertSame(200, $dispatch('GET', '/')['status'], 'Landing page dapat dibuka tanpa login');
        TestCase::assertSame(200, $dispatch('GET', '/login')['status'], 'Halaman login dapat dibuka tanpa login');
        TestCase::assertSame(200, $dispatch('GET', '/register')['status'], 'Halaman register dapat dibuka tanpa login');
        TestCase::assertSame(200, $dispatch('HEAD', '/login')['status'], 'Metode HEAD dilayani oleh handler GET');
    } finally {
        $logoutSim();
        if (isset($submissionId) && $submissionId > 0) {
            $pdo->prepare("DELETE FROM eco_point_transactions WHERE reference_type = 'waste_submission' AND reference_id = ?")->execute([$submissionId]);
            $pdo->prepare('DELETE FROM waste_submissions WHERE id = ?')->execute([$submissionId]);
            $pdo->prepare("DELETE FROM audit_logs WHERE entity_type = 'waste_submission' AND entity_id = ?")->execute([$submissionId]);
        }
        if ($quizId !== null) {
            $pdo->prepare('DELETE FROM quiz_attempts WHERE quiz_id = ?')->execute([$quizId]);
            $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$quizId]);
        }
        if ($moduleId !== null) {
            $pdo->prepare('DELETE FROM learning_progress WHERE module_id = ?')->execute([$moduleId]);
            $pdo->prepare('DELETE FROM learning_modules WHERE id = ?')->execute([$moduleId]);
        }
        foreach ($createdUserIds as $uid) {
            $pdo->prepare('DELETE FROM penerima_coin_balances WHERE user_id = ? OR penerima_id = ?')->execute([$uid, $uid]);
            $pdo->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$uid]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        }
        foreach ($createdCategoryIds as $cid) {
            $pdo->prepare('DELETE FROM waste_categories WHERE id = ?')->execute([$cid]);
        }
    }
});
