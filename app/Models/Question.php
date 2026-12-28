<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Question
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM quiz_questions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function byQuiz(int $quizId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY order_position ASC, id ASC'
        );
        $stmt->execute([$quizId]);
        return $stmt->fetchAll();
    }

    /**
     * Ambil soal TANPA kolom explanation untuk halaman pengerjaan kuis (anti-bocor jawaban).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forAttempt(int $quizId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, quiz_id, question_text, image_path, order_position
             FROM quiz_questions
             WHERE quiz_id = ?
             ORDER BY order_position ASC, id ASC'
        );
        $stmt->execute([$quizId]);
        $questions = $stmt->fetchAll();

        foreach ($questions as &$q) {
            $q['options'] = Option::forAttempt((int) $q['id']);
        }
        unset($q);

        return $questions;
    }

    /**
     * Ambil soal beserta semua opsi (termasuk is_correct & explanation) untuk Admin atau halaman hasil.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function byQuizWithOptions(int $quizId): array
    {
        $questions = self::byQuiz($quizId);
        foreach ($questions as &$q) {
            $q['options'] = Option::byQuestion((int) $q['id']);
            $q['usage_count'] = self::usageCount((int) $q['id']);
        }
        unset($q);

        return $questions;
    }

    public static function create(int $quizId, string $questionText, ?string $explanation, int $orderPosition, ?string $imagePath = null): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO quiz_questions (quiz_id, question_text, explanation, image_path, order_position) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$quizId, $questionText, $explanation, $imagePath, $orderPosition]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $questionText, ?string $explanation, int $orderPosition, ?string $imagePath = null): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE quiz_questions SET question_text = ?, explanation = ?, image_path = ?, order_position = ? WHERE id = ?'
        );
        $stmt->execute([$questionText, $explanation, $imagePath, $orderPosition, $id]);
    }

    public static function usageCount(int $questionId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM quiz_attempt_answers WHERE question_id = ?'
        );
        $stmt->execute([$questionId]);
        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM quiz_questions WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function nextOrderPosition(int $quizId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(MAX(order_position), 0) + 1 FROM quiz_questions WHERE quiz_id = ?'
        );
        $stmt->execute([$quizId]);
        return (int) $stmt->fetchColumn();
    }
}
