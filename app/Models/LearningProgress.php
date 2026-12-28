<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LearningProgress
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $userId, int $moduleId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM learning_progress WHERE user_id = ? AND module_id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $moduleId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function markViewed(int $userId, int $moduleId): void
    {
        $pdo = Database::connection();
        if (Database::isPostgres()) {
            $stmt = $pdo->prepare(
                'INSERT INTO learning_progress (user_id, module_id, status, last_viewed_at)
                 VALUES (?, ?, ?, NOW())
                 ON CONFLICT (user_id, module_id) DO UPDATE SET last_viewed_at = NOW()'
            );
            $stmt->execute([$userId, $moduleId, 'in_progress']);
            return;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO learning_progress (user_id, module_id, status, last_viewed_at)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE last_viewed_at = NOW()'
        );
        $stmt->execute([$userId, $moduleId, 'in_progress']);
    }

    public static function markCompleted(int $userId, int $moduleId): void
    {
        $pdo = Database::connection();
        if (Database::isPostgres()) {
            $stmt = $pdo->prepare(
                'INSERT INTO learning_progress (user_id, module_id, status, last_viewed_at, completed_at)
                 VALUES (?, ?, ?, NOW(), NOW())
                 ON CONFLICT (user_id, module_id) DO UPDATE SET status = EXCLUDED.status, last_viewed_at = NOW(),
                                     completed_at = COALESCE(learning_progress.completed_at, NOW())'
            );
            $stmt->execute([$userId, $moduleId, 'completed']);
            return;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO learning_progress (user_id, module_id, status, last_viewed_at, completed_at)
             VALUES (?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE status = ?, last_viewed_at = NOW(),
                                     completed_at = COALESCE(completed_at, NOW())'
        );
        $stmt->execute([$userId, $moduleId, 'completed', 'completed']);
    }

    /**
     * Ringkasan progres keseluruhan pengguna (modul terbit).
     *
     * @return array{completed: int, in_progress: int, total_modules: int, percentage: float}
     */
    public static function summaryByUser(int $userId): array
    {
        $pdo = Database::connection();
        $totalModules = (int) $pdo->query(
            'SELECT COUNT(*) FROM learning_modules WHERE is_published = 1'
        )->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN lp.status = \'completed\' THEN 1 ELSE 0 END), 0) AS completed,
                COALESCE(SUM(CASE WHEN lp.status = \'in_progress\' THEN 1 ELSE 0 END), 0) AS in_progress
             FROM learning_progress lp
             JOIN learning_modules m ON m.id = lp.module_id
             WHERE lp.user_id = ? AND m.is_published = 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: [];

        $completed = (int) ($row['completed'] ?? 0);
        $inProgress = (int) ($row['in_progress'] ?? 0);
        $percentage = $totalModules > 0 ? round(($completed / $totalModules) * 100, 1) : 0.0;

        return [
            'completed' => $completed,
            'in_progress' => $inProgress,
            'total_modules' => $totalModules,
            'percentage' => $percentage,
        ];
    }

    /**
     * Progres per kategori edukasi (untuk grafik bar di halaman Progres).
     *
     * @return array<int, array{category: string, total: int, completed: int, percentage: float}>
     */
    public static function breakdownByCategory(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT m.category,
                    COUNT(m.id) AS total,
                    COALESCE(SUM(CASE WHEN lp.status = \'completed\' THEN 1 ELSE 0 END), 0) AS completed
             FROM learning_modules m
             LEFT JOIN learning_progress lp ON lp.module_id = m.id AND lp.user_id = ?
             WHERE m.is_published = 1
             GROUP BY m.category
             ORDER BY m.category ASC'
        );
        $stmt->execute([$userId]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $total = (int) $row['total'];
            $completed = (int) $row['completed'];
            $rows[] = [
                'category' => (string) $row['category'],
                'total' => $total,
                'completed' => $completed,
                'percentage' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
            ];
        }
        return $rows;
    }

    /**
     * Daftar modul terbit beserta status belajar satu pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function modulesByUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT m.id, m.title, m.slug, m.category, m.estimated_minutes,
                    lp.status, lp.last_viewed_at, lp.completed_at
             FROM learning_modules m
             LEFT JOIN learning_progress lp ON lp.module_id = m.id AND lp.user_id = ?
             WHERE m.is_published = 1
             ORDER BY m.order_position ASC, m.id ASC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Daftar siswa di satu sekolah beserta progres belajar dan rata-rata skor kuis (khusus Guru).
     *
     * @param array{q?: string, class_id?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function studentsProgressBySchool(int $schoolId, array $filters = []): array
    {
        $pdo = Database::connection();
        $totalModules = (int) $pdo->query(
            'SELECT COUNT(*) FROM learning_modules WHERE is_published = 1'
        )->fetchColumn();

        $where = ['u.school_id = ?', 'r.name = ?'];
        $params = [$schoolId, 'siswa'];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $classId = trim((string) ($filters['class_id'] ?? ''));
        if ($classId !== '' && ctype_digit($classId)) {
            $where[] = 'u.class_id = ?';
            $params[] = (int) $classId;
        }

        $sql = 'SELECT u.id, u.name, u.email, u.is_active, u.is_demo, u.eco_points_balance,
                       c.name AS class_name,
                       (SELECT COUNT(*) FROM learning_progress lp
                        JOIN learning_modules m ON m.id = lp.module_id AND m.is_published = 1
                        WHERE lp.user_id = u.id AND lp.status = \'completed\') AS completed_modules,
                       (SELECT COUNT(*) FROM quiz_attempts qa
                        WHERE qa.user_id = u.id AND qa.status = \'submitted\') AS quiz_attempts,
                       (SELECT ROUND(COALESCE(AVG(qa2.score), 0), 2) FROM quiz_attempts qa2
                        WHERE qa2.user_id = u.id AND qa2.status = \'submitted\') AS avg_score
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN classes c ON c.id = u.class_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY u.name ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['total_modules'] = $totalModules;
            $row['progress_pct'] = $totalModules > 0
                ? round(((int) $row['completed_modules'] / $totalModules) * 100, 1)
                : 0.0;
        }
        unset($row);

        return $rows;
    }
}
