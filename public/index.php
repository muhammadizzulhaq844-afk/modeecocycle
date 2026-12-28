<?php

declare(strict_types=1);

/**
 * Front controller ECOCYCLE.
 * Document root web server harus mengarah ke folder public/.
 */

$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

// PHP built-in server: layani hanya aset statis (CSS, JS, gambar) langsung.
// File PHP tidak pernah dilayani sebagai file statis; request tersebut
// harus masuk ke router aplikasi. realpath memastikan file berada di public/.
if (PHP_SAPI === 'cli-server') {
    $publicRoot = realpath(__DIR__);
    $staticFile = realpath(__DIR__ . $requestPath);
    $staticExtension = $staticFile !== false ? strtolower((string) pathinfo($staticFile, PATHINFO_EXTENSION)) : '';
    $allowedStaticExtensions = [
        'css', 'js', 'mjs', 'map',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico',
        'woff', 'woff2', 'ttf', 'otf', 'eot',
        'pdf', 'txt', 'xml', 'webmanifest',
    ];
    if (
        $requestPath !== '/'
        && $publicRoot !== false
        && $staticFile !== false
        && str_starts_with($staticFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($staticFile)
        && in_array($staticExtension, $allowedStaticExtensions, true)
    ) {
        return false;
    }
}

require dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\ErrorController;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Router;

try {
    $routes = require BASE_PATH . '/routes/web.php';
    $router = new Router($routes);
    $request = Request::capture();
    $response = $router->dispatch($request);
} catch (HttpException $e) {
    $response = (new ErrorController())->render($e->status, $e->getMessage());
} catch (Throwable $e) {
    error_log(sprintf('[%s] %s in %s:%d', date('c'), $e->getMessage(), $e->getFile(), $e->getLine()));
    $response = ErrorController::renderFatal();
}

$response->send();
