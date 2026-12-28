<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Option
{
    /**
     * Ambil opsi lengkap (hanya untuk server-side grading, Admin, dan halaman hasil).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function byQuestion(int $questionId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, question_id, option_text, is_correct, order_position
             FROM quiz_options
             WHERE question_id = ?
             ORDER BY order_position ASC, id ASC'
        );
        $stmt->execute([$questionId]);
        return $stmt->fetchAll();
    }

    /**
     * Ambil opsi TANPA kolom is_correct untuk ditampilkan saat pengguna mengerjakan kuis.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forAttempt(int $questionId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, question_id, option_text, order_position
             FROM quiz_options
             WHERE question_id = ?
             ORDER BY order_position ASC, id ASC'
        );
        $stmt->execute([$questionId]);
        return $stmt->fetchAll();
    }

    public static function create(int $questionId, string $optionText, int $isCorrect, int $orderPosition): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO quiz_options (question_id, option_text, is_correct, order_position) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$questionId, $optionText, $isCorrect, $orderPosition]);
        return (int) $pdo->lastInsertId();
    }

    public static function replaceForQuestion(int $questionId, array $options): void
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM quiz_options WHERE question_id = ?')->execute([$questionId]);

        $stmt = $pdo->prepare(
            'INSERT INTO quiz_options (question_id, option_text, is_correct, order_position) VALUES (?, ?, ?, ?)'
        );
        foreach ($options as $idx => $opt) {
            $stmt->execute([$questionId, $opt['text'], $opt['is_correct'] ? 1 : 0, $idx + 1]);
        }
    }

    public static function isUsedInAttempts(int $questionId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM quiz_attempt_answers WHERE question_id = ?'
        );
        $stmt->execute([$questionId]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
