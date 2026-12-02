<?php
// Reads the .env file (no Composer needed) and returns settings as an array.
// Tip: if a value has special characters (! $ =), wrap it in quotes in .env.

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
