<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\AuditLog;

/**
 * Halaman audit log admin: riwayat aksi penting (baca saja).
 */
final class AuditLogController
{
    private const PER_PAGE = 20;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'action' => trim((string) ($request->query['action'] ?? '')),
        ];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = AuditLog::paginate($filters, $page, self::PER_PAGE);

        return view('admin/audit/index', [
            'title' => 'Audit Log',
            'logs' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'actions' => AuditLog::distinctActions(),
        ]);
    }
}
