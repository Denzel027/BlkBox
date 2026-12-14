<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$counts = [];
foreach (q('SELECT * FROM public.fn_orders_by_status()') ?? [] as $r) $counts[$r['status']] = (int) $r['orders_count'];

$first = date('Y-m-01');
$by = [];
foreach (q('SELECT sale_date, revenue FROM public.fn_sales_report(CAST(:f AS date), CAST(:t AS date))', [':f' => $first, ':t' => date('Y-m-d')]) ?? [] as $s) $by[$s['sale_date']] = (float) $s['revenue'];
$days = [];
for ($d = strtotime($first); $d <= strtotime('today'); $d = strtotime('+1 day', $d)) $days[] = $by[date('Y-m-d', $d)] ?? 0;
if (count($days) < 2) $days[] = $days[0];
$n = count($days); $mx = max($days) ?: 1; $pts = [];
foreach ($days as $i => $v) $pts[] = round($i / ($n - 1) * 400, 1) . ' ' . round(96 - $v / $mx * 80, 1);
$line = 'M' . implode(' L', $pts);

$orders = [];
foreach (q('SELECT * FROM public.fn_admin_find_orders(NULL::text, NULL::text, 4, 0)') ?? [] as $r) $orders[] = order_view(array_values($r));

admin_head('overview');
?>
    <div class="ov row gx-4">
      <div class="col-lg-5 mb-4 mb-lg-0"><section class="rev">
        <h2>Delivered revenue</h2>
        <p class="big fs-2"><?= h(money(array_sum($days))) ?></p>
        <p class="small"><?= date('M j', strtotime($first)) . '–' . date('j, Y') ?> · Month to date</p>
        <svg class="chart" viewBox="0 0 400 100" preserveAspectRatio="none" role="img" aria-label="Delivered revenue per day this month">
          <path class="area" d="<?= $line ?> L400 100 L0 100 Z"/><path class="line" d="<?= $line ?>"/>
        </svg>
        <div class="xs"><span><?= date('M j', strtotime($first)) ?></span><span><?= date('M j', strtotime($first . ' +' . intdiv($n - 1, 2) . ' days')) ?></span><span><?= date('M j') ?></span></div>
      </section></div>
      <div class="col-lg-7"><section>
        <h2>Order summary</h2>
        <div class="tiles6 row row-cols-2 row-cols-sm-3 g-2">
          <div class="col"><div class="tile h-100 tot"><b><?= number_format(array_sum($counts)) ?></b><span>Total orders</span></div></div>
          <?php foreach (['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $s): ?>
            <div class="col"><div class="tile h-100 <?= tone($s) ?>"><b><?= number_format($counts[$s] ?? 0) ?></b><span><?= $s ?></span></div></div>
          <?php endforeach; ?>
        </div>
      </section></div>
    </div>
    <div class="sec-head flex-wrap gap-2"><h2>Recent orders</h2><a class="bx" href="orders.php">View all orders</a></div>
    <?php order_table($orders); ?>
<?php admin_foot();
