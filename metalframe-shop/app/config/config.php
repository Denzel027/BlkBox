<?php

$envFile = __DIR__ . '/../../.env';

if (!is_file($envFile)) {
    throw new RuntimeException('Missing .env file. Copy .env.example to .env and fill in your values.');
}

$env = parse_ini_file($envFile);
if ($env === false) {
    throw new RuntimeException('Could not read .env. Check for typos or unquoted special characters.');
}

foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_AUTH_USER', 'UPLOAD_DIR'] as $key) {
    if (!isset($env[$key]) || $env[$key] === '') {
        throw new RuntimeException("Missing $key in .env");
    }
}

return [
    'env'   => $env['APP_ENV'] ?? 'production',
    'debug' => filter_var($env['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'   => $env['APP_URL'] ?? '',
    'upload_dir'          => rtrim($env['UPLOAD_DIR'], '/\\'),
    'photo_grace_seconds' => max(0, (int) ($env['PHOTO_GRACE_SECONDS'] ?? 604800)),
    'db'    => [
        'host'      => $env['DB_HOST'],
        'port'      => $env['DB_PORT'],
        'name'      => $env['DB_NAME'],
        'user'      => $env['DB_USER'],
        'pass'      => $env['DB_PASS'] ?? '',
        'auth_user' => $env['DB_AUTH_USER'],
        'auth_pass' => $env['DB_AUTH_PASS'] ?? '',
        'worker_user' => $env['DB_WORKER_USER'] ?? '',
        'worker_pass' => $env['DB_WORKER_PASS'] ?? '',
    ],
];
