<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\Role;
use App\Models\User;
use PDOException;
use RuntimeException;

/**
 * Logika autentikasi dan pendaftaran.
 */
final class AuthService
{
    /**
     * Coba login. Mengembalikan ['ok' => bool, 'error' => string] atau ['ok' => true, 'user' => array].
     *
     * @return array<string, mixed>
     */
    public function attempt(string $email, string $password, string $ip): array
    {
        $email = strtolower(trim($email));
        $maxAttempts = max(1, (int) config('security.login_max_attempts', 5));
        $decayMinutes = max(1, (int) config('security.login_decay_minutes', 15));

        if (LoginAttempt::recentFailures($email, $ip, $decayMinutes) >= $maxAttempts) {
            return [
                'ok' => false,
                'error' => 'Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam ' . $decayMinutes . ' menit.',
            ];
        }

        $user = User::findByEmail($email);

        // Pesan sama untuk email tidak terdaftar dan kata sandi salah (mencegah enumerasi email).
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            LoginAttempt::log($email, $ip, false);
            return ['ok' => false, 'error' => 'Email atau kata sandi salah.'];
        }

        if ((int) $user['is_active'] !== 1) {
            LoginAttempt::log($email, $ip, false);
            return ['ok' => false, 'error' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator.'];
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        LoginAttempt::log($email, $ip, true);
        User::touchLastLogin((int) $user['id']);
        AuditService::log('auth.login', 'user', (int) $user['id'], [], (int) $user['id']);

        return ['ok' => true, 'user' => $user];
    }

    /**
     * Daftarkan akun baru. Role ditentukan server dari pilihan pendaftaran:
     * pengguna (masyarakat), guru, penerima, atau penerbit (admin).
     *
     * @param array<string, string> $data name, email, phone, password, role_name
     * @return array<string, mixed>
     */
    public function register(array $data, string $ip): array
    {
        $roleName = (string) ($data['role_name'] ?? 'masyarakat');
        if (!in_array($roleName, ['masyarakat', 'guru', 'penerima', 'admin'], true)) {
            return ['ok' => false, 'error' => 'Pilihan jenis akun tidak valid.'];
        }
        $role = Role::findByName($roleName);
        if ($role === null) {
            throw new RuntimeException('Role ' . $roleName . ' tidak ditemukan. Jalankan database/seed.sql.');
        }

        $record = [
            'role_id' => (int) $role['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'phone' => trim((string) ($data['phone'] ?? '')) !== '' ? trim((string) $data['phone']) : null,
            'is_active' => 1,
            'is_demo' => 0,
        ];

        try {
            $userId = Database::transaction(static function () use ($record, $ip, $roleName): int {
                $id = User::create($record);
                AuditLog::record($id, 'auth.register', 'user', $id, ['role' => $roleName], $ip);
                return $id;
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return ['ok' => false, 'error' => 'Email sudah terdaftar. Gunakan email lain.'];
            }
            throw $e;
        }

        return ['ok' => true, 'user_id' => $userId];
    }

    /**
     * Ganti kata sandi oleh pengguna sendiri dari halaman profil.
     * Wajib memverifikasi kata sandi lama; menaikkan session_version agar sesi lain tidak berlaku.
     *
     * @return array<string, mixed>
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $ip): array
    {
        return Database::transaction(static function () use ($userId, $currentPassword, $newPassword, $ip): array {
            $user = User::findForUpdate($userId);
            if ($user === null || (int) $user['is_active'] !== 1) {
                return ['ok' => false, 'error' => 'Akun tidak ditemukan atau sedang nonaktif.'];
            }

            if (!password_verify($currentPassword, (string) $user['password_hash'])) {
                return ['ok' => false, 'error' => 'Kata sandi saat ini tidak benar.'];
            }

            if (password_verify($newPassword, (string) $user['password_hash'])) {
                return ['ok' => false, 'error' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.'];
            }

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $newVersion = User::updatePasswordAndBumpSessionVersion($userId, $newHash);
            AuditLog::record($userId, 'profile.password_changed', 'user', $userId, ['session_version' => $newVersion], $ip);

            return ['ok' => true, 'session_version' => $newVersion];
        });
    }

    /**
     * Reset kata sandi pengguna oleh Admin.
     * Ditolak jika target adalah akun Admin sendiri (gunakan halaman profil).
     * Menaikkan session_version agar seluruh sesi lama pengguna tidak berlaku.
     *
     * @return array<string, mixed>
     */
    public function resetPasswordByAdmin(int $targetUserId, int $adminId, string $newPassword, string $ip): array
    {
        if ($targetUserId === $adminId) {
            return ['ok' => false, 'error' => 'Gunakan halaman Profil untuk mengganti kata sandi akun Anda sendiri.'];
        }

        return Database::transaction(static function () use ($targetUserId, $adminId, $newPassword, $ip): array {
            $target = User::findForUpdate($targetUserId);
            if ($target === null) {
                return ['ok' => false, 'error' => 'Pengguna tidak ditemukan.'];
            }

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $newVersion = User::updatePasswordAndBumpSessionVersion($targetUserId, $newHash);
            AuditLog::record($adminId, 'user.password_reset', 'user', $targetUserId, ['session_version' => $newVersion], $ip);

            return ['ok' => true, 'session_version' => $newVersion];
        });
    }
}
