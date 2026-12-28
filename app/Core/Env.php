<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembaca file .env sederhana.
 * Variabel lingkungan sistem (getenv) didahulukan daripada isi .env.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $data = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if (strlen($value) >= 2) {
                $first = $value[0];
                if (($first === '"' && str_ends_with($value, '"')) || ($first === "'" && str_ends_with($value, "'"))) {
                    $value = substr($value, 1, -1);
                }
            }

            self::$data[$key] = $value;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $env = getenv($key);
        if ($env !== false) {
            return $env;
        }
        return self::$data[$key] ?? $default;
    }
}
