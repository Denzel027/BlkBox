<?php
require_once __DIR__ . '/auth.php';

function admin_logged_in()
{
    start_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['mfa_verified']);
}

function require_admin()
{
    header('Cache-Control: private, no-store');
    if (!admin_logged_in()) {
        header('Location: ../login.php');
        exit;
    }
}
