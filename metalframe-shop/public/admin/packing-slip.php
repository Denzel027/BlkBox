<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$id = filter_input(INPUT_GET, 'order', FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
$order = $id ? (q("SELECT s.order_date, s.customer_name, s.phone, s.ship_to, f.tracking_number
    FROM public.fn_get_order_summary(?) s
    CROSS JOIN LATERAL public.fn_fulfillment(s.order_id) f
    WHERE f.payment_status = 'Paid' AND s.status <> 'Cancelled'", [$id])[0] ?? null) : null;
if (!$order) {
    http_response_code(404);
    exit('A packing slip is available only for a confirmed, paid order. <a href="orders.php">Back to orders</a>');
}
$items = q('SELECT frame_name, material, size_label, quantity FROM public.fn_get_order_details(?)', [$id]);
if (!$items) {
    http_response_code(409);
    exit('No prints found. Check the order before packing. <a href="orders.php">Back to orders</a>');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/png" href="../assets/img/logo.png">
  <title>BLKBOX packing slip #<?= $id ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @page { margin: 16mm; }
    body { max-width: 820px; margin: auto; color: #15181b; font: 11pt/1.5 Arial, sans-serif; overflow-wrap: anywhere; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 10px 5px; text-align: left; border-bottom: 1px solid #b6b6b6; }
    tr, footer { break-inside: avoid; }
    .tick { display: inline-block; width: 16px; height: 16px; border: 1.5px solid; }
    .logo { background: #15181b; border-radius: 50%; }
  </style>
</head>
<body>
  <main class="p-3 p-md-4">
    <div class="d-flex d-print-none justify-content-between align-items-center mb-4">
      <a href="orders.php?q=%23<?= $id ?>">Back to order</a>
      <button type="button" class="btn btn-dark" onclick="window.print()">Print or save PDF</button>
    </div>
    <header class="d-flex flex-wrap gap-2 justify-content-between align-items-center border-bottom border-dark pb-3">
      <div class="d-flex align-items-center gap-2">
        <img class="logo" width="48" height="48" src="../assets/img/logo.png" alt="">
        <strong>BLKBOX PRINT LLC</strong>
      </div>
      <div><h1 class="h3 mb-0">Packing slip</h1>Order #<?= $id ?></div>
    </header>
    <section class="row my-4 g-3">
      <div class="col-sm-6">
        <h2 class="h6 text-uppercase">Deliver to</h2>
        <strong><?= h($order['customer_name']) ?></strong><br>
        <?= h($order['ship_to']) ?>
        <?php if ($order['phone']): ?><br><?= h($order['phone']) ?><?php endif; ?>
      </div>
      <div class="col-sm-6">
        <h2 class="h6 text-uppercase">Order date</h2>
        <?= h(date('F j, Y', strtotime($order['order_date']))) ?>
        <?php if ($order['tracking_number']): ?>
          <div class="mt-2">Tracking #<?= h($order['tracking_number']) ?></div>
        <?php endif; ?>
      </div>
    </section>
    <table aria-label="Print checklist">
      <thead><tr><th>Print</th><th>Size (in)</th><th>Qty</th><th>Packed</th></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= h($item['frame_name']) ?><br><small><?= h($item['material']) ?></small></td>
          <td><?= h(dims($item['size_label'])) ?></td>
          <td><?= (int)$item['quantity'] ?></td>
          <td><span class="tick"></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <footer class="mt-3">
      <p class="fw-bold text-end">Total prints &nbsp; <?= (int)array_sum(array_column($items, 'quantity')) ?></p>
      <p class="mt-4">Prepared by <strong><?= h($_SESSION['admin_name']) ?></strong></p>
      <p>Checked by _______________________ &nbsp; Date ______________</p>
    </footer>
  </main>
  <script>window.addEventListener('load', () => window.print());</script>
<?php require __DIR__ . '/../shared/back-to-top.php'; ?>
</body>
</html>
