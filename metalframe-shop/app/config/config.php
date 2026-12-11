<?php

$envFile = __DIR__ . '/../../.env';

if (!is_file($envFile)) {
    die('Missing .env file. Copy .env.example to .env and fill in your values.');
}

$env = parse_ini_file($envFile);
if ($env === false) {
    die('Could not read .env. Check for typos or unquoted special characters.');
}

foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER'] as $key) {
    if (!isset($env[$key]) || $env[$key] === '') {
        die("Missing $key in .env");
    }
}

return [
    'env'   => $env['APP_ENV'] ?? 'production',
    'debug' => filter_var($env['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'   => $env['APP_URL'] ?? '',
    'db'    => [
        'host' => $env['DB_HOST'],
        'port' => $env['DB_PORT'],
        'name' => $env['DB_NAME'],
        'user' => $env['DB_USER'],
        'pass' => $env['DB_PASS'] ?? '',
    ],
];
return [
    'panels' => [
        'regular' => ['label' => 'Regular Metal Panels', 'name' => 'Regular Metal Panel'],
        'premium' => ['label' => 'Premium Metal Panels', 'name' => 'Premium Metal Panel'],
    ],
    'sizes' => [
        '8 × 10'  => ['w' => 8,  'h' => 10],
        '12 × 18' => ['w' => 12, 'h' => 18],
        '16 × 20' => ['w' => 16, 'h' => 20],
        '16 × 24' => ['w' => 16, 'h' => 24],
    ],
    // null = size not offered for that panel
    'prices' => [
        'regular' => ['8 × 10' => 25, '12 × 18' => null, '16 × 20' => 100, '16 × 24' => null],
        'premium' => ['8 × 10' => 40, '12 × 18' => 80,   '16 × 20' => null, '16 × 24' => 180],
    ],
];