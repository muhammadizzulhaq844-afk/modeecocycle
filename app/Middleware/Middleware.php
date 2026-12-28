<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * Kontrak middleware. Mengembalikan Response untuk menghentikan request,
 * atau null untuk melanjutkan ke middleware/controller berikutnya.
 */
interface Middleware
{
    /**
     * @param array<int, string> $args
     */
    public function handle(Request $request, array $args): ?Response;
}
