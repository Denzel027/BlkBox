<?php
require_once __DIR__ . '/auth.php';

function admin_logged_in()
{
    start_session();
    return !empty($_SESSION['admin_id']);
}

function require_admin()
{
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
