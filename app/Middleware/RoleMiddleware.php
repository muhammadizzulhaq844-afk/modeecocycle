<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Otorisasi role di server. Contoh pemakaian route: 'role:admin' atau 'role:guru,admin'.
 */
final class RoleMiddleware implements Middleware
{
    public function handle(Request $request, array $args): ?Response
    {
        $user = Auth::user();
        if ($user === null) {
            Session::flash('error', 'Silakan masuk terlebih dahulu.');
            return redirect('/login');
        }

        if (!in_array((string) $user['role_name'], $args, true)) {
            throw new HttpException(403, 'Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        return null;
    }
}
