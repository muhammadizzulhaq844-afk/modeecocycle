<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Quiz
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT q.*, m.title AS module_title, m.slug AS module_slug, m.category AS module_category,
                    m.cover_image AS module_cover_image, m.is_published AS module_published,
                    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count
             FROM quizzes q
             JOIN learning_modules m ON m.id = q.module_id
             WHERE q.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Ambil kuis terkait suatu modul.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function byModule(int $moduleId, bool $publishedOnly = false): array
    {
        $sql = 'SELECT q.*,
                       (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count
                FROM quizzes q
                WHERE q.module_id = ?';
        $params = [$moduleId];
        if ($publishedOnly) {
            $sql .= ' AND q.is_published = 1';
        }
        $sql .= ' ORDER BY q.id ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array{q?: string, status?: string, module_id?: string, created_by?: int} $filters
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
            $where[] = '(q.title LIKE ? OR m.title LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'published') {
            $where[] = 'q.is_published = 1';
        } elseif ($status === 'draft') {
            $where[] = 'q.is_published = 0';
        }

        $moduleId = trim((string) ($filters['module_id'] ?? ''));
        if ($moduleId !== '' && ctype_digit($moduleId)) {
            $where[] = 'q.module_id = ?';
            $params[] = (int) $moduleId;
        }

        if (isset($filters['created_by']) && (int) $filters['created_by'] > 0) {
            $where[] = 'q.created_by = ?';
            $params[] = (int) $filters['created_by'];
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM quizzes q JOIN learning_modules m ON m.id = q.module_id' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT q.*, m.title AS module_title, m.category AS module_category,
                       (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                       (SELECT COUNT(*) FROM quiz_attempts qa
                        JOIN users u ON u.id = qa.user_id
                        JOIN roles r ON r.id = u.role_id
                        WHERE qa.quiz_id = q.id AND qa.status = \'submitted\' AND r.name IN (\'siswa\', \'masyarakat\')) AS attempt_count
                FROM quizzes q
                JOIN learning_modules m ON m.id = q.module_id'
                . $whereSql
                . ' ORDER BY q.id DESC LIMIT ? OFFSET ?';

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
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $accessCode = isset($data['access_code']) && $data['access_code'] !== null && $data['access_code'] !== ''
            ? strtoupper((string) $data['access_code'])
            : self::generateAccessCode();
        $stmt = $pdo->prepare(
            'INSERT INTO quizzes
             (module_id, created_by, title, description, access_code, passing_score, time_limit_minutes, reward_points, is_published, is_demo)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
        );
        $stmt->execute([
            (int) $data['module_id'],
            (int) $data['created_by'],
            $data['title'],
            $data['description'],
            $accessCode,
            (int) $data['passing_score'],
            $data['time_limit_minutes'],
            (int) $data['is_published'],
            (int) ($data['is_demo'] ?? 0),
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Kode unik 6 karakter untuk bergabung ke kuis.
     */
    public static function generateAccessCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $pdo = Database::connection();
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM quizzes WHERE access_code = ?');
            $stmt->execute([$code]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $code;
            }
        }
        return strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByAccessCode(string $code): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT q.*, m.title AS module_title, m.slug AS module_slug, m.category AS module_category,
                    m.cover_image AS module_cover_image, m.is_published AS module_published,
                    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count
             FROM quizzes q
             JOIN learning_modules m ON m.id = q.module_id
             WHERE q.access_code = ? AND q.is_published = 1 LIMIT 1'
        );
        $stmt->execute([strtoupper(trim($code))]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function countByCreator(int $creatorId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM quizzes WHERE created_by = ?');
        $stmt->execute([$creatorId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE quizzes
             SET module_id = ?, title = ?, description = ?, passing_score = ?, time_limit_minutes = ?, reward_points = 0, is_published = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['module_id'],
            $data['title'],
            $data['description'],
            (int) $data['passing_score'],
            $data['time_limit_minutes'],
            (int) $data['is_published'],
            $id,
        ]);
    }

    public static function setPublished(int $id, int $isPublished): void
    {
        $stmt = Database::connection()->prepare('UPDATE quizzes SET is_published = ? WHERE id = ?');
        $stmt->execute([$isPublished, $id]);
    }

    /**
     * Periksa apakah kuis memiliki minimal 1 soal valid (2–4 opsi, tepat 1 benar).
     */
    public static function hasValidQuestions(int $quizId): bool
    {
        $questions = Question::byQuiz($quizId);
        if ($questions === []) {
            return false;
        }
        foreach ($questions as $q) {
            $opts = Option::byQuestion((int) $q['id']);
            if (count($opts) < 2 || count($opts) > 4) {
                return false;
            }
            $correctCount = 0;
            foreach ($opts as $opt) {
                if ((int) $opt['is_correct'] === 1) {
                    $correctCount++;
                }
            }
            if ($correctCount !== 1) {
                return false;
            }
        }
        return true;
    }

    public static function countPublished(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM quizzes WHERE is_published = 1')->fetchColumn();
    }
}
