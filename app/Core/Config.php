<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pemuat file di folder config/.
 * Akses dengan titik: config('app.name'), config('database.host').
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    private static bool $loaded = false;

    public static function load(string $directory): void
    {
        self::$items = [];
        foreach (glob(rtrim($directory, '/\\') . '/*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            /** @var mixed $value */
            $value = require $file;
            self::$items[$name] = $value;
        }
        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$loaded) {
            return $default;
        }

        [$group, $rest] = array_pad(explode('.', $key, 2), 2, null);
        $value = self::$items[$group] ?? null;

        if ($rest === null) {
            return $value ?? $default;
        }

        foreach (explode('.', $rest) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
