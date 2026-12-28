<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Profil penerima setoran (penanggulangan jenis penerima).
 * Wajib dilengkapi saat pertama kali masuk sebelum dapat menerima setoran.
 */
final class PenerimaProfile
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, u.name, u.email, u.phone, b.name AS bank_name, b.slug AS bank_slug,
                    b.is_active AS bank_active
             FROM penerima_profiles p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN waste_banks b ON b.id = p.waste_bank_id
             WHERE p.user_id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function isComplete(int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM penerima_profiles WHERE user_id = ? AND is_complete = 1'
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Penerima aktif dan lengkap yang dapat dipilih pengguna sebagai tujuan setoran.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function activeReceivers(): array
    {
        $stmt = Database::connection()->query(
            'SELECT p.user_id AS id, u.name, p.location_name, p.address, p.city, p.wa_number,
                    p.waste_bank_id, p.coin_rate, p.min_withdraw, b.name AS bank_name, b.slug AS bank_slug,
                    b.description AS description
             FROM penerima_profiles p
             JOIN users u ON u.id = p.user_id
             JOIN waste_banks b ON b.id = p.waste_bank_id
             WHERE p.is_complete = 1 AND u.is_active = 1 AND b.is_active = 1
             ORDER BY u.name ASC, u.id ASC'
        );
        return $stmt === false ? [] : $stmt->fetchAll();
    }

    /**
     * Data marketplace penerima untuk beranda penyetor.
     *
     * @return array{receivers: array<int, array<string, mixed>>, total: int}
     */
    public static function marketplace(int $limit = 6): array
    {
        $active = self::activeReceivers();
        $receivers = [];
        foreach (array_slice($active, 0, max(0, $limit)) as $receiver) {
            $receivers[] = [
                'id' => (int) $receiver['id'],
                'name' => (string) $receiver['name'],
                'location_name' => (string) ($receiver['location_name'] ?? ''),
                'city' => (string) ($receiver['city'] ?? ''),
                'bank_name' => (string) ($receiver['bank_name'] ?? ''),
                'coin_rate' => (float) ($receiver['coin_rate'] ?? 1),
                'description' => (string) ($receiver['description'] ?? ''),
                'categories' => WasteBankCategory::acceptedByBank((int) $receiver['waste_bank_id']),
            ];
        }

        return [
            'receivers' => $receivers,
            'total' => count($active),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findActive(int $userId): ?array
    {
        foreach (self::activeReceivers() as $receiver) {
            if ((int) $receiver['id'] === $userId) {
                return $receiver;
            }
        }
        return null;
    }

    /**
     * @param array{ktp_number: string, wa_number: string, location_name: string, address: string, city: ?string, waste_bank_id: int, coin_rate: float|string, min_withdraw: int, is_complete?: int} $data
     */
    public static function upsert(int $userId, array $data): void
    {
        $conflict = Database::isPostgres()
            ? 'ON CONFLICT (user_id) DO UPDATE SET
                ktp_number = EXCLUDED.ktp_number, wa_number = EXCLUDED.wa_number,
                location_name = EXCLUDED.location_name, address = EXCLUDED.address, city = EXCLUDED.city,
                waste_bank_id = EXCLUDED.waste_bank_id, coin_rate = EXCLUDED.coin_rate,
                min_withdraw = EXCLUDED.min_withdraw, is_complete = EXCLUDED.is_complete'
            : 'ON DUPLICATE KEY UPDATE
                ktp_number = VALUES(ktp_number), wa_number = VALUES(wa_number),
                location_name = VALUES(location_name), address = VALUES(address), city = VALUES(city),
                waste_bank_id = VALUES(waste_bank_id), coin_rate = VALUES(coin_rate),
                min_withdraw = VALUES(min_withdraw), is_complete = VALUES(is_complete)';
        $stmt = Database::connection()->prepare(
            'INSERT INTO penerima_profiles
             (user_id, ktp_number, wa_number, location_name, address, city, waste_bank_id, coin_rate, min_withdraw, is_complete)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ' . $conflict
        );
        $stmt->execute([
            $userId,
            $data['ktp_number'],
            $data['wa_number'],
            $data['location_name'],
            $data['address'],
            $data['city'],
            (int) $data['waste_bank_id'],
            number_format((float) $data['coin_rate'], 2, '.', ''),
            max(0, (int) $data['min_withdraw']),
            (int) ($data['is_complete'] ?? 1),
        ]);
    }

    /**
     * Daftar penerima untuk halaman data Penerbit (admin).
     *
     * @param array{q?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateAll(array $filters, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $where = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR p.location_name LIKE ? OR p.ktp_number LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM penerima_profiles p JOIN users u ON u.id = p.user_id' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $stmt = $pdo->prepare(
            "SELECT p.*, u.name, u.email, u.is_active, b.name AS bank_name,
                    (SELECT COUNT(*) FROM waste_submissions s WHERE s.receiver_id = p.user_id AND s.status = 'completed') AS completed_count,
                    (SELECT COALESCE(SUM(t.amount), 0) FROM eco_point_transactions t WHERE t.penerima_id = p.user_id AND t.type = 'deposit_reward') AS coins_given
             FROM penerima_profiles p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN waste_banks b ON b.id = p.waste_bank_id"
             . $whereSql . ' ORDER BY p.is_complete ASC, u.name ASC LIMIT ? OFFSET ?'
        );
        $idx = 1;
        foreach ($params as $value) {
            $stmt->bindValue($idx++, $value);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }
}
