<?php

declare(strict_types=1);

/**
 * Reset data pengguna & transaksi lama, lalu buat tepat 4 akun baru:
 *   1. Admin    : admin@ecocycle.test    / AdminEco123!
 *   2. Penerima : penerima@ecocycle.test / PenerimaEco123!
 *   3. Guru     : guru@ecocycle.test     / GuruEco123!
 *   4. Pengguna : pengguna@ecocycle.test / PenggunaEco123!
 *
 * Pemakaian:
 *   php scripts/reset_4_accounts.php --confirm
 *
 * Data master (roles, waste_categories, waste_banks, waste_bank_categories,
 * learning_modules, quizzes, quiz_questions, quiz_options) tetap dipertahankan.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script ini hanya dapat dijalankan dari command line.\n");
}

$options = getopt('', ['confirm']) ?: [];
if (!array_key_exists('confirm', $options)) {
    fwrite(STDERR, "PERINGATAN: Script ini akan menghapus semua data pengguna & transaksi lama.\n");
    fwrite(STDERR, "Jalankan ulang dengan flag --confirm untuk melanjutkan:\n");
    fwrite(STDERR, "  php scripts/reset_4_accounts.php --confirm\n");
    exit(1);
}

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;

function tableExists(PDO $pdo, string $table): bool
{
    if (Database::isPostgres()) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?'
        );
        $stmt->execute([$table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

$pdo = Database::connection();
$isPostgres = Database::isPostgres();

$tablesToClear = [
    'penerima_coin_balances',
    'penerima_profiles',
    'withdrawals',
    'eco_point_transactions',
    'waste_submission_items',
    'waste_submissions',
    'waste_deposits',
    'quiz_answers',
    'quiz_attempts',
    'module_progress',
    'audit_logs',
    'login_attempts',
    'users',
    'classes',
    'schools',
];

$accounts = [
    [
        'role' => 'admin',
        'name' => 'Admin ECOCYCLE',
        'email' => 'admin@ecocycle.test',
        'password' => 'AdminEco123!',
        'phone' => '081200000001',
    ],
    [
        'role' => 'penerima',
        'name' => 'Penerima Setoran',
        'email' => 'penerima@ecocycle.test',
        'password' => 'PenerimaEco123!',
        'phone' => '081200000002',
    ],
    [
        'role' => 'guru',
        'name' => 'Guru ECOCYCLE',
        'email' => 'guru@ecocycle.test',
        'password' => 'GuruEco123!',
        'phone' => '081200000003',
    ],
    [
        'role' => 'masyarakat',
        'name' => 'Pengguna',
        'email' => 'pengguna@ecocycle.test',
        'password' => 'PenggunaEco123!',
        'phone' => '081200000004',
    ],
];

try {
    if (!$isPostgres) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    }

    if (tableExists($pdo, 'waste_banks')) {
        $pdo->exec('UPDATE waste_banks SET owner_user_id = NULL');
    }
    if (tableExists($pdo, 'learning_modules')) {
        $pdo->exec('UPDATE learning_modules SET created_by = NULL');
    }
    if (tableExists($pdo, 'quizzes')) {
        $pdo->exec('UPDATE quizzes SET created_by = NULL');
    }

    foreach ($tablesToClear as $table) {
        if (!tableExists($pdo, $table)) {
            continue;
        }
        $pdo->exec("DELETE FROM `{$table}`");
        if (!$isPostgres) {
            $pdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        }
        fwrite(STDOUT, "Dikosongkan: {$table}\n");
    }

    $roleIds = [];
    $roleStmt = $pdo->query('SELECT id, name FROM roles');
    foreach ($roleStmt->fetchAll() as $row) {
        $roleIds[(string) $row['name']] = (int) $row['id'];
    }

    foreach (['admin', 'penerima', 'guru', 'masyarakat'] as $requiredRole) {
        if (!isset($roleIds[$requiredRole])) {
            throw new RuntimeException("Role '{$requiredRole}' tidak ditemukan di tabel roles. Jalankan scripts/install.php terlebih dahulu.");
        }
    }

    $userInsert = $pdo->prepare(
        'INSERT INTO users
         (role_id, school_id, class_id, name, email, password_hash, phone, eco_points_balance, is_active, is_demo)
         VALUES (?, NULL, NULL, ?, ?, ?, ?, 0, 1, 0)'
    );

    $adminId = null;
    $penerimaId = null;
    foreach ($accounts as $acc) {
        $userInsert->execute([
            $roleIds[$acc['role']],
            $acc['name'],
            $acc['email'],
            password_hash($acc['password'], PASSWORD_DEFAULT),
            $acc['phone'],
        ]);
        $id = (int) $pdo->lastInsertId();
        if ($acc['role'] === 'admin') {
            $adminId = $id;
        } elseif ($acc['role'] === 'penerima') {
            $penerimaId = $id;
        }
    }

    // Tautkan akun Penerima ke bank sampah aktif pertama agar alur setoran & koin langsung terhubung.
    if ($penerimaId !== null && tableExists($pdo, 'waste_banks') && tableExists($pdo, 'penerima_profiles')) {
        $bankStmt = $pdo->query('SELECT id, name, address, city FROM waste_banks WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
        $bank = $bankStmt ? $bankStmt->fetch() : false;
        if ($bank !== false) {
            $pdo->prepare('UPDATE waste_banks SET owner_user_id = ? WHERE id = ?')->execute([$penerimaId, (int) $bank['id']]);
            $pdo->prepare(
                'INSERT INTO penerima_profiles (user_id, ktp_number, wa_number, location_name, address, city, waste_bank_id, coin_rate, min_withdraw, is_complete)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1.00, 100, 1)'
            )->execute([
                $penerimaId,
                '3201010101010001',
                '081200000002',
                (string) $bank['name'],
                (string) $bank['address'],
                (string) $bank['city'],
                (int) $bank['id'],
            ]);
            fwrite(STDOUT, "Penerima ditautkan ke bank sampah: {$bank['name']}\n");
        }
    }

    if ($adminId !== null) {
        if (tableExists($pdo, 'learning_modules')) {
            $pdo->prepare('UPDATE learning_modules SET created_by = ? WHERE created_by IS NULL')->execute([$adminId]);
        }
        if (tableExists($pdo, 'quizzes')) {
            $pdo->prepare('UPDATE quizzes SET created_by = ? WHERE created_by IS NULL')->execute([$adminId]);
        }
    }

    fwrite(STDOUT, "\nSelesai! Database sekarang hanya berisi 4 akun berikut:\n");
    fwrite(STDOUT, "------------------------------------------------------------\n");
    foreach ($accounts as $acc) {
        $label = $acc['role'] === 'masyarakat' ? 'Pengguna' : ucfirst($acc['role']);
        fwrite(STDOUT, sprintf(
            "%-11s | %-24s | %s\n",
            $label,
            $acc['email'],
            $acc['password']
        ));
    }
    fwrite(STDOUT, "------------------------------------------------------------\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
} finally {
    if (!$isPostgres) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
