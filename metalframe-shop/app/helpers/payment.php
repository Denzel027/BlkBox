<?php
require_once __DIR__ . '/cart.php';

function paypal_settings(): array
{
    $env = parse_ini_file(__DIR__ . '/../../.env', false, INI_SCANNER_RAW);
    return [trim($env['PAYPAL_CLIENT_ID'] ?? ''), trim($env['PAYPAL_CLIENT_SECRET'] ?? '')];
}

function payment_orders(?int $id = null): array
{
    return customer_transaction(function (PDO $db) use ($id) {
        $stmt = $db->prepare('SELECT * FROM public.fn_checkout_payment(?, ?)');
        $stmt->execute([$_SESSION['customer_id'], $id]);
        return $stmt->fetchAll();
    });
}

function payment_write(string $sql, array $parameters): void
{
    $db = Database::connection('auth');
    $db->beginTransaction();
    try {
        $customer = (int) $_SESSION['customer_id'];
        $db->prepare("SELECT set_config('metalframe.customer_id', ?, true)")->execute([$customer]);
        $db->prepare($sql)->execute([$customer, ...$parameters]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function record_payment(array $order, string $status, ?array $capture = null): void
{
    payment_write('CALL public.sp_record_payment(?, ?, ?, ?, ?, ?, ?, ?)', [
        $order['order_id'], $order['payment_id'], $status, $order['paypal_order_id'],
        $capture['id'] ?? null, $capture['amount']['value'] ?? null, $capture['amount']['currency_code'] ?? null
    ]);
}

function customer_profile(): array
{
    return customer_transaction(function (PDO $db) {
        $stmt = $db->prepare('SELECT * FROM public.fn_get_customer_profile(?)');
        $stmt->execute([$_SESSION['customer_id']]);
        return $stmt->fetch();
    });
}

function my_orders(?int $order = null, int $offset = 0): array
{
    return customer_transaction(function (PDO $db) use ($order, $offset) {
        $stmt = $db->prepare('SELECT * FROM public.fn_my_orders(?, ?, ?)');
        $stmt->execute([$_SESSION['customer_id'], $order, $offset]);
        return $stmt->fetchAll();
    });
}

function order_date(string $value): string
{
    return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone(SHOP_TIMEZONE))->format('M j, Y · g:i A T');
}
