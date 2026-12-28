<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Pengajuan setoran sampah (Tahap 4).
 *
 * Transisi status:
 *   pending  -> approved  : Penerima memeriksa dan memasukkan berat aktual.
 *   approved -> completed : Penerima menyelesaikan pengajuan; poin Eco diberikan sekali.
 *   pending  -> rejected  : Penerima menolak dengan alasan; tidak ada poin.
 *   completed dan rejected bersifat final.
 */
final class WasteSubmission
{
    public const STATUSES = ['pending', 'approved', 'completed', 'rejected'];
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_LABELS = [
        'pending' => 'Menunggu Verifikasi',
        'approved' => 'Disetujui (Siap Diselesaikan)',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    private const SELECT_WITH_RELATIONS = 'SELECT s.id, s.user_id, s.bank_id, s.receiver_id, s.status, s.estimated_points,
               s.points_awarded, s.note, s.photo_path, s.rejection_reason, s.verified_by, s.verified_at,
               s.completed_by, s.completed_at, s.is_demo, s.created_at, s.updated_at,
               u.name AS user_name, u.email AS user_email, u.is_demo AS user_is_demo, u.school_id AS user_school_id,
               b.name AS bank_name, b.slug AS bank_slug, b.address AS bank_address,
               rec.name AS receiver_name, rec.email AS receiver_email,
               v.name AS verifier_name, cb.name AS completer_name,
               (SELECT COUNT(*) FROM waste_submission_items i WHERE i.submission_id = s.id) AS item_count
        FROM waste_submissions s
        JOIN users u ON u.id = s.user_id
        JOIN waste_banks b ON b.id = s.bank_id
        LEFT JOIN users rec ON rec.id = s.receiver_id
        LEFT JOIN users v ON v.id = s.verified_by
        LEFT JOIN users cb ON cb.id = s.completed_by';

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_WITH_RELATIONS . ' WHERE s.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM waste_submissions WHERE id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array{user_id: int, bank_id: int, receiver_id?: ?int, note: ?string, photo_path: ?string, estimated_points: int, is_demo?: int} $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO waste_submissions
             (user_id, bank_id, receiver_id, status, estimated_points, points_awarded, note, photo_path, is_demo)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['user_id'],
            (int) $data['bank_id'],
            isset($data['receiver_id']) && $data['receiver_id'] !== null ? (int) $data['receiver_id'] : null,
            self::STATUS_PENDING,
            max(0, (int) $data['estimated_points']),
            $data['note'],
            $data['photo_path'],
            (int) ($data['is_demo'] ?? 0),
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function markApproved(int $id, int $verifierId): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE waste_submissions
             SET status = 'approved', verified_by = ?, verified_at = NOW(), rejection_reason = NULL
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$verifierId, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function markRejected(int $id, int $verifierId, string $reason): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE waste_submissions
             SET status = 'rejected', verified_by = ?, verified_at = NOW(), rejection_reason = ?, points_awarded = 0
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$verifierId, $reason, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function markCompleted(int $id, int $completerId, int $pointsAwarded): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE waste_submissions
             SET status = 'completed', completed_by = ?, completed_at = NOW(), points_awarded = ?, rejection_reason = NULL
             WHERE id = ? AND status = 'approved'"
        );
        $stmt->execute([$completerId, max(0, $pointsAwarded), $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @param array{status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateForUser(int $userId, array $filters, int $page = 1, int $perPage = 10): array
    {
        return self::paginateInternal(['user_id' => $userId], $filters, $page, $perPage);
    }

    /**
     * @param array{q?: string, status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateForReceiver(int $receiverId, array $filters, int $page = 1, int $perPage = 15): array
    {
        return self::paginateInternal(['receiver_id' => $receiverId], $filters, $page, $perPage);
    }

    public static function pendingCountForReceiver(int $receiverId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM waste_submissions WHERE receiver_id = ? AND status = 'pending'"
        );
        $stmt->execute([$receiverId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ringkasan pengajuan untuk satu penerima.
     *
     * @return array{pending: int, approved: int, completed: int, rejected: int, total: int, points_earned: int}
     */
    public static function summaryForReceiver(int $receiverId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) AS approved,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed,
                COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected,
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN points_awarded ELSE 0 END), 0) AS points_earned
             FROM waste_submissions
             WHERE receiver_id = ?"
        );
        $stmt->execute([$receiverId]);
        $row = $stmt->fetch() ?: [];

        return [
            'pending' => (int) ($row['pending'] ?? 0),
            'approved' => (int) ($row['approved'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
            'total' => (int) ($row['total'] ?? 0),
            'points_earned' => (int) ($row['points_earned'] ?? 0),
        ];
    }

    /**
     * @param array{q?: string, status?: string, bank_id?: int|string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateAdmin(array $filters, int $page = 1, int $perPage = 15): array
    {
        return self::paginateInternal([], $filters, $page, $perPage);
    }

    /**
     * Daftar pengajuan milik siswa di satu sekolah (Guru, baca saja).
     *
     * @param array{q?: string, status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateBySchool(int $schoolId, array $filters, int $page = 1, int $perPage = 15): array
    {
        return self::paginateInternal(['school_id' => $schoolId], $filters, $page, $perPage);
    }

    public static function pendingCountBySchool(int $schoolId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*)
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND r.name = 'siswa' AND s.status = 'pending'"
        );
        $stmt->execute([$schoolId]);
        return (int) $stmt->fetchColumn();
    }

    public static function totalBalanceBySchool(int $schoolId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(u.eco_points_balance), 0)
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND r.name = 'siswa' AND u.is_active = 1"
        );
        $stmt->execute([$schoolId]);
        return (int) $stmt->fetchColumn();
    }

    public static function pendingCount(bool $includeDemo = false): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM waste_submissions WHERE status = 'pending' AND (is_demo = 0 OR ? = 1)"
        );
        $stmt->execute([$includeDemo ? 1 : 0]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ringkasan pengajuan satu pengguna.
     *
     * @return array{pending: int, approved: int, completed: int, rejected: int, total: int, points_earned: int}
     */
    public static function summaryForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) AS approved,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed,
                COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected,
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN points_awarded ELSE 0 END), 0) AS points_earned
             FROM waste_submissions
             WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: [];

        return [
            'pending' => (int) ($row['pending'] ?? 0),
            'approved' => (int) ($row['approved'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
            'total' => (int) ($row['total'] ?? 0),
            'points_earned' => (int) ($row['points_earned'] ?? 0),
        ];
    }

    /**
     * Pengajuan terbaru milik satu pengguna (dashboard & detail siswa guru).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentByUser(int $userId, int $limit = 5): array
    {
        $stmt = Database::connection()->prepare(
            self::SELECT_WITH_RELATIONS . ' WHERE s.user_id = ? ORDER BY s.created_at DESC, s.id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param array{user_id?: int, receiver_id?: int, school_id?: int} $scope
     * @param array{q?: string, status?: string, bank_id?: int|string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    private static function paginateInternal(array $scope, array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $where = [];
        $params = [];

        if (isset($scope['user_id'])) {
            $where[] = 's.user_id = ?';
            $params[] = (int) $scope['user_id'];
        }

        if (isset($scope['receiver_id'])) {
            $where[] = 's.receiver_id = ?';
            $params[] = (int) $scope['receiver_id'];
        }

        if (isset($scope['school_id'])) {
            $where[] = "u.school_id = ? AND u.role_id = (SELECT id FROM roles WHERE name = 'siswa' LIMIT 1)";
            $params[] = (int) $scope['school_id'];
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }

        $bankId = (int) ($filters['bank_id'] ?? 0);
        if ($bankId > 0) {
            $where[] = 's.bank_id = ?';
            $params[] = $bankId;
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR b.name LIKE ? OR s.note LIKE ?
                         OR EXISTS (SELECT 1 FROM waste_submission_items i2
                                    JOIN waste_categories c2 ON c2.id = i2.category_id
                                    WHERE i2.submission_id = s.id AND c2.name LIKE ?))';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN waste_banks b ON b.id = s.bank_id' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            self::SELECT_WITH_RELATIONS . $whereSql . ' ORDER BY s.created_at DESC, s.id DESC LIMIT ? OFFSET ?'
        );
        $idx = 1;
        foreach ($params as $value) {
            $stmt->bindValue($idx++, $value);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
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
