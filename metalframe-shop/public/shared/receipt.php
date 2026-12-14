<?php
if (empty($paid)) { http_response_code(404); exit; }
$profile = customer_profile();
$receipt = my_orders($pay)[0];
$lines = customer_transaction(function (PDO $db) use ($pay) {
    $stmt = $db->prepare('SELECT * FROM public.fn_get_owned_order_details(?, ?)');
    $stmt->execute([$pay, $_SESSION['customer_id']]);
    return $stmt->fetchAll();
});
?>
<div class="alert alert-success d-print-none" role="status">
  <strong>Payment successful.</strong> Your receipt is saved in <a class="alert-link" href="account.php">My orders</a>.
</div>
<section class="border rounded-4 p-3 p-md-5">
  <div class="d-flex flex-wrap gap-3 justify-content-between border-bottom pb-3">
    <div><p class="eyebrow text-dark-gold mb-1">BLKBOX PRINT LLC</p>
      <h2 class="h3">Payment receipt · Order #<?= $pay ?></h2>
      <span>PayPal Sandbox · Simulated payment</span>
    </div>
    <div class="text-break">
      <strong><?= h(order_date($receipt['paid_at'])) ?> PHT</strong><br>
      Capture ID <?= h($receipt['capture_id']) ?>
    </div>
  </div>
  <p class="my-4 text-break">Deliver to <?= h($profile['fname'] . ' ' . $profile['lname']) ?><br>
    <?= h($receipt['street']) ?>, <?= h($receipt['city']) ?> <?= h($receipt['postal_code']) ?></p>
  <?php foreach ($lines as $line): ?>
    <div class="d-flex gap-3 justify-content-between py-3 border-bottom">
      <div><?= h($line['frame_name']) ?> · <?= h($line['size_label']) ?> in<br>
        <small><?= (int)$line['quantity'] ?> × <?= money($line['unit_price']) ?></small>
      </div>
      <strong><?= money($line['line_total']) ?></strong>
    </div>
  <?php endforeach; ?>
  <div class="d-flex flex-wrap justify-content-between gap-2 fs-4 pt-3">
    <strong>Total paid</strong><strong><?= money($receipt['total']) ?> USD</strong>
  </div>
</section>
<div class="d-print-none d-flex flex-wrap gap-2 mt-4">
  <button type="button" class="btn btn-gold" onclick="window.print()">Print or save PDF</button>
  <a class="btn btn-light border" href="account.php">Track my orders</a>
  <a class="btn btn-light border" href="help.php#payment">Payment help</a>
</div>
