<?php

declare(strict_types=1);

namespace App\Controllers\Penerima;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Withdrawal;
use App\Services\MidtransService;
use App\Services\WithdrawalService;

/**
 * Penerima memproses penarikan koin pengguna: setujui & bayar via Midtrans Iris,
 * tandai transfer manual, atau tolak (koin dikembalikan).
 */
final class WithdrawalController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $penerimaId = (int) Auth::id();
        $filters = ['status' => trim((string) ($request->query['status'] ?? ''))];
        if ($filters['status'] !== '' && !in_array($filters['status'], Withdrawal::STATUSES, true)) {
            $filters['status'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        return view('penerima/withdrawals/index', [
            'title' => 'Penarikan Koin',
            'withdrawals' => Withdrawal::paginateForPenerima($penerimaId, $filters, $page, self::PER_PAGE),
            'filters' => $filters,
            'pendingCount' => Withdrawal::pendingCountForPenerima($penerimaId),
            'midtransReady' => (new MidtransService())->isConfigured(),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function approve(Request $request, array $params): Response
    {
        $withdrawalId = (int) ($params['id'] ?? 0);
        $result = (new WithdrawalService())->approve($withdrawalId, (int) Auth::id(), $request->ip());
        $this->flashResult($result, $withdrawalId);
        return redirect('/penerima/withdrawals');
    }

    /**
     * @param array<string, string> $params
     */
    public function manualPaid(Request $request, array $params): Response
    {
        $withdrawalId = (int) ($params['id'] ?? 0);
        $result = (new WithdrawalService())->markPaidManually($withdrawalId, (int) Auth::id(), $request->ip());
        if ($result['ok'] ?? false) {
            Session::flash('success', 'Penarikan #' . $withdrawalId . ' ditandai sudah ditransfer manual.');
        } else {
            $this->flashResult($result, $withdrawalId);
        }
        return redirect('/penerima/withdrawals');
    }

    /**
     * @param array<string, string> $params
     */
    public function reject(Request $request, array $params): Response
    {
        $withdrawalId = (int) ($params['id'] ?? 0);
        $result = (new WithdrawalService())->reject(
            $withdrawalId,
            (int) Auth::id(),
            (string) $request->post('reason', ''),
            $request->ip()
        );
        if ($result['ok'] ?? false) {
            Session::flash('success', 'Penarikan #' . $withdrawalId . ' ditolak. Koin dikembalikan ke saldo pengguna.');
        } else {
            $this->flashResult($result, $withdrawalId);
        }
        return redirect('/penerima/withdrawals');
    }

    /**
     * @param array<string, mixed> $result
     */
    private function flashResult(array $result, int $withdrawalId): void
    {
        if ($result['ok'] ?? false) {
            Session::flash('success', (string) ($result['message'] ?? 'Penarikan #' . $withdrawalId . ' berhasil diproses.'));
            return;
        }
        $status = (int) ($result['status'] ?? 0);
        if ($status === 404) {
            abort(404, (string) ($result['error'] ?? 'Pengajuan penarikan tidak ditemukan.'));
        }
        if ($status === 403) {
            abort(403, (string) ($result['error'] ?? 'Anda tidak berhak memproses penarikan ini.'));
        }
        Session::flash('error', (string) ($result['error'] ?? 'Penarikan gagal diproses.'));
    }
}
