<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\PenerimaProfile;

/**
 * Penerima wajib melengkapi data diri, no WA, KTP, dan lokasi penerimaan
 * sebelum dapat membuka menu setoran/penarikan.
 */
final class PenerimaProfileMiddleware implements Middleware
{
    public function handle(Request $request, array $args): ?Response
    {
        $user = Auth::user();
        if ($user === null || (string) $user['role_name'] !== 'penerima') {
            return null;
        }

        if (!PenerimaProfile::isComplete((int) $user['id'])) {
            Session::flash('error', 'Lengkapi data diri, nomor WA, KTP, dan lokasi penerimaan sampah terlebih dahulu.');
            return redirect('/penerima/profil');
        }

        return null;
    }
}
