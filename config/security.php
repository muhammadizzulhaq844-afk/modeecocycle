<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'session_name' => 'ECOCYCLE_SESSID',
    'session_idle_minutes' => (int) Env::get('SESSION_IDLE_MINUTES', '60'),
    'login_max_attempts' => (int) Env::get('LOGIN_MAX_ATTEMPTS', '5'),
    'login_decay_minutes' => (int) Env::get('LOGIN_DECAY_MINUTES', '15'),
];
