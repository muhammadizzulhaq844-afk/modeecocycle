<?php
declare(strict_types=1);

/**
 * Fallback front controller untuk hosting yang document root-nya
 * mengarah ke root proyek. Melayani aset statis dari public/ lalu
 * meneruskan request dinamis ke public/index.php.
 */

$publicRoot = realpath(__DIR__ . '/public');
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

// Hanya aset statis yang boleh dilayani langsung. File PHP tidak pernah
// dibaca sebagai teks; request tersebut diteruskan ke front controller.
$staticMimeTypes = [
    'css' => 'text/css; charset=UTF-8',
    'js' => 'text/javascript; charset=UTF-8',
    'mjs' => 'text/javascript; charset=UTF-8',
    'map' => 'application/json',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'otf' => 'font/otf',
    'eot' => 'application/vnd.ms-fontobject',
    'pdf' => 'application/pdf',
    'txt' => 'text/plain; charset=UTF-8',
    'xml' => 'application/xml',
    'webmanifest' => 'application/manifest+json',
];

if (
    $publicRoot !== false
    && $requestPath !== '/'
    && !str_contains($requestPath, "\0")
) {
    $staticFile = realpath($publicRoot . $requestPath);
    $extension = $staticFile !== false ? strtolower((string) pathinfo($staticFile, PATHINFO_EXTENSION)) : '';

    if (
        $staticFile !== false
        && str_starts_with($staticFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($staticFile)
        && isset($staticMimeTypes[$extension])
    ) {
        header('Content-Type: ' . $staticMimeTypes[$extension]);
        header('Content-Length: ' . (string) filesize($staticFile));
        readfile($staticFile);
        exit;
    }
}

require __DIR__ . '/public/index.php';