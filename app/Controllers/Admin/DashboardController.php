<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\WasteCategory;
use App\Services\AnalyticsService;

final class DashboardController
{
    public function index(Request $request): Response
    {
        $analytics = (new AnalyticsService())->dashboard();

        return view('admin/dashboard', [
            'title' => 'Dashboard Admin',
            'roleCounts' => $analytics['role_counts'],
            'totalActive' => $analytics['active_users'],
            'demoUsers' => User::countDemoUsers(),
            'schoolCount' => School::countReal(),
            'classCount' => SchoolClass::countReal(),
            'categoryCount' => WasteCategory::countAll(),
            'activeCategoryCount' => WasteCategory::countActive(),
            'pendingDeposits' => $analytics['pending_deposits'],
            'approvedDeposits' => $analytics['approved_deposits'],
            'totalPoints' => $analytics['total_points_awarded'],
            'totalWeightKg' => $analytics['total_weight_kg'],
            'activeDepositors' => $analytics['active_depositors'],
            'publishedModules' => $analytics['published_modules'],
            'publishedQuizzes' => $analytics['published_quizzes'],
            'recentPending' => $analytics['recent_pending'],
        ]);
    }
}
