<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Membatasi akses data sekolah.
 *
 * - Admin: boleh membuka sekolah mana pun.
 * - Guru: hanya sekolah tempat ia terdaftar (users.school_id).
 * - Role lain atau guru tanpa sekolah: ditolak 403.
 *
 * Route harus memiliki parameter {school}.
 */
final class SchoolMiddleware implements Middleware
{
    public function handle(Request $request, array $args): ?Response
    {
        $user = Auth::user();
        if ($user === null) {
            Session::flash('error', 'Silakan masuk terlebih dahulu.');
            return redirect('/login');
        }

        $raw = (string) ($request->params['school'] ?? '');
        $schoolId = ctype_digit($raw) ? (int) $raw : 0;

        if ((string) $user['role_name'] === 'admin') {
            return null;
        }

        $ownSchool = $user['school_id'] !== null ? (int) $user['school_id'] : null;
        if ((string) $user['role_name'] === 'guru' && $ownSchool !== null && $ownSchool === $schoolId) {
            return null;
        }

        throw new HttpException(403, 'Anda tidak dapat membuka data sekolah lain.');
    }
}
