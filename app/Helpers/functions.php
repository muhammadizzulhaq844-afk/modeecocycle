<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\View;
use App\Helpers\Csrf;

/**
 * Helper global ECOCYCLE.
 */

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/**
 * Bangun URL internal aplikasi.
 * APP_URL di .env menjadi basis jika diisi; jika kosong memakai base path script.
 */
function url(string $path = '/'): string
{
    $path = '/' . ltrim($path, '/');
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }

    $base = rtrim((string) config('app.url', ''), '/');
    if ($base === '') {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($script), '/');
        if ($dir === '.' || $dir === '\\') {
            $dir = '';
        }
        $base = $dir;
    }

    return $base . $path;
}

function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

function redirect(string $path, int $status = 302): Response
{
    return Response::redirect(url($path), $status);
}

/**
 * Render view dan bungkus menjadi Response HTML.
 *
 * @param array<string, mixed> $data
 */
function view(string $name, array $data = [], ?string $layout = 'layouts/app', int $status = 200): Response
{
    return Response::html(View::render($name, $data, $layout), $status);
}

function csrf_field(): string
{
    return Csrf::field();
}

/**
 * Ambil nilai input lama (setelah validasi gagal) dengan aman untuk HTML.
 */
function old(string $key, mixed $default = ''): string
{
    $old = $_SESSION['_old'] ?? [];
    $value = is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    return e($value);
}

function abort(int $status, string $message = ''): never
{
    throw new HttpException($status, $message);
}

/**
 * Path dashboard sesuai role pengguna.
 */
function dashboard_path(string $role): string
{
    return match ($role) {
        'admin' => '/admin/dashboard',
        'guru' => '/guru/dashboard',
        'penerima' => '/penerima/dashboard',
        default => '/learner/dashboard',
    };
}

function format_datetime(?string $value, string $fallback = '-'): string
{
    if ($value === null || $value === '') {
        return $fallback;
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return $fallback;
    }
    return date('d M Y, H:i', $ts);
}
