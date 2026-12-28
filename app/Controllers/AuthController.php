<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Validator;
use App\Services\AuditService;
use App\Services\AuthService;

final class AuthController
{
    public function showLogin(Request $request): Response
    {
        return view('auth/login', ['title' => 'Masuk'], 'layouts/guest');
    }

    public function login(Request $request): Response
    {
        $email = trim((string) $request->post('email', ''));
        $password = (string) $request->post('password', '');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            [
                'email' => 'required|email|max:150',
                'password' => 'required|max:72',
            ],
            ['email' => 'Email', 'password' => 'Kata sandi']
        );

        if ($validator->fails()) {
            return $this->failedLogin((string) $validator->first(), $email);
        }

        $result = (new AuthService())->attempt($email, $password, $request->ip());
        if (!($result['ok'] ?? false)) {
            return $this->failedLogin((string) ($result['error'] ?? 'Login gagal.'), $email);
        }

        $user = $result['user'];

        Auth::login($user);
        Session::flash('success', 'Selamat datang, ' . $user['name'] . '.');

        return redirect(dashboard_path((string) $user['role_name']));
    }

    public function showRegister(Request $request): Response
    {
        return view('auth/register', ['title' => 'Daftar Akun'], 'layouts/guest');
    }

    public function register(Request $request): Response
    {
        $accountType = trim((string) $request->post('account_type', 'pengguna'));
        $subType = trim((string) $request->post('penanggulangan_type', ''));

        // Pilihan pendaftaran: Pengguna, Penanggulangan (Guru / Penerima), Penerbit.
        $roleName = match ($accountType) {
            'pengguna' => 'masyarakat',
            'guru' => 'guru',
            'penanggulangan' => $subType === 'guru' ? 'guru' : ($subType === 'penerima' ? 'penerima' : ''),
            'penerbit' => 'admin',
            default => '',
        };
        if ($roleName === '') {
            return $this->failedRegister('Pilih jenis akun yang valid. Untuk Penanggulangan, pilih Guru atau Penerima.', [
                'name' => trim((string) $request->post('name', '')),
                'email' => strtolower(trim((string) $request->post('email', ''))),
                'phone' => trim((string) $request->post('phone', '')),
            ]);
        }

        $input = [
            'name' => trim((string) $request->post('name', '')),
            'email' => strtolower(trim((string) $request->post('email', ''))),
            'phone' => trim((string) $request->post('phone', '')),
            'password' => (string) $request->post('password', ''),
            'password_confirmation' => (string) $request->post('password_confirmation', ''),
            'role_name' => $roleName,
            'account_type' => $accountType,
            'penanggulangan_type' => $subType,
        ];

        $validator = Validator::make(
            $input,
            [
                'name' => 'required|min:3|max:100',
                'email' => 'required|email|max:150|unique:users,email',
                'phone' => 'phone',
                'password' => 'required|min:8|max:72|password_strength|confirmed',
            ],
            [
                'name' => 'Nama lengkap',
                'email' => 'Email',
                'phone' => 'Nomor telepon',
                'password' => 'Kata sandi',
            ]
        );

        if ($validator->fails()) {
            return $this->failedRegister((string) $validator->first(), $input);
        }

        $result = (new AuthService())->register($input, $request->ip());
        if (!($result['ok'] ?? false)) {
            return $this->failedRegister((string) ($result['error'] ?? 'Pendaftaran gagal.'), $input);
        }

        Session::flash('success', $roleName === 'penerima'
            ? 'Pendaftaran berhasil. Masuk, lalu lengkapi data diri, nomor WA, KTP, dan lokasi penerimaan sampah.'
            : 'Pendaftaran berhasil. Silakan masuk dengan akun baru Anda.');
        return redirect('/login');
    }

    public function logout(Request $request): Response
    {
        $userId = Auth::id();
        if ($userId !== null) {
            AuditService::log('auth.logout', 'user', $userId, [], $userId);
        }

        Auth::logout();
        Session::flash('success', 'Anda telah keluar.');
        return redirect('/');
    }

    private function failedLogin(string $message, string $email): Response
    {
        Session::flash('error', $message);
        // Disimpan langsung di $_SESSION['_old'] agar terbaca oleh helper old() pada GET berikutnya.
        Session::put('_old', ['email' => $email]);
        return redirect('/login');
    }

    /**
     * @param array<string, string> $input
     */
    private function failedRegister(string $message, array $input): Response
    {
        Session::flash('error', $message);
        Session::put('_old', [
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'role_name' => $input['role_name'] ?? 'masyarakat',
        ]);
        return redirect('/register');
    }
}
