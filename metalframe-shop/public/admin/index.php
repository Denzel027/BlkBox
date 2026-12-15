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
$totalRevenue = array_sum(array_column($days, 'amount'));
$mode = ($_GET['mode'] ?? '') === 'daily' ? 'daily' : 'cumulative';
if ($mode === 'cumulative') {
    $amount = $delivered = 0;
    foreach ($days as $i => $day) {
        $days[$i]['amount'] = $amount += $day['amount'];
        $days[$i]['orders'] = $delivered += $day['orders'];
    }
}
$reportLink = fn($period, $view) => '?' . http_build_query(['range' => $period, 'mode' => $view, 'end' => $end->format('Y-m-d')]);
$last = count($days) - 1;
$peak = max(array_column($days, 'amount'));
$unit = 10 ** floor(log10($peak ?: 1));
$max = ceil(($peak ?: 1) / $unit) * $unit;
$scale = $max >= 1000000 ? 1000000 : ($max >= 1000 ? 1000 : 1);
$suffix = [1 => '', 1000 => 'K', 1000000 => 'M'][$scale];
$ticks = $last < 5 ? range(0, $last) : [0, (int)round($last / 2), $last];
if ($last >= 8) $ticks = [0, (int)round($last / 4), (int)round($last / 2), (int)round(3 * $last / 4), $last];
$points = [];
foreach ($days as $i => $day) {
    $points[] = ($last ? round(400 * $i / $last, 2) : 200) . ' ' . round(100 - 100 * $day['amount'] / $max, 3);
}
$line = 'M' . implode(' L', $points);
$lastDay = $days[$last];

$orders = [];
foreach (q('SELECT * FROM public.fn_admin_find_orders(NULL::text, NULL::text, 4, 0)') ?? [] as $r) $orders[] = order_view(array_values($r));

admin_head('overview');
?>
    <nav class="tiles6 row row-cols-2 row-cols-sm-3 row-cols-xl-6 g-2 mt-3" aria-label="All-time orders by status">
      <?php foreach (['Total orders', 'Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $status):
        $all = $status === 'Total orders'; ?>
        <div class="col">
          <a class="metric <?= strtolower(explode(' ', $status)[0]) ?>" href="orders.php<?= $all ? '' : '?status=' . $status ?>">
            <span><?= $status ?></span>
            <strong><?= number_format($all ? array_sum($counts) : ($counts[$status] ?? 0)) ?></strong>
          </a>
        </div>
      <?php endforeach; ?>
    </nav>
    <section class="rev mt-3" aria-labelledby="revenueTitle">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h2 id="revenueTitle">Delivered revenue</h2>
          <p class="big fs-2"><?= h(money($totalRevenue)) ?></p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <nav class="chart-periods" aria-label="Revenue period">
            <?php foreach ($ranges as $key => $label): ?>
              <a href="<?= h($reportLink($key, $mode)) ?>" aria-label="<?= h($label) ?>" <?= (string)$key === $range ? 'aria-current="true"' : '' ?>><?= $key === 'month' ? 'Month to date' : $key . 'D' ?></a>
            <?php endforeach; ?>
          </nav>
          <form method="get" class="chart-date">
            <input type="hidden" name="range" value="<?= h($range) ?>">
            <input type="hidden" name="mode" value="<?= $mode ?>">
            <label for="reportEnd">Ending</label>
            <input id="reportEnd" type="date" name="end" min="1900-01-01" max="<?= $today->format('Y-m-d') ?>" value="<?= $end->format('Y-m-d') ?>" required>
            <button type="submit" class="bx prim">Apply</button>
          </form>
        </div>
      </div>
      <div class="report-meta d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <span><?= $start->format('M j, Y') ?> – <?= $end->format('M j, Y') ?> · Pacific time</span>
        <nav class="chart-periods" aria-label="Revenue view">
          <?php foreach (['cumulative', 'daily'] as $view): ?>
            <a href="<?= h($reportLink($range, $view)) ?>" <?= $view === $mode ? 'aria-current="true"' : '' ?>><?= ucfirst($view) ?></a>
          <?php endforeach; ?>
        </nav>
      </div>
      <?php if (!$sales): ?><p class="small">No deliveries during this period.</p><?php endif; ?>
      <div class="plot">
        <?php foreach ([0, 0.5, 1] as $fraction): ?>
          <div class="axis-rule" style="top:<?= (1 - $fraction) * 100 ?>%"><span><?= $fraction ? money($max * $fraction / $scale) . $suffix : '$0' ?></span></div>
        <?php endforeach; ?>
        <svg id="revenueChart" class="chart" viewBox="0 0 400 100" preserveAspectRatio="none" role="img" aria-label="<?= ucfirst($mode) ?> delivered revenue" data-days="<?= h(json_encode($days)) ?>">
          <defs>
            <linearGradient id="salesFill" x1="0" y1="0" x2="0" y2="1">
              <stop stop-color="currentColor" stop-opacity=".26"/>
              <stop offset="1" stop-color="currentColor" stop-opacity=".025"/>
            </linearGradient>
          </defs>
          <?php if ($last): ?>
            <path fill="url(#salesFill)" d="<?= $line ?> L400 100 L0 100 Z"/><path class="line" d="<?= $line ?>"/>
          <?php else: ?>
            <path class="line" d="M194 <?= 100 - 100 * $lastDay['amount'] / $max ?> h12"/>
          <?php endif; ?>
          <line class="chart-marker" x1="<?= $last ? 400 : 200 ?>" x2="<?= $last ? 400 : 200 ?>" y1="0" y2="100"/>
        </svg>
        <?php if ($last): ?>
          <input type="range" id="revenueDay" min="0" max="<?= $last ?>" value="<?= $last ?>" aria-label="Inspect <?= $mode ?> revenue">
        <?php endif; ?>
      </div>
      <div class="xs">
        <?php foreach ($ticks as $tick): ?>
          <span style="left:<?= $last ? round(100 * $tick / $last, 2) : 50 ?>%"><?= $days[$tick]['date'] ?></span>
        <?php endforeach; ?>
      </div>
      <output id="dailySales"><?= $lastDay['date'] ?> · <?= money($lastDay['amount']) ?> · <?= number_format($lastDay['orders']) ?> delivered</output>
    </section>
    <div class="sec-head flex-wrap gap-2"><h2>Recent orders</h2><a class="bx" href="orders.php">View all orders</a></div>
    <?php order_table($orders); ?>
<?php admin_foot();
