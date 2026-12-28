<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuditService;

/**
 * Wajib login + idle timeout. Status akun (is_active) dan role diperiksa ulang
 * dari database melalui Auth::user() di setiap request.
 */
final class AuthMiddleware implements Middleware
{
    public function handle(Request $request, array $args): ?Response
    {
        if (!Auth::check()) {
            Session::flash('error', 'Silakan masuk terlebih dahulu.');
            return redirect('/login');
        }

        $idleMinutes = (int) config('security.session_idle_minutes', 60);
        $lastActivity = (int) Session::get('last_activity', 0);

        if ($idleMinutes > 0 && $lastActivity > 0 && (time() - $lastActivity) > $idleMinutes * 60) {
            AuditService::log('auth.session_timeout', 'user', Auth::id());
            Auth::logout();
            Session::flash('error', 'Sesi Anda berakhir karena tidak ada aktivitas. Silakan masuk lagi.');
            return redirect('/login');
        }

        Session::put('last_activity', time());

        return null;
    }
}
