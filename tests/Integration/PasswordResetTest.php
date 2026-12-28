<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Role;
use App\Models\User;
use App\Services\AuthService;

TestCase::run('Integrasi: ganti & reset kata sandi + session_version (Tahap 2)', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $service = new AuthService();
    $userId = null;
    $adminId = null;

    try {
        $siswaRole = Role::findByName('siswa');
        $adminRole = Role::findByName('admin');
        TestCase::assertTrue($siswaRole !== null && $adminRole !== null, 'Role siswa dan admin tersedia');

        $oldPass = 'OldPass123!';
        $newPass = 'NewPass456!';
        $resetPass = 'ResetPass789!';

        $userId = User::create([
            'role_id' => (int) $siswaRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Uji Password',
            'email' => 'pw_' . $suffix . '@example.test',
            'password_hash' => password_hash($oldPass, PASSWORD_DEFAULT),
            'phone' => null,
            'is_active' => 1,
            'is_demo' => 0,
        ]);

        $adminId = User::create([
            'role_id' => (int) $adminRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Admin Uji Password',
            'email' => 'pwadmin_' . $suffix . '@example.test',
            'password_hash' => password_hash('AdminPass123!', PASSWORD_DEFAULT),
            'phone' => null,
            'is_active' => 1,
            'is_demo' => 0,
        ]);

        // 1. Ganti kata sandi dengan password lama salah -> ditolak
        $badOld = $service->changePassword($userId, 'SalahBanget1!', $newPass, '203.0.113.10');
        TestCase::assertTrue(($badOld['ok'] ?? true) === false, 'Ganti kata sandi ditolak bila kata sandi lama salah');

        // 2. Ganti kata sandi dengan password baru sama dengan lama -> ditolak
        $samePass = $service->changePassword($userId, $oldPass, $oldPass, '203.0.113.10');
        TestCase::assertTrue(($samePass['ok'] ?? true) === false, 'Ganti kata sandi ditolak bila sama dengan kata sandi lama');

        // 3. Ganti kata sandi valid -> hash berubah & session_version naik
        $changed = $service->changePassword($userId, $oldPass, $newPass, '203.0.113.10');
        TestCase::assertTrue(($changed['ok'] ?? false) === true, 'Ganti kata sandi valid berhasil');
        TestCase::assertSame(1, (int) ($changed['session_version'] ?? -1), 'session_version naik dari 0 ke 1');

        $afterChange = User::findWithRole($userId);
        TestCase::assertTrue(password_verify($newPass, (string) ($afterChange['password_hash'] ?? '')), 'Hash kata sandi baru valid');
        TestCase::assertTrue(!password_verify($oldPass, (string) ($afterChange['password_hash'] ?? '')), 'Kata sandi lama tidak lagi berlaku');

        // 4. Audit log tercatat untuk perubahan kata sandi
        $audit1 = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE action = 'profile.password_changed' AND entity_id = ?");
        $audit1->execute([$userId]);
        TestCase::assertSame(1, (int) $audit1->fetchColumn(), 'Perubahan kata sandi tercatat di audit_logs');

        // 5. Reset oleh admin untuk akun sendiri -> ditolak
        $selfReset = $service->resetPasswordByAdmin($adminId, $adminId, $resetPass, '203.0.113.11');
        TestCase::assertTrue(($selfReset['ok'] ?? true) === false, 'Admin ditolak mereset kata sandi akun sendiri');

        // 6. Reset oleh admin untuk pengguna lain -> berhasil & session_version naik lagi
        $reset = $service->resetPasswordByAdmin($userId, $adminId, $resetPass, '203.0.113.11');
        TestCase::assertTrue(($reset['ok'] ?? false) === true, 'Admin berhasil mereset kata sandi pengguna lain');
        TestCase::assertSame(2, (int) ($reset['session_version'] ?? -1), 'session_version naik dari 1 ke 2 setelah reset');

        $afterReset = User::findWithRole($userId);
        TestCase::assertTrue(password_verify($resetPass, (string) ($afterReset['password_hash'] ?? '')), 'Hash kata sandi hasil reset valid');

        $audit2 = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE action = 'user.password_reset' AND user_id = ? AND entity_id = ?");
        $audit2->execute([$adminId, $userId]);
        TestCase::assertSame(1, (int) $audit2->fetchColumn(), 'Reset kata sandi admin tercatat di audit_logs');

        // 7. Simulasi validasi sesi: versi lama (1) harus ditolak oleh Auth::user()
        Session::put('user_id', $userId);
        Session::put('session_version', 1);
        $resetAuth = static function (): void {
            $ref = new ReflectionClass(Auth::class);
            $resolved = $ref->getProperty('resolved');
            $resolved->setValue(null, false);
            $userProp = $ref->getProperty('user');
            $userProp->setValue(null, null);
        };
        $resetAuth();
        TestCase::assertTrue(Auth::user() === null, 'Sesi dengan session_version lama langsung ditolak');
        TestCase::assertTrue(Session::get('user_id') === null, 'Session user_id dibersihkan saat session_version tidak cocok');

        // Versi cocok (2) diterima
        Session::put('user_id', $userId);
        Session::put('session_version', 2);
        $resetAuth();
        $activeUser = Auth::user();
        TestCase::assertTrue($activeUser !== null && (int) $activeUser['id'] === $userId, 'Sesi dengan session_version terbaru tetap valid');
        Auth::logout();
    } finally {
        foreach (array_filter([$userId, $adminId]) as $id) {
            $pdo->prepare('DELETE FROM audit_logs WHERE user_id = ? OR (entity_type = ? AND entity_id = ?)')
                ->execute([$id, 'user', $id]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        }
    }
});
