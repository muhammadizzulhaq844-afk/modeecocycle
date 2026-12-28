<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/**
 * Halaman untuk tamu (login/register): pengguna yang sudah masuk dialihkan ke dashboard.
 */
final class GuestMiddleware implements Middleware
{
    public function handle(Request $request, array $args): ?Response
    {
        if (Auth::check()) {
            return redirect(dashboard_path((string) Auth::role()));
        }
        return null;
    }
}
