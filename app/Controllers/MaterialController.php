<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\LearningModule;
use App\Models\LearningProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\ProgressService;

final class MaterialController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');
        $isLearner = ProgressService::isLearner($roleName);

        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'category' => trim((string) ($request->query['category'] ?? '')),
        ];

        $modules = LearningModule::publishedList($filters, $isLearner ? $userId : null);
        $allModules = LearningModule::publishedList([], $isLearner ? $userId : null);
        $categories = LearningModule::publishedCategories();
        $progressSummary = $isLearner
            ? LearningProgress::summaryByUser($userId)
            : ['completed' => 0, 'in_progress' => 0, 'total_modules' => count($allModules), 'percentage' => 0.0];

        return view('learner/materials/index', [
            'title' => 'Edukasi Lingkungan',
            'modules' => $modules,
            'allModules' => $allModules,
            'categories' => $categories,
            'filters' => $filters,
            'isLearner' => $isLearner,
            'progressSummary' => $progressSummary,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');
        $isAdmin = $roleName === 'admin';
        $isLearner = ProgressService::isLearner($roleName);

        $module = LearningModule::findBySlug($slug, !$isAdmin);
        if ($module === null) {
            abort(404, 'Materi pembelajaran tidak ditemukan.');
        }

        if ($isLearner && (int) $module['is_published'] === 1) {
            (new ProgressService())->recordView($userId, $roleName, (int) $module['id']);
        }

        $progress = $isLearner ? LearningProgress::find($userId, (int) $module['id']) : null;
        $quizzes = Quiz::byModule((int) $module['id'], !$isAdmin);
        foreach ($quizzes as &$quiz) {
            $quiz['history'] = QuizAttempt::historyByUserAndQuiz($userId, (int) $quiz['id'], 3);
        }
        unset($quiz);

        $categories = LearningModule::publishedCategories();
        $relatedModules = array_filter(
            LearningModule::publishedList([], $isLearner ? $userId : null),
            static fn (array $m): bool => (int) $m['id'] !== (int) $module['id']
        );

        return view('learner/materials/show', [
            'title' => (string) $module['title'],
            'module' => $module,
            'progress' => $progress,
            'quizzes' => $quizzes,
            'categories' => $categories,
            'otherModules' => array_slice(array_values($relatedModules), 0, 5),
            'isLearner' => $isLearner,
            'isPreview' => !$isLearner,
        ]);
    }
}
