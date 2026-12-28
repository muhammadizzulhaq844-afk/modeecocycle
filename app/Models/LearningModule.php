<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOException;

final class LearningModule
{
    public const DEFAULT_CATEGORIES = [
        'Organik',
        'Plastik',
        'Kertas',
        'Logam',
        'Kaca',
        'B3',
        '3R',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT m.*, u.name AS author_name
             FROM learning_modules m
             JOIN users u ON u.id = m.created_by
             WHERE m.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug, bool $publishedOnly = false): ?array
    {
        $sql = 'SELECT m.*, u.name AS author_name
                FROM learning_modules m
                JOIN users u ON u.id = m.created_by
                WHERE m.slug = ?';
        $params = [$slug];
        if ($publishedOnly) {
            $sql .= ' AND m.is_published = 1';
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Daftar materi terbit untuk halaman Edukasi beserta status progres pengguna (jika pembelajar)
     * dan jumlah kuis terbit.
     *
     * @param array{q?: string, category?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function publishedList(array $filters = [], ?int $learnerUserId = null): array
    {
        $where = ['m.is_published = 1'];
        $params = [];

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '') {
            $where[] = 'm.category = ?';
            $params[] = $category;
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(m.title LIKE ? OR m.summary LIKE ? OR m.category LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $progressSelect = "NULL AS progress_status, NULL AS completed_at";
        $progressJoin = '';
        $execParams = [];
        if ($learnerUserId !== null) {
            $progressSelect = 'lp.status AS progress_status, lp.completed_at AS completed_at';
            $progressJoin = 'LEFT JOIN learning_progress lp ON lp.module_id = m.id AND lp.user_id = ?';
            $execParams[] = $learnerUserId;
        }

        foreach ($params as $p) {
            $execParams[] = $p;
        }

        $sql = "SELECT m.id, m.title, m.slug, m.category, m.summary, m.estimated_minutes,
                       m.cover_image, m.order_position, m.is_demo, m.published_at,
                       (SELECT COUNT(*) FROM quizzes q WHERE q.module_id = m.id AND q.is_published = 1) AS quiz_count,
                       (SELECT q2.id FROM quizzes q2 WHERE q2.module_id = m.id AND q2.is_published = 1 ORDER BY q2.id ASC LIMIT 1) AS primary_quiz_id,
                       {$progressSelect}
                FROM learning_modules m
                {$progressJoin}
                WHERE " . implode(' AND ', $where) . '
                ORDER BY m.order_position ASC, m.id ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($execParams);
        return $stmt->fetchAll();
    }

    /**
     * Daftar kategori beserta jumlah materi terbit.
     *
     * @return array<int, array{category: string, total: int}>
     */
    public static function publishedCategories(): array
    {
        return Database::connection()->query(
            'SELECT category, COUNT(*) AS total
             FROM learning_modules
             WHERE is_published = 1
             GROUP BY category
             ORDER BY category ASC'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allForDropdown(): array
    {
        return Database::connection()->query(
            'SELECT id, title, category, is_published FROM learning_modules ORDER BY order_position ASC, title ASC'
        )->fetchAll();
    }

    /**
     * Daftar materi berhalaman untuk dashboard Admin.
     *
     * @param array{q?: string, category?: string, status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateAdmin(array $filters, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $where = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(m.title LIKE ? OR m.summary LIKE ? OR m.slug LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '') {
            $where[] = 'm.category = ?';
            $params[] = $category;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'published') {
            $where[] = 'm.is_published = 1';
        } elseif ($status === 'draft') {
            $where[] = 'm.is_published = 0';
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM learning_modules m' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT m.*, u.name AS author_name,
                       (SELECT COUNT(*) FROM quizzes q WHERE q.module_id = m.id) AS quiz_count,
                       (SELECT COUNT(*) FROM quiz_questions qq JOIN quizzes q2 ON q2.id = qq.quiz_id WHERE q2.module_id = m.id) AS question_count,
                       (SELECT COUNT(*) FROM learning_progress lp WHERE lp.module_id = m.id) AS learner_count
                FROM learning_modules m
                JOIN users u ON u.id = m.created_by'
                . $whereSql
                . ' ORDER BY m.order_position ASC, m.id DESC LIMIT ? OFFSET ?';

        $stmt = $pdo->prepare($sql);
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

    /**
     * Ringkasan KPI untuk halaman pengelolaan materi Admin.
     *
     * @return array{total: int, published: int, draft: int, quizzes: int, questions: int}
     */
    public static function adminSummary(): array
    {
        $pdo = Database::connection();
        $row = $pdo->query(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) AS published,
                    SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) AS draft
             FROM learning_modules'
        )->fetch() ?: [];

        $quizzes = (int) $pdo->query('SELECT COUNT(*) FROM quizzes')->fetchColumn();
        $questions = (int) $pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'published' => (int) ($row['published'] ?? 0),
            'draft' => (int) ($row['draft'] ?? 0),
            'quizzes' => $quizzes,
            'questions' => $questions,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO learning_modules
             (created_by, title, slug, category, summary, content, estimated_minutes, cover_image, order_position, is_published, is_demo, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $isPublished = (int) $data['is_published'];
        $stmt->execute([
            (int) $data['created_by'],
            $data['title'],
            $data['slug'],
            $data['category'],
            $data['summary'],
            $data['content'],
            $data['estimated_minutes'],
            $data['cover_image'],
            (int) $data['order_position'],
            $isPublished,
            (int) ($data['is_demo'] ?? 0),
            $isPublished === 1 ? date('Y-m-d H:i:s') : null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $isPublished = (int) $data['is_published'];
        $stmt = Database::connection()->prepare(
            'UPDATE learning_modules
             SET title = ?, slug = ?, category = ?, summary = ?, content = ?,
                 estimated_minutes = ?, cover_image = ?, order_position = ?,
                 is_published = ?,
                 published_at = CASE WHEN ? = 1 AND published_at IS NULL THEN NOW() WHEN ? = 0 THEN published_at ELSE published_at END
             WHERE id = ?'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['category'],
            $data['summary'],
            $data['content'],
            $data['estimated_minutes'],
            $data['cover_image'],
            (int) $data['order_position'],
            $isPublished,
            $isPublished,
            $isPublished,
            $id,
        ]);
    }

    public static function setPublished(int $id, int $isPublished): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE learning_modules
             SET is_published = ?,
                 published_at = CASE WHEN ? = 1 AND published_at IS NULL THEN NOW() ELSE published_at END
             WHERE id = ?'
        );
        $stmt->execute([$isPublished, $isPublished, $id]);
    }

    /**
     * Jumlah relasi kuis pada modul.
     */
    public static function quizCount(int $id): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM quizzes WHERE module_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    public static function progressCount(int $id): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM learning_progress WHERE module_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    public static function deleteIfUnused(int $id): bool
    {
        try {
            return Database::transaction(static function (PDO $pdo) use ($id): bool {
                $lock = $pdo->prepare('SELECT id FROM learning_modules WHERE id = ? LIMIT 1 FOR UPDATE');
                $lock->execute([$id]);
                if ($lock->fetch() === false) {
                    return false;
                }
                if (self::quizCount($id) > 0 || self::progressCount($id) > 0) {
                    return false;
                }
                $del = $pdo->prepare('DELETE FROM learning_modules WHERE id = ?');
                $del->execute([$id]);
                return $del->rowCount() > 0;
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return false;
            }
            throw $e;
        }
    }

    public static function countPublished(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM learning_modules WHERE is_published = 1')->fetchColumn();
    }

    public static function slugify(string $value): string
    {
        $slug = mb_strtolower(trim($value), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9]+/u', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug === '' ? 'materi' : mb_substr($slug, 0, 180);
    }
}
