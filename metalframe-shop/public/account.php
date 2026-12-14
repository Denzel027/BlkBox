<?php
require_once __DIR__ . '/../app/helpers/payment.php';
start_session();
if (!is_logged_in()) { header('Location: login.php'); exit; }
header('Cache-Control: private, no-store');
$profile = customer_profile();
$number = max(1, min(1000000, (int)($_GET['page'] ?? 1)));
$orders = my_orders(null, ($number - 1) * 8);
$title = 'My orders';
include 'shared/header.php';
?>
<main class="container px-4 py-5 flex-grow-1">
  <div class="row g-4 g-lg-5">
    <aside class="col-lg-4">
      <div class="border rounded-4 p-4 text-break">
        <p class="eyebrow text-dark-gold">My account</p>
        <h2 class="h4"><?= h($profile['fname'] . ' ' . $profile['lname']) ?></h2>
        <p><?= h($profile['email']) ?></p>
        <?php if ($profile['phone']): ?><p><?= h($profile['phone']) ?></p><?php endif; ?>
        <a class="btn btn-light border w-100" href="help.php#delivery">Get help with an order</a>
      </div>
    </aside>
    <section class="col-lg-8">
      <h1 class="font-display display-4">My orders</h1>
      <p class="text-muted">Refresh this page for the latest updates from the print team.</p>
      <?php if (!$orders): ?>
        <p>No orders on this page.</p>
        <a class="btn btn-gold" href="product.php">Choose a print</a>
      <?php endif; ?>
      <?php foreach (array_slice($orders, 0, 8) as $order):
          $id = (int)$order['order_id'];
          $status = $order['status'];
          $payment = $order['payment_status'];
          $paid = $payment === 'Paid';
          $payable = $status === 'Pending' && !$paid && $payment !== 'Historical';
          $step = match ($status) {
              'Pending' => $payable ? 'Awaiting payment' : 'Awaiting production',
              'Processing' => 'Processing',
              default => $status
          };
      ?>
        <article class="border rounded-4 p-3 p-md-4 mb-3">
          <div class="d-flex flex-wrap gap-2 align-items-start justify-content-between">
            <div>
              <h2 class="h5 mb-1">Order #<?= $id ?></h2>
              <small><?= h(order_date($order['order_date'])) ?> PHT</small>
            </div>
            <span class="badge rounded-pill px-3 py-2 <?= $payable ? 'text-bg-warning' : ($status === 'Delivered' ? 'text-bg-success' : 'text-bg-secondary') ?>"><?= h($step) ?></span>
          </div>
          <p class="my-3"><strong><?= money($order['total']) ?> USD</strong> · <?= h($payment === 'Historical' ? 'Historical order' : 'Payment · ' . $payment) ?></p>
          <?php if ($order['tracking_number']): ?>
            <p class="text-break">Courier tracking number <strong><?= h($order['tracking_number']) ?></strong></p>
          <?php endif; ?>
          <?php if ($order['street']): ?>
            <details class="mb-3 text-break"><summary>Delivery address</summary>
              <?= h($order['street']) ?>, <?= h($order['city']) ?> <?= h($order['postal_code']) ?>
            </details>
          <?php endif; ?>
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <?php if ($paid || $payable): ?>
              <a class="btn <?= $paid ? 'btn-light border' : 'btn-gold' ?>" href="checkout.php?pay=<?= $id ?>"><?= $paid ? 'View receipt' : ($payment === 'Verifying' ? 'Check payment' : 'Resume payment') ?></a>
            <?php endif; ?>
            <?php if ($status === 'Delivered'): ?>
              <?php if ($order['reviewed']): ?><span>Review submitted</span>
              <?php else: ?><a class="btn btn-gold" href="gallery.php?order=<?= $id ?>#reviews">Leave a review</a><?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      <nav class="d-flex gap-2 align-items-center" aria-label="Order history pages">
        <?php if ($number > 1): ?><a class="btn btn-light border" href="?page=<?= $number-1 ?>">Newer orders</a><?php endif; ?>
        <?php if (count($orders) > 8): ?><a class="btn btn-light border" href="?page=<?= $number+1 ?>">Older orders</a><?php endif; ?>
      </nav>
    </section>
  </div>
</main>
<?php include 'shared/footer.php'; ?>
