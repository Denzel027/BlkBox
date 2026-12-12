<?php
require_once __DIR__ . '/../../app/helpers/admin_auth.php';
require_once __DIR__ . '/../../app/core/AdminDatabase.php';
require_admin();
date_default_timezone_set('Asia/Manila');

function qrows($db, $sql, $params = [])
{
  if (!$db) return null;
  try { $s = $db->prepare($sql); $s->execute($params); return $s->fetchAll(); }
  catch (Throwable $e) { return null; }
}
function money($v) { $v = (float) $v; return '$' . number_format($v, $v == floor($v) ? 0 : 2); }
function initials($n) { $p = preg_split('/\s+/', trim($n)); return strtoupper(substr($p[0], 0, 1) . (isset($p[1]) ? substr($p[1], 0, 1) : '')); }
function pill($s)
{
  $m = ['Processing' => ['In production', 'blue'], 'Pending' => ['Ready to ship', 'green'], 'Shipped' => ['Shipped', 'green'],
        'Delivered' => ['Delivered', 'green'], 'Cancelled' => ['Cancelled', 'grey']];
  return $m[$s] ?? [$s, 'grey'];
}

try { $db = AdminDatabase::connection((int) $_SESSION['admin_id']); } catch (Throwable $e) { $db = null; }
$today = date('Y-m-d');

$summary  = qrows($db, 'SELECT * FROM public.fn_dashboard_summary()');
$byStatus = qrows($db, 'SELECT * FROM public.fn_orders_by_status()');
$sales    = qrows($db, 'SELECT sale_date, revenue FROM public.fn_sales_report(CAST(:f AS date), CAST(:t AS date))',
                  [':f' => date('Y-m-d', strtotime('-5 years')), ':t' => $today]);
$recent   = qrows($db, 'SELECT * FROM public.fn_search_orders(NULL::text, NULL::date, NULL::date, NULL::integer, 4, 0)');
$sample   = ($summary === null || $byStatus === null || $sales === null || $recent === null);

$counts = [];
foreach ($byStatus ?? [] as $r) $counts[$r['status']] = (int) $r['orders_count'];
$totalOrders  = $summary ? (int) $summary[0]['total_orders'] : 124;
$inProduction = $byStatus !== null ? ($counts['Processing'] ?? 0) : 18;
$readyToShip  = $summary ? (int) $summary[0]['pending_orders'] : 12;   // Pending = awaiting dispatch
$waitingOnImages = 4;                                                   // placeholder: no matching data in the database

if ($sales !== null) {
  $series = array_map(fn($r) => [$r['sale_date'], (float) $r['revenue']], $sales);
} else {
  $vals = [560, 600, 590, 640, 620, 680, 700, 690, 740, 780, 830, 1030];
  $series = [];
  foreach ($vals as $i => $v) $series[] = [date('Y-m-d', strtotime('-' . (11 - $i) . ' days')), $v];
}

$orders = [];
if ($recent !== null) {
  foreach ($recent as $r) {
    $v = array_values($r);                                  // order_id, customer_id, name, date, status, total
    $d = qrows($db, 'SELECT frame_name, size_label, quantity FROM public.fn_get_order_details(:id)', [':id' => $v[0]]) ?? [];
    $orders[] = ['id' => $v[0], 'name' => $v[2], 'status' => $v[4], 'total' => $v[5],
                 'print' => $d ? $d[0]['frame_name'] . ' · ' . $d[0]['size_label'] : '—',
                 'qty' => $d ? array_sum(array_column($d, 'quantity')) : 0];
  }
} else {
  $orders = [
    ['id' => 1048, 'name' => 'Olivia Martin', 'status' => 'Processing', 'total' => 90, 'print' => 'Premium · 16 × 20 in', 'qty' => 1],
    ['id' => 1047, 'name' => 'Noah Williams', 'status' => 'Pending',    'total' => 90, 'print' => 'Regular · 12 × 16 in', 'qty' => 2],
    ['id' => 1046, 'name' => 'Emma Wilson',   'status' => 'Processing', 'total' => 65, 'print' => 'Premium · 12 × 16 in', 'qty' => 1],
    ['id' => 1045, 'name' => 'Liam Brown',    'status' => 'Shipped',    'total' => 25, 'print' => 'Regular · 8 × 10 in',  'qty' => 1],
  ];
}
$ranges = ['1D', '1W', '1M', '3M', '1Y', 'ALL'];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Overview | BLKBOX Studio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/admin.css" rel="stylesheet">
  <script>try{document.documentElement.dataset.theme=localStorage.getItem('bx-theme')||'light'}catch(e){}</script>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/></symbol>
  <symbol id="i-cube" viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-4 4-6 7.5-6s6.7 2 7.5 6"/></symbol>
  <symbol id="i-sliders" viewBox="0 0 24 24"><path d="M4 8h9M17 8h3M4 16h3M11 16h9"/><circle cx="15" cy="8" r="2"/><circle cx="9" cy="16" r="2"/></symbol>
  <symbol id="i-out" viewBox="0 0 24 24"><path d="M9 4H5v16h4M15 8l4 4-4 4M19 12H9"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></symbol>
  <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 1112 0v5l1.5 2h-15L6 16zM10 20.5a2 2 0 004 0"/></symbol>
  <symbol id="i-print" viewBox="0 0 24 24"><path d="M7 9V4h10v5M7 17H4.5V9h15v8H17M7 14h10v6H7z"/></symbol>
  <symbol id="i-truck" viewBox="0 0 24 24"><path d="M3 6h11v11H3zM14 9.5h4l3 3.5v4h-7"/><circle cx="7.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M7 17L17 7M9 7h8v8"/></symbol>
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></symbol>
  <symbol id="i-dots" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></symbol>
</svg>

<div class="app">
  <aside class="rail">
    <a class="rail-logo" href="index.php"><img src="../assets/img/logo.png" alt="BLKBOX Studio"></a>
    <nav class="rail-nav" aria-label="Admin">
      <a class="rail-link is-active" href="index.php" aria-label="Overview" aria-current="page"><svg class="i"><use href="#i-grid"/></svg></a>
      <a class="rail-link" href="#" aria-label="Inventory"><svg class="i"><use href="#i-cube"/></svg></a>
      <a class="rail-link" href="#" aria-label="Customers"><svg class="i"><use href="#i-user"/></svg></a>
      <button class="rail-link" type="button" data-panel aria-label="Settings" aria-expanded="false"><svg class="i"><use href="#i-sliders"/></svg></button>
    </nav>
    <a class="rail-link rail-out" href="logout.php" aria-label="Log out"><svg class="i"><use href="#i-out"/></svg></a>
  </aside>

  <main class="panel">
    <header class="topbar">
      <a class="brand" href="index.php"><img src="../assets/img/logo.png" alt=""><span>BLKBOX Studio</span></a>
      <button class="btn-out" type="button" data-panel aria-expanded="false">Menu</button>
    </header>
    <nav class="tabs" aria-label="Sections">
      <a class="is-active" href="index.php" aria-current="page">Overview</a><a href="#">Inventory</a>
    </nav>

    <div class="head">
      <div><h1>Overview</h1><p class="lead">Review revenue, production, and recent orders.</p></div>
      <div class="tools">
        <button class="chip-btn" type="button" aria-label="Search"><svg class="i"><use href="#i-search"/></svg></button>
        <button class="chip-btn has-dot" type="button" aria-label="Notifications"><svg class="i"><use href="#i-bell"/></svg></button>
        <button class="profile" type="button" data-panel aria-expanded="false"><span class="avatar">BS</span>BLKBOX Studio<svg class="i sm"><use href="#i-chev"/></svg></button>
      </div>
    </div>

    <?php if ($sample): ?>
      <p class="notice" role="status">Showing sample numbers because the database couldn't be read. Check DB_ADMIN_USER in .env and run database/admin_setup.sql.</p>
    <?php endif; ?>

    <div class="row1">
      <section>
        <h2 class="only-d">Revenue</h2>
        <div class="rev">
          <button class="more only-d" type="button" aria-label="Revenue options"><svg class="i fill"><use href="#i-dots"/></svg></button>
          <p class="rev-label" id="revLabel">Revenue this month</p>
          <p class="rev-total" id="revTotal">$0</p>
          <div class="plot" id="plot">
            <svg viewBox="0 0 450 120" preserveAspectRatio="none" aria-hidden="true"><path class="area" id="area"/><path class="line" id="line"/></svg>
            <i class="vline" id="vline"></i><i class="dot" id="dot"></i><span class="tip" id="tip"></span>
          </div>
          <div class="ranges" role="group" aria-label="Revenue range">
            <?php foreach ($ranges as $r): ?><button type="button" data-range="<?= $r ?>" aria-pressed="<?= $r === '1M' ? 'true' : 'false' ?>"><?= $r ?></button><?php endforeach; ?>
          </div>
        </div>
      </section>

      <section>
        <div class="sec-head"><h2>Production</h2><button class="plain only-d" type="button" aria-label="Production settings"><svg class="i"><use href="#i-sliders"/></svg></button></div>
        <div class="cards">
          <article class="pcard c1"><button class="more only-d" type="button" aria-label="Options"><svg class="i fill"><use href="#i-dots"/></svg></button>
            <b class="num"><?= number_format($totalOrders) ?></b><p class="ttl">Total orders</p><p class="sub">All time</p>
            <div class="foot"><span class="ib"><svg class="i"><use href="#i-cube"/></svg></span><a class="go" href="#" aria-label="View all orders"><svg class="i"><use href="#i-arrow"/></svg></a></div></article>
          <article class="pcard c2"><button class="more only-d" type="button" aria-label="Options"><svg class="i fill"><use href="#i-dots"/></svg></button>
            <b class="num"><?= number_format($inProduction) ?></b><p class="ttl">In production</p><p class="sub">Orders in progress</p>
            <div class="foot"><span class="ib"><svg class="i"><use href="#i-print"/></svg></span><a class="go" href="#" aria-label="View orders in production"><svg class="i"><use href="#i-arrow"/></svg></a></div></article>
          <article class="pcard c3"><button class="more only-d" type="button" aria-label="Options"><svg class="i fill"><use href="#i-dots"/></svg></button>
            <b class="num"><?= number_format($readyToShip) ?></b><p class="ttl">Ready to ship</p><p class="sub">Awaiting dispatch</p>
            <div class="foot"><span class="ib"><svg class="i"><use href="#i-truck"/></svg></span><a class="go" href="#" aria-label="View orders ready to ship"><svg class="i"><use href="#i-arrow"/></svg></a></div></article>
        </div>
      </section>
    </div>

    <div class="row2">
      <section>
        <div class="sec-head">
          <h2>Recent orders</h2>
          <div class="acts only-d">
            <a class="btn-out" href="#">View all orders <svg class="i sm"><use href="#i-arrow"/></svg></a>
            <label class="sel"><select id="statusFilter" aria-label="Filter by status">
              <option value="">All statuses</option><option>In production</option><option>Ready to ship</option><option>Shipped</option><option>Delivered</option><option>Cancelled</option>
            </select><svg class="i sm"><use href="#i-chev"/></svg></label>
          </div>
        </div>
        <div class="thead only-d" aria-hidden="true"><span>Customer</span><span>Print / size</span><span>Qty</span><span>Total</span><span>Status</span><span></span></div>
        <ul class="olist">
          <?php foreach ($orders as $o): [$label, $tone] = pill($o['status']); ?>
          <li class="order" data-status="<?= h($label) ?>">
            <div class="who"><span class="av"><?= h(initials($o['name'])) ?></span><div><b><?= h($o['name']) ?></b><small>#BX-<?= (int) $o['id'] ?></small></div></div>
            <span class="meta"><?= h($o['print']) ?><span class="mq"> · Qty <?= (int) $o['qty'] ?></span></span>
            <span class="qty"><?= (int) $o['qty'] ?></span>
            <span class="amt"><?= h(money($o['total'])) ?></span>
            <span class="pill <?= $tone ?>"><?= h($label) ?></span>
            <a class="go only-d" href="#" aria-label="View order <?= (int) $o['id'] ?>"><svg class="i"><use href="#i-arrow"/></svg></a>
            <a class="btn-out view only-m" href="#">View order</a>
          </li>
          <?php endforeach; ?>
        </ul>
        <a class="btn-out wide only-m" href="#">View all orders</a>
      </section>

      <aside class="wait">
        <h3><span class="count"><?= (int) $waitingOnImages ?> orders</span> are waiting on images</h3>
        <p class="only-d">Customers still need to upload their images. Review them to keep production on schedule.</p>
        <p class="only-m">Review pending uploads to keep production on schedule.</p>
        <a class="btn-wait" href="#">Open inventory</a>
        <svg class="deco only-d" viewBox="0 0 120 150" aria-hidden="true"><rect x="40" y="30" width="110" height="150" rx="22" transform="rotate(-12 40 30)"/><rect x="62" y="62" width="110" height="150" rx="22" transform="rotate(-12 62 62)"/></svg>
      </aside>
    </div>
  </main>
</div>

<div class="settings" id="settings" role="dialog" aria-label="Settings" hidden>
  <p class="s-title">Appearance</p>
  <div class="seg" role="group" aria-label="Theme">
    <button type="button" data-theme-set="light">Light</button><button type="button" data-theme-set="dark">Dark</button>
  </div>
  <a class="s-out" href="logout.php">Log out</a>
</div>

<script>window.BX = <?= json_encode(['series' => $series, 'today' => $today]) ?>;</script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
