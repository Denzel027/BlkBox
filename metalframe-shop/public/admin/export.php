<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$st = $_GET['status'] ?? '';
if (!in_array($st, ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'], true)) $st = '';
$qs = trim($_GET['q'] ?? '');
$rows = q('SELECT * FROM public.fn_admin_find_orders(CAST(:s AS text), CAST(:q AS text), 5000, 0)', [':s' => $st ?: null, ':q' => $qs ?: null]) ?? [];

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="blkbox-orders-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Order ID', 'Customer', 'Order date (Pacific time)', 'Status', 'Total']);
$zone = new DateTimeZone(SHOP_TIMEZONE);
foreach ($rows as $row) {
    $date = (new DateTimeImmutable($row['order_date']))->setTimezone($zone);
    fputcsv($out, ['#' . $row['order_id'], 'Customer #' . $row['customer_id'], $date->format('Y-m-d H:i:s T'), $row['status'], $row['total']]);
}
