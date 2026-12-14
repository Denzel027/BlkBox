<?php

const LOGIN_ACCOUNT_LIMIT = 5;
const LOGIN_SOURCE_LIMIT = 20;

function throttle_key($type, $value)
{
    return $type . ':' . hash('sha256', $value);
}

function login_allowed(PDO $db, $key, $limit)
{
    $stmt = $db->prepare('CALL public.sp_login_attempt(:key, :limit, NULL)');
    $stmt->execute([':key' => $key, ':limit' => $limit]);
    return (bool) $stmt->fetchColumn();
}

function login_succeeded(PDO $db, $account, $source)
{
    $db->prepare('CALL public.sp_login_success(:account, :source)')
        ->execute([':account' => $account, ':source' => $source]);
}