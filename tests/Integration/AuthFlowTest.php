<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AuthService;

TestCase::run('Integrasi: registrasi & login', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $email = 'test_' . $suffix . '@example.test';
    $password = 'TestPass123!';
    $userId = null;

    try {
        $service = new AuthService();

        // 1. Registrasi
        $result = $service->register([
            'name' => 'Pengguna Uji',
            'email' => strtoupper($email),
            'phone' => '081234567890',
            'password' => $password,
        ], '203.0.113.5');
        TestCase::assertTrue(($result['ok'] ?? false) === true, 'Registrasi akun baru berhasil');
        $userId = (int) ($result['user_id'] ?? 0);
        TestCase::assertTrue($userId > 0, 'ID pengguna baru dibuat');

        $user = User::findWithRole($userId);
        TestCase::assertTrue($user !== null, 'Pengguna baru dapat dibaca dari database');
        if ($user !== null) {
            TestCase::assertSame('masyarakat', $user['role_name'], 'Role akun baru selalu masyarakat');
            TestCase::assertSame($email, $user['email'], 'Email disimpan dalam huruf kecil');
            TestCase::assertTrue($user['password_hash'] !== $password, 'Password tidak disimpan sebagai teks asli');
            TestCase::assertTrue(password_verify($password, (string) $user['password_hash']), 'Password tersimpan sebagai hash yang valid');
            TestCase::assertTrue(str_starts_with((string) $user['password_hash'], '$2y$'), 'Hash memakai bcrypt (PASSWORD_DEFAULT)');
            TestCase::assertTrue($user['school_id'] === null, 'Akun masyarakat tidak terikat sekolah');
        }

        $auditStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE action = 'auth.register' AND entity_type = 'user' AND entity_id = ?");
        $auditStmt->execute([$userId]);
        TestCase::assertSame(1, (int) $auditStmt->fetchColumn(), 'Registrasi tercatat di audit_logs');

        // 2. Email ganda
        $dup = $service->register([
            'name' => 'Pengguna Uji Lain',
            'email' => $email,
            'phone' => '',
            'password' => $password,
        ], '203.0.113.5');
        TestCase::assertTrue(($dup['ok'] ?? true) === false, 'Registrasi email ganda ditolak');
        TestCase::assertSame('Email sudah terdaftar. Gunakan email lain.', $dup['error'] ?? null, 'Pesan email ganda');

        // 3. Login salah
        $wrong = $service->attempt($email, 'SalahSekali1', '203.0.113.5');
        TestCase::assertTrue(($wrong['ok'] ?? true) === false, 'Login dengan password salah ditolak');
        TestCase::assertSame('Email atau kata sandi salah.', $wrong['error'] ?? null, 'Pesan login salah bersifat generik');

        $unknown = $service->attempt('tidak_ada_' . $suffix . '@example.test', $password, '203.0.113.5');
        TestCase::assertSame('Email atau kata sandi salah.', $unknown['error'] ?? null, 'Email tidak terdaftar memberi pesan yang sama');

        $failures = LoginAttempt::recentFailures($email, '203.0.113.5', 15);
        TestCase::assertTrue($failures >= 1, 'Kegagalan login tercatat di login_attempts');

        // 4. Rate limit: tambah kegagalan sampai 5, lalu login benar pun diblokir
        for ($i = 0; $i < 4; $i++) {
            LoginAttempt::log($email, '203.0.113.5', false);
        }
        $blocked = $service->attempt($email, $password, '203.0.113.5');
        TestCase::assertTrue(($blocked['ok'] ?? true) === false, 'Setelah 5 kegagalan, percobaan berikutnya diblokir');
        TestCase::assertTrue(str_contains((string) ($blocked['error'] ?? ''), 'Terlalu banyak percobaan'), 'Pesan blokir rate limit');

        // 5. Login benar dari IP lain
        $ok = $service->attempt($email, $password, '203.0.113.6');
        TestCase::assertTrue(($ok['ok'] ?? false) === true, 'Login dengan password benar berhasil');
        TestCase::assertSame('masyarakat', $ok['user']['role_name'] ?? null, 'Data login memuat role pengguna');

        $afterLogin = User::findWithRole($userId);
        TestCase::assertTrue(($afterLogin['last_login_at'] ?? null) !== null, 'last_login_at diperbarui setelah login');

        // 6. Akun nonaktif
        $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$userId]);
        $inactive = $service->attempt($email, $password, '203.0.113.7');
        TestCase::assertTrue(($inactive['ok'] ?? true) === false, 'Akun nonaktif tidak dapat login');
        TestCase::assertTrue(str_contains((string) ($inactive['error'] ?? ''), 'dinonaktifkan'), 'Pesan akun dinonaktifkan');
    } finally {
        // Bersihkan data uji yang dibuat di blok ini saja.
        if ($userId !== null) {
            $pdo->prepare('DELETE FROM audit_logs WHERE user_id = ? OR (entity_type = ? AND entity_id = ?)')
                ->execute([$userId, 'user', $userId]);
        }
        $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
        $pdo->prepare('DELETE FROM login_attempts WHERE email LIKE ?')->execute(['tidak_ada_' . $suffix . '%']);
        if ($userId !== null) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }
});
