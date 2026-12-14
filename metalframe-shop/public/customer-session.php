<?php
require_once __DIR__ . '/../app/helpers/auth.php';

// Checking another tab's remaining time must not renew an idle session.
start_session(false);
header('Cache-Control: private, no-store');
header('Content-Type: application/json');
if (!is_logged_in()) {
    http_response_code(401);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit;
    }
    $_SESSION['customer_seen'] = time();
}
echo json_encode(max(0, $_SESSION['customer_seen'] + IDLE_SECONDS - time()));
