<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\CoinBalance;
use App\Models\PenerimaProfile;
use App\Models\Quiz;
use App\Models\WasteSubmission;

/**
 * Dashboard guru: fokus pada setoran sampah sendiri, kuis yang dibuat, dan koin.
 */
final class DashboardController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);

        $stmt = \App\Core\Database::connection()->prepare(
            'SELECT COUNT(*) FROM quiz_questions q JOIN quizzes z ON z.id = q.quiz_id WHERE z.created_by = ?'
        );
        $stmt->execute([$userId]);
        $questionCount = (int) $stmt->fetchColumn();
        $marketplace = PenerimaProfile::marketplace();

        return view('guru/dashboard', [
            'title' => 'Dashboard Guru',
            'user' => $user,
            'depositSummary' => WasteSubmission::summaryForUser($userId),
            'recentDeposits' => WasteSubmission::recentByUser($userId, 5),
            'coinBalances' => CoinBalance::forUser($userId),
            'totalCoins' => CoinBalance::totalForUser($userId),
            'quizCount' => Quiz::countByCreator($userId),
            'questionCount' => $questionCount,
            'receivers' => $marketplace['receivers'],
            'totalReceivers' => $marketplace['total'],
        ]);
    }
}
