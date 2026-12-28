<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\ProgressService;
use App\Services\QuizService;

final class QuizController
{
    public function joinForm(Request $request): Response
    {
        return view('learner/quizzes/join', ['title' => 'Gabung Kuis dengan Kode']);
    }

    public function join(Request $request): Response
    {
        $code = strtoupper(trim((string) $request->post('code', '')));
        if (preg_match('/^[A-Z0-9]{4,12}$/', $code) !== 1) {
            Session::flash('error', 'Masukkan kode kuis yang valid (huruf/angka).');
            Session::put('_old', ['code' => $code]);
            return redirect('/quiz/join');
        }

        $quiz = Quiz::findByAccessCode($code);
        if ($quiz === null) {
            Session::flash('error', 'Kuis dengan kode tersebut tidak ditemukan atau belum diterbitkan.');
            Session::put('_old', ['code' => $code]);
            return redirect('/quiz/join');
        }

        return redirect('/quizzes/' . (int) $quiz['id']);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $quizId = (int) ($params['id'] ?? 0);
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');
        $isAdmin = $roleName === 'admin';

        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }
        if (!$isAdmin && ((int) $quiz['is_published'] !== 1 || (int) $quiz['module_published'] !== 1)) {
            abort(404, 'Kuis belum dipublikasikan.');
        }

        $history = QuizAttempt::historyByUserAndQuiz($userId, $quizId, 10);
        $inProgress = QuizAttempt::findInProgress($userId, $quizId);
        if ($inProgress !== null) {
            $inProgress['time_limit_minutes'] = $quiz['time_limit_minutes'];
            if (QuizService::isExpired($inProgress)) {
                $inProgress = null;
            }
        }

        return view('learner/quizzes/show', [
            'title' => (string) $quiz['title'],
            'quiz' => $quiz,
            'history' => $history,
            'inProgress' => $inProgress,
            'isLearner' => ProgressService::isLearner($roleName),
            'hasValidQuestions' => Quiz::hasValidQuestions($quizId),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function start(Request $request, array $params): Response
    {
        $quizId = (int) ($params['id'] ?? 0);
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');

        $result = (new QuizService())->startAttempt($quizId, $userId, $roleName);
        if (!($result['ok'] ?? false)) {
            Session::flash('error', (string) ($result['error'] ?? 'Tidak dapat memulai kuis.'));
            return redirect('/quizzes/' . $quizId);
        }

        if ($result['resumed'] ?? false) {
            Session::flash('info', 'Melanjutkan pengerjaan kuis sebelumnya yang masih berlangsung.');
        }

        return redirect('/attempts/' . (int) $result['attempt_id']);
    }
}
