<?php
require_once __DIR__ . '/../app/helpers/cart.php';
start_session();

if (!is_logged_in()) {
    http_response_code(403);
    exit;
}

$photo_id = (int) ($_GET['id'] ?? 0);

foreach (customer_photos() as $photo) {
    if ((int) $photo['photo_id'] === $photo_id) {
        $path = upload_dir() . '/' . basename($photo['file_path']);
        if (is_file($path)) {
            header('Content-Type: ' . getimagesize($path)['mime']);
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, max-age=3600');
            readfile($path);
            exit;
        }
    }
}

http_response_code(404);
