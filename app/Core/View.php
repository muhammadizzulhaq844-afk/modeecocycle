<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Render view PHP dengan layout.
 * View hanya berisi presentasi, tanpa query database.
 */
final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::partial(self::path($view), $data);

        if ($layout === null) {
            return $content;
        }

        return self::partial(self::path($layout), array_merge($data, ['content' => $content]));
    }

    private static function path(string $name): string
    {
        $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $name) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View tidak ditemukan: ' . $name);
        }
        return $file;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function partial(string $__file, array $__data): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();

        try {
            require $__file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
