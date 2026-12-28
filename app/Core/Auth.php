<?php

declare(strict_types=1);

namespace App\Core;

use App\Helpers\Csrf;
use App\Models\User;

/**
 * Status autentikasi pengguna yang sedang login.
 * Data pengguna dimuat ulang dari database setiap request agar status
 * is_active, session_version, dan perubahan role langsung berlaku.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    private static bool $resolved = false;

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (!self::$resolved) {
            self::$resolved = true;
            self::$user = null;

            $id = Session::get('user_id');
            $sessionVersion = Session::get('session_version');
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $user = User::findWithRole((int) $id);
                $dbVersion = $user === null ? -1 : (int) ($user['session_version'] ?? 0);
                $versionMatches = is_int($sessionVersion) && $sessionVersion === $dbVersion;

                if ($user !== null && (int) $user['is_active'] === 1 && $versionMatches) {
                    self::$user = $user;
                } else {
                    // Akun dihapus/nonaktif atau kata sandi telah diubah/direset: bersihkan sesi.
                    Session::forget('user_id');
                    Session::forget('session_version');
                    Session::forget('last_activity');
                }
            }
        }

        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user === null ? null : (string) $user['role_name'];
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        Session::put('session_version', (int) ($user['session_version'] ?? 0));
        Session::put('last_activity', time());
        Csrf::rotate();

        self::$user = $user;
        self::$resolved = true;
    }

    /**
     * Perbarui session_version pada sesi aktif saat pengguna mengganti kata sandi sendiri
     * agar sesi saat ini tetap berjalan sementara sesi lain otomatis dibatalkan.
     */
    public static function refreshSessionVersion(int $newVersion): void
    {
        Session::regenerate();
        Session::put('session_version', $newVersion);
        Session::put('last_activity', time());
        Csrf::rotate();

        if (self::$user !== null) {
            self::$user['session_version'] = $newVersion;
        }
    }

    public static function logout(): void
    {
        Session::forget('user_id');
        Session::forget('session_version');
        Session::forget('last_activity');
        Session::regenerate();
        Csrf::rotate();

        self::$user = null;
        self::$resolved = true;
    }
}
