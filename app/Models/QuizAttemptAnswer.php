<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class QuizAttemptAnswer
{
    public static function record(int $attemptId, int $questionId, int $optionId, int $isCorrect): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO quiz_attempt_answers (attempt_id, question_id, option_id, is_correct)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$attemptId, $questionId, $optionId, $isCorrect]);
    }

    /**
     * Ambil rincian jawaban + kunci benar + pembahasan untuk halaman hasil.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function detailedByAttempt(int $attemptId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT q.id AS question_id, q.question_text, q.explanation, q.order_position,
                    a.option_id AS selected_option_id, a.is_correct,
                    selected_opt.option_text AS selected_option_text,
                    correct_opt.id AS correct_option_id,
                    correct_opt.option_text AS correct_option_text
             FROM quiz_questions q
             JOIN quiz_attempts qa ON qa.quiz_id = q.quiz_id AND qa.id = ?
             LEFT JOIN quiz_attempt_answers a ON a.attempt_id = qa.id AND a.question_id = q.id
             LEFT JOIN quiz_options selected_opt ON selected_opt.id = a.option_id
             LEFT JOIN quiz_options correct_opt ON correct_opt.question_id = q.id AND correct_opt.is_correct = 1
             ORDER BY q.order_position ASC, q.id ASC'
        );
        $stmt->execute([$attemptId]);
        return $stmt->fetchAll();
    }
}
