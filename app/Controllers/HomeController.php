<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class HomeController
{
    public function index(Request $request): Response
    {
        return view('home/index', [
            'title' => 'Beranda',
        ], 'layouts/guest');
    }
}
