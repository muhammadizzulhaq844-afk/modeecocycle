<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Withdrawal;

/**
 * Data seluruh pengajuan penarikan koin untuk Penerbit (hanya baca).
 */
final class WithdrawalController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        if ($filters['status'] !== '' && !in_array($filters['status'], Withdrawal::STATUSES, true)) {
            $filters['status'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        return view('admin/withdrawals/index', [
            'title' => 'Data Penarikan Koin',
            'withdrawals' => Withdrawal::paginateAdmin($filters, $page, self::PER_PAGE),
            'filters' => $filters,
            'pendingCount' => Withdrawal::pendingCount(),
        ]);
    }
}
