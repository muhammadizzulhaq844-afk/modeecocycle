<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Services\ProgressService;
use App\Services\QuizService;
use DomainException;

final class AttemptController
{
    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $attemptId = (int) ($params['id'] ?? 0);
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');

        $attempt = QuizAttempt::find($attemptId);
        if ($attempt === null) {
            abort(404, 'Percobaan kuis tidak ditemukan.');
        }
        if ((int) $attempt['user_id'] !== $userId) {
            abort(403, 'Anda tidak berhak membuka pengerjaan kuis milik pengguna lain.');
        }
        if ((string) $attempt['status'] !== 'in_progress') {
            return redirect('/attempts/' . $attemptId . '/result');
        }

        if (QuizService::isExpired($attempt)) {
            QuizAttempt::finalize($attemptId, 0.0, 0, 0);
            Session::flash('error', 'Waktu pengerjaan kuis telah habis. Percobaan ditutup dengan nilai 0.');
            return redirect('/attempts/' . $attemptId . '/result');
        }

        // Penting: forAttempt() TIDAK mengambil is_correct maupun explanation.
        $questions = Question::forAttempt((int) $attempt['quiz_id']);

        $remainingSeconds = null;
        if ($attempt['time_limit_minutes'] !== null && (int) $attempt['time_limit_minutes'] > 0) {
            $deadline = strtotime((string) $attempt['started_at']) + ((int) $attempt['time_limit_minutes'] * 60);
            $remainingSeconds = max(0, $deadline - time());
        }

        return view('learner/attempts/take', [
            'title' => 'Mengerjakan: ' . $attempt['quiz_title'],
            'attempt' => $attempt,
            'questions' => $questions,
            'remainingSeconds' => $remainingSeconds,
            'isLearner' => ProgressService::isLearner($roleName),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function submit(Request $request, array $params): Response
    {
        $attemptId = (int) ($params['id'] ?? 0);
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');

        $answers = $request->post('answers', []);
        if (!is_array($answers)) {
            $answers = [];
        }

        try {
            $result = (new QuizService())->submitAttempt($attemptId, $userId, $roleName, $answers);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            return redirect('/attempts/' . $attemptId);
        }

        if (!($result['ok'] ?? false)) {
            $status = (int) ($result['status'] ?? 0);
            if ($status === 403) {
                abort(403, (string) ($result['error'] ?? 'Akses ditolak.'));
            }
            if ($status === 404) {
                abort(404, (string) ($result['error'] ?? 'Data tidak ditemukan.'));
            }
            Session::flash('error', (string) ($result['error'] ?? 'Gagal mengirim jawaban kuis.'));
            return redirect('/attempts/' . $attemptId . '/result');
        }

        if ($result['expired'] ?? false) {
            Session::flash('error', 'Waktu pengerjaan telah habis saat mengirim jawaban. Nilai tercatat 0.');
        } elseif ($result['result']['passed'] ?? false) {
            Session::flash('success', 'Selamat! Anda lulus kuis dengan nilai ' . $result['result']['score'] . '.');
        } else {
            Session::flash('info', 'Kuis selesai dikirim. Nilai Anda ' . $result['result']['score'] . '. Pelajari pembahasannya dan coba lagi!');
        }

        return redirect('/attempts/' . $attemptId . '/result');
    }

    /**
     * @param array<string, string> $params
     */
    public function result(Request $request, array $params): Response
    {
        $attemptId = (int) ($params['id'] ?? 0);
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');

        $attempt = QuizAttempt::find($attemptId);
        if ($attempt === null) {
            abort(404, 'Hasil kuis tidak ditemukan.');
        }
        if ((int) $attempt['user_id'] !== $userId) {
            abort(403, 'Anda tidak berhak membuka hasil kuis milik pengguna lain.');
        }
        if ((string) $attempt['status'] === 'in_progress') {
            return redirect('/attempts/' . $attemptId);
        }

        $details = QuizAttemptAnswer::detailedByAttempt($attemptId);

        return view('learner/attempts/result', [
            'title' => 'Hasil Kuis: ' . $attempt['quiz_title'],
            'attempt' => $attempt,
            'details' => $details,
            'isLearner' => ProgressService::isLearner($roleName),
        ]);
    }
}
