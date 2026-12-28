<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\LearningProgress;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;

/**
 * Logika pengerjaan dan penilaian kuis di server.
 * Catatan kebijakan Tahap 3: kuis tidak memberikan poin Eco.
 * Poin Eco hanya berasal dari aktivitas setoran sampah terverifikasi.
 */
final class QuizService
{
    /**
     * Hitung skor persen dan status lulus secara deterministik (mudah diuji unit).
     *
     * @return array{correct: int, wrong: int, total: int, score: float, passed: bool}
     */
    public static function calculateScore(int $correctCount, int $totalQuestions, int $passingScore): array
    {
        $total = max(0, $totalQuestions);
        $correct = max(0, min($correctCount, $total));
        $score = $total > 0 ? round(($correct / $total) * 100, 2) : 0.0;
        $passed = $total > 0 && $score >= $passingScore;

        return [
            'correct' => $correct,
            'wrong' => $total - $correct,
            'total' => $total,
            'score' => $score,
            'passed' => $passed,
        ];
    }

    /**
     * Cek apakah attempt telah melewati batas waktu server.
     *
     * @param array<string, mixed> $attempt
     */
    public static function isExpired(array $attempt): bool
    {
        $limit = $attempt['time_limit_minutes'] ?? null;
        if ($limit === null || (int) $limit <= 0) {
            return false;
        }
        $startedAt = strtotime((string) ($attempt['started_at'] ?? ''));
        if ($startedAt === false) {
            return false;
        }
        // Toleransi kecil 5 detik untuk latensi submit.
        return time() > ($startedAt + ((int) $limit * 60) + 5);
    }

    /**
     * Mulai atau lanjutkan pengerjaan kuis.
     *
     * @return array{ok: true, attempt_id: int, resumed: bool}|array{ok: false, error: string}
     */
    public function startAttempt(int $quizId, int $userId, string $roleName): array
    {
        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            return ['ok' => false, 'error' => 'Kuis tidak ditemukan.'];
        }

        $isAdmin = $roleName === 'admin';
        if (!$isAdmin && ((int) $quiz['is_published'] !== 1 || (int) $quiz['module_published'] !== 1)) {
            return ['ok' => false, 'error' => 'Kuis belum dipublikasikan.'];
        }

        $questions = Question::byQuiz($quizId);
        if ($questions === [] || !Quiz::hasValidQuestions($quizId)) {
            return ['ok' => false, 'error' => 'Kuis belum memiliki soal yang valid.'];
        }

        $existing = QuizAttempt::findInProgress($userId, $quizId);
        if ($existing !== null) {
            $existing['time_limit_minutes'] = $quiz['time_limit_minutes'];
            if (!self::isExpired($existing)) {
                return ['ok' => true, 'attempt_id' => (int) $existing['id'], 'resumed' => true];
            }
            // Attempt lama lewat waktu: tutup dengan skor 0 agar pengguna bisa mencoba ulang.
            QuizAttempt::finalize((int) $existing['id'], 0.0, 0, 0);
        }

        $attemptId = QuizAttempt::create($quizId, $userId, count($questions));
        return ['ok' => true, 'attempt_id' => $attemptId, 'resumed' => false];
    }

    /**
     * Nilai jawaban di dalam transaksi database dengan row lock FOR UPDATE.
     *
     * @param array<int|string, mixed> $submittedAnswers [question_id => option_id]
     * @return array{ok: true, attempt_id: int, result: array<string, mixed>, expired: bool}|array{ok: false, error: string, status?: int}
     */
    public function submitAttempt(int $attemptId, int $userId, string $roleName, array $submittedAnswers): array
    {
        return Database::transaction(static function () use ($attemptId, $userId, $roleName, $submittedAnswers): array {
            $attempt = QuizAttempt::findForUpdate($attemptId);
            if ($attempt === null) {
                return ['ok' => false, 'error' => 'Percobaan kuis tidak ditemukan.', 'status' => 404];
            }
            if ((int) $attempt['user_id'] !== $userId) {
                return ['ok' => false, 'error' => 'Anda tidak berhak mengirim kuis milik pengguna lain.', 'status' => 403];
            }
            if ((string) $attempt['status'] !== 'in_progress') {
                return ['ok' => false, 'error' => 'Kuis ini sudah dikirim sebelumnya.'];
            }

            if (self::isExpired($attempt)) {
                QuizAttempt::finalize($attemptId, 0.0, 0, 0);
                return [
                    'ok' => true,
                    'attempt_id' => $attemptId,
                    'expired' => true,
                    'result' => self::calculateScore(0, (int) $attempt['total_questions'], (int) $attempt['passing_score']),
                ];
            }

            $questions = Question::byQuiz((int) $attempt['quiz_id']);
            if ($questions === []) {
                return ['ok' => false, 'error' => 'Soal kuis tidak ditemukan.'];
            }

            $correctCount = 0;
            $answeredCount = 0;

            foreach ($questions as $question) {
                $qId = (int) $question['id'];
                $rawOptId = $submittedAnswers[$qId] ?? $submittedAnswers[(string) $qId] ?? null;
                if ($rawOptId === null || !ctype_digit((string) $rawOptId)) {
                    continue;
                }

                $selectedOptId = (int) $rawOptId;
                $options = Option::byQuestion($qId);
                $matched = null;
                foreach ($options as $opt) {
                    if ((int) $opt['id'] === $selectedOptId) {
                        $matched = $opt;
                        break;
                    }
                }
                if ($matched === null) {
                    continue;
                }

                $isCorrect = (int) $matched['is_correct'] === 1 ? 1 : 0;
                QuizAttemptAnswer::record($attemptId, $qId, $selectedOptId, $isCorrect);
                $correctCount += $isCorrect;
                $answeredCount++;
            }

            if ($answeredCount === 0) {
                throw new \DomainException('Pilih minimal satu jawaban sebelum mengirim kuis.');
            }

            $totalQuestions = count($questions);
            $result = self::calculateScore($correctCount, $totalQuestions, (int) $attempt['passing_score']);

            QuizAttempt::finalize($attemptId, $result['score'], $result['correct'], $result['passed'] ? 1 : 0);

            // Progres hanya dicatat untuk pembelajar (siswa & masyarakat).
            // Admin & guru hanya pratinjau tanpa mencatat progres.
            // Sesuai keputusan Tahap 3, kuis tidak memberikan poin Eco.
            if ($result['passed'] && ProgressService::isLearner($roleName)) {
                LearningProgress::markCompleted($userId, (int) $attempt['module_id']);
            }

            return [
                'ok' => true,
                'attempt_id' => $attemptId,
                'expired' => false,
                'result' => $result,
            ];
        });
    }
}
