<?php

function start_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime' => 0, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
        if (isset($_SESSION['admin_id'])) {
            $now = time();
            if ($now - ($_SESSION['admin_seen'] ?? 0) >= 900 || $now - ($_SESSION['admin_since'] ?? 0) >= 28800) {
                $_SESSION = ['warning' => 'Your admin session expired. Sign in and verify your code again.'];
                session_regenerate_id(true);
            } elseif (str_contains($_SERVER['SCRIPT_NAME'], '/admin/')) {
                $_SESSION['admin_seen'] = $now;
            }
        }
    }
}

function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid($token)
{
    start_session();
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $token);
}

function is_logged_in()
{
    start_session();
    return !empty($_SESSION['customer_id']);
}
