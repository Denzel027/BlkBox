<?php
require_once __DIR__ . '/../app/helpers/cart.php';
cart_start();

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ($action === 'add') {
        $error = cart_add((string) ($_POST['panel'] ?? ''), (string) ($_POST['size'] ?? ''), (int) ($_POST['qty'] ?? 1));
    } elseif ($action === 'update') {
        cart_set_qty((string) ($_POST['key'] ?? ''), (int) ($_POST['qty'] ?? 1));
    } elseif ($action === 'remove') {
        cart_remove((string) ($_POST['key'] ?? ''));
    } else {
        $error = 'Unknown action.';
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code($error ? 422 : 200);
        echo json_encode(['ok' => $error === null, 'message' => $error ?? 'Added to cart.', 'count' => cart_count()]);
        exit;
    }

    if ($error === null) {   // redirect so refreshing doesn't resubmit the form
        header('Location: cart.php');
        exit;
    }
}

$title = 'Cart';
$items = cart_items();
include 'shared/header.php';
?>

<main>

<section class="bg-ink intro py-5">
  <div class="container-xxl px-4 px-xl-5">
    <p class="eyebrow text-gold">Your Order</p>
    <h1 class="font-display display-2 text-on-dark">Your Cart</h1>
  </div>
</section>

<section class="bg-surface py-5">
  <div class="container-xxl px-4 px-xl-5">

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$items): ?>
      <p class="fs-5 text-muted">Your cart is empty.</p>
      <a href="product.php" class="btn btn-gold">Browse products</a>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr><th>Print</th><th>Price</th><th style="width:150px">Quantity</th><th class="text-end">Subtotal</th><th></th></tr>
          </thead>
          <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><strong><?= e($item['panel_name']) ?></strong><br><span class="text-muted"><?= e($item['size_label']) ?> in</span></td>
              <td><?= money($item['price']) ?></td>
              <td>
                <form method="post" action="cart.php" class="d-flex gap-2">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                  <input type="number" name="qty" class="form-control" min="0" max="<?= CART_MAX_QTY ?>" value="<?= $item['qty'] ?>" aria-label="Quantity">
                  <button class="btn btn-light border" type="submit">Update</button>
                </form>
              </td>
              <td class="text-end fw-semibold"><?= money($item['subtotal']) ?></td>
              <td class="text-end">
                <form method="post" action="cart.php">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                  <button class="btn btn-link text-danger" type="submit">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><th colspan="3" class="text-end">Total</th><th class="text-end price fs-4 text-dark-gold"><?= money(cart_total()) ?></th><th></th></tr>
          </tfoot>
        </table>
      </div>
      <div class="d-flex flex-wrap gap-3 mt-3">
        <a href="product.php" class="btn btn-light border">Keep shopping</a>
        <button type="button" class="btn btn-dark" disabled>Checkout (coming soon)</button>
      </div>
    <?php endif; ?>

  </div>
</section>

</main>

<?php include 'shared/footer.php'; ?>