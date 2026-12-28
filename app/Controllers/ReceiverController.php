<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\PenerimaProfile;
use App\Models\WasteBankCategory;

/**
 * Direktori penerima setoran (semua pengguna login dapat melihat, hanya baca).
 */
final class ReceiverController
{
    public function index(Request $request): Response
    {
        $receivers = [];
        foreach (PenerimaProfile::activeReceivers() as $receiver) {
            $categories = WasteBankCategory::acceptedByBank((int) $receiver['waste_bank_id']);
            $receivers[] = [
                'id' => (int) $receiver['id'],
                'name' => (string) $receiver['name'],
                'location_name' => (string) ($receiver['location_name'] ?? ''),
                'address' => (string) ($receiver['address'] ?? ''),
                'city' => (string) ($receiver['city'] ?? ''),
                'wa_number' => (string) ($receiver['wa_number'] ?? ''),
                'bank_name' => (string) ($receiver['bank_name'] ?? ''),
                'bank_slug' => (string) ($receiver['bank_slug'] ?? ''),
                'description' => (string) ($receiver['description'] ?? ''),
                'coin_rate' => (float) ($receiver['coin_rate'] ?? 1),
                'min_withdraw' => (int) ($receiver['min_withdraw'] ?? 0),
                'categories' => $categories,
            ];
        }

        return view('receivers/index', [
            'title' => 'Daftar Penerima',
            'receivers' => $receivers,
            'canSubmit' => in_array((string) (Auth::user()['role_name'] ?? ''), ['siswa', 'masyarakat', 'guru'], true),
        ]);
    }
}
