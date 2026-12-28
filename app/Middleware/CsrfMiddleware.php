<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Csrf;

/**
 * Menolak request POST/PUT/PATCH/DELETE tanpa token CSRF yang valid.
 */
final class CsrfMiddleware implements Middleware
{
    public function handle(Request $request, array $args): ?Response
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return null;
        }

        $token = $request->post('_token');
        if (!is_string($token) || $token === '') {
            $token = $request->server['HTTP_X_CSRF_TOKEN'] ?? null;
        }

        if (!Csrf::verify(is_string($token) ? $token : null)) {
            throw new HttpException(
                403,
                'Token keamanan tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi.'
            );
        }

        return null;
    }
}
