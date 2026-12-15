<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$counts = [];
foreach (q('SELECT * FROM public.fn_orders_by_status()') ?? [] as $r) $counts[$r['status']] = (int) $r['orders_count'];

$today = new DateTimeImmutable('today');
$requested = is_string($_GET['end'] ?? null) && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $_GET['end']) ? $_GET['end'] : '';
$end = DateTimeImmutable::createFromFormat('!Y-m-d', $requested);
if (!$end || $end->format('Y-m-d') !== $requested || $end > $today || $requested < '1900-01-01') $end = $today;
$ranges = ['month' => 'Month to date', 7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];
$range = $_GET['range'] ?? 'month';
if (!is_string($range) || !isset($ranges[$range])) $range = 'month';
$start = $range === 'month' ? $end->modify('first day of this month') : $end->modify('-' . ((int)$range - 1) . ' days');
$sales = q('SELECT * FROM public.fn_sales_report(?::date, ?::date)', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
$byDate = array_column($sales, null, 'sale_date');
$days = [];
for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
    $sale = $byDate[$date->format('Y-m-d')] ?? [];
    $days[] = ['date' => $date->format('M j'), 'amount' => (float)($sale['revenue'] ?? 0), 'orders' => (int)($sale['orders_count'] ?? 0)];
}
$last = count($days) - 1;
$max = max(array_column($days, 'amount')) ?: 1;
$points = [];
foreach ($days as $i => $day) {
    $points[] = ($last ? round(400 * $i / $last, 2) : 200) . ' ' . round(96 - 86 * $day['amount'] / $max, 2);
}
$line = 'M' . implode(' L', $points);
$lastDay = $days[$last];

$orders = [];
foreach (q('SELECT * FROM public.fn_admin_find_orders(NULL::text, NULL::text, 4, 0)') ?? [] as $r) $orders[] = order_view(array_values($r));

admin_head('overview');
?>
    <div class="ov row gx-4">
      <div class="col-lg-5 mb-4 mb-lg-0"><section class="rev">
        <h2>Delivered revenue</h2>
        <nav class="chart-periods" aria-label="Revenue period">
          <?php foreach ($ranges as $key => $label): ?>
            <a href="?<?= h(http_build_query(['range' => $key, 'end' => $end->format('Y-m-d')])) ?>"
               aria-label="<?= h($label) ?>" <?= (string)$key === $range ? 'aria-current="true"' : '' ?>>
              <?= $key === 'month' ? 'Month to date' : $key . 'D' ?>
            </a>
          <?php endforeach; ?>
        </nav>
        <form method="get" class="chart-date">
          <input type="hidden" name="range" value="<?= h($range) ?>">
          <label for="reportEnd">Ending</label>
          <input id="reportEnd" type="date" name="end" min="1900-01-01" max="<?= $today->format('Y-m-d') ?>" value="<?= $end->format('Y-m-d') ?>" required>
          <button type="submit" class="bx prim">Apply</button>
        </form>
        <p class="big fs-2"><?= h(money(array_sum(array_column($days, 'amount')))) ?></p>
        <p class="small"><?= $start->format('M j, Y') ?> – <?= $end->format('M j, Y') ?> · Manila time</p>
        <?php if (!$sales): ?><p class="small">No deliveries during this period.</p><?php endif; ?>
        <svg id="revenueChart" class="chart" viewBox="0 0 400 100" preserveAspectRatio="none" role="img" aria-label="Daily delivered revenue" data-days="<?= h(json_encode($days)) ?>">
          <?php if ($last): ?>
            <path class="area" d="<?= $line ?> L400 100 L0 100 Z"/><path class="line" d="<?= $line ?>"/>
          <?php else: ?>
            <circle cx="200" cy="<?= 96 - 86 * $lastDay['amount'] / $max ?>" r="4" fill="var(--stroke)"/>
          <?php endif; ?>
          <line class="chart-marker" x1="<?= $last ? 400 : 200 ?>" x2="<?= $last ? 400 : 200 ?>" y1="0" y2="100"/>
        </svg>
        <?php if ($last): ?>
          <div class="xs"><span><?= $days[0]['date'] ?></span><?php if ($last > 1): ?><span><?= $days[intdiv($last, 2)]['date'] ?></span><?php endif; ?><span><?= $lastDay['date'] ?></span></div>
          <input type="range" class="form-range mt-1" id="revenueDay" min="0" max="<?= $last ?>" value="<?= $last ?>" aria-label="Inspect daily revenue">
        <?php endif; ?>
        <output id="dailySales"><?= $lastDay['date'] ?> · <?= money($lastDay['amount']) ?> · <?= number_format($lastDay['orders']) ?> delivered</output>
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
