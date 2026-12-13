<?php
require_once __DIR__ . '/../app/helpers/cart.php';
start_session();

$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $status = 200;

  if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $error = UPLOAD_TOO_LARGE;
    $status = 413;
  } elseif (!is_logged_in()) {
    $error = 'Please log in to add prints to your cart.';
    $status = 401;
  } elseif (!csrf_valid($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
    $status = 400;
  } else {
    try {
      if ($action === 'add' && upload_too_large($_FILES['photo'] ?? null)) {
        $error = UPLOAD_TOO_LARGE;
        $status = 413;
      } elseif ($action === 'add') {
        $name = save_photo($_FILES['photo'] ?? null);
        if ($name === false) {
          $error = 'Upload a JPG, PNG or WebP image up to 8 MB.';
          $status = 422;
        } else {
          try {
            $qty = max(1, min(MAX_QTY, (int) ($_POST['qty'] ?? 1)));
            cart_add((int) ($_POST['product_id'] ?? 0), $qty, $name);
          } catch (Exception $e) {
            unlink(upload_dir() . '/' . $name);
            throw $e;
          }
        }
      } elseif ($action === 'update') {
        cart_update((int) ($_POST['cart_item_id'] ?? 0), (int) ($_POST['qty'] ?? 0));
      } elseif ($action === 'remove') {
        cart_remove((int) ($_POST['cart_item_id'] ?? 0));
      }
    } catch (Exception $e) {
      $error = 'Something went wrong. Please try again.';
      $status = 500;
    }
  }

  if ($ajax) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode([
      'ok'      => $error === '',
      'message' => $error === '' ? 'Added to cart.' : $error,
      'count'   => cart_count(),
      'login'   => $status === 401,
    ]);
    exit;
  }
  if ($error === '') {
    header('Location: cart.php');
    exit;
  }
}

if (!is_logged_in()) {
  header('Location: login.php');
  exit;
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
        <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
      <?php endif; ?>

      <?php if (!$items): ?>
        <p class="fs-5 text-muted">Your cart is empty.</p>
        <a href="product.php" class="btn btn-gold">Browse products</a>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>Print</th>
                <th>Price</th>
                <th style="width:170px">Quantity</th>
                <th class="text-end">Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $item): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="photo.php?id=<?= (int) $item['photo_id'] ?>" alt="" width="64" height="64" style="object-fit:cover">
                      <div>
                        <strong><?= h($item['frame_name']) ?> Metal Panel</strong><br>
                        <span class="text-muted"><?= h($item['size_label']) ?> in</span>
                      </div>
                    </div>
                  </td>
                  <td><?= money($item['unit_price']) ?></td>
                  <td>
                    <form method="post" action="cart.php" class="d-flex gap-2">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                      <input type="number" name="qty" class="form-control" min="0" max="<?= MAX_QTY ?>" value="<?= (int) $item['quantity'] ?>" aria-label="Quantity">
                      <button class="btn btn-light border" type="submit">Update</button>
                    </form>
                  </td>
                  <td class="text-end fw-semibold"><?= money($item['line_total']) ?></td>
                  <td class="text-end">
                    <form method="post" action="cart.php">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                      <button class="btn btn-link text-danger" type="submit">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3" class="text-end">Total</th>
                <th class="text-end price fs-4 text-dark-gold"><?= money(cart_total()) ?></th>
                <th></th>
              </tr>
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