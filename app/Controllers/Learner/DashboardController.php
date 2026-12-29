<?php

declare(strict_types=1);

namespace App\Controllers\Learner;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/**
 * Dashboard untuk siswa dan masyarakat: halaman pengenalan ECOCYCLE.
 */
final class DashboardController
{
    public function index(Request $request): Response
    {
        return view('learner/dashboard', [
            'title' => 'Tentang ECOCYCLE',
            'user' => Auth::user(),
        ]);
    }
}
