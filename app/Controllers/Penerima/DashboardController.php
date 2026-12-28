<?php

declare(strict_types=1);

namespace App\Controllers\Penerima;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\PenerimaProfile;
use App\Models\WasteBank;
use App\Models\WasteBankCategory;
use App\Models\WasteSubmission;
use App\Models\Withdrawal;

/**
 * Dashboard penerima: hanya ringkasan setoran masuk, koin diberikan, dan penarikan.
 */
final class DashboardController
{
    public function index(Request $request): Response
    {
        $penerimaId = (int) Auth::id();
        $profile = PenerimaProfile::find($penerimaId);
        $bank = WasteBank::findByOwner($penerimaId);

        $coinsGiven = 0;
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM eco_point_transactions
             WHERE penerima_id = ? AND type = 'deposit_reward'"
        );
        $stmt->execute([$penerimaId]);
        $coinsGiven = (int) $stmt->fetchColumn();

        return view('penerima/dashboard', [
            'title' => 'Dashboard Penerima',
            'profile' => $profile,
            'bank' => $bank,
            'summary' => WasteSubmission::summaryForReceiver($penerimaId),
            'pendingWithdrawals' => Withdrawal::pendingCountForPenerima($penerimaId),
            'coinsGiven' => $coinsGiven,
            'acceptedCategories' => $bank !== null ? WasteBankCategory::countAccepted((int) $bank['id']) : 0,
            'recent' => WasteSubmission::paginateForReceiver($penerimaId, [], 1, 5)['items'],
        ]);
    }
}
