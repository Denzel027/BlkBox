<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if (!$id || !csrf_valid($_POST['csrf'] ?? '') || !in_array($status, ['Processing','Shipped','Delivered','Tracking'], true)) {
        http_response_code(400);
        $error = 'Refresh the page and try again.';
    } else {
        try {
            if (in_array($status, ['Shipped','Tracking'], true)) {
                $tracking = is_string($_POST['tracking'] ?? null) ? $_POST['tracking'] : '';
                if (!preg_match('/\A[0-9]{3,50}\z/', $tracking)) {
                    throw new InvalidArgumentException('Enter a tracking number with 3–50 digits only. Omit letters, spaces and hyphens.');
                }
                $stmt = db()->prepare('CALL public.sp_ship_order(?, ?, ?)');
                $stmt->execute([$id, $tracking, $status === 'Tracking' ? 'true' : 'false']);
                $_SESSION['status_message'] = "Order #$id shipped. Tracking is visible in My orders.";
            } else {
                $stmt = db()->prepare('CALL public.sp_update_order_status(?, ?)');
                $stmt->execute([$id, $status]);
                $_SESSION['status_message'] = "Order #$id updated to $status.";
            }
            header('Location: orders.php?' . http_build_query($_GET), true, 303);
            exit;
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            $error = in_array($status, ['Shipped','Tracking'], true)
                ? 'Refresh the order. Enter 3–50 digits only and confirm that the shipment can still be updated.'
                : 'Refresh this order. Check payment and select the next fulfillment step.';
        }
    }
}

$st = $_GET['status'] ?? '';
if (!in_array($st, ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'], true)) $st = '';
$qs = trim($_GET['q'] ?? '');

$page = max(1, min(10000000, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * 6;
$rows = q('SELECT * FROM public.fn_admin_find_orders(?, ?, 7, ?)', [$st ?: null, $qs === '' ? null : $qs, $offset]);
$next = count($rows) > 6;
$orders = array_map(fn($r) => order_view(array_values($r)), array_slice($rows, 0, 6));
$link = fn($status, $number = 1) => 'orders.php?' . http_build_query(['status' => $status, 'q' => $qs, 'page' => $number]);

admin_head('orders');
?>
    <?php if ($error): ?><p role="alert" class="alert alert-warning"><?= h($error) ?></p><?php endif; ?>
    <?php if (isset($_SESSION['status_message'])): ?>
      <p class="alert alert-success" role="status"><?= h($_SESSION['status_message']) ?></p>
    <?php unset($_SESSION['status_message']); endif; ?>
    <h2 class="osh">Order status</h2>
    <details class="my-2">
      <summary>When should I change the order status?</summary>
      <p class="mt-2">Start Processing when printing begins. At courier handoff, enter the waybill number and mark Shipped. You can correct it until delivery. Mark Delivered only after courier confirmation. This counts the sale and unlocks a review.</p>
    </details>
    <div class="filters6 d-flex flex-wrap gap-2 mt-2">
      <?php foreach (['' => 'All orders', 'Pending' => 'Pending', 'Processing' => 'Processing', 'Shipped' => 'Shipped', 'Delivered' => 'Delivered', 'Cancelled' => 'Cancelled'] as $k => $label): ?>
        <a class="bx<?= $st === $k ? ' tint' : '' ?>" href="<?= h($link($k)) ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
    <div class="searchrow d-flex flex-column flex-lg-row justify-content-between">
      <form class="search" method="get" action="orders.php" role="search">
        <?= icon('search') ?><input id="q" name="q" type="search" value="<?= h($qs) ?>" placeholder="Search #order, customer ID or name" aria-label="Search orders">
        <?php if ($st): ?><input type="hidden" name="status" value="<?= h($st) ?>"><?php endif; ?>
      </form>
      <a class="bx" href="export.php?<?= h(http_build_query(array_filter(['status' => $st, 'q' => $qs]))) ?>">Export orders</a>
    </div>
    <?php order_table($orders, true); ?>
<nav class="pager" aria-label="Orders">
  <?php if ($page > 1): ?><a class="bx" href="<?= h($link($st, $page - 1)) ?>">Previous</a><?php endif; ?>
  <span>Page <?= $page ?></span>
  <?php if ($next): ?><a class="bx" href="<?= h($link($st, $page + 1)) ?>">Next</a><?php endif; ?>
</nav>
<?php admin_foot();
