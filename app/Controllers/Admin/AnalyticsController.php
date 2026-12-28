<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Services\AnalyticsService;

/**
 * Halaman analitik lingkungan admin (data nyata, filter rentang tanggal, opsi data demo).
 */
final class AnalyticsController
{
    public function index(Request $request): Response
    {
        $range = AnalyticsService::resolveDateRange($request->query['from'] ?? null, $request->query['to'] ?? null);
        $includeDemo = (string) ($request->query['include_demo'] ?? '') === '1';
        $service = new AnalyticsService();

        return view('admin/analytics/index', [
            'title' => 'Analitik Lingkungan',
            'from' => $range['from'],
            'to' => $range['to'],
            'includeDemo' => $includeDemo,
            'summary' => $service->summary($range['from'], $range['to'], $includeDemo),
            'wasteByCategory' => $service->wasteByCategory($range['from'], $range['to'], $includeDemo),
            'monthlyTrend' => $service->monthlyTrend($range['from'], $range['to'], $includeDemo),
            'topContributors' => $service->topContributors($range['from'], $range['to'], $includeDemo, 10),
            'bankPerformance' => $service->bankPerformance($range['from'], $range['to'], $includeDemo),
            'learningCompletion' => $service->learningCompletion($range['from'], $range['to'], $includeDemo),
            'quizStats' => $service->quizStats($range['from'], $range['to'], $includeDemo),
        ]);
    }
}
