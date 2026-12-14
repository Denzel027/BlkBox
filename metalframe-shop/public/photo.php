<?php
require_once __DIR__ . '/../app/helpers/cart.php';
start_session(false);

if (!is_logged_in()) {
    http_response_code(403);
    exit;
}

$photo_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
$file = $photo_id ? customer_photo_file($photo_id) : null;

if (!$file || !is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . getimagesize($file)['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($file);
