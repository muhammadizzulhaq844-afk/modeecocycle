<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Helpers\Validator;

TestCase::run('Integrasi: skema database & seed', static function (): void {
    $pdo = Database::connection();
    $dbName = (string) config('database.name');
    $isPg = Database::isPostgres();

    $tableCount = static function (string $table) use ($pdo, $isPg, $dbName): int {
        if ($isPg) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public' AND table_name = ?");
            $stmt->execute([$table]);
            return (int) $stmt->fetchColumn();
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $stmt->execute([$dbName, $table]);
        return (int) $stmt->fetchColumn();
    };

    $columnCount = static function (string $table, string $column) use ($pdo, $isPg, $dbName): int {
        if ($isPg) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? AND column_name = ?");
            $stmt->execute([$table, $column]);
            return (int) $stmt->fetchColumn();
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$dbName, $table, $column]);
        return (int) $stmt->fetchColumn();
    };

    $uniqueIndex = static function (string $table, string $index) use ($pdo, $isPg, $dbName): array {
        if ($isPg) {
            $stmt = $pdo->prepare(
                'SELECT i.indisunique, (SELECT COUNT(*) FROM unnest(i.indkey) AS k WHERE k <> 0)
                 FROM pg_index i
                 JOIN pg_class ic ON ic.oid = i.indexrelid
                 JOIN pg_class tc ON tc.oid = i.indrelid
                 JOIN pg_namespace n ON n.oid = tc.relnamespace
                 WHERE n.nspname = current_schema() AND tc.relname = ? AND ic.relname = ?'
            );
            $stmt->execute([$table, $index]);
            $row = $stmt->fetch(PDO::FETCH_NUM);
            if ($row === false || (int) $row[0] !== 1) {
                return [0, 0];
            }
            return [1, (int) $row[1]];
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? AND NON_UNIQUE = 0'
        );
        $stmt->execute([$dbName, $table, $index]);
        $count = (int) $stmt->fetchColumn();
        return [$count > 0 ? 1 : 0, $count];
    };

    $expectedTables = [
        'roles', 'schools', 'classes', 'users', 'login_attempts', 'audit_logs',
        'waste_categories',
        'learning_modules', 'quizzes', 'quiz_questions', 'quiz_options',
        'quiz_attempts', 'quiz_attempt_answers', 'learning_progress',
        'waste_banks', 'waste_bank_categories', 'waste_submissions', 'waste_submission_items',
        'eco_point_transactions', 'penerima_profiles', 'penerima_coin_balances', 'withdrawals',
    ];
    foreach ($expectedTables as $table) {
        TestCase::assertSame(1, $tableCount($table), 'Tabel ' . $table . ' tersedia');
    }

    $roles = Role::all();
    $roleNames = array_column($roles, 'name');
    TestCase::assertSame(5, count($roles), 'Ada 5 role');
    foreach (['admin', 'guru', 'siswa', 'masyarakat', 'penerima'] as $name) {
        TestCase::assertTrue(in_array($name, $roleNames, true), 'Role ' . $name . ' tersedia');
    }
    $roleLabels = [];
    foreach ($roles as $role) {
        $roleLabels[(string) $role['name']] = (string) $role['label'];
    }
    TestCase::assertSame('Penerbit', $roleLabels['admin'] ?? null, 'Label role admin adalah Penerbit');
    TestCase::assertSame('Pengguna', $roleLabels['masyarakat'] ?? null, 'Label role masyarakat adalah Pengguna');
    TestCase::assertSame('Penerima', $roleLabels['penerima'] ?? null, 'Label role penerima adalah Penerima');

    $fkCount = static function (string $table) use ($pdo, $dbName, $isPg): int {
        if ($isPg) {
            $fk = $pdo->prepare(
                'SELECT COUNT(DISTINCT con.conname)
                 FROM pg_constraint con
                 JOIN pg_class rel ON rel.oid = con.conrelid
                 JOIN pg_namespace n ON n.oid = rel.relnamespace
                 WHERE n.nspname = current_schema() AND rel.relname = ? AND con.contype = \'f\''
            );
            $fk->execute([$table]);
            return (int) $fk->fetchColumn();
        }
        $fk = $pdo->prepare(
            'SELECT COUNT(DISTINCT CONSTRAINT_NAME)
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL'
        );
        $fk->execute([$dbName, $table]);
        return (int) $fk->fetchColumn();
    };

    // Foreign key users -> roles, schools, classes
    TestCase::assertSame(3, $fkCount('users'), 'users punya 3 foreign key (roles, schools, classes)');

    // Kolom users.session_version (Tahap 2)
    TestCase::assertSame(1, $columnCount('users', 'session_version'), 'Kolom users.session_version tersedia');

    // Index unik email
    TestCase::assertSame(1, $uniqueIndex('users', 'uq_users_email')[0], 'Index unik email ada');

    // Kategori sampah awal (Tahap 2)
    $catIndexTotal = $uniqueIndex('waste_categories', 'uq_waste_categories_name')[0]
        + $uniqueIndex('waste_categories', 'uq_waste_categories_slug')[0];
    TestCase::assertSame(2, $catIndexTotal, 'waste_categories punya index unik nama dan slug');

    $catSlugs = $pdo->query('SELECT slug FROM waste_categories')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['organik', 'plastik', 'kertas', 'logam', 'kaca', 'b3', 'residu'] as $slug) {
        TestCase::assertTrue(in_array($slug, $catSlugs, true), 'Kategori sampah awal "' . $slug . '" tersedia');
    }

    // Relasi & index Tahap 4 baru: bank sampah, kategori bank, pengajuan, item, buku besar poin
    TestCase::assertSame(2, $fkCount('waste_bank_categories'), 'waste_bank_categories punya 2 foreign key (waste_banks, waste_categories)');
    TestCase::assertSame(5, $fkCount('waste_submissions'), 'waste_submissions punya 5 foreign key (users, waste_banks, receiver, verified_by, completed_by)');
    TestCase::assertSame(2, $fkCount('waste_submission_items'), 'waste_submission_items punya 2 foreign key (waste_submissions, waste_categories)');
    TestCase::assertSame(3, $fkCount('eco_point_transactions'), 'eco_point_transactions punya 3 foreign key (users, penerima, created_by)');
    TestCase::assertSame(2, $fkCount('penerima_profiles'), 'penerima_profiles punya 2 foreign key (users, waste_banks)');
    TestCase::assertSame(3, $fkCount('withdrawals'), 'withdrawals punya 3 foreign key (users, penerima, reviewed_by)');

    TestCase::assertSame(2, $uniqueIndex('waste_bank_categories', 'uq_bank_category')[1], 'Unique (bank_id, category_id) pada waste_bank_categories ada');
    TestCase::assertSame(2, $uniqueIndex('waste_submission_items', 'uq_submission_category')[1], 'Unique (submission_id, category_id) pada waste_submission_items ada');
    TestCase::assertSame(1, $uniqueIndex('waste_submissions', 'uq_submissions_legacy')[1], 'Unique legacy_deposit_id untuk migrasi ada');
    TestCase::assertSame(3, $uniqueIndex('eco_point_transactions', 'uq_point_tx_reference')[1], 'Unique index hadiah poin (reference_type, reference_id, user_id) ada');

    // CHECK constraint: tarif tidak negatif, berat perkiraan/aktual positif
    if ($isPg) {
        $checkStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM pg_constraint con
             JOIN pg_class rel ON rel.oid = con.conrelid
             JOIN pg_namespace n ON n.oid = rel.relnamespace
             WHERE n.nspname = current_schema() AND con.contype = 'c'
               AND rel.relname IN ('waste_bank_categories', 'waste_submission_items')"
        );
        $checkStmt->execute();
    } else {
        $checkStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = ? AND CONSTRAINT_TYPE = 'CHECK'
               AND TABLE_NAME IN ('waste_bank_categories', 'waste_submission_items')"
        );
        $checkStmt->execute([$dbName]);
    }
    TestCase::assertTrue((int) $checkStmt->fetchColumn() >= 3, 'CHECK constraint tarif dan berat positif tersedia');

    // Bank sampah awal (konfigurasi dasar, bukan data demo)
    $bankSlugs = $pdo->query('SELECT slug FROM waste_banks WHERE is_demo = 0')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['bank-sampah-induk', 'bank-sampah-sekolah', 'bank-sampah-komunitas'] as $slug) {
        TestCase::assertTrue(in_array($slug, $bankSlugs, true), 'Bank sampah awal "' . $slug . '" tersedia');
    }
    $mappedStmt = $pdo->query(
        'SELECT b.id, COUNT(bc.id) AS total
         FROM waste_banks b
         JOIN waste_bank_categories bc ON bc.bank_id = b.id AND bc.is_active = 1
         WHERE b.is_demo = 0
         GROUP BY b.id'
    );
    $mappedRows = $mappedStmt === false ? [] : $mappedStmt->fetchAll();
    TestCase::assertTrue(count($mappedRows) >= 3, 'Setiap bank sampah awal punya kategori diterima');
    $allHaveCategories = true;
    foreach ($mappedRows as $row) {
        if ((int) $row['total'] < 1) {
            $allHaveCategories = false;
        }
    }
    TestCase::assertTrue($allHaveCategories, 'Minimal satu kategori diterima per bank sampah awal');
    $positiveRateStmt = $pdo->query(
        'SELECT COUNT(*) FROM waste_bank_categories bc
         JOIN waste_banks b ON b.id = bc.bank_id AND b.is_demo = 0
         WHERE bc.is_active = 1 AND bc.eco_points_per_unit > 0'
    );
    TestCase::assertTrue((int) $positiveRateStmt->fetchColumn() >= 1, 'Ada kategori bank dengan tarif poin positif');

    // Kolom quiz_questions.explanation (Tahap 3)
    TestCase::assertSame(1, $columnCount('quiz_questions', 'explanation'), 'Kolom quiz_questions.explanation tersedia');
    TestCase::assertSame(1, $columnCount('quiz_questions', 'image_path'), 'Kolom quiz_questions.image_path tersedia');
    TestCase::assertSame(1, $columnCount('quizzes', 'access_code'), 'Kolom quizzes.access_code tersedia');

    // Sekolah, kelas, akun, dan pengajuan demo hanya ada jika seed demo dimuat
    if (User::findByEmail('guru1@demo.ecocycle.test') === null) {
        TestCase::skip('Data demo tidak terpasang; jalankan php scripts/install.php --demo untuk menguji seed demo.');
    } else {
        $school1 = School::find(1);
        $school2 = School::find(2);
        TestCase::assertTrue($school1 !== null && (int) $school1['is_demo'] === 1, 'Sekolah demo 1 ada dan ditandai is_demo');
        TestCase::assertTrue($school2 !== null && (int) $school2['is_demo'] === 1, 'Sekolah demo 2 ada dan ditandai is_demo');
        $classes1 = SchoolClass::bySchool(1);
        $classes2 = SchoolClass::bySchool(2);
        TestCase::assertTrue(count($classes1) >= 2, 'Sekolah demo 1 punya minimal 2 kelas');
        TestCase::assertTrue(count($classes2) >= 1, 'Sekolah demo 2 punya kelas');

        $class1 = null;
        foreach ($classes1 as $row) {
            if ((int) $row['id'] === 1) {
                $class1 = $row;
            }
        }
        TestCase::assertSame(1, (int) ($class1['student_count'] ?? -1), 'Kelas 1 punya 1 siswa aktif (siswa1)');

        $guru1 = User::findByEmail('guru1@demo.ecocycle.test');
        TestCase::assertTrue($guru1 !== null, 'Akun guru demo ada');
        if ($guru1 !== null) {
            TestCase::assertSame('guru', $guru1['role_name'], 'guru1 berrole guru');
            TestCase::assertSame(1, (int) $guru1['school_id'], 'guru1 terhubung ke sekolah 1');
            TestCase::assertSame(1, (int) $guru1['is_demo'], 'guru1 ditandai demo');
            TestCase::assertTrue(password_verify('GuruDemo123!', (string) $guru1['password_hash']), 'Kata sandi guru demo valid (hash bcrypt)');
        }

        $siswa3 = User::findByEmail('siswa3@demo.ecocycle.test');
        TestCase::assertTrue($siswa3 !== null && (int) $siswa3['school_id'] === 2 && (int) $siswa3['class_id'] === 3, 'siswa3 terhubung ke sekolah 2 kelas 3');

        $warga = User::findByEmail('warga1@demo.ecocycle.test');
        TestCase::assertTrue($warga !== null && $warga['role_name'] === 'masyarakat', 'warga demo berrole masyarakat');

        // Pengajuan setoran demo: 4 selesai, 2 menunggu, 2 ditolak; semua is_demo = 1; buku besar konsisten.
        $demoStats = $pdo->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected
             FROM waste_submissions WHERE is_demo = 1"
        )->fetch() ?: [];
        TestCase::assertSame(8, (int) ($demoStats['total'] ?? 0), 'Ada 8 pengajuan setoran demo');
        TestCase::assertSame(4, (int) ($demoStats['completed'] ?? 0), '4 pengajuan demo selesai (completed)');
        TestCase::assertSame(2, (int) ($demoStats['pending'] ?? 0), '2 pengajuan demo menunggu (pending)');
        TestCase::assertSame(2, (int) ($demoStats['rejected'] ?? 0), '2 pengajuan demo ditolak (rejected)');

        $demoWithoutItems = (int) $pdo->query(
            'SELECT COUNT(*) FROM waste_submissions s
             WHERE s.is_demo = 1
               AND NOT EXISTS (SELECT 1 FROM waste_submission_items i WHERE i.submission_id = s.id)'
        )->fetchColumn();
        TestCase::assertSame(0, $demoWithoutItems, 'Setiap pengajuan demo punya minimal satu item');

        $demoCompletedPoints = (int) $pdo->query(
            "SELECT COALESCE(SUM(points_awarded), 0) FROM waste_submissions WHERE is_demo = 1 AND status = 'completed'"
        )->fetchColumn();
        $demoLedger = (int) $pdo->query(
            'SELECT COALESCE(SUM(t.amount), 0) FROM eco_point_transactions t
             JOIN users u ON u.id = t.user_id
             WHERE u.is_demo = 1'
        )->fetchColumn();
        TestCase::assertTrue($demoCompletedPoints > 0, 'Pengajuan demo selesai memiliki poin');
        TestCase::assertSame($demoCompletedPoints, $demoLedger, 'Total poin pengajuan demo selesai sama dengan buku besar poin akun demo');

        $demoBalanceMismatch = (int) $pdo->query(
            "SELECT COUNT(*) FROM users u
             WHERE u.is_demo = 1
               AND u.eco_points_balance <> (
                 SELECT COALESCE(SUM(s.points_awarded), 0) FROM waste_submissions s
                 WHERE s.user_id = u.id AND s.is_demo = 1 AND s.status = 'completed'
               )"
        )->fetchColumn();
        TestCase::assertSame(0, $demoBalanceMismatch, 'Saldo akun demo sama dengan total poin pengajuan demo selesai');
    }

    // Aturan unique lewat Validator (prepared statement)
    $existingEmail = $pdo->query('SELECT email FROM users LIMIT 1')->fetchColumn();
    if ($existingEmail !== false) {
        $dup = Validator::make(['email' => (string) $existingEmail], ['email' => 'required|email|unique:users,email'], ['email' => 'Email']);
        TestCase::assertTrue($dup->fails(), 'Email yang sudah terdaftar ditolak aturan unique');
        TestCase::assertSame('Email sudah terdaftar.', $dup->first('email'), 'Pesan unique email');
    }

    $fresh = Validator::make(['email' => 'belum-ada_' . bin2hex(random_bytes(4)) . '@example.test'], ['email' => 'required|email|unique:users,email'], ['email' => 'Email']);
    TestCase::assertTrue(!$fresh->fails(), 'Email baru diterima aturan unique');
});
