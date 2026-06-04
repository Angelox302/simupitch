<?php
declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'SimuPitch',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => $_ENV['APP_URL'] ?? 'http://localhost',
    'key' => $_ENV['APP_KEY'] ?? '',
    'timezone' => 'America/Mexico_City',
    'locale' => 'es-MX',
    'session' => [
        'lifetime' => (int)($_ENV['SESSION_LIFETIME'] ?? 120),
        'name' => $_ENV['SESSION_NAME'] ?? 'simupitch_session',
    ]
];
