<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$st = $_GET['status'] ?? '';
if (!in_array($st, ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'], true)) $st = '';
$qs = trim($_GET['q'] ?? '');

$counts = [];
foreach (q('SELECT * FROM public.fn_orders_by_status()') ?? [] as $r) $counts[$r['status']] = (int) $r['orders_count'];
$rows = q('SELECT * FROM public.fn_admin_find_orders(CAST(:s AS text), CAST(:q AS text), CAST(:l AS integer), 0)',
          [':s' => $st ?: null, ':q' => $qs ?: null, ':l' => $qs !== '' ? 50 : 6]) ?? [];
$orders = array_map(fn($r) => order_view(array_values($r)), $rows);
$total = $qs !== '' ? count($orders) : ($st ? ($counts[$st] ?? 0) : array_sum($counts));
$lead = $orders ? 'Showing 1–' . count($orders) . ' of ' . number_format($total) . ' orders' : 'Showing 0 orders';
$link = fn($s) => 'orders.php?' . http_build_query(array_filter(['status' => $s, 'q' => $qs]));

admin_head('orders');
?>
    <h2 class="osh">Order status</h2>
    <div class="filters6">
      <?php foreach (['' => 'All orders', 'Pending' => 'Pending', 'Processing' => 'Processing', 'Shipped' => 'Shipped', 'Delivered' => 'Delivered', 'Cancelled' => 'Cancelled'] as $k => $label): ?>
        <a class="btn<?= $st === $k ? ' tint' : '' ?>" href="<?= h($link($k)) ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
    <div class="searchrow">
      <form class="search" method="get" action="orders.php" role="search">
        <?= icon('search') ?><input id="q" name="q" type="search" value="<?= h($qs) ?>" placeholder="Search by order ID or customer" aria-label="Search orders">
        <?php if ($st): ?><input type="hidden" name="status" value="<?= h($st) ?>"><?php endif; ?>
      </form>
      <a class="btn wide-m" href="export.php?<?= h(http_build_query(array_filter(['status' => $st, 'q' => $qs]))) ?>">Export orders</a>
    </div>
    <?php order_table($orders); ?>
<?php admin_foot($lead);
