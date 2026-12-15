<?php
require_once __DIR__ . '/validation.php';
if (PHP_SAPI !== 'cli' && !str_contains($_SERVER['SCRIPT_NAME'], '/admin/')) {
    require_once __DIR__ . '/site_errors.php';
}

const SHOP_TIMEZONE = 'America/Los_Angeles';
date_default_timezone_set(SHOP_TIMEZONE);

const IDLE_SECONDS = 15 * 60;

function start_session(bool $touch = true)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime' => 0, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
        $now = time();
        if (isset($_SESSION['customer_id'])) {
            if ($now - ($_SESSION['customer_seen'] ?? 0) >= IDLE_SECONDS) {
                $_SESSION = ['warning' => 'Your customer session expired after 15 minutes of inactivity. Sign in again to continue.'];
                session_regenerate_id(true);
            } elseif ($touch) {
                $_SESSION['customer_seen'] = $now;
            }
        } elseif (isset($_SESSION['admin_id'])) {
            if ($now - ($_SESSION['admin_seen'] ?? 0) >= IDLE_SECONDS || $now - ($_SESSION['admin_since'] ?? 0) >= 28800) {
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
