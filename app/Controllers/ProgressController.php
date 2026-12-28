<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\LearningModule;
use App\Models\LearningProgress;
use App\Models\QuizAttempt;
use App\Services\ProgressService;

final class ProgressController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);

        $summary = LearningProgress::summaryByUser($userId);
        $categories = LearningProgress::breakdownByCategory($userId);
        $modules = LearningProgress::modulesByUser($userId);
        $quizSummary = QuizAttempt::summaryByUser($userId);
        $history = QuizAttempt::historyByUser($userId, 20);
        $scoreTrend = QuizAttempt::scoreTrendByUser($userId, 10);

        return view('learner/progress/index', [
            'title' => 'Progres Pembelajaran',
            'summary' => $summary,
            'categories' => $categories,
            'modules' => $modules,
            'quizSummary' => $quizSummary,
            'history' => $history,
            'scoreTrend' => $scoreTrend,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function complete(Request $request, array $params): Response
    {
        $moduleId = (int) ($params['id'] ?? 0);
        $module = LearningModule::find($moduleId);
        if ($module === null || (int) $module['is_published'] !== 1) {
            abort(404, 'Materi tidak ditemukan.');
        }

        $user = Auth::user();
        $result = (new ProgressService())->markModuleComplete(
            (int) ($user['id'] ?? 0),
            (string) ($user['role_name'] ?? ''),
            $moduleId
        );

        if (!($result['ok'] ?? false)) {
            Session::flash('error', (string) ($result['error'] ?? 'Tidak dapat menandai materi selesai.'));
        } else {
            Session::flash('success', 'Materi "' . $module['title'] . '" ditandai selesai.');
        }

        return redirect('/materials/' . $module['slug']);
    }
}
