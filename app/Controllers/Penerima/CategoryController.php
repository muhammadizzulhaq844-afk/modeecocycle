<?php

declare(strict_types=1);

namespace App\Controllers\Penerima;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\WasteBank;
use App\Models\WasteBankCategory;
use App\Models\WasteCategory;

/**
 * Penerima mengatur kategori sampah yang diterima beserta tarif koin per satuan.
 */
final class CategoryController
{
    public function index(Request $request): Response
    {
        $userId = (int) Auth::id();
        $bank = WasteBank::findByOwner($userId);
        if ($bank === null) {
            Session::flash('error', 'Lengkapi profil penerima terlebih dahulu.');
            return redirect('/penerima/profil');
        }

        return view('penerima/categories', [
            'title' => 'Kategori & Tarif Koin',
            'bank' => $bank,
            'categories' => WasteBankCategory::allForBankAdmin((int) $bank['id']),
        ]);
    }

    public function update(Request $request): Response
    {
        $userId = (int) Auth::id();
        $bank = WasteBank::findByOwner($userId);
        if ($bank === null) {
            Session::flash('error', 'Lengkapi profil penerima terlebih dahulu.');
            return redirect('/penerima/profil');
        }
        $bankId = (int) $bank['id'];

        $raw = $request->post('categories', []);
        if (!is_array($raw)) {
            Session::flash('error', 'Format data kategori tidak valid.');
            return redirect('/penerima/kategori');
        }

        $updates = [];
        foreach (WasteBankCategory::allForBankAdmin($bankId) as $row) {
            $categoryId = (int) $row['category_id'];
            $entry = $raw[(string) $categoryId] ?? $raw[$categoryId] ?? null;
            if (!is_array($entry)) {
                continue;
            }
            $rateRaw = trim((string) ($entry['rate'] ?? ''));
            if ($rateRaw === '' || !is_numeric($rateRaw)) {
                if ((string) ($entry['active'] ?? '') === '1') {
                    Session::flash('error', 'Tarif koin untuk kategori "' . $row['name'] . '" harus berupa angka.');
                    return redirect('/penerima/kategori');
                }
                continue;
            }
            $rate = (float) $rateRaw;
            if ($rate < 0 || $rate > 100000) {
                Session::flash('error', 'Tarif koin untuk kategori "' . $row['name'] . '" harus antara 0 dan 100000.');
                return redirect('/penerima/kategori');
            }
            $updates[$categoryId] = [
                'name' => (string) $row['name'],
                'rate' => $rate,
                'active' => (string) ($entry['active'] ?? '') === '1' ? 1 : 0,
            ];
        }

        foreach ($updates as $categoryId => $data) {
            if (WasteCategory::find($categoryId) === null) {
                continue;
            }
            WasteBankCategory::upsert($bankId, $categoryId, $data['rate'], $data['active']);
        }

        AuditLog::record($userId, 'penerima.categories_updated', 'waste_bank', $bankId, [
            'category_count' => count($updates),
        ], $request->ip());

        Session::flash('success', 'Kategori dan tarif koin berhasil disimpan.');
        return redirect('/penerima/kategori');
    }
}
