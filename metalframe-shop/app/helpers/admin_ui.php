<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../core/AdminDatabase.php';
require_admin();
date_default_timezone_set('Asia/Manila');

const EXPORT_DATE = 'Dec 12, 2026'; // when blkbox_db.sql was exported

function db()
{
  static $d = false;
  if ($d === false) {
    try { $d = AdminDatabase::connection((int) $_SESSION['admin_id']); } catch (Throwable $e) { $d = null; $GLOBALS['dberr'] = $e->getMessage(); }
  }
  return $d;
}
function q($sql, $p = [])
{
  $d = db();
  if (!$d) return null;
  try { $s = $d->prepare($sql); $s->execute($p); return $s->fetchAll(); } catch (Throwable $e) { return null; }
}
function money($v) { $v = (float) $v; return '$' . number_format($v, $v == floor($v) ? 0 : 2); }
function dims($s) { preg_match_all('/\d+/', (string) $s, $m); return $m[0] ? implode(' × ', $m[0]) : (string) $s; }
function tone($s) { return ['Pending' => 'pending', 'Processing' => 'processing', 'Shipped' => 'shipped', 'Delivered' => 'shipped'][$s] ?? 'cancelled'; }
function isav($v) { return $v === true || $v === 't' || $v === 1 || $v === '1'; }
function icon($n, $c = 'i') { return '<svg class="' . $c . '"><use href="#i-' . $n . '"/></svg>'; }

function catalog()   // [product_id, frame_type_id, frame, material, size_id, size, price, available]
{
  static $c = false;
  if ($c === false) {
    $r = q('SELECT * FROM public.fn_get_catalog(NULL, NULL, NULL, NULL, TRUE)');
    $c = $r === null ? [] : array_map('array_values', $r);
  }
  return $c;
}
function order_view($r)  // $r = [order_id, customer_id, order_date, status, total]
{
  $d = q('SELECT frame_name, size_label, quantity FROM public.fn_get_order_details(:i)', [':i' => $r[0]]) ?? [];
  $more = count($d) > 1 ? ' +' . (count($d) - 1) . ' more' : '';
  return ['id' => $r[0], 'cust' => $r[1], 'status' => $r[3], 'total' => $r[4],
          'print' => $d ? $d[0]['frame_name'] . ' · ' . dims($d[0]['size_label']) . $more : '—',
          'qty' => array_sum(array_column($d, 'quantity'))];
}
function order_table($orders)
{
  echo '<div class="tbl"><div class="ohead row g-0 d-none d-lg-flex"><span class="col-lg-1">Order ID</span><span class="col-lg-2">Customer</span><span class="col-lg-5">Print / size</span><span class="col-lg-1">Qty</span><span class="col-lg-1">Total</span><span class="col-lg-2 text-center">Status</span></div>';
  foreach ($orders as $o) {
    echo '<div class="orow row g-0 align-items-center">'
       . '<b class="col-6 col-lg-1 order-1 order-lg-0">#' . (int) $o['id'] . '</b>'
       . '<span class="c-cu col-12 col-lg-2 order-3 order-lg-0">Customer #' . (int) $o['cust'] . '</span>'
       . '<span class="c-pr col-12 col-lg-5 order-4 order-lg-0">' . h($o['print']) . '<i class="d-lg-none"> · Qty ' . (int) $o['qty'] . '</i></span>'
       . '<span class="col-lg-1 d-none d-lg-block order-lg-0">' . (int) $o['qty'] . '</span>'
       . '<b class="col-6 col-lg-1 order-2 order-lg-0 text-end text-lg-start">' . h(money($o['total'])) . '</b>'
       . '<span class="c-st col-12 col-lg-2 order-5 order-lg-0 d-flex justify-content-between justify-content-lg-center align-items-center"><em class="d-lg-none">Status</em><span class="pill ' . tone($o['status']) . '">' . h($o['status']) . '</span></span></div>';
  }
  if (!$orders) echo '<p class="empty">No orders match.</p>';
  echo '</div>';
}

function admin_head($page)
{
  $T = ['overview' => ['Overview', ''],
        'products' => ['Product inventory', 'Manage product price and availability by frame type and size.']];
  [$title, $sub] = $T[$page];
  $GLOBALS['unavail'] = array_values(array_filter(catalog(), fn($p) => !isav($p[7])));
  $cnt = count($GLOBALS['unavail']);
  $on = fn($k) => $page === $k ? ' on" aria-current="page' : '';
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> | BLKBOX Studio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></symbol>
</svg>
<div class="app d-block d-lg-grid">
  <aside class="rail d-none d-lg-flex">
    <a class="rail-logo" href="index.php"><img src="../assets/img/logo.png" alt="BLKBOX Studio"></a>
    <nav class="rail-nav" aria-label="Admin">
      <a class="rl<?= $on('overview') ?>" href="index.php" aria-label="Overview"><?= icon('grid') ?></a>
      <a class="rl<?= $on('products') ?>" href="products.php" aria-label="Products"><?= icon('cube') ?></a>
      <a class="rl" href="#" aria-label="Customers"><?= icon('user') ?></a>
      <button class="rl" type="button" data-panel aria-label="Settings" aria-expanded="false"><?= icon('sliders') ?></button>
    </nav>
    <a class="rl rail-out" href="logout.php" aria-label="Log out"><?= icon('out') ?></a>
  </aside>
  <main class="panel">
    <header class="topbar d-flex d-lg-none">
      <a class="brand" href="index.php"><img src="../assets/img/logo.png" alt=""><span>BLKBOX Studio</span></a>
      <div class="topact">
        <button class="bx bellm" type="button" data-open="m-avail" aria-label="Product availability"><?= icon('bell') ?><b><?= $cnt ?></b></button>
        <button class="bx" type="button" data-panel aria-expanded="false">Menu</button>
      </div>
    </header>
    <nav class="tabs d-grid d-lg-none" aria-label="Sections">
      <a class="bx<?= $on('overview') ?>" href="index.php">Overview</a><a class="bx<?= $on('products') ?>" href="products.php">Products</a>
    </nav>
    <div class="head d-block d-lg-flex">
      <div><h1><?= h($title) ?></h1><?php if ($sub): ?><p class="sub"><?= h($sub) ?></p><?php endif; ?></div>
      <div class="tools d-none d-lg-flex">
        <button class="chip" type="button" data-focus="q" aria-label="Search"><?= icon('search') ?></button>
        <button class="chip" type="button" data-open="m-avail" aria-label="Product availability"><?= icon('bell') ?></button>
        <button class="profile" type="button" data-panel aria-expanded="false"><span class="avatar">BS</span>BLKBOX Studio<?= icon('chev', 'i sm') ?></button>
      </div>
    </div>
    <?php if (!db()): ?><p class="notice" role="alert">Can't read the database. Check DB_ADMIN_USER and DB_ADMIN_PASS in .env and run database/admin_setup.sql.<?php if (!empty($GLOBALS['dberr'])): ?><br><small><?= h($GLOBALS['dberr']) ?></small><?php endif; ?></p><?php endif; ?>
<?php
}

function admin_foot($lead = '', $after = '')
{
  $un = $GLOBALS['unavail'] ?? [];
?>
    <?php if ($lead): ?><p class="count-line"><?= h($lead) ?></p><?php endif; ?>
    <p class="export">Database export · <?= h(EXPORT_DATE) ?></p>
    <?= $after ?>
  </main>
</div>
<dialog id="m-avail">
  <div class="dh"><h2>Product availability</h2><button class="x" type="button" data-close aria-label="Close">×</button></div>
  <p class="dp">Review products currently hidden from sale.</p>
  <?php if ($un): ?>
    <ul class="dlist"><?php foreach ($un as $p): ?><li><?= h($p[2] . ' · ' . dims($p[5])) ?></li><?php endforeach; ?></ul>
  <?php else: ?><p class="dp">All products in the catalog are available.</p><?php endif; ?>
  <a class="bx prim wide" href="products.php<?= $un ? '?f=unavailable' : '' ?>">View product inventory</a>
</dialog>
<div class="settings" id="settings" role="dialog" aria-label="Settings" hidden>
  <p class="s-title">Appearance</p>
  <div class="seg" role="group" aria-label="Theme"><button type="button" data-theme-set="light">Light</button><button type="button" data-theme-set="dark">Dark</button></div>
  <a class="s-out" href="logout.php">Log out</a>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
<?php
}
