<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoginAttempt
{
    /**
     * Jumlah kegagalan login dalam rentang menit terakhir untuk kombinasi email + IP.
     */
    public static function recentFailures(string $email, string $ip, int $minutes): int
    {
        $cutoff = date('Y-m-d H:i:s', time() - ($minutes * 60));
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE email = ? AND ip_address = ? AND success = 0 AND attempted_at >= ?'
        );
        $stmt->execute([$email, $ip, $cutoff]);
        return (int) $stmt->fetchColumn();
    }

    public static function log(string $email, string $ip, bool $success): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO login_attempts (email, ip_address, success, attempted_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$email, $ip, $success ? 1 : 0]);
    }
}
