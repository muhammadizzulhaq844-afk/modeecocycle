<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\CoinBalance;
use App\Models\EcoPointTransaction;
use App\Models\PenerimaProfile;
use App\Models\WasteSubmission;
use App\Models\Withdrawal;

/**
 * Halaman Bank Sampah Digital: saldo koin per penerima, riwayat koin,
 * pengajuan penarikan koin, dan ringkasan setoran.
 */
final class WalletController
{
    private const PER_PAGE = 10;

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;
        $withdrawPage = isset($request->query['wp']) && is_numeric($request->query['wp'])
            ? (int) $request->query['wp']
            : 1;

        $pagination = EcoPointTransaction::paginateByUser($userId, $page, self::PER_PAGE);
        $balances = CoinBalance::forUser($userId);

        return view('learner/wallet/index', [
            'title' => 'Bank Sampah Digital',
            'balance' => CoinBalance::totalForUser($userId),
            'balances' => $balances,
            'receivers' => PenerimaProfile::activeReceivers(),
            'transactions' => $pagination['items'],
            'pagination' => $pagination,
            'withdrawals' => Withdrawal::paginateForUser($userId, [], $withdrawPage, self::PER_PAGE),
            'summary' => WasteSubmission::summaryForUser($userId),
            'totalEarned' => EcoPointTransaction::totalEarnedByUser($userId),
        ]);
    }
}
