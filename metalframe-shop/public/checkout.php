<?php
require_once __DIR__ . '/../app/helpers/payment.php';
start_session();
header('Cache-Control: private, no-store');
if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

[$client, $secret] = paypal_settings();
$configured = $client !== '' && $secret !== '';
$single = isset($_GET['item']);
$itemId = filter_var($_GET['item'] ?? '', FILTER_VALIDATE_INT);
if ($single && (!$itemId || $itemId < 1 || $itemId > 2147483647)) {
    header('Location: cart.php');
    exit;
}
$customer = (int) $_SESSION['customer_id'];
$error = '';
$fields = ['street' => ['Street address',150,'street-address'], 'city' => ['City',80,'address-level2'],
           'postal_code' => ['Postal code',10,'postal-code']];
$address = [];
$errors = [];
$phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
    foreach ($fields as $key => [$label, $limit]) {
        $address[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }
    $request = $_POST['request'] ?? '';
    if (!$configured) {
        $error = 'PayPal Sandbox setup is required. Your cart is saved.';
    } elseif (!csrf_valid($_POST['csrf'] ?? '') || !is_string($request) || !isset($_SESSION['checkout'][$request])) {
        http_response_code(400);
        $error = 'This checkout expired. Review your cart and try again.';
    } else {
        foreach ($fields as $key => [$label, $limit]) {
            if ($message = field_error($key, $address[$key], $limit)) $errors[$key] = $message;
        }
        if ($message = field_error('phone', $phone, 20)) $errors['phone'] = $message;
        if ($errors) {
            $error = 'Check the highlighted delivery details below.';
        } else {
            try {
                $order = customer_transaction(function (PDO $db) use ($customer, $address, $request, $phone) {
                    $snapshot = $_SESSION['checkout'][$request];
                    $rows = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
                    if (array_sum(array_column(array_is_list($rows) ? $rows : [$rows], 'line_total')) <= 0) {
                        throw new DomainException('A positive checkout total is required.');
                    }
                    $profile = $db->prepare('SELECT * FROM public.fn_get_customer_profile(?)');
                    $profile->execute([$customer]);
                    $contact = $profile->fetch();
                    if ($phone !== $contact['phone']) {
                        $update = $db->prepare('CALL public.sp_update_customer(?, ?, ?, ?)');
                        $update->execute([$customer, $contact['fname'], $contact['lname'], $phone]);
                    }
                    $stmt = $db->prepare('CALL public.sp_submit_checkout(?, ?, ?, ?, ?, ?, NULL)');
                    $stmt->execute([$customer, ...array_values($address), $request, $_SESSION['checkout'][$request]]);
                    return (int) $stmt->fetchColumn();
                });
                unset($_SESSION['checkout'][$request]);
                header('Location: checkout.php?pay=' . $order, true, 303);
                exit;
            } catch (DomainException $e) {
                $error = $e->getMessage();
            } catch (PDOException $e) {
                error_log('Checkout failed ' . $e->getCode());
                $error = match ($e->getCode()) {
                    '40001' => 'Your cart or a price changed. Review the updated total before placing your order.',
                    '22023' => 'Check your delivery address and remove unavailable prints from the cart.',
                    default => 'We could not confirm your order. Refresh your cart before retrying.'
                };
            }
        }
    }
}
$pay = filter_var($_GET['pay'] ?? null, FILTER_VALIDATE_INT);
$order = $pay ? (payment_orders($pay)[0] ?? null) : null;
if (isset($_GET['pay']) && !$order) {
    http_response_code(404);
    exit('Order unavailable. <a href="account.php">View your orders</a>');
}
$paid = $order && $order['payment_status'] === 'Paid';
$snapshot = $order ? '[]' : customer_transaction(function (PDO $db) use ($customer, $single, $itemId) {
    $sql = "SELECT coalesce(jsonb_agg(item ORDER BY cart_item_id), '[]') FROM public.fn_get_cart(?) item";
    $stmt = $db->prepare($sql . ($single ? ' WHERE cart_item_id = ?' : ''));
    $stmt->execute($single ? [$customer, $itemId] : [$customer]);
    return $stmt->fetchColumn();
});
$items = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
$total = array_sum(array_column($items, 'line_total'));
if ($items) {
    $request = bin2hex(random_bytes(16));
    $_SESSION['checkout'][$request] = $single ? json_encode($items[0], JSON_THROW_ON_ERROR) : $snapshot;
    $_SESSION['checkout'] = array_slice($_SESSION['checkout'], -4, null, true);
    if (!$address) {
        $phone = customer_profile()['phone'] ?? '';
        $address = customer_transaction(function (PDO $db) use ($customer) {
            $stmt = $db->prepare('SELECT * FROM public.fn_get_addresses(?) ORDER BY is_default DESC, address_id DESC LIMIT 1');
            $stmt->execute([$customer]);
            return $stmt->fetch() ?: [];
        });
    }
}
$title = $paid ? 'Payment confirmed' : ($order ? 'Pay for your order' : 'Checkout');
include 'shared/header.php';
?>
<main class="container py-5 px-4 flex-grow-1">
  <h1 class="font-display display-3 mb-4 d-print-none"><?= $title ?></h1>
  <?php if ($error): ?><p class="alert alert-warning" role="alert"><?= h($error) ?></p><?php endif; ?>
  <?php if ($paid): ?>
    <?php include 'shared/receipt.php'; ?>
  <?php elseif ($order): ?>
    <div class="row g-4">
      <section class="col-12 col-lg-6">
        <h2 class="h4">Order #<?= $pay ?></h2>
        <p class="text-break"><?= h($order['shipping_street']) ?>, <?= h($order['shipping_city']) ?> <?= h($order['shipping_postal_code']) ?></p>
        <p class="fs-3 fw-semibold"><?= money($order['total']) ?> USD</p>
          <p class="alert alert-info" role="status">Order saved. Complete payment to release it for printing.</p>
          <p>Return here from My orders if you need to finish later.</p>
          <a class="btn btn-light border" href="help.php#payment">Payment help</a>
          <a class="btn btn-light border" href="cart.php">Back to cart</a>
      </section>
        <section class="col-12 col-lg-6">
          <div id="payment" class="border rounded-4 p-4" data-order="<?= $pay ?>" data-csrf="<?= h(csrf_token()) ?>"
               data-remote="<?= h($order['paypal_order_id']) ?>" data-state="<?= h($order['payment_status']) ?>">
            <h2 class="h4">PayPal Sandbox</h2>
            <p>Use your sandbox buyer account. No real money will move.</p>
            <?php if (!$configured): ?>
              <p role="alert">PayPal setup is incomplete.</p>
            <?php else: ?>
              <p role="status" id="payment-message" aria-live="polite"><?= h($order['payment_status']) ?></p>
              <div id="paypal-buttons"></div>
              <button type="button" class="btn btn-light border w-100 mt-2" id="check-payment" hidden>Check payment status</button>
              <button type="button" class="btn btn-link w-100 mt-2" id="cancel-payment" hidden>Cancel payment attempt</button>
              <noscript>Enable JavaScript to pay with PayPal.</noscript>
            <?php endif; ?>
          </div>
        </section>
        <?php if ($configured): ?>
          <script src="https://www.paypal.com/sdk/js?client-id=<?= rawurlencode($client) ?>&amp;currency=USD&amp;intent=capture&amp;components=buttons"></script>
          <script src="assets/js/paypal.js"></script>
        <?php endif; ?>
    </div>
  <?php elseif (!$items): ?>
    <p><?= $single ? 'This print is no longer in your cart. Check My orders before ordering again.' : 'Your cart is empty.' ?></p><a class="btn btn-light border me-2" href="cart.php">View cart</a><a href="product.php">Choose a print</a>
  <?php else: ?>
    <form data-validate class="row g-4 g-lg-5" method="post" action="checkout.php<?= $single ? '?item=' . $itemId : '' ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="request" value="<?= h($request) ?>">
      <section class="col-12 col-lg-6">
        <h2 class="h4">Delivery address</h2>
        <?php foreach ($fields as $key => [$label, $limit, $autocomplete]): ?>
          <label class="form-label mt-3" for="<?= $key ?>"><?= $label ?></label>
          <input <?= field_attrs($key, $errors) ?> name="<?= $key ?>" autocomplete="<?= $autocomplete ?>"
                 value="<?= h($address[$key] ?? '') ?>" maxlength="<?= $limit ?>" required>
          <?= field_feedback($key, $errors) ?>
        <?php endforeach; ?>
        <label class="form-label mt-3" for="phone">Phone number</label>
        <input <?= field_attrs('phone', $errors, 'form-control', 'phoneHelp') ?> name="phone" type="tel"
               autocomplete="tel" maxlength="20" placeholder="+1 (206) 427-6353" value="<?= h($phone) ?>" required>
        <?= field_feedback('phone', $errors) ?>
        <p id="phoneHelp" class="small text-muted mt-1">We’ll save this number to your account so we can contact you about your order.</p>
      </section>
      <section class="col-12 col-lg-6">
        <div class="border rounded-4 p-3 p-md-4">
          <h2 class="h4">Order summary</h2>
          <?php if ($single): ?><p class="text-muted">Only this print is included. Other cart items stay saved.</p><?php endif; ?>
          <?php foreach ($items as $item): ?>
            <div class="d-flex align-items-center gap-3 py-3 border-bottom">
              <img src="photo.php?id=<?= (int)$item['photo_id'] ?>" alt="" class="rounded object-fit-contain" width="56" height="64">
              <span class="flex-grow-1"><?= h($item['frame_name']) ?> · <?= h($item['size_label']) ?> in<br>Qty <?= (int)$item['quantity'] ?></span>
              <strong><?= money($item['line_total']) ?></strong>
            </div>
          <?php endforeach; ?>
          <p class="d-flex justify-content-between fs-5 mt-3">Total <strong><?= money($total) ?> USD</strong></p>
          <?php if ($configured && $total > 0): ?>
            <button class="btn btn-gold w-100" type="submit">Continue to PayPal Sandbox</button>
          <?php else: ?>
            <p class="alert alert-warning"><?= $configured ? 'PayPal requires a positive order total.' : 'PayPal Sandbox setup is incomplete. Your cart is saved.' ?></p>
          <?php endif; ?>
          <a class="btn btn-light border w-100 mt-3" href="cart.php">Edit cart</a>
          <a class="d-block text-center mt-3" href="help.php#checkout">Need help with checkout?</a>
        </div>
      </section>
    </form>
  <?php endif; ?>
</main>
<?php include 'shared/footer.php'; ?>
