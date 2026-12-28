<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\WasteBank;
use App\Models\WasteBankCategory;
use App\Models\WasteSubmission;

/**
 * Daftar & detail bank sampah aktif untuk pengguna yang sudah login.
 * Tombol pengajuan hanya ditampilkan untuk role siswa dan masyarakat.
 */
final class BankController
{
    public function index(Request $request): Response
    {
        $banks = WasteBank::allActive();
        $categoriesByBank = [];
        foreach ($banks as $bank) {
            $categoriesByBank[(int) $bank['id']] = WasteBankCategory::acceptedByBank((int) $bank['id']);
        }

        return view('learner/banks/index', [
            'title' => 'Bank Sampah',
            'banks' => $banks,
            'categoriesByBank' => $categoriesByBank,
            'summary' => WasteSubmission::summaryForUser((int) Auth::id()),
            'canSubmit' => in_array((string) (Auth::user()['role_name'] ?? ''), ['siswa', 'masyarakat'], true),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $bank = WasteBank::find((int) ($params['id'] ?? 0));
        if ($bank === null || (int) $bank['is_active'] !== 1) {
            abort(404, 'Bank sampah tidak ditemukan atau sedang nonaktif.');
        }

        return view('learner/banks/show', [
            'title' => 'Bank Sampah: ' . $bank['name'],
            'bank' => $bank,
            'categories' => WasteBankCategory::acceptedByBank((int) $bank['id']),
            'canSubmit' => in_array((string) (Auth::user()['role_name'] ?? ''), ['siswa', 'masyarakat'], true),
        ]);
    }
}
