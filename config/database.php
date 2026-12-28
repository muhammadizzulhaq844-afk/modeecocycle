<?php

declare(strict_types=1);

use App\Core\Env;

$driver = strtolower(trim((string) Env::get('DB_DRIVER', 'pgsql')));
$driver = $driver === 'mysql' ? 'mysql' : 'pgsql';
$isPostgres = $driver === 'pgsql';

return [
    'driver' => $driver,
    'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
    'port' => (int) Env::get('DB_PORT', $isPostgres ? '5432' : '3306'),
    'name' => (string) Env::get('DB_NAME', $isPostgres ? 'postgres' : 'ecocycle'),
    'user' => (string) Env::get('DB_USER', $isPostgres ? 'postgres' : 'root'),
    'pass' => (string) Env::get('DB_PASS', ''),
    'charset' => (string) Env::get('DB_CHARSET', 'utf8mb4'),
    'sslmode' => (string) Env::get('DB_SSLMODE', 'require'),
];
