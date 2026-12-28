<?php

declare(strict_types=1);

namespace App\Controllers\Penerima;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use App\Services\PointService;
use App\Services\SubmissionService;

/**
 * Penerima memverifikasi pengajuan setoran yang ditujukan kepadanya:
 * setujui dengan berat aktual, tolak dengan alasan, selesaikan & beri koin.
 */
final class DepositController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $penerimaId = (int) Auth::id();
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        if ($filters['status'] !== '' && !in_array($filters['status'], WasteSubmission::STATUSES, true)) {
            $filters['status'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = WasteSubmission::paginateForReceiver($penerimaId, $filters, $page, self::PER_PAGE);

        return view('penerima/deposits/index', [
            'title' => 'Setoran Masuk',
            'deposits' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'summary' => WasteSubmission::summaryForReceiver($penerimaId),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $penerimaId = (int) Auth::id();
        $submissionId = (int) ($params['id'] ?? 0);
        $submission = WasteSubmission::find($submissionId);
        if ($submission === null) {
            abort(404, 'Pengajuan setoran tidak ditemukan.');
        }
        if ((int) ($submission['receiver_id'] ?? 0) !== $penerimaId) {
            abort(403, 'Pengajuan ini ditujukan ke penerima lain.');
        }

        $items = [];
        $estimateTotal = 0;
        $actualTotal = 0;
        foreach (WasteSubmissionItem::bySubmission($submissionId) as $item) {
            $item['estimate_points'] = PointService::calculatePoints(
                (string) $item['estimated_weight'],
                (string) $item['points_per_unit']
            );
            $item['actual_points_preview'] = $item['actual_weight'] !== null
                ? PointService::calculatePoints((string) $item['actual_weight'], (string) $item['points_per_unit'])
                : 0;
            $estimateTotal += (int) $item['estimate_points'];
            $actualTotal += (int) $item['actual_points_preview'];
            $items[] = $item;
        }

        return view('penerima/deposits/show', [
            'title' => 'Verifikasi Pengajuan #' . $submissionId,
            'deposit' => $submission,
            'items' => $items,
            'estimateTotal' => $estimateTotal,
            'actualTotal' => $actualTotal,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function approve(Request $request, array $params): Response
    {
        $this->handleAction(
            (int) ($params['id'] ?? 0),
            fn (int $penerimaId, int $submissionId, string $ip): array => (new SubmissionService())->approve(
                $submissionId,
                $penerimaId,
                is_array($request->post('actual_weights', [])) ? $request->post('actual_weights', []) : [],
                $ip
            ),
            'Pengajuan disetujui dengan berat aktual. Tekan "Selesaikan & Beri Koin" untuk menambahkan koin ke saldo penyetor.',
            'Pengajuan gagal disetujui.',
            $request->ip()
        );
        return redirect('/penerima/deposits/' . (int) ($params['id'] ?? 0));
    }

    /**
     * @param array<string, string> $params
     */
    public function reject(Request $request, array $params): Response
    {
        $this->handleAction(
            (int) ($params['id'] ?? 0),
            fn (int $penerimaId, int $submissionId, string $ip): array => (new SubmissionService())->reject(
                $submissionId,
                $penerimaId,
                (string) $request->post('reason', ''),
                $ip
            ),
            'Pengajuan ditolak. Alasan penolakan dapat dilihat oleh penyetor.',
            'Pengajuan gagal ditolak.',
            $request->ip()
        );
        return redirect('/penerima/deposits/' . (int) ($params['id'] ?? 0));
    }

    /**
     * @param array<string, string> $params
     */
    public function complete(Request $request, array $params): Response
    {
        $submissionId = (int) ($params['id'] ?? 0);
        $result = (new SubmissionService())->complete($submissionId, (int) Auth::id(), $request->ip());
        if (!($result['ok'] ?? false)) {
            $this->flashFailure($result);
            return redirect('/penerima/deposits/' . $submissionId);
        }

        $points = (int) $result['points_awarded'];
        Session::flash('success', $points > 0
            ? 'Pengajuan #' . $submissionId . ' selesai. ' . $points . ' koin telah ditambahkan ke saldo penyetor pada penerima Anda.'
            : 'Pengajuan #' . $submissionId . ' selesai. Semua kategori bernilai 0 koin sehingga saldo tidak berubah.');
        return redirect('/penerima/deposits/' . $submissionId);
    }

    /**
     * @param callable(int, int, string): array<string, mixed> $action
     */
    private function handleAction(int $submissionId, callable $action, string $successMessage, string $fallbackError, string $ip): void
    {
        $result = $action((int) Auth::id(), $submissionId, $ip);
        if (!($result['ok'] ?? false)) {
            $this->flashFailure($result, $fallbackError);
            return;
        }
        Session::flash('success', $successMessage);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function flashFailure(array $result, string $fallback = 'Aksi gagal diproses.'): void
    {
        $status = (int) ($result['status'] ?? 0);
        if ($status === 404) {
            abort(404, (string) ($result['error'] ?? 'Pengajuan setoran tidak ditemukan.'));
        }
        if ($status === 403) {
            abort(403, (string) ($result['error'] ?? 'Anda tidak berhak memproses pengajuan ini.'));
        }
        Session::flash('error', (string) ($result['error'] ?? $fallback));
    }
}
