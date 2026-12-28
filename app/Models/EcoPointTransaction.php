<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class EcoPointTransaction
{
    public const TYPES = ['deposit_reward', 'quiz_reward', 'adjustment', 'withdrawal', 'withdrawal_refund'];
    public const TYPE_LABELS = [
        'deposit_reward' => 'Hadiah setoran',
        'quiz_reward' => 'Hadiah kuis',
        'adjustment' => 'Koreksi',
        'withdrawal' => 'Tarik koin',
        'withdrawal_refund' => 'Pengembalian koin',
    ];

    /**
     * Riwayat transaksi poin milik satu pengguna (buku besar Bank Sampah Digital).
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateByUser(int $userId, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $pdo = Database::connection();

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM eco_point_transactions WHERE user_id = ?');
        $countStmt->execute([$userId]);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            'SELECT t.id, t.user_id, t.penerima_id, t.amount, t.balance_after, t.type, t.reference_type, t.reference_id,
                    t.description, t.created_at, actor.name AS actor_name, penerima.name AS penerima_name
             FROM eco_point_transactions t
             LEFT JOIN users actor ON actor.id = t.created_by
             LEFT JOIN users penerima ON penerima.id = t.penerima_id
             WHERE t.user_id = ?
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Total poin masuk (amount positif) milik pengguna.
     */
    public static function totalEarnedByUser(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM eco_point_transactions WHERE user_id = ? AND amount > 0'
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Transaksi terbaru milik pengguna (untuk dashboard).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentByUser(int $userId, int $limit = 5): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.id, t.amount, t.balance_after, t.type, t.description, t.created_at
             FROM eco_point_transactions t
             WHERE t.user_id = ?
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
