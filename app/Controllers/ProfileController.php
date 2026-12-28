<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Validator;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;

final class ProfileController
{
    public function edit(Request $request): Response
    {
        $user = Auth::user();
        if ($user === null) {
            abort(401, 'Silakan masuk terlebih dahulu.');
        }

        return view('profile/edit', [
            'title' => 'Profil Saya',
            'profileUser' => $user,
        ]);
    }

    public function update(Request $request): Response
    {
        $user = Auth::user();
        if ($user === null) {
            abort(401, 'Silakan masuk terlebih dahulu.');
        }

        // Hanya izinkan perubahan nama dan nomor telepon.
        // Role, sekolah, kelas, email, status aktif, dan saldo poin sengaja diabaikan.
        $name = trim((string) $request->post('name', ''));
        $phone = trim((string) $request->post('phone', ''));

        $validator = Validator::make(
            ['name' => $name, 'phone' => $phone],
            [
                'name' => 'required|min:3|max:100',
                'phone' => 'phone',
            ],
            [
                'name' => 'Nama lengkap',
                'phone' => 'Nomor telepon',
            ]
        );

        if ($validator->fails()) {
            Session::flash('error', (string) $validator->first());
            Session::put('_old', ['name' => $name, 'phone' => $phone]);
            return redirect('/profile');
        }

        $normalizedPhone = $phone !== '' ? $phone : null;
        $userId = (int) $user['id'];
        $changed = [];
        if ($name !== (string) $user['name']) {
            $changed['name'] = ['from' => (string) $user['name'], 'to' => $name];
        }
        if ($normalizedPhone !== ($user['phone'] ?? null)) {
            $changed['phone'] = ['from' => $user['phone'] ?? null, 'to' => $normalizedPhone];
        }

        User::updateProfile($userId, $name, $normalizedPhone);
        if ($changed !== []) {
            AuditService::log('profile.updated', 'user', $userId, ['changed' => $changed], $userId);
        }

        Session::flash('success', 'Profil Anda berhasil diperbarui.');
        return redirect('/profile');
    }

    public function updatePassword(Request $request): Response
    {
        $user = Auth::user();
        if ($user === null) {
            abort(401, 'Silakan masuk terlebih dahulu.');
        }

        $currentPassword = (string) $request->post('current_password', '');
        $newPassword = (string) $request->post('password', '');
        $confirmation = (string) $request->post('password_confirmation', '');

        $validator = Validator::make(
            [
                'current_password' => $currentPassword,
                'password' => $newPassword,
                'password_confirmation' => $confirmation,
            ],
            [
                'current_password' => 'required|max:72',
                'password' => 'required|min:8|max:72|password_strength|confirmed',
            ],
            [
                'current_password' => 'Kata sandi saat ini',
                'password' => 'Kata sandi baru',
            ]
        );

        if ($validator->fails()) {
            Session::flash('error', (string) $validator->first());
            return redirect('/profile');
        }

        $result = (new AuthService())->changePassword(
            (int) $user['id'],
            $currentPassword,
            $newPassword,
            $request->ip()
        );

        if (!($result['ok'] ?? false)) {
            Session::flash('error', (string) ($result['error'] ?? 'Gagal mengubah kata sandi.'));
            return redirect('/profile');
        }

        // Perbarui sesi saat ini agar pengguna tidak ikut ter-logout;
        // sesi di perangkat/browser lain tetap otomatis tidak berlaku.
        Auth::refreshSessionVersion((int) $result['session_version']);

        Session::flash('success', 'Kata sandi berhasil diubah. Seluruh sesi lain telah diakhiri.');
        return redirect('/profile');
    }
}
