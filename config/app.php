<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'name' => Env::get('APP_NAME', 'Bumwoni SACCO'),
    'environment' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim(
        (string) Env::get('APP_URL', 'http://localhost:8000'),
        '/'
    ),
    'timezone' => Env::get('APP_TIMEZONE', 'Africa/Kampala'),

    'session' => [
        'name' => Env::get(
            'SESSION_NAME',
            'BUMWONI_SACCO_SESSION'
        ),
        'idle_timeout' => Env::int(
            'SESSION_IDLE_TIMEOUT',
            1800
        ),
        'absolute_timeout' => Env::int(
            'SESSION_ABSOLUTE_TIMEOUT',
            28800
        ),
    ],
];
