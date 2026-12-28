<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\PenerimaProfile;
use App\Models\WasteBankCategory;
use App\Models\WasteSubmission;

/**
 * Data seluruh penerima setoran untuk Penerbit (hanya baca, tidak memberi koin).
 */
final class PenerimaController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = ['q' => trim((string) ($request->query['q'] ?? ''))];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        return view('admin/penerima/index', [
            'title' => 'Data Penanggulangan (Penerima)',
            'penerima' => PenerimaProfile::paginateAll($filters, $page, self::PER_PAGE),
            'filters' => $filters,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $penerimaId = (int) ($params['id'] ?? 0);
        $profile = PenerimaProfile::find($penerimaId);
        if ($profile === null) {
            abort(404, 'Data penerima tidak ditemukan.');
        }

        $bankId = (int) ($profile['waste_bank_id'] ?? 0);
        return view('admin/penerima/show', [
            'title' => 'Detail Penerima: ' . (string) $profile['name'],
            'profile' => $profile,
            'summary' => WasteSubmission::summaryForReceiver($penerimaId),
            'categories' => $bankId > 0 ? WasteBankCategory::acceptedByBank($bankId) : [],
            'recent' => WasteSubmission::paginateForReceiver($penerimaId, [], 1, 10)['items'],
        ]);
    }
}
