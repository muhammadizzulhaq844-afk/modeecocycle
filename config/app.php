<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => (string) Env::get('APP_NAME', 'ECOCYCLE'),
    'env' => (string) Env::get('APP_ENV', 'local'),
    'debug' => filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url' => (string) Env::get('APP_URL', ''),
    'timezone' => (string) Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
];
