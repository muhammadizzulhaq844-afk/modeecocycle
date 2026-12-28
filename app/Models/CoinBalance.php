<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Saldo koin pengguna per penerima. Koin hanya dapat ditukar ke penerima asalnya.
 */
final class CoinBalance
{
    /**
     * Daftar saldo koin pengguna pada tiap penerima (hanya yang bersaldo > 0).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT cb.penerima_id, cb.balance, u.name AS penerima_name,
                    p.location_name, p.city, p.coin_rate, p.min_withdraw, b.name AS bank_name
             FROM penerima_coin_balances cb
             JOIN users u ON u.id = cb.penerima_id
             LEFT JOIN penerima_profiles p ON p.user_id = cb.penerima_id
             LEFT JOIN waste_banks b ON b.id = p.waste_bank_id
             WHERE cb.user_id = ? AND cb.balance > 0
             ORDER BY u.name ASC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function totalForUser(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(SUM(balance), 0) FROM penerima_coin_balances WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function balance(int $userId, int $penerimaId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT balance FROM penerima_coin_balances WHERE user_id = ? AND penerima_id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $penerimaId]);
        $value = $stmt->fetchColumn();
        return $value === false ? 0 : (int) $value;
    }
}
