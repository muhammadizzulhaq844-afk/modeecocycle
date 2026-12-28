<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\PenerimaProfile;
use App\Models\WasteBankCategory;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use App\Services\PointService;
use App\Services\SubmissionService;

/**
 * Pengajuan setoran sampah untuk pengguna dan guru (hanya data milik sendiri).
 * Setiap pengajuan ditujukan ke satu akun penerima.
 */
final class SubmissionController
{
    private const PER_PAGE = 10;

    public function index(Request $request): Response
    {
        $userId = (int) Auth::id();
        $filters = ['status' => trim((string) ($request->query['status'] ?? ''))];
        if (!in_array($filters['status'], WasteSubmission::STATUSES, true)) {
            $filters['status'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = WasteSubmission::paginateForUser($userId, $filters, $page, self::PER_PAGE);

        return view('learner/deposits/index', [
            'title' => 'Pengajuan Setoran',
            'deposits' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'summary' => WasteSubmission::summaryForUser($userId),
        ]);
    }

    public function create(Request $request): Response
    {
        $receiverOptions = [];
        foreach (PenerimaProfile::activeReceivers() as $receiver) {
            $categories = [];
            foreach (WasteBankCategory::acceptedByBank((int) $receiver['waste_bank_id']) as $cat) {
                $categories[] = [
                    'id' => (int) $cat['category_id'],
                    'name' => (string) $cat['name'],
                    'unit' => (string) $cat['unit'],
                    'rate' => (float) $cat['eco_points_per_unit'],
                    'description' => (string) ($cat['description'] ?? ''),
                ];
            }
            $receiverOptions[] = [
                'id' => (int) $receiver['id'],
                'name' => (string) $receiver['name'],
                'city' => (string) ($receiver['city'] ?? ''),
                'address' => (string) $receiver['address'],
                'location_name' => (string) $receiver['location_name'],
                'categories' => $categories,
            ];
        }

        $old = $_SESSION['_old'] ?? [];
        $oldItems = is_array($old) && isset($old['items']) && is_array($old['items']) ? $old['items'] : [];
        if ($oldItems === []) {
            $oldItems = [['category_id' => '', 'estimated_weight' => '']];
        }

        $queryReceiverId = $request->query['receiver_id'] ?? '';
        $selectedReceiverId = is_scalar($queryReceiverId) && ctype_digit((string) $queryReceiverId) ? (int) $queryReceiverId : 0;

        return view('learner/deposits/create', [
            'title' => 'Ajukan Setoran',
            'receiverOptions' => $receiverOptions,
            'selectedReceiverId' => $selectedReceiverId,
            'oldItems' => array_values($oldItems),
            'extraScripts' => ['js/deposit-form.js'],
        ]);
    }

    public function store(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');

        $rawItems = $request->post('items', []);
        $items = [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $items[] = [
                    'category_id' => trim((string) ($row['category_id'] ?? '')),
                    'estimated_weight' => trim((string) ($row['estimated_weight'] ?? '')),
                ];
            }
        }

        $input = [
            'receiver_id' => trim((string) $request->post('receiver_id', '')),
            'note' => trim((string) $request->post('note', '')),
            'items' => $items,
        ];

        $photo = $request->files['photo'] ?? null;
        $result = (new SubmissionService())->create(
            $userId,
            $roleName,
            $input,
            is_array($photo) ? $photo : null,
            $request->ip()
        );

        if (!($result['ok'] ?? false)) {
            Session::flash('error', (string) ($result['error'] ?? 'Pengajuan setoran gagal dikirim.'));
            Session::put('_old', $input);
            return redirect('/deposits/create');
        }

        Session::flash('success', 'Pengajuan setoran berhasil dikirim dan menunggu verifikasi penerima.');
        return redirect('/deposits/' . (int) $result['submission_id']);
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
        if ((int) $submission['user_id'] !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak membuka pengajuan setoran milik pengguna lain.');
        }

        $items = WasteSubmissionItem::bySubmission($submissionId);
        $itemsForView = [];
        $actualTotal = 0;
        $estimateTotal = 0;
        foreach ($items as $item) {
            $item['estimate_points'] = PointService::calculatePoints(
                (string) $item['estimated_weight'],
                (string) $item['points_per_unit']
            );
            $item['actual_points_preview'] = $item['actual_weight'] !== null
                ? PointService::calculatePoints((string) $item['actual_weight'], (string) $item['points_per_unit'])
                : 0;
            $estimateTotal += (int) $item['estimate_points'];
            $actualTotal += (int) $item['actual_points_preview'];
            $itemsForView[] = $item;
        }

        return view('learner/deposits/show', [
            'title' => 'Detail Pengajuan #' . $submissionId,
            'deposit' => $submission,
            'items' => $itemsForView,
            'estimateTotal' => $estimateTotal,
            'actualTotal' => $actualTotal,
        ]);
    }
}
