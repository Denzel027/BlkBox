<?php

function start_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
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
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $token);
}

function is_logged_in()
{
    start_session();
    return !empty($_SESSION['customer_id']);
}
