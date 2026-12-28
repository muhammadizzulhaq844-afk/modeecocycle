<?php

declare(strict_types=1);

namespace App\Controllers\Penerima;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\PenerimaProfile;
use App\Models\User;
use App\Models\WasteBank;

/**
 * Data diri penerima setoran: nama, no WA, KTP, lokasi penerimaan sampah,
 * kurs koin, dan minimal penarikan. Wajib dilengkapi sebelum menerima setoran.
 */
final class ProfileController
{
    public function edit(Request $request): Response
    {
        $userId = (int) Auth::id();
        $user = Auth::user();
        $profile = PenerimaProfile::find($userId);
        $bank = WasteBank::findByOwner($userId);

        return view('penerima/profile', [
            'title' => PenerimaProfile::isComplete($userId) ? 'Profil Penerima' : 'Lengkapi Data Penerima',
            'profile' => $profile,
            'bank' => $bank,
            'user' => $user,
        ]);
    }

    public function save(Request $request): Response
    {
        $userId = (int) Auth::id();
        $input = [
            'name' => trim((string) $request->post('name', '')),
            'wa_number' => preg_replace('/\s+/', '', (string) $request->post('wa_number', '')) ?? '',
            'ktp_number' => preg_replace('/\s+/', '', (string) $request->post('ktp_number', '')) ?? '',
            'location_name' => trim((string) $request->post('location_name', '')),
            'address' => trim((string) $request->post('address', '')),
            'city' => trim((string) $request->post('city', '')),
            'operating_hours' => trim((string) $request->post('operating_hours', '')),
            'description' => trim((string) $request->post('description', '')),
            'coin_rate' => trim((string) $request->post('coin_rate', '1')),
            'min_withdraw' => trim((string) $request->post('min_withdraw', '0')),
        ];

        $validator = Validator::make($input, [
            'name' => 'required|min:3|max:100',
            'wa_number' => 'required|phone',
            'ktp_number' => 'required|min:16|max:16',
            'location_name' => 'required|min:3|max:120',
            'address' => 'required|min:5|max:255',
            'city' => 'max:100',
            'operating_hours' => 'max:120',
            'description' => 'max:500',
            'coin_rate' => 'required|numeric|min_value:0.01|max_value:1000000',
            'min_withdraw' => 'integer|max_value:100000000',
        ], [
            'name' => 'Nama lengkap',
            'wa_number' => 'Nomor WA',
            'ktp_number' => 'Nomor KTP',
            'location_name' => 'Nama lokasi penerimaan',
            'address' => 'Alamat lokasi',
            'city' => 'Kota',
            'description' => 'Deskripsi promosi',
            'coin_rate' => 'Kurs koin',
            'min_withdraw' => 'Minimal penarikan',
        ]);

        if ($validator->fails()) {
            Session::flash('error', (string) $validator->first());
            Session::put('_old', $input);
            return redirect('/penerima/profil');
        }
        if (preg_match('/^[0-9]{16}$/', $input['ktp_number']) !== 1) {
            Session::flash('error', 'Nomor KTP harus 16 digit angka.');
            Session::put('_old', $input);
            return redirect('/penerima/profil');
        }
        if ($input['min_withdraw'] === '' || !ctype_digit($input['min_withdraw'])) {
            $input['min_withdraw'] = '0';
        }

        $ip = $request->ip();
        Database::transaction(static function () use ($userId, $input, $ip): void {
            User::updateProfile($userId, $input['name'], $input['wa_number']);

            $bank = WasteBank::findByOwner($userId);
            $bankName = $input['location_name'];
            if ($bank !== null && WasteBank::nameExists($bankName, (int) $bank['id'])) {
                $bankName .= ' (' . $input['name'] . ')';
            } elseif ($bank === null && WasteBank::nameExists($bankName)) {
                $bankName .= ' (' . $input['name'] . ')';
            }

            $slugBase = WasteBank::slugify($bankName);
            $slug = $slugBase;
            $counter = 2;
            while (WasteBank::slugExists($slug, $bank !== null ? (int) $bank['id'] : null)) {
                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            $bankData = [
                'name' => $bankName,
                'slug' => $slug,
                'address' => $input['address'],
                'city' => $input['city'] !== '' ? $input['city'] : null,
                'phone' => $input['wa_number'],
                'operating_hours' => $input['operating_hours'] !== '' ? $input['operating_hours'] : null,
                'description' => $input['description'] !== '' ? $input['description'] : 'Lokasi penerimaan sampah oleh ' . $input['name'],
                'is_active' => 1,
            ];

            if ($bank !== null) {
                WasteBank::update((int) $bank['id'], $bankData);
                $bankId = (int) $bank['id'];
            } else {
                $bankData['owner_user_id'] = $userId;
                $bankId = WasteBank::create($bankData);
            }

            $wasComplete = PenerimaProfile::isComplete($userId);
            PenerimaProfile::upsert($userId, [
                'ktp_number' => $input['ktp_number'],
                'wa_number' => $input['wa_number'],
                'location_name' => $input['location_name'],
                'address' => $input['address'],
                'city' => $input['city'] !== '' ? $input['city'] : null,
                'waste_bank_id' => $bankId,
                'coin_rate' => $input['coin_rate'],
                'min_withdraw' => (int) $input['min_withdraw'],
                'is_complete' => 1,
            ]);

            AuditLog::record($userId, $wasComplete ? 'penerima.profile_updated' : 'penerima.profile_completed', 'penerima_profile', $userId, [
                'location_name' => $input['location_name'],
                'coin_rate' => $input['coin_rate'],
                'min_withdraw' => (int) $input['min_withdraw'],
            ], $ip);
        });

        Session::flash('success', 'Profil penerima tersimpan. Pengguna sekarang dapat mengajukan setoran ke lokasi Anda.');
        return redirect('/penerima/dashboard');
    }
}
