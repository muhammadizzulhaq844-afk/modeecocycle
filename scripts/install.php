<?php

declare(strict_types=1);

/**
 * Installer ECOCYCLE (Tahap 1, Tahap 2, dan Tahap 3).
 *
 * Pemakaian:
 *   php scripts/install.php                -> buat database, jalankan schema.sql + seed.sql, buat akun admin
 *   php scripts/install.php --demo         -> seperti di atas + database/seed_demo.sql (data & akun demo, khusus lokal/presentasi)
 *   php scripts/install.php --admin-only   -> hanya buat akun admin (jika schema & seed sudah diimpor manual)
 *
 * Installer tidak menghapus data. Semua langkah aman dijalankan ulang.
 * Data demo TIDAK dimuat tanpa --demo dan ditolak saat APP_ENV=production.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Installer hanya dapat dijalankan dari command line.\n");
}

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\Env;
use App\Helpers\Validator;

$options = getopt('', ['admin-only', 'demo']) ?: [];
$adminOnly = array_key_exists('admin-only', $options);
$withDemo = array_key_exists('demo', $options);

if ($adminOnly && $withDemo) {
    fail('Opsi --admin-only tidak dapat digabung dengan --demo.');
}
if ($withDemo && (string) config('app.env') === 'production') {
    fail('Data demo ditolak saat APP_ENV=production.');
}

function out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function fail(string $message): never
{
    fwrite(STDERR, 'GAGAL: ' . $message . PHP_EOL);
    exit(1);
}

function runSqlFile(PDO $pdo, string $file): void
{
    if (!is_file($file)) {
        fail('File SQL tidak ditemukan: ' . $file);
    }

    $raw = (string) file_get_contents($file);
    if (Database::isPostgres()) {
        // PostgreSQL: jalankan seluruh file sekaligus (mendukung dollar-quoted function/trigger).
        $pdo->exec($raw);
        return;
    }

    $lines = preg_split('/\R/', $raw) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line) === 1) {
            continue;
        }
        $clean[] = $line;
    }

    $statements = preg_split('/;\s*(?:\R|$)/', implode("\n", $clean)) ?: [];
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
    }
}

function sqlSeedPath(string $name): string
{
    return BASE_PATH . '/database/' . (Database::isPostgres() ? 'postgres/' : '') . $name;
}

function generatePassword(int $length): string
{
    $letters = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    $digits = '23456789';
    $all = $letters . $digits;
    $password = $letters[random_int(0, strlen($letters) - 1)] . $digits[random_int(0, strlen($digits) - 1)];
    for ($i = 2; $i < $length; $i++) {
        $password .= $all[random_int(0, strlen($all) - 1)];
    }
    return str_shuffle($password);
}

/**
 * Pastikan kolom tambahan Tahap 2 & Tahap 3 tersedia pada instalasi database lama (idempoten).
 */
function ensureSchemaUpgrades(PDO $pdo, string $dbName): void
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$dbName, 'users', 'session_version']);
    if ((int) $stmt->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE `users` ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `eco_points_balance`');
        out('Migrasi: kolom users.session_version ditambahkan.');
    }

    $tableStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
    );
    $tableStmt->execute([$dbName, 'quiz_questions']);
    if ((int) $tableStmt->fetchColumn() > 0) {
        $stmt->execute([$dbName, 'quiz_questions', 'explanation']);
        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE `quiz_questions` ADD COLUMN `explanation` TEXT DEFAULT NULL AFTER `question_text`');
            out('Migrasi: kolom quiz_questions.explanation ditambahkan.');
        }
        if (!columnExists($pdo, $dbName, 'quiz_questions', 'image_path')) {
            $pdo->exec('ALTER TABLE `quiz_questions` ADD COLUMN `image_path` VARCHAR(255) DEFAULT NULL AFTER `explanation`');
            out('Migrasi: kolom quiz_questions.image_path ditambahkan.');
        }
    }

    // Role penerima (penanggulangan jenis penerima) dan penerbit.
    $roleStmt = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE name = ?');
    $roleStmt->execute(['penerima']);
    if ((int) $roleStmt->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO roles (id, name, label) VALUES (5, 'penerima', 'Penerima') ON DUPLICATE KEY UPDATE label = VALUES(label)");
        out('Migrasi: role penerima ditambahkan.');
    }

    if (!columnExists($pdo, $dbName, 'waste_banks', 'owner_user_id')) {
        $pdo->exec('ALTER TABLE `waste_banks` ADD COLUMN `owner_user_id` BIGINT UNSIGNED DEFAULT NULL AFTER `slug`');
        $pdo->exec('ALTER TABLE `waste_banks` ADD UNIQUE KEY `uq_waste_banks_owner` (`owner_user_id`)');
        $pdo->exec('ALTER TABLE `waste_banks` ADD CONSTRAINT `fk_waste_banks_owner` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
        out('Migrasi: kolom waste_banks.owner_user_id ditambahkan.');
    }

    if (!columnExists($pdo, $dbName, 'waste_submissions', 'receiver_id')) {
        $pdo->exec('ALTER TABLE `waste_submissions` ADD COLUMN `receiver_id` BIGINT UNSIGNED DEFAULT NULL AFTER `bank_id`');
        $pdo->exec('ALTER TABLE `waste_submissions` ADD KEY `idx_submissions_receiver_status` (`receiver_id`, `status`)');
        $pdo->exec('ALTER TABLE `waste_submissions` ADD CONSTRAINT `fk_submissions_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
        out('Migrasi: kolom waste_submissions.receiver_id ditambahkan.');
    }

    if (!columnExists($pdo, $dbName, 'eco_point_transactions', 'penerima_id')) {
        $pdo->exec('ALTER TABLE `eco_point_transactions` ADD COLUMN `penerima_id` BIGINT UNSIGNED DEFAULT NULL AFTER `user_id`');
        $pdo->exec('ALTER TABLE `eco_point_transactions` ADD KEY `idx_point_tx_penerima` (`user_id`, `penerima_id`, `created_at`)');
        $pdo->exec('ALTER TABLE `eco_point_transactions` ADD CONSTRAINT `fk_point_tx_penerima` FOREIGN KEY (`penerima_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
        $pdo->exec("ALTER TABLE `eco_point_transactions` MODIFY COLUMN `type` ENUM('deposit_reward','quiz_reward','adjustment','withdrawal','withdrawal_refund') NOT NULL");
        out('Migrasi: kolom eco_point_transactions.penerima_id ditambahkan.');
    }

    if (!columnExists($pdo, $dbName, 'quizzes', 'access_code')) {
        $pdo->exec('ALTER TABLE `quizzes` ADD COLUMN `access_code` VARCHAR(12) DEFAULT NULL AFTER `description`');
        $pdo->exec('ALTER TABLE `quizzes` ADD UNIQUE KEY `uq_quizzes_access_code` (`access_code`)');
        out('Migrasi: kolom quizzes.access_code ditambahkan.');
    }
}

function columnExists(PDO $pdo, string $dbName, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$dbName, $table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Siapkan akun penerima demo dan migrasikan setoran/buku besar lama ke penerima.
 * Aman dijalankan ulang.
 */
function migrateReceiverData(PDO $pdo, bool $withDemo): void
{
    $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
    $roleStmt->execute(['penerima']);
    $roleId = $roleStmt->fetchColumn();
    if ($roleId === false) {
        return;
    }

    if ($withDemo) {
        $demoDefs = [
            ['email' => 'penerima1@demo.ecocycle.test', 'name' => 'Udin Penerima', 'bank_slug' => 'bank-sampah-induk', 'ktp' => '3201010101010001', 'wa' => '081200000011', 'min_withdraw' => 100],
            ['email' => 'penerima2@demo.ecocycle.test', 'name' => 'Erna Penerima', 'bank_slug' => 'bank-sampah-sekolah', 'ktp' => '3201010101010002', 'wa' => '081200000012', 'min_withdraw' => 100],
            ['email' => 'penerima3@demo.ecocycle.test', 'name' => 'Budi Penerima', 'bank_slug' => 'bank-sampah-komunitas', 'ktp' => '3201010101010003', 'wa' => '081200000013', 'min_withdraw' => 100],
        ];
        foreach ($demoDefs as $def) {
            $find = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $find->execute([$def['email']]);
            $userId = (int) ($find->fetchColumn() ?: 0);
            if ($userId === 0) {
                $ins = $pdo->prepare(
                    'INSERT INTO users (role_id, school_id, class_id, name, email, password_hash, phone, is_active, is_demo)
                     VALUES (?, NULL, NULL, ?, ?, ?, ?, 1, 1)'
                );
                $ins->execute([(int) $roleId, $def['name'], $def['email'], password_hash('PenerimaDemo123!', PASSWORD_DEFAULT), $def['wa']]);
                $userId = (int) $pdo->lastInsertId();
            }
            $bankStmt = $pdo->prepare('SELECT id, name, address, city FROM waste_banks WHERE slug = ? LIMIT 1');
            $bankStmt->execute([$def['bank_slug']]);
            $bank = $bankStmt->fetch();
            if ($bank === false) {
                continue;
            }
            // Pastikan bank dimiliki penerima ini (hanya jika belum dimiliki orang lain).
            $pdo->prepare('UPDATE waste_banks SET owner_user_id = ? WHERE id = ? AND (owner_user_id IS NULL OR owner_user_id = ?)')->execute([$userId, (int) $bank['id'], $userId]);
            $profileConflict = Database::isPostgres()
                ? 'ON CONFLICT (user_id) DO UPDATE SET waste_bank_id = EXCLUDED.waste_bank_id'
                : 'ON DUPLICATE KEY UPDATE waste_bank_id = VALUES(waste_bank_id)';
            $profileStmt = $pdo->prepare(
                "INSERT INTO penerima_profiles (user_id, ktp_number, wa_number, location_name, address, city, waste_bank_id, coin_rate, min_withdraw, is_complete)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1.00, ?, 1)
                 " . $profileConflict
            );
            $profileStmt->execute([$userId, $def['ktp'], $def['wa'], $bank['name'], $bank['address'], $bank['city'], (int) $bank['id'], (int) $def['min_withdraw']]);
        }
    }

    // Bank tanpa pemilik: berikan ke penerima lengkap yang belum punya bank.
    $unowned = $pdo->query('SELECT id FROM waste_banks WHERE owner_user_id IS NULL ORDER BY id ASC')->fetchAll();
    foreach ($unowned as $bank) {
        $candidate = $pdo->query(
            "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN penerima_profiles p ON p.user_id = u.id
             WHERE r.name = 'penerima' AND u.is_active = 1 AND (p.waste_bank_id IS NULL OR p.is_complete = 0)
             ORDER BY u.id ASC LIMIT 1"
        )->fetchColumn();
        if ($candidate === false) {
            break;
        }
        $pdo->prepare('UPDATE waste_banks SET owner_user_id = ? WHERE id = ? and owner_user_id IS NULL')->execute([(int) $candidate, (int) $bank['id']]);
        $pdo->prepare('UPDATE penerima_profiles SET waste_bank_id = ? WHERE user_id = ?')->execute([(int) $bank['id'], (int) $candidate]);
    }

    // Tautkan setoran lama ke pemilik bank, lalu buku besar dan saldo koin per penerima.
    if (Database::isPostgres()) {
        $pdo->exec(
            'UPDATE waste_submissions s SET receiver_id = b.owner_user_id
             FROM waste_banks b
             WHERE b.id = s.bank_id AND s.receiver_id IS NULL AND b.owner_user_id IS NOT NULL'
        );
        $pdo->exec(
            "UPDATE eco_point_transactions t SET penerima_id = s.receiver_id
             FROM waste_submissions s
             WHERE s.id = t.reference_id AND t.penerima_id IS NULL
               AND t.reference_type = 'waste_submission' AND s.receiver_id IS NOT NULL"
        );
        $pdo->exec(
            'INSERT INTO penerima_coin_balances (user_id, penerima_id, balance)
             SELECT t.user_id, t.penerima_id, GREATEST(SUM(t.amount), 0)
             FROM eco_point_transactions t
             WHERE t.penerima_id IS NOT NULL
             GROUP BY t.user_id, t.penerima_id
             ON CONFLICT (user_id, penerima_id) DO UPDATE SET balance = EXCLUDED.balance'
        );
    } else {
        $pdo->exec(
            'UPDATE waste_submissions s JOIN waste_banks b ON b.id = s.bank_id
             SET s.receiver_id = b.owner_user_id
             WHERE s.receiver_id IS NULL AND b.owner_user_id IS NOT NULL'
        );
        $pdo->exec(
            "UPDATE eco_point_transactions t JOIN waste_submissions s ON s.id = t.reference_id
             SET t.penerima_id = s.receiver_id
             WHERE t.penerima_id IS NULL AND t.reference_type = 'waste_submission' AND s.receiver_id IS NOT NULL"
        );
        $pdo->exec(
            'INSERT INTO penerima_coin_balances (user_id, penerima_id, balance)
             SELECT t.user_id, t.penerima_id, GREATEST(SUM(t.amount), 0)
             FROM eco_point_transactions t
             WHERE t.penerima_id IS NOT NULL
             GROUP BY t.user_id, t.penerima_id
             ON DUPLICATE KEY UPDATE balance = VALUES(balance)'
        );
    }
}

/**
 * Pindahkan data setoran dari tabel lama waste_deposits ke waste_submissions + waste_submission_items.
 * Tabel lama TIDAK dihapus (menjadi arsip). Aman dijalankan ulang berkat unique legacy_deposit_id.
 */
function migrateLegacyDeposits(PDO $pdo, string $dbName): void
{
    $tableExists = static function (string $table) use ($pdo, $dbName): bool {
        if (Database::isPostgres()) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?');
            $stmt->execute([$table]);
            return (int) $stmt->fetchColumn() > 0;
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $stmt->execute([$dbName, $table]);
        return (int) $stmt->fetchColumn() > 0;
    };
    if (!$tableExists('waste_deposits') || !$tableExists('waste_submissions')) {
        return;
    }

    $bankStmt = $pdo->query(
        "SELECT id FROM waste_banks WHERE is_active = 1 ORDER BY (slug = 'bank-sampah-induk') DESC, id ASC LIMIT 1"
    );
    $bankId = (int) ($bankStmt === false ? 0 : $bankStmt->fetchColumn());
    if ($bankId <= 0) {
        out('Migrasi setoran lama dilewati: belum ada bank sampah aktif.');
        return;
    }

    $legacyStmt = $pdo->query(
        'SELECT d.* FROM waste_deposits d
         LEFT JOIN waste_submissions s ON s.legacy_deposit_id = d.id
         WHERE s.id IS NULL ORDER BY d.id ASC'
    );
    $legacyRows = $legacyStmt === false ? [] : $legacyStmt->fetchAll();
    if ($legacyRows === []) {
        return;
    }

    $insertSubmission = $pdo->prepare(
        'INSERT INTO waste_submissions
         (user_id, bank_id, status, estimated_points, points_awarded, note, photo_path, rejection_reason,
          verified_by, verified_at, completed_by, completed_at, legacy_deposit_id, is_demo, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertItem = $pdo->prepare(
        'INSERT INTO waste_submission_items
         (submission_id, category_id, unit, estimated_weight, actual_weight, points_per_unit, points_awarded, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $migrated = 0;
    foreach ($legacyRows as $row) {
        $status = match ((string) $row['status']) {
            'approved' => 'completed',
            'rejected' => 'rejected',
            default => 'pending',
        };
        $estimatedPoints = (int) round((float) $row['quantity'] * (float) $row['points_per_unit'], 0, PHP_ROUND_HALF_UP);
        $awarded = $status === 'completed' ? (int) $row['points_awarded'] : 0;
        $completedAt = $status === 'completed' ? (($row['verified_at'] ?? null) ?: $row['created_at']) : null;
        $verifiedBy = ($row['verified_by'] ?? null) !== null ? (int) $row['verified_by'] : null;

        $pdo->beginTransaction();
        try {
            $insertSubmission->execute([
                (int) $row['user_id'],
                $bankId,
                $status,
                $estimatedPoints,
                $awarded,
                $row['note'],
                $row['photo_path'],
                $row['rejection_reason'],
                $verifiedBy,
                $row['verified_at'],
                $status === 'completed' ? $verifiedBy : null,
                $completedAt,
                (int) $row['id'],
                (int) $row['is_demo'],
                $row['created_at'],
                $row['updated_at'] ?? $row['created_at'],
            ]);
            $submissionId = (int) $pdo->lastInsertId();
            $insertItem->execute([
                $submissionId,
                (int) $row['category_id'],
                (string) $row['unit'],
                number_format((float) $row['quantity'], 2, '.', ''),
                $status === 'completed' ? number_format((float) $row['quantity'], 2, '.', '') : null,
                number_format((float) $row['points_per_unit'], 2, '.', ''),
                $awarded,
                $row['created_at'],
            ]);
            $pdo->commit();
            $migrated++;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    if ($migrated > 0) {
        out('Migrasi: ' . $migrated . ' setoran lama dipindahkan ke pengajuan setoran baru (data lama tetap aman).');
    }
}

/**
 * Muat 7 materi edukasi awal + 7 kuis (masing-masing 3 soal dengan pembahasan).
 * Aman dijalankan ulang: modul yang slug-nya sudah ada tidak ditimpa.
 */
function seedEducationContent(PDO $pdo): void
{
    $adminStmt = $pdo->prepare(
        'SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = ? ORDER BY u.id ASC LIMIT 1'
    );
    $adminStmt->execute(['admin']);
    $adminId = $adminStmt->fetchColumn();
    if ($adminId === false) {
        out('Seed edukasi dilewati: akun admin belum tersedia.');
        return;
    }

    $seedFile = BASE_PATH . '/database/education_data.php';
    if (!is_file($seedFile)) {
        return;
    }

    /** @var array<int, array<string, mixed>> $modules */
    $modules = require $seedFile;
    $insertedModules = 0;

    $findMod = $pdo->prepare('SELECT id FROM learning_modules WHERE slug = ? LIMIT 1');
    $insertMod = $pdo->prepare(
        'INSERT INTO learning_modules
         (created_by, title, slug, category, summary, content, estimated_minutes, cover_image, order_position, is_published, is_demo, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, NOW())'
    );
    $insertQuiz = $pdo->prepare(
        'INSERT INTO quizzes
         (module_id, created_by, title, description, passing_score, time_limit_minutes, reward_points, is_published, is_demo)
         VALUES (?, ?, ?, ?, ?, ?, 0, 1, 0)'
    );
    $insertQ = $pdo->prepare(
        'INSERT INTO quiz_questions (quiz_id, question_text, explanation, order_position) VALUES (?, ?, ?, ?)'
    );
    $insertOpt = $pdo->prepare(
        'INSERT INTO quiz_options (question_id, option_text, is_correct, order_position) VALUES (?, ?, ?, ?)'
    );

    foreach ($modules as $index => $mod) {
        $findMod->execute([$mod['slug']]);
        if ($findMod->fetchColumn() !== false) {
            continue;
        }

        $pdo->beginTransaction();
        try {
            $insertMod->execute([
                (int) $adminId,
                $mod['title'],
                $mod['slug'],
                $mod['category'],
                $mod['summary'],
                $mod['content'],
                (int) $mod['estimated_minutes'],
                $mod['cover_image'],
                $index + 1,
            ]);
            $moduleId = (int) $pdo->lastInsertId();

            $quiz = $mod['quiz'];
            $insertQuiz->execute([
                $moduleId,
                (int) $adminId,
                $quiz['title'],
                $quiz['description'],
                (int) $quiz['passing_score'],
                $quiz['time_limit_minutes'] === null ? null : (int) $quiz['time_limit_minutes'],
            ]);
            $quizId = (int) $pdo->lastInsertId();

            foreach ($quiz['questions'] as $qIndex => $q) {
                $insertQ->execute([$quizId, $q['question_text'], $q['explanation'], $qIndex + 1]);
                $questionId = (int) $pdo->lastInsertId();
                foreach ($q['options'] as $oIndex => $opt) {
                    $insertOpt->execute([$questionId, $opt['text'], $opt['correct'] ? 1 : 0, $oIndex + 1]);
                }
            }
            $pdo->commit();
            $insertedModules++;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    out('Konten edukasi awal siap (' . $insertedModules . ' modul baru ditambahkan).');
}

function createAdmin(): void
{
    $email = strtolower(trim((string) Env::get('ADMIN_EMAIL', 'admin@ecocycle.test')));
    $password = (string) Env::get('ADMIN_PASSWORD', '');
    $generated = false;

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        fail('ADMIN_EMAIL di .env tidak valid.');
    }

    $pdo = Database::connection();

    $check = $pdo->prepare(
        'SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? AND r.name = ? LIMIT 1'
    );
    $check->execute([$email, 'admin']);
    if ($check->fetch() !== false) {
        out('Akun admin sudah ada: ' . $email . ' (tidak diubah).');
        return;
    }

    if ($password === '') {
        $password = generatePassword(16);
        $generated = true;
    }

    $validator = Validator::make(
        ['email' => $email, 'password' => $password],
        [
            'email' => 'required|email|max:150',
            'password' => 'required|min:8|max:72|password_strength',
        ]
    );
    if ($validator->fails()) {
        fail('ADMIN_PASSWORD tidak memenuhi syarat (minimal 8 karakter, berisi huruf dan angka).');
    }

    $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
    $roleStmt->execute(['admin']);
    $roleId = $roleStmt->fetchColumn();
    if ($roleId === false) {
        fail('Role admin belum ada. Jalankan seed.sql terlebih dahulu.');
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (role_id, school_id, class_id, name, email, password_hash, is_active, is_demo)
         VALUES (?, NULL, NULL, ?, ?, ?, 1, 0)'
    );
    $insert->execute([(int) $roleId, 'Administrator', $email, password_hash($password, PASSWORD_DEFAULT)]);

    out('Akun admin dibuat: ' . $email);
    if ($generated) {
        out('Kata sandi admin (catat sekarang, tidak ditampilkan lagi): ' . $password);
    }
}

$db = config('database');
$dbName = (string) $db['name'];
if (preg_match('/^[A-Za-z0-9_]+$/', $dbName) !== 1) {
    fail('DB_NAME hanya boleh berisi huruf, angka, dan garis bawah.');
}

try {
    if (!$adminOnly) {
        if (Database::isPostgres()) {
            // PostgreSQL/Supabase: database sudah ada; cukup jalankan schema dan seed.
            $pdo = Database::connection();
            out('Database PostgreSQL siap: ' . $dbName);
        } else {
            $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], $db['port'], $db['charset']);
            $server = new PDO($serverDsn, (string) $db['user'], (string) $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $server->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                $dbName
            ));
            out('Database siap: ' . $dbName);

            $pdo = Database::connection();
        }
        runSqlFile($pdo, sqlSeedPath('schema.sql'));
        out('schema.sql dijalankan.');
        if (!Database::isPostgres()) {
            ensureSchemaUpgrades($pdo, $dbName);
        }
        runSqlFile($pdo, sqlSeedPath('seed.sql'));
        out('seed.sql dijalankan (role, kategori, dan bank sampah awal).');
        migrateLegacyDeposits($pdo, $dbName);
        if ($withDemo) {
            runSqlFile($pdo, sqlSeedPath('seed_demo.sql'));
            out('seed_demo.sql dijalankan (data demo).');
        } else {
            out('Data demo tidak dimuat. Jalankan dengan --demo jika diperlukan (khusus lokal/presentasi).');
        }
        migrateReceiverData($pdo, $withDemo);
    }

    createAdmin();
    if (!$adminOnly) {
        seedEducationContent(Database::connection());
    }
    out('Instalasi selesai.');
} catch (PDOException $e) {
    fail('Koneksi atau query database gagal: ' . $e->getMessage());
}
