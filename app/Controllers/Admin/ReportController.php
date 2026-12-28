<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Services\AnalyticsService;
use App\Services\ReportService;

/**
 * Laporan CSV admin (data nyata, filter periode, anti formula injection).
 */
final class ReportController
{
    public function index(Request $request): Response
    {
        $range = AnalyticsService::resolveDateRange($request->query['from'] ?? null, $request->query['to'] ?? null);
        $includeDemo = (string) ($request->query['include_demo'] ?? '') === '1';

        return view('admin/reports/index', [
            'title' => 'Laporan CSV',
            'from' => $range['from'],
            'to' => $range['to'],
            'includeDemo' => $includeDemo,
            'types' => ReportService::TYPES,
        ]);
    }

    public function export(Request $request): Response
    {
        $type = (string) ($request->query['type'] ?? '');
        if (!array_key_exists($type, ReportService::TYPES)) {
            return Response::redirect(url('/admin/reports'));
        }

        $range = AnalyticsService::resolveDateRange($request->query['from'] ?? null, $request->query['to'] ?? null);
        $includeDemo = (string) ($request->query['include_demo'] ?? '') === '1';

        $report = (new ReportService())->build($type, $range['from'], $range['to'], $includeDemo);
        $csv = ReportService::toCsv($report['columns'], $report['rows']);
        $filename = ReportService::filename($type, $range['from'], $range['to']);

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

}
