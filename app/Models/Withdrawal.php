<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Pengajuan penarikan koin menjadi uang. Diproses oleh penerima asal koin
 * melalui payout Midtrans Iris (atau ditandai transfer manual).
 */
final class Withdrawal
{
    public const STATUSES = ['pending', 'processing', 'paid', 'rejected'];
    public const STATUS_LABELS = [
        'pending' => 'Menunggu Persetujuan',
        'processing' => 'Siap Ditransfer',
        'paid' => 'Sudah Ditransfer',
        'rejected' => 'Ditolak',
    ];
    public const STATUS_BADGES = [
        'pending' => 'text-bg-warning',
        'processing' => 'text-bg-info',
        'paid' => 'text-bg-success',
        'rejected' => 'text-bg-danger',
    ];

    /** @var array<string, string> */
    public const BANK_CODES = [
        'bca' => 'Bank BCA',
        'bni' => 'Bank BNI',
        'bri' => 'Bank BRI',
        'mandiri' => 'Bank Mandiri',
        'permata' => 'Bank Permata',
        'cimb' => 'Bank CIMB Niaga',
        'bsi' => 'Bank Syariah Indonesia',
        'dana' => 'DANA',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'ovo' => 'OVO',
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    private const SELECT_RELATIONS = 'SELECT w.*, u.name AS user_name, u.email AS user_email,
               p.name AS penerima_name, r.name AS reviewer_name
        FROM withdrawals w
        JOIN users u ON u.id = w.user_id
        JOIN users p ON p.id = w.penerima_id
        LEFT JOIN users r ON r.id = w.reviewed_by';

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_RELATIONS . ' WHERE w.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM withdrawals WHERE id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array{user_id: int, penerima_id: int, coins: int, rate: float|string, amount_rupiah: float|string, bank_code: string, account_number: string, account_name: string} $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO withdrawals
             (user_id, penerima_id, coins, rate, amount_rupiah, bank_code, account_number, account_name, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([
            (int) $data['user_id'],
            (int) $data['penerima_id'],
            (int) $data['coins'],
            number_format((float) $data['rate'], 2, '.', ''),
            number_format((float) $data['amount_rupiah'], 2, '.', ''),
            $data['bank_code'],
            $data['account_number'],
            $data['account_name'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function markProcessing(int $id, int $reviewerId): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE withdrawals SET status = 'processing', reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$reviewerId, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function markPaid(int $id, int $reviewerId, ?string $referenceId, bool $manual): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE withdrawals
             SET status = 'paid', reviewed_by = ?, reviewed_at = COALESCE(reviewed_at, NOW()),
                 paid_at = NOW(), reference_id = ?, paid_manually = ?
             WHERE id = ? AND status IN ('pending', 'processing')"
        );
        $stmt->execute([$reviewerId, $referenceId, $manual ? 1 : 0, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function markRejected(int $id, int $reviewerId, string $reason): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE withdrawals
             SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ?
             WHERE id = ? AND status IN ('pending', 'processing')"
        );
        $stmt->execute([$reviewerId, $reason, $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @param array{status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateForUser(int $userId, array $filters, int $page = 1, int $perPage = 10): array
    {
        return self::paginateInternal(['w.user_id = ?' => $userId], $filters, $page, $perPage);
    }

    /**
     * @param array{status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateForPenerima(int $penerimaId, array $filters, int $page = 1, int $perPage = 15): array
    {
        return self::paginateInternal(['w.penerima_id = ?' => $penerimaId], $filters, $page, $perPage);
    }

    /**
     * @param array{status?: string, q?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateAdmin(array $filters, int $page = 1, int $perPage = 15): array
    {
        $where = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where['(u.name LIKE ? OR u.email LIKE ? OR p.name LIKE ? OR w.account_number LIKE ?)'] = [$like, $like, $like, $like];
        }
        return self::paginateInternal($where, $filters, $page, $perPage);
    }

    public static function pendingCountForPenerima(int $penerimaId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM withdrawals WHERE penerima_id = ? AND status IN ('pending', 'processing')"
        );
        $stmt->execute([$penerimaId]);
        return (int) $stmt->fetchColumn();
    }

    public static function pendingCount(): int
    {
        return (int) Database::connection()
            ->query("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending', 'processing')")
            ->fetchColumn();
    }

    /**
     * @param array<string, mixed> $whereMap kunci SQL (dengan placeholder) => nilai skalar atau array nilai
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    private static function paginateInternal(array $whereMap, array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $where = [];
        $params = [];

        foreach ($whereMap as $clause => $value) {
            $where[] = $clause;
            if (is_array($value)) {
                foreach ($value as $item) {
                    $params[] = $item;
                }
            } else {
                $params[] = $value;
            }
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'w.status = ?';
            $params[] = $status;
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM withdrawals w
             JOIN users u ON u.id = w.user_id
             JOIN users p ON p.id = w.penerima_id' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $stmt = $pdo->prepare(
            self::SELECT_RELATIONS . $whereSql . ' ORDER BY w.created_at DESC, w.id DESC LIMIT ? OFFSET ?'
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
