<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\WithdrawalService;

/**
 * Pengajuan penarikan koin oleh pengguna/guru (penerima tujuan memproses payout).
 */
final class WithdrawalController
{
    public function store(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $roleName = (string) ($user['role_name'] ?? '');

        $input = [
            'penerima_id' => trim((string) $request->post('penerima_id', '')),
            'coins' => trim((string) $request->post('coins', '')),
            'bank_code' => trim((string) $request->post('bank_code', '')),
            'account_number' => trim((string) $request->post('account_number', '')),
            'account_name' => trim((string) $request->post('account_name', '')),
        ];

        $result = (new WithdrawalService())->request($userId, $roleName, $input, $request->ip());
        if (!($result['ok'] ?? false)) {
            Session::flash('error', (string) ($result['error'] ?? 'Pengajuan penarikan gagal dikirim.'));
            Session::put('_old', $input);
            return redirect('/waste-bank');
        }

        Session::flash('success', 'Pengajuan penarikan koin #' . (int) $result['withdrawal_id'] . ' dikirim ke penerima tujuan.');
        return redirect('/waste-bank');
    }
}
