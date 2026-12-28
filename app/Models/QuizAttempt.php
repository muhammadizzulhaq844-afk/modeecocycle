<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class QuizAttempt
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT a.*, q.title AS quiz_title, q.description AS quiz_description,
                    q.passing_score, q.time_limit_minutes, q.module_id,
                    m.title AS module_title, m.slug AS module_slug, m.category AS module_category
             FROM quiz_attempts a
             JOIN quizzes q ON q.id = a.quiz_id
             JOIN learning_modules m ON m.id = q.module_id
             WHERE a.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT a.*, q.passing_score, q.time_limit_minutes, q.module_id
             FROM quiz_attempts a
             JOIN quizzes q ON q.id = a.quiz_id
             WHERE a.id = ? LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findInProgress(int $userId, int $quizId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM quiz_attempts
             WHERE user_id = ? AND quiz_id = ? AND status = ?
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$userId, $quizId, 'in_progress']);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(int $quizId, int $userId, int $totalQuestions): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO quiz_attempts (quiz_id, user_id, score, correct_count, total_questions, passed, status, started_at)
             VALUES (?, ?, 0.00, 0, ?, 0, ?, NOW())'
        );
        $stmt->execute([$quizId, $userId, $totalQuestions, 'in_progress']);
        return (int) $pdo->lastInsertId();
    }

    public static function finalize(int $id, float $score, int $correctCount, int $passed): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE quiz_attempts
             SET score = ?, correct_count = ?, passed = ?, status = ?, submitted_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            number_format($score, 2, '.', ''),
            $correctCount,
            $passed,
            'submitted',
            $id,
        ]);
    }

    /**
     * Riwayat attempt milik pengguna (paling baru dulu).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function historyByUser(int $userId, int $limit = 30): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT a.*, q.title AS quiz_title, q.passing_score, m.title AS module_title, m.slug AS module_slug, m.category AS module_category
             FROM quiz_attempts a
             JOIN quizzes q ON q.id = a.quiz_id
             JOIN learning_modules m ON m.id = q.module_id
             WHERE a.user_id = ? AND a.status = ?
             ORDER BY a.submitted_at DESC, a.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, 'submitted');
        $stmt->bindValue(3, max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Riwayat attempt kronologis untuk grafik perkembangan nilai.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function scoreTrendByUser(int $userId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT a.id, a.score, a.passed, a.submitted_at, q.title AS quiz_title
             FROM quiz_attempts a
             JOIN quizzes q ON q.id = a.quiz_id
             WHERE a.user_id = ? AND a.status = ?
             ORDER BY a.submitted_at DESC, a.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, 'submitted');
        $stmt->bindValue(3, max(1, min(30, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return array_reverse($stmt->fetchAll());
    }

    /**
     * Ringkasan skor terbaik pengguna per kuis.
     *
     * @return array{total_attempts: int, passed_attempts: int, avg_score: float, best_score: float}
     */
    public static function summaryByUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) AS total_attempts,
                    COALESCE(SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END), 0) AS passed_attempts,
                    COALESCE(AVG(score), 0) AS avg_score,
                    COALESCE(MAX(score), 0) AS best_score
             FROM quiz_attempts
             WHERE user_id = ? AND status = ?'
        );
        $stmt->execute([$userId, 'submitted']);
        $row = $stmt->fetch() ?: [];

        return [
            'total_attempts' => (int) ($row['total_attempts'] ?? 0),
            'passed_attempts' => (int) ($row['passed_attempts'] ?? 0),
            'avg_score' => round((float) ($row['avg_score'] ?? 0), 2),
            'best_score' => round((float) ($row['best_score'] ?? 0), 2),
        ];
    }

    /**
     * Riwayat attempt milik pengguna untuk satu kuis spesifik.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function historyByUserAndQuiz(int $userId, int $quizId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM quiz_attempts
             WHERE user_id = ? AND quiz_id = ? AND status = ?
             ORDER BY submitted_at DESC, id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $quizId, PDO::PARAM_INT);
        $stmt->bindValue(3, 'submitted');
        $stmt->bindValue(4, max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
