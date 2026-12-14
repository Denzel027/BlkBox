<?php
require_once __DIR__ . '/../app/helpers/payment.php';
require_once __DIR__ . '/../app/core/PayPalSandbox.php';
start_session();
header('Content-Type: application/json');
header('Cache-Control: no-store');

function reply(string $state, string $message, ?string $remote = null, int $http = 200): never
{
    http_response_code($http);
    echo json_encode(['state' => $state, 'message' => $message, 'paypalOrder' => $remote]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_logged_in() || !csrf_valid($_POST['csrf'] ?? '')) {
    reply('error', 'Please sign in again.', null, 403);
}
$id = filter_var($_POST['order'] ?? null, FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
if (!$id || !in_array($action, ['create','capture','cancel','check'], true)) {
    reply('error', 'Invalid payment request.', null, 400);
}

try {
    $order = payment_orders($id)[0] ?? null;
    if (!$order) reply('error', 'Order unavailable.', null, 404);
    if ($order['payment_status'] === 'Paid') reply('paid', 'Payment confirmed.');
    [$client, $secret] = paypal_settings();
    if (!$client || !$secret) reply('error', 'PayPal Sandbox is not configured.', null, 503);

    if ($action === 'create') {
        payment_write('CALL public.sp_start_payment(?, ?, NULL)', [$id]);
        $order = payment_orders($id)[0];
        if ($order['payment_status'] === 'Awaiting approval') {
            reply('ready', 'Continue in PayPal.', $order['paypal_order_id']);
        }
        if ($order['payment_status'] !== 'Created') {
            reply('check', 'Check the existing payment before retrying.');
        }
        $paypal = new PayPalSandbox($client, $secret);
        [$code, $result] = $paypal->create($order);
        if (!in_array($code, [200,201], true) || empty($result['id'])) {
            if (in_array($code, [400,422], true)) record_payment($order, 'Failed');
            reply('error', 'PayPal could not start this payment. Please retry.', null, 502);
        }
        $order['paypal_order_id'] = $result['id'];
        record_payment($order, 'Awaiting approval');
        reply('ready', 'Continue in PayPal.', $result['id']);
    }

    $remote = $order['paypal_order_id'];
    if (!$remote || $remote !== ($_POST['paypalOrder'] ?? null)
        || !in_array($order['payment_status'], ['Awaiting approval','Verifying'], true)) {
        reply('error', 'Payment attempt expired. Reload this page.', null, 409);
    }
    if ($action === 'cancel') {
        if ($order['payment_status'] !== 'Awaiting approval') reply('check', 'Check payment status.');
        record_payment($order, 'Cancelled');
        reply('retry', 'Payment cancelled. Your order is saved for retry.');
    }

    $paypal = new PayPalSandbox($client, $secret);
    $details = $paypal->details($order);
    if ($order['payment_status'] === 'Awaiting approval' &&
        in_array($details['status'], ['CREATED','PAYER_ACTION_REQUIRED','SAVED'], true)) {
        reply('ready', 'Waiting for approval. Continue in PayPal or cancel this attempt.', $remote);
    }
    if ($details['status'] === 'APPROVED') {
        // Persist this state before sending money instructions. An uncertain response must never start another charge.
        record_payment($order, 'Verifying');
        [$code, $result] = $paypal->orders('/' . rawurlencode($remote) . '/capture', [],
            'c-' . str_replace('-', '', $order['payment_id']));
        $issue = $result['details'][0]['issue'] ?? '';
        if ($code === 422 && in_array($issue, ['INSTRUMENT_DECLINED','TRANSACTION_REFUSED','PAYER_CANNOT_PAY'], true)) {
            record_payment($order, 'Failed');
            reply('retry', 'PayPal declined the payment. Try a different funding source.');
        }
        $details = $paypal->details($order);
    }
    if ($details['status'] === 'VOIDED') {
        record_payment($order, 'Failed');
        reply('retry', 'This PayPal order expired. You may retry.');
    }
    $captures = $details['purchase_units'][0]['payments']['captures'] ?? [];
    if (count($captures) === 1 && $details['status'] === 'COMPLETED') {
        $capture = $captures[0];
        if (in_array($capture['status'], ['FAILED','DECLINED','DENIED'], true)) {
            record_payment($order, 'Failed');
            reply('retry', 'Payment declined. You may retry.');
        }
        if ($capture['status'] === 'COMPLETED' && !empty($capture['id'])
            && ($capture['amount']['currency_code'] ?? '') === 'USD'
            && ($capture['amount']['value'] ?? '') === $order['total']) {
            record_payment($order, 'Paid', $capture);
            reply('paid', 'Payment confirmed.');
        }
    }
    reply('check', 'Payment has not been confirmed. Check again shortly.');
} catch (Throwable $e) {
    error_log('PayPal order ' . $id . ' ' . get_class($e) . ' ' . $e->getCode());
    reply('error', 'Payment could not be confirmed. Reload to check the existing order.', null, 503);
}
