<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../app/helpers/payment.php';
require_once __DIR__ . '/../app/core/PayPalSandbox.php';

[$client, $secret] = paypal_settings();
if (!$client || !$secret) {
    fwrite(STDERR, "Set PAYPAL_CLIENT_ID and PAYPAL_CLIENT_SECRET in metalframe-shop/.env.\n");
    exit(1);
}
try {
    new PayPalSandbox($client, $secret);
    echo "PayPal Sandbox authentication passed. No order created.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Sandbox authentication failed. Check the app credentials, PHP cURL and TLS connection.\n");
    exit(1);
}
