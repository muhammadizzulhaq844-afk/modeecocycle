<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\View;
use Throwable;

/**
 * Halaman error 403, 404, 405, dan 500.
 */
final class ErrorController
{
    public function render(int $status, string $message = ''): Response
    {
        $defaults = [
            403 => 'Anda tidak memiliki izin untuk membuka halaman ini.',
            404 => 'Halaman yang Anda cari tidak ditemukan.',
            405 => 'Metode tidak diizinkan untuk alamat ini.',
        ];

        $view = match ($status) {
            403 => 'errors/403',
            404 => 'errors/404',
            405 => 'errors/405',
            default => 'errors/500',
        };

        $text = $status === 500
            ? 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat.'
            : ($message !== '' ? $message : ($defaults[$status] ?? 'Terjadi kesalahan.'));

        try {
            $html = View::render(
                $view,
                [
                    'title' => $status . ' - ' . config('app.name'),
                    'status' => $status,
                    'message' => $text,
                ],
                'layouts/guest'
            );
        } catch (Throwable $e) {
            error_log('Render halaman error gagal: ' . $e->getMessage());
            return self::renderFatal();
        }

        return Response::html($html, $status);
    }

    /**
     * Halaman 500 mandiri (tanpa database/layout) agar tetap tampil saat terjadi error fatal.
     */
    public static function renderFatal(): Response
    {
        $css = e(asset('vendor/bootstrap/bootstrap.min.css'));
        $appCss = e(asset('css/app.css'));
        $home = e(url('/'));

        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>500 - ECOCYCLE</title>'
            . '<link rel="stylesheet" href="' . $css . '">'
            . '<link rel="stylesheet" href="' . $appCss . '"></head>'
            . '<body class="bg-light"><main class="container py-5 text-center">'
            . '<h1 class="display-4 fw-bold text-success">500</h1>'
            . '<p class="lead">Terjadi kesalahan pada server. Silakan coba lagi beberapa saat.</p>'
            . '<a class="btn btn-success" href="' . $home . '">Kembali ke beranda</a>'
            . '</main></body></html>';

        return Response::html($html, 500);
    }
}
