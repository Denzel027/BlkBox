<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../core/AdminDatabase.php';
require_admin();
date_default_timezone_set('Asia/Manila');

function db(): PDO
{
  return AdminDatabase::connection((int) $_SESSION['admin_id']);
}

function q($sql, $params = []): array
{
  $stmt = db()->prepare($sql);
  $stmt->execute($params);
  return $stmt->fetchAll();
}

set_exception_handler(function (Throwable $error) {
  error_log('Admin request failed: ' . $error->getMessage());
  if (!headers_sent()) http_response_code(503);
  $message = match ((string)$error->getCode()) {
    '42883' => 'A database function is missing. Check the dashboard migrations.',
    '42501' => 'The dashboard database account lacks permission.',
    default => 'Dashboard data is unavailable. Check the database connection and server log.'
  };
  if (basename($_SERVER['SCRIPT_NAME']) === 'product_action.php') {
    echo json_encode(['ok' => false, 'msg' => $message]);
  } else {
    echo '<p class="notice" role="alert">' . h($message) . '</p>';
    echo '<form method="post" action="../logout.php"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '"><button>Log out</button></form>';
  }
});

function money($v) { $v = (float) $v; return '$' . number_format($v, $v == floor($v) ? 0 : 2); }
function dims($s) { preg_match_all('/\d+/', (string) $s, $m); return $m[0] ? implode(' × ', $m[0]) : (string) $s; }
function tone($s) { return ['Pending' => 'pending', 'Processing' => 'processing', 'Shipped' => 'shipped', 'Delivered' => 'shipped'][$s] ?? 'cancelled'; }
function isav($v) { return $v === true || $v === 't' || $v === 1 || $v === '1'; }
function icon($n, $c = 'i') { return '<svg class="' . $c . '"><use href="#i-' . $n . '"/></svg>'; }

function catalog()   // [product_id, frame_type_id, frame, material, size_id, size, price, available]
{
  static $c = false;
  if ($c === false) {
    $c = array_map('array_values', q('SELECT * FROM public.fn_get_catalog(NULL, NULL, NULL, NULL, TRUE)'));
  }
  return $c;
}
function order_view($r)  // $r = [order_id, customer_id, order_date, status, total]
{
  $d = q('SELECT frame_name, size_label, quantity, line_total FROM public.fn_get_order_details(:i)', [':i' => $r[0]]) ?? [];
  $payment = q('SELECT * FROM public.fn_fulfillment(?)', [$r[0]])[0];
  $more = count($d) > 1 ? ' +' . (count($d) - 1) . ' more' : '';
  return ['items' => $d, 'tracking' => $payment['tracking_number'], 'address' => $payment['address'], 'payment' => $payment['payment_status'], 'capture' => $payment['capture_id'], 'id' => $r[0], 'cust' => $r[1], 'status' => $r[3], 'total' => $r[4],
          'print' => $d ? $d[0]['frame_name'] . ' · ' . dims($d[0]['size_label']) . $more : '—',
          'qty' => array_sum(array_column($d, 'quantity'))];
}
function order_table($orders, $editable = false)
{
  ?>
  <div class="tbl">
    <div class="ohead row g-0 d-none d-lg-flex px-2">
      <span class="col-2">Order ID</span><span class="col-2">Customer</span>
      <span class="col-3">Print / size</span><span class="col-2 text-end">Total</span>
      <span class="col-2 text-center">Status</span><span class="col-1 text-end">Details</span>
    </div>
    <?php foreach ($orders as $o): $id = (int)$o['id']; ?>
      <div class="orow row g-0 px-2 py-3 py-lg-2 align-items-center">
        <b class="col-6 col-lg-2">#<?= $id ?></b>
        <span class="col-6 col-lg-2 text-end text-lg-start">Customer #<?= (int)$o['cust'] ?>
          <?php if ($o['payment'] !== 'Historical'): ?>
            <small class="d-block muted m-0">Payment · <?= h($o['payment']) ?></small>
          <?php endif; ?>
        </span>
        <span class="col-8 col-lg-3 my-2 my-lg-0 text-break"><?= h($o['print']) ?>
          <small class="d-block muted m-0">Qty <?= (int)$o['qty'] ?></small>
        </span>
        <b class="col-4 col-lg-2 text-end"><?= h(money($o['total'])) ?></b>
        <span class="col-6 col-lg-2 text-lg-center"><span class="pill <?= tone($o['status']) ?>"><?= h($o['status']) ?></span></span>
        <div class="col-6 col-lg-1 text-end">
          <button class="bx px-2" type="button" data-open="order-<?= $id ?>" aria-haspopup="dialog" aria-label="View order #<?= $id ?>">View</button>
        </div>
      </div>
      <?php order_dialog($o, $editable); ?>
    <?php endforeach; ?>
    <?php if (!$orders): ?><p class="empty">No orders match. Try clearing the search or selecting All orders.</p><?php endif; ?>
  </div>
  <?php
}

function order_dialog($o, $editable)
{
  $id = (int)$o['id'];
  $next = ['Pending' => 'Processing', 'Processing' => 'Shipped', 'Shipped' => 'Delivered'][$o['status']] ?? null;
  $cleared = in_array($o['payment'], ['Paid','Historical'], true);
  ?>
  <dialog id="order-<?= $id ?>" aria-labelledby="order-title-<?= $id ?>">
    <div class="dh">
      <h2 id="order-title-<?= $id ?>">Order #<?= $id ?></h2>
      <button class="x" type="button" data-close aria-label="Close order details">×</button>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2 justify-content-between my-3">
      <span>Customer #<?= (int)$o['cust'] ?></span>
      <span class="pill <?= tone($o['status']) ?>"><?= h($o['status']) ?></span>
    </div>
    <?php foreach ($o['items'] as $item): ?>
      <div class="d-flex justify-content-between gap-2 py-2 border-top">
        <span class="text-break"><?= (int)$item['quantity'] ?> × <?= h($item['frame_name']) ?> · <?= h(dims($item['size_label'])) ?></span>
        <span><?= h(money($item['line_total'])) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="d-flex justify-content-between py-2 border-top fw-semibold">
      <span>Total</span><span><?= h(money($o['total'])) ?> USD</span>
    </div>
    <dl class="row g-2 small text-break my-2">
      <dt class="col-sm-4">Payment</dt><dd class="col-sm-8"><?= h($o['payment']) ?></dd>
      <?php if ($o['capture']): ?><dt class="col-sm-4">Capture ID</dt><dd class="col-sm-8"><?= h($o['capture']) ?></dd><?php endif; ?>
      <?php if ($o['address']): ?><dt class="col-sm-4">Deliver to</dt><dd class="col-sm-8"><?= h($o['address']) ?></dd><?php endif; ?>
      <?php if ($o['tracking']): ?><dt class="col-sm-4">Tracking</dt><dd class="col-sm-8"><?= h($o['tracking']) ?></dd><?php endif; ?>
    </dl>
    <?php if ($o['payment'] === 'Paid' && $o['status'] !== 'Cancelled'): ?>
      <a class="bx mt-2" href="packing-slip.php?order=<?= $id ?>" target="_blank" rel="noopener">Print packing slip</a>
    <?php endif; ?>
    <?php if (!$editable): ?>
      <a class="bx prim mt-2" href="orders.php?q=%23<?= $id ?>">Open in orders</a>
    <?php elseif ($next && !$cleared): ?>
      <p class="warn">Waiting for payment confirmation before production.</p>
    <?php elseif ($next): ?>
      <?php foreach ($next === 'Delivered' ? ['Tracking','Delivered'] : [$next] as $action):
        $correct = $action === 'Tracking';
        if ($correct) echo '<details class="mt-3"><summary>Correct tracking number</summary>'; ?>
        <form method="post" class="mt-3">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="order_id" value="<?= $id ?>">
          <?php if ($action === 'Shipped' || $correct): ?>
            <label>Courier tracking number
              <input type="text" class="form-control mb-2" name="tracking" inputmode="numeric" pattern="[0-9]{3,50}" minlength="3" maxlength="50" value="<?= h($o['tracking']) ?>" title="Enter 3–50 digits only" required>
              <small class="fw-normal" aria-live="polite">Use 3–50 digits only, including any leading zeros.</small>
            </label>
          <?php endif; ?>
          <button class="bx prim w-100" name="status" value="<?= $action ?>"><?= $correct ? 'Save tracking' : 'Mark as ' . $action ?></button>
        </form>
        <?php if ($correct) echo '</details>'; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </dialog>
  <?php
}

function admin_page(int $size, callable $fetch, ?int $total = null): array
{
  $requested = $_GET['page'] ?? 1;
  $page = max(1, min(10000000, filter_var($requested, FILTER_VALIDATE_INT) ?: 1));
  $last = $total === null ? null : max(1, (int)ceil($total / $size));
  if ($last !== null) {
    $page = $requested === 'last' ? $last : min($last, $page);
  }
  $rows = $fetch(($page - 1) * $size);
  if ($last === null && ($requested === 'last' || ($page > 1 && !$rows))) {
    $low = 1;
    $high = 2;
    while ($high < 10000000 && $fetch(($high - 1) * $size)) {
      $low = $high;
      $high = min(10000000, $high * 2);
    }
    while ($high > $low + 1) {
      $mid = intdiv($low + $high, 2);
      if ($fetch(($mid - 1) * $size)) $low = $mid;
      else $high = $mid;
    }
    $page = $last = $low;
    $rows = $fetch(($page - 1) * $size);
  }
  $next = count($rows) > $size;
  return [array_slice($rows, 0, $size), $page, $next, $next ? $last : $page];
}

function admin_pager(int $page, bool $next, ?int $last, callable $link)
{
  $button = function ($label, $target, $enabled) use ($link) {
    if ($enabled) echo '<a class="bx" href="' . h($link($target)) . '">' . $label . '</a>';
    else echo '<span class="bx" aria-disabled="true">' . $label . '</span>';
  };
  echo '<nav class="pager" aria-label="Results pages">';
  $button('First', 1, $page > 1);
  $button('Previous', $page - 1, $page > 1);
  echo '<span aria-current="page">Page ' . number_format($page) . ($last ? ' of ' . number_format($last) : '') . '</span>';
  $button('Next', $page + 1, $next);
  $button('Last', 'last', $next);
  echo '</nav>';
}

function admin_head($page)
{
  $T = ['overview' => ['Overview', ''],
        'orders' => ['All orders', ''],
        'audit' => ['Audit log', 'Order, payment, account and inventory changes · Manila time'],
        'products' => ['Product inventory', 'Manage product price and availability by frame type and size.']];
  [$title, $sub] = $T[$page];
  $on = fn($k) => $page === $k ? ' on" aria-current="page' : '';
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/png" href="../assets/img/logo.png">
  <title><?= h($title) ?> | BLKBOX Studio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/admin.css') ?>" rel="stylesheet">
  <script>try{document.documentElement.dataset.theme=localStorage.getItem('bx-theme')||'light'}catch(e){}</script>
</head>
<body data-expires="<?= min($_SESSION['admin_since'] + 28800, $_SESSION['admin_seen'] + 900) - time() ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/></symbol>
  <symbol id="i-cube" viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-4 4-6 7.5-6s6.7 2 7.5 6"/></symbol>
  <symbol id="i-sliders" viewBox="0 0 24 24"><path d="M4 8h9M17 8h3M4 16h3M11 16h9"/><circle cx="15" cy="8" r="2"/><circle cx="9" cy="16" r="2"/></symbol>
  <symbol id="i-out" viewBox="0 0 24 24"><path d="M9 4H5v16h4M15 8l4 4-4 4M19 12H9"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></symbol>
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></symbol>
</svg>
<div class="app d-block d-lg-grid">
  <aside class="rail d-none d-lg-flex">
    <a class="rail-logo" href="index.php"><img src="../assets/img/logo.png" alt="BLKBOX Studio"></a>
    <nav class="rail-nav" aria-label="Admin">
      <a class="rl<?= $on('overview') ?>" href="index.php" aria-label="Overview"><?= icon('grid') ?></a>
      <a class="rl<?= $on('orders') ?>" href="orders.php" aria-label="Orders"><?= icon('sliders') ?></a>
      <a class="rl<?= $on('products') ?>" href="products.php" aria-label="Products"><?= icon('cube') ?></a>
      <a class="rl<?= $on('audit') ?>" href="audit.php" title="Audit log" aria-label="Audit log"><?= icon('user') ?></a>
    </nav>
  </aside>
  <main class="panel px-3 pb-4 p-lg-4 p-xl-5 my-lg-2 me-lg-2">
    <header class="topbar gap-2 flex-wrap d-flex d-lg-none">
      <a class="brand flex-shrink-1" href="index.php"><img src="../assets/img/logo.png" alt=""><span class="d-none d-sm-inline">BLKBOX Studio</span></a>
      <button class="bx" type="button" data-panel aria-expanded="false">Menu</button>
    </header>
    <nav class="tabs d-flex flex-wrap gap-2 d-lg-none" aria-label="Sections">
      <a class="bx<?= $on('overview') ?>" href="index.php">Overview</a><a class="bx<?= $on('orders') ?>" href="orders.php">Orders</a><a class="bx<?= $on('products') ?>" href="products.php">Products</a><a class="bx<?= $on('audit') ?>" href="audit.php">Audit log</a>
    </nav>
    <div class="head mt-4 mt-lg-0 d-block d-lg-flex">
      <div><h1><?= h($title) ?></h1><?php if ($sub): ?><p class="sub"><?= h($sub) ?></p><?php endif; ?></div>
      <button class="profile d-none d-lg-flex text-truncate" type="button" data-panel aria-expanded="false"><span class="avatar"><?= h(strtoupper(substr($_SESSION['admin_name'], 0, 1))) ?></span><?= h($_SESSION['admin_name']) ?><?= icon('chev', 'i sm') ?></button>
    </div>
<?php
}

function admin_foot($lead = '', $after = '')
{
?>
    <?php if ($lead): ?><p class="count-line"><?= h($lead) ?></p><?php endif; ?>
    <?= $after ?>
  </main>
</div>
<div class="settings" id="settings" role="dialog" aria-label="Settings" hidden>
  <p class="s-title">Appearance</p>
  <div class="seg" role="group" aria-label="Theme"><button type="button" data-theme-set="light">Light</button><button type="button" data-theme-set="dark">Dark</button></div>
  <form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button type="submit" class="s-out">Log out</button></form>
</div>
<?php require __DIR__ . '/../../public/shared/back-to-top.php'; ?>
<script src="../assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/admin.js') ?>"></script>
</body>
</html>
<?php
}
