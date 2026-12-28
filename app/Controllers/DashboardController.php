<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/**
 * /dashboard mengalihkan pengguna ke dashboard sesuai rolenya.
 */
final class DashboardController
{
    public function index(Request $request): Response
    {
        return redirect(dashboard_path((string) Auth::role()));
    }
}
