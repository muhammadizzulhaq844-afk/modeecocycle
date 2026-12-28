<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\AuditLog;
use App\Models\LearningModule;
use App\Models\LearningProgress;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Role;
use App\Models\User;
use App\Models\WasteBank;
use App\Models\WasteBankCategory;
use App\Models\WasteCategory;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use App\Services\AnalyticsService;
use App\Models\PenerimaProfile;
use App\Services\QuizService;
use App\Services\SubmissionService;

TestCase::run('Integrasi: analitik lingkungan & monitoring guru (Tahap 5)', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $analytics = new AnalyticsService();
    $submissionService = new SubmissionService();
    $quizService = new QuizService();
    $createdUserIds = [];
    $createdCategoryIds = [];
    $moduleId = null;
    $quizId = null;
    $bankId = null;
    $today = date('Y-m-d');

    try {
        // 1. Validasi rentang tanggal
        $defaultRange = AnalyticsService::resolveDateRange('bukan-tanggal', '2026-13-40');
        TestCase::assertSame(date('Y-m-d'), $defaultRange['to'], 'Tanggal tidak valid memakai default hari ini');
        TestCase::assertSame(date('Y-m-d', strtotime('-29 days')), $defaultRange['from'], 'Rentang default 30 hari terakhir');
        $swapped = AnalyticsService::resolveDateRange('2026-05-10', '2026-05-01');
        TestCase::assertSame('2026-05-01', $swapped['from'], 'Rentang tanggal terbalik ditukar otomatis');
        TestCase::assertSame('2026-05-10', $swapped['to'], 'Batas akhir rentang setelah ditukar benar');

        $roleIds = [];
        foreach (['admin', 'guru', 'siswa', 'masyarakat', 'penerima'] as $roleName) {
            $role = Role::findByName($roleName);
            TestCase::assertTrue($role !== null, 'Role ' . $roleName . ' tersedia');
            $roleIds[$roleName] = (int) ($role['id'] ?? 0);
        }

        $makeUser = static function (string $roleName, string $prefix, int $isDemo = 0) use (&$createdUserIds, $roleIds): int {
            $id = User::create([
                'role_id' => $roleIds[$roleName],
                'school_id' => null,
                'class_id' => null,
                'name' => ucfirst($prefix) . ' Analitik ' . bin2hex(random_bytes(3)),
                'email' => $prefix . '_' . bin2hex(random_bytes(4)) . '@example.test',
                'password_hash' => password_hash('AnalitikPass123!', PASSWORD_DEFAULT),
                'phone' => null,
                'is_active' => 1,
                'is_demo' => $isDemo,
            ]);
            $createdUserIds[] = $id;
            return $id;
        };

        $adminId = $makeUser('admin', 'ananadmin');
        $guruId = $makeUser('guru', 'ananguru');
        $siswaId = $makeUser('siswa', 'anansiswa');
        $wargaId = $makeUser('masyarakat', 'ananwarga');
        $demoSiswaId = $makeUser('siswa', 'anandemo', 1);
        $penerimaId = $makeUser('penerima', 'ananpenerima');

        // Kategori & bank unik dengan tarif bank 5 poin/kg
        $catName = 'Kategori Analitik ' . $suffix;
        $catId = WasteCategory::create([
            'name' => $catName,
            'slug' => WasteCategory::slugify($catName),
            'description' => 'Kategori uji analitik',
            'unit' => 'kg',
            'eco_points_per_unit' => 5.00,
            'is_active' => 1,
        ]);
        $createdCategoryIds[] = $catId;

        $bankName = 'Bank Analitik ' . $suffix;
        $bankId = WasteBank::create([
            'name' => $bankName,
            'slug' => WasteBank::slugify($bankName),
            'address' => 'Jl. Analitik No. 1',
            'city' => 'Kota Uji',
            'phone' => null,
            'operating_hours' => null,
            'description' => 'Bank uji analitik',
            'is_active' => 1,
            'owner_user_id' => $penerimaId,
        ]);
        WasteBankCategory::upsert($bankId, $catId, 5.00, 1);
        PenerimaProfile::upsert($penerimaId, [
            'ktp_number' => '3201010101019999',
            'wa_number' => '081299990000',
            'location_name' => $bankName,
            'address' => 'Jl. Analitik No. 1',
            'city' => 'Kota Uji',
            'waste_bank_id' => $bankId,
            'coin_rate' => '1',
            'min_withdraw' => 0,
            'is_complete' => 1,
        ]);

        // Pengajuan nyata: 2 kg (=10 poin) dan 3 kg (=15 poin), keduanya selesai.
        $d1 = (int) ($submissionService->create($siswaId, 'siswa', [
            'receiver_id' => (string) $penerimaId,
            'note' => 'Analitik nyata 1',
            'items' => [['category_id' => (string) $catId, 'estimated_weight' => '2']],
        ])['submission_id'] ?? 0);
        $d2 = (int) ($submissionService->create($wargaId, 'masyarakat', [
            'receiver_id' => (string) $penerimaId,
            'note' => 'Analitik nyata 2',
            'items' => [['category_id' => (string) $catId, 'estimated_weight' => '3']],
        ])['submission_id'] ?? 0);
        TestCase::assertTrue($d1 > 0 && $d2 > 0, 'Dua pengajuan nyata berhasil dibuat');

        foreach ([$d1 => '2', $d2 => '3'] as $subId => $weight) {
            $items = WasteSubmissionItem::bySubmission($subId);
            $itemId = (int) ($items[0]['id'] ?? 0);
            TestCase::assertTrue(($submissionService->approve($subId, $penerimaId, [$itemId => $weight], '203.0.113.30')['ok'] ?? false) === true, 'Pengajuan nyata #' . $subId . ' disetujui dengan berat aktual');
            $complete = $submissionService->complete($subId, $penerimaId, '203.0.113.30');
            TestCase::assertTrue(($complete['ok'] ?? false) === true, 'Pengajuan nyata #' . $subId . ' diselesaikan');
        }
        $complete1 = WasteSubmission::find($d1);
        $complete2 = WasteSubmission::find($d2);
        TestCase::assertSame(10, (int) ($complete1['points_awarded'] ?? -1), 'Pengajuan nyata 1 memberi 10 poin');
        TestCase::assertSame(15, (int) ($complete2['points_awarded'] ?? -1), 'Pengajuan nyata 2 memberi 15 poin');

        // Pengajuan demo (is_demo = 1): 4 kg = 20 poin, selesai lewat service yang sama.
        $dDemo = WasteSubmission::create([
            'user_id' => $demoSiswaId,
            'bank_id' => $bankId,
            'receiver_id' => $penerimaId,
            'note' => 'Analitik demo',
            'photo_path' => null,
            'estimated_points' => 20,
            'is_demo' => 1,
        ]);
        WasteSubmissionItem::create([
            'submission_id' => $dDemo,
            'category_id' => $catId,
            'unit' => 'kg',
            'estimated_weight' => 4.00,
            'points_per_unit' => 5.00,
        ]);
        $demoItems = WasteSubmissionItem::bySubmission($dDemo);
        $demoItemId = (int) ($demoItems[0]['id'] ?? 0);
        TestCase::assertTrue(($submissionService->approve($dDemo, $penerimaId, [$demoItemId => '4'], '203.0.113.30')['ok'] ?? false) === true, 'Pengajuan demo disetujui');
        $demoComplete = $submissionService->complete($dDemo, $penerimaId, '203.0.113.30');
        TestCase::assertTrue(($demoComplete['ok'] ?? false) === true, 'Pengajuan demo diselesaikan');
        TestCase::assertSame(20, (int) ($demoComplete['points_awarded'] ?? -1), 'Pengajuan demo memberi 20 poin');

        // 2. Total sampah per kategori: tanpa demo = 5 kg / 25 poin / 2 pengajuan; dengan demo = 9 kg / 45 poin / 3 pengajuan
        $byCatNoDemo = $analytics->wasteByCategory($today, $today, false);
        $rowNoDemo = null;
        foreach ($byCatNoDemo as $row) {
            if ($row['category_id'] === $catId) {
                $rowNoDemo = $row;
            }
        }
        TestCase::assertTrue($rowNoDemo !== null, 'Kategori uji muncul di analitik tanpa demo');
        TestCase::assertSame(5.0, $rowNoDemo['total_quantity'] ?? -1, 'Total sampah kategori tanpa demo = 5 kg');
        TestCase::assertSame(25, $rowNoDemo['total_points'] ?? -1, 'Total poin kategori tanpa demo = 25');
        TestCase::assertSame(2, $rowNoDemo['deposit_count'] ?? -1, 'Jumlah pengajuan kategori tanpa demo = 2');

        $byCatDemo = $analytics->wasteByCategory($today, $today, true);
        $rowDemo = null;
        foreach ($byCatDemo as $row) {
            if ($row['category_id'] === $catId) {
                $rowDemo = $row;
            }
        }
        TestCase::assertTrue($rowDemo !== null, 'Kategori uji muncul di analitik dengan demo');
        TestCase::assertSame(9.0, $rowDemo['total_quantity'] ?? -1, 'Total sampah kategori dengan demo = 9 kg');
        TestCase::assertSame(45, $rowDemo['total_points'] ?? -1, 'Total poin kategori dengan demo = 45');
        TestCase::assertSame(3, $rowDemo['deposit_count'] ?? -1, 'Jumlah pengajuan kategori dengan demo = 3');

        // 3. Ringkasan cocok dengan query SQL manual (tanpa demo)
        $summary = $analytics->summary($today, $today, false);
        $manualSubmission = $pdo->prepare(
            "SELECT COUNT(*) AS c, COALESCE(SUM(points_awarded), 0) AS p FROM waste_submissions
             WHERE status = 'completed' AND completed_at BETWEEN ? AND ? AND is_demo = 0"
        );
        $manualSubmission->execute([$today . ' 00:00:00', $today . ' 23:59:59']);
        $manualRow = $manualSubmission->fetch() ?: [];
        TestCase::assertSame((int) ($manualRow['c'] ?? -1), $summary['approved_deposits'] ?? -2, 'Ringkasan jumlah setoran selesai cocok dengan SQL manual');
        TestCase::assertSame((int) ($manualRow['p'] ?? -1), $summary['total_points'] ?? -2, 'Ringkasan total_points cocok dengan SQL manual');

        // 4. Kontributor teratas: memuat siswa & warga, tidak memuat demo tanpa opsi demo
        $contributors = $analytics->topContributors($today, $today, false, 100);
        $contributorIds = array_map(static fn (array $r): int => (int) $r['user_id'], $contributors);
        TestCase::assertTrue(in_array($siswaId, $contributorIds, true), 'Siswa nyata muncul di kontributor teratas');
        TestCase::assertTrue(in_array($wargaId, $contributorIds, true), 'Masyarakat nyata muncul di kontributor teratas');
        TestCase::assertTrue(!in_array($demoSiswaId, $contributorIds, true), 'Kontributor demo tidak muncul tanpa opsi demo');

        $contributorsDemo = $analytics->topContributors($today, $today, true, 100);
        $contributorDemoIds = array_map(static fn (array $r): int => (int) $r['user_id'], $contributorsDemo);
        TestCase::assertTrue(in_array($demoSiswaId, $contributorDemoIds, true), 'Kontributor demo muncul saat opsi demo dicentang');

        // 5. Tren bulanan memuat bulan berjalan
        $trend = $analytics->monthlyTrend($today, $today, false);
        $monthKey = date('Y-m');
        $currentMonth = null;
        foreach ($trend as $row) {
            if ($row['month'] === $monthKey) {
                $currentMonth = $row;
            }
        }
        TestCase::assertTrue($currentMonth !== null, 'Tren bulanan memuat bulan berjalan');
        TestCase::assertTrue((int) ($currentMonth['deposit_count'] ?? 0) >= 2, 'Tren bulanan menghitung pengajuan selesai nyata');

        // 6. Materi & progres: buat modul terbit, tandai selesai untuk siswa
        $moduleTitle = 'Modul Analitik ' . $suffix;
        $moduleSlug = 'modul-analitik-' . $suffix;
        $moduleId = LearningModule::create([
            'created_by' => $adminId,
            'title' => $moduleTitle,
            'slug' => $moduleSlug,
            'category' => 'Organik',
            'summary' => 'Modul uji analitik pembelajaran.',
            'content' => '<p>Isi modul uji analitik.</p>',
            'estimated_minutes' => 5,
            'cover_image' => null,
            'order_position' => 990,
            'is_published' => 1,
            'is_demo' => 0,
        ]);
        LearningProgress::markCompleted($siswaId, $moduleId);

        $completion = $analytics->learningCompletion($today, $today, false);
        $manualCompleted = $pdo->prepare(
            "SELECT COUNT(*) FROM learning_progress lp
             JOIN learning_modules m ON m.id = lp.module_id
             JOIN users u ON u.id = lp.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE lp.status = 'completed' AND m.is_published = 1 AND u.is_active = 1
               AND r.name IN ('siswa', 'masyarakat') AND lp.completed_at BETWEEN ? AND ?
               AND m.is_demo = 0 AND u.is_demo = 0"
        );
        $manualCompleted->execute([$today . ' 00:00:00', $today . ' 23:59:59']);
        TestCase::assertSame((int) $manualCompleted->fetchColumn(), $completion['completed'] ?? -1, 'Jumlah materi selesai cocok dengan SQL manual');
        TestCase::assertTrue(($completion['active_learners'] ?? 0) >= 2, 'Pengguna aktif siswa/masyarakat terhitung');
        TestCase::assertTrue(($completion['total_modules'] ?? 0) >= 1, 'Materi terbit terhitung');
        TestCase::assertTrue(($completion['percentage'] ?? -1) >= 0, 'Persentase penyelesaian materi valid');

        // 7. Statistik quiz: hanya attempt siswa/masyarakat, pratinjau guru tidak dihitung
        $quizId = Quiz::create([
            'module_id' => $moduleId,
            'created_by' => $adminId,
            'title' => 'Kuis Analitik ' . $suffix,
            'description' => 'Kuis uji analitik',
            'passing_score' => 70,
            'time_limit_minutes' => null,
            'is_published' => 1,
            'is_demo' => 0,
        ]);
        $q1 = Question::create($quizId, 'Soal analitik 1?', 'Pembahasan 1.', 1);
        $correct = Option::create($q1, 'Benar', 1, 1);
        Option::create($q1, 'Salah', 0, 2);

        $beforeQuiz = $analytics->quizStats($today, $today, false);

        $guruStart = $quizService->startAttempt($quizId, $guruId, 'guru');
        $guruAttemptId = (int) ($guruStart['attempt_id'] ?? 0);
        $guruSubmit = $quizService->submitAttempt($guruAttemptId, $guruId, 'guru', [$q1 => $correct]);
        TestCase::assertTrue(($guruSubmit['ok'] ?? false) === true, 'Guru dapat pratinjau kuis');

        $afterGuru = $analytics->quizStats($today, $today, false);
        TestCase::assertSame(
            (int) $beforeQuiz['total_attempts'],
            (int) $afterGuru['total_attempts'],
            'Attempt pratinjau guru tidak dihitung di analitik quiz'
        );

        $siswaStart = $quizService->startAttempt($quizId, $siswaId, 'siswa');
        $siswaAttemptId = (int) ($siswaStart['attempt_id'] ?? 0);
        $siswaSubmit = $quizService->submitAttempt($siswaAttemptId, $siswaId, 'siswa', [$q1 => $correct]);
        TestCase::assertTrue(($siswaSubmit['ok'] ?? false) === true, 'Siswa mengerjakan kuis');

        $afterSiswa = $analytics->quizStats($today, $today, false);
        TestCase::assertSame(
            (int) $beforeQuiz['total_attempts'] + 1,
            (int) $afterSiswa['total_attempts'],
            'Attempt siswa dihitung di analitik quiz'
        );
        $manualQuiz = $pdo->prepare(
            "SELECT COUNT(*), COALESCE(AVG(a.score), 0) FROM quiz_attempts a
             JOIN users u ON u.id = a.user_id JOIN roles r ON r.id = u.role_id
             WHERE a.status = 'submitted' AND r.name IN ('siswa', 'masyarakat')
               AND a.submitted_at BETWEEN ? AND ? AND u.is_demo = 0"
        );
        $manualQuiz->execute([$today . ' 00:00:00', $today . ' 23:59:59']);
        $manualQuizRow = $manualQuiz->fetch(PDO::FETCH_NUM) ?: [0, 0];
        TestCase::assertSame((int) $manualQuizRow[0], (int) $afterSiswa['total_attempts'], 'Jumlah attempt quiz cocok dengan SQL manual');
        TestCase::assertSame(round((float) $manualQuizRow[1], 2), $afterSiswa['avg_score'], 'Rata-rata skor quiz cocok dengan SQL manual');

        // 8. Audit log: paginasi & filter aksi
        $audit = AuditLog::paginate(['action' => 'submission.completed', 'q' => ''], 1, 5);
        TestCase::assertTrue($audit['total'] >= 2, 'Audit log memuat aksi submission.completed');
        foreach ($audit['items'] as $log) {
            TestCase::assertSame('submission.completed', $log['action'], 'Filter aksi audit log bekerja');
        }
        $actions = AuditLog::distinctActions();
        TestCase::assertTrue(in_array('submission.completed', $actions, true), 'Daftar aksi audit memuat submission.completed');

        // 9. Data guru: hanya pengajuan siswa sekolah sendiri
        $schoolId = (int) $pdo->query('SELECT id FROM schools ORDER BY id LIMIT 1')->fetchColumn();
        if ($schoolId > 0) {
            $guruSchoolStmt = $pdo->prepare('UPDATE users SET school_id = ?, class_id = NULL WHERE id = ?');
            $guruSchoolStmt->execute([$schoolId, $guruId]);
            $guruSchoolStmt->execute([$schoolId, $siswaId]);

            $schoolDeposits = WasteSubmission::paginateBySchool($schoolId, [], 1, 50);
            $schoolDepositIds = array_map(static fn (array $r): int => (int) $r['id'], $schoolDeposits['items']);
            TestCase::assertTrue(in_array($d1, $schoolDepositIds, true), 'Pengajuan siswa sekolah sendiri tampil untuk guru');
            TestCase::assertTrue(!in_array($d2, $schoolDepositIds, true), 'Pengajuan siswa sekolah lain / masyarakat tidak tampil untuk guru');
            $onlySiswaSchool = true;
            foreach ($schoolDeposits['items'] as $row) {
                if ((int) $row['user_id'] === $wargaId || (int) $row['user_id'] === $guruId) {
                    $onlySiswaSchool = false;
                }
            }
            TestCase::assertTrue($onlySiswaSchool, 'Daftar pengajuan guru hanya memuat role siswa sekolah sendiri');
        } else {
            TestCase::skip('Belum ada sekolah untuk menguji batas setoran guru.');
        }
    } finally {
        // Hapus konten (quiz & modul) lebih dulu karena merujuk akun admin pembuatnya.
        if ($quizId !== null) {
            $pdo->prepare('DELETE FROM quiz_attempts WHERE quiz_id = ?')->execute([$quizId]);
            $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$quizId]);
        }
        if ($moduleId !== null) {
            $pdo->prepare('DELETE FROM learning_progress WHERE module_id = ?')->execute([$moduleId]);
            $pdo->prepare('DELETE FROM learning_modules WHERE id = ?')->execute([$moduleId]);
        }
        if ($createdUserIds !== []) {
            $ph = implode(',', array_fill(0, count($createdUserIds), '?'));
            $subStmt = $pdo->prepare("SELECT id FROM waste_submissions WHERE user_id IN ($ph)");
            $subStmt->execute($createdUserIds);
            $subIds = array_map('intval', $subStmt->fetchAll(PDO::FETCH_COLUMN));

            $pdo->prepare("DELETE FROM eco_point_transactions WHERE user_id IN ($ph) OR created_by IN ($ph) OR penerima_id IN ($ph)")
                ->execute(array_merge($createdUserIds, $createdUserIds, $createdUserIds));
            $pdo->prepare("DELETE FROM penerima_coin_balances WHERE user_id IN ($ph) OR penerima_id IN ($ph)")
                ->execute(array_merge($createdUserIds, $createdUserIds));
            $pdo->prepare("DELETE FROM penerima_profiles WHERE user_id IN ($ph)")->execute($createdUserIds);
            $pdo->prepare("DELETE FROM waste_submissions WHERE user_id IN ($ph)")->execute($createdUserIds);
            $pdo->prepare("DELETE FROM audit_logs WHERE user_id IN ($ph)")->execute($createdUserIds);
            if ($subIds !== []) {
                $phSub = implode(',', array_fill(0, count($subIds), '?'));
                $pdo->prepare("DELETE FROM audit_logs WHERE entity_type = 'waste_submission' AND entity_id IN ($phSub)")->execute($subIds);
            }
        }
        if ($bankId !== null) {
            $pdo->prepare('DELETE FROM waste_bank_categories WHERE bank_id = ?')->execute([$bankId]);
            $pdo->prepare('DELETE FROM waste_banks WHERE id = ?')->execute([$bankId]);
        }
        foreach ($createdCategoryIds as $cid) {
            $pdo->prepare('DELETE FROM waste_bank_categories WHERE category_id = ?')->execute([$cid]);
            $pdo->prepare('DELETE FROM waste_categories WHERE id = ?')->execute([$cid]);
        }
        foreach ($createdUserIds as $uid) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        }
    }
});
