<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\WasteBank;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use App\Services\PointService;

/**
 * Data pengajuan setoran untuk Penerbit (hanya baca).
 */
final class SubmissionController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
            'bank_id' => trim((string) ($request->query['bank_id'] ?? '')),
        ];
        if ($filters['status'] !== '' && !in_array($filters['status'], WasteSubmission::STATUSES, true)) {
            $filters['status'] = '';
        }
        if ($filters['bank_id'] !== '' && !ctype_digit($filters['bank_id'])) {
            $filters['bank_id'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = WasteSubmission::paginateAdmin($filters, $page, self::PER_PAGE);

        return view('admin/deposits/index', [
            'title' => 'Data Pengajuan Setoran',
            'deposits' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'banks' => WasteBank::allForFilter(),
            'pendingCount' => WasteSubmission::pendingCount(true),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $submissionId = (int) ($params['id'] ?? 0);
        $submission = WasteSubmission::find($submissionId);
        if ($submission === null) {
            abort(404, 'Pengajuan setoran tidak ditemukan.');
        }

        $items = [];
        foreach (WasteSubmissionItem::bySubmission($submissionId) as $item) {
            $item['estimate_points'] = PointService::calculatePoints(
                (string) $item['estimated_weight'],
                (string) $item['points_per_unit']
            );
            $item['actual_points_preview'] = $item['actual_weight'] !== null
                ? PointService::calculatePoints((string) $item['actual_weight'], (string) $item['points_per_unit'])
                : 0;
            $items[] = $item;
        }

        return view('admin/deposits/show', [
            'title' => 'Detail Pengajuan #' . $submissionId,
            'deposit' => $submission,
            'items' => $items,
        ]);
    }
}
