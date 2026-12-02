<?php
require_once __DIR__ . '/../app/core/Database.php';

try {
    Database::connection();
    echo 'DB connection OK';
} catch (Throwable $e) {
    http_response_code(500);
    echo 'DB connection failed: ' . htmlspecialchars($e->getMessage());
}
