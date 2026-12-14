<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';
header('Content-Type: application/json');

function fail($m) { echo json_encode(['ok' => false, 'msg' => $m]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf'] ?? '')) fail('Your session expired. Reload the page and try again.');
$d = db();
$price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
if ($price === false || !is_finite($price) || $price < 0 || $price > 99999999.99) fail('Enter a price between 0 and 99,999,999.99.');
$av = ($_POST['available'] ?? '1') === '1' ? 'true' : 'false';

try {
  if (($_POST['action'] ?? '') === 'add') {
    $s = $d->prepare('CALL public.sp_add_product(CAST(:f AS integer), CAST(:s AS integer), CAST(:p AS numeric), CAST(:a AS boolean), NULL::integer)');
    $s->execute([':f' => (int) ($_POST['frame_type_id'] ?? 0), ':s' => (int) ($_POST['size_id'] ?? 0), ':p' => $price, ':a' => $av]);
  } elseif (($_POST['action'] ?? '') === 'edit') {
    $s = $d->prepare('CALL public.sp_update_product(CAST(:i AS integer), CAST(:p AS numeric), CAST(:a AS boolean))');
    $s->execute([':i' => (int) ($_POST['id'] ?? 0), ':p' => $price, ':a' => $av]);
  } else {
    fail('Unknown product action.');
  }
  $_SESSION['inventory_saved'] = true;
  echo json_encode(['ok' => true]);
} catch (PDOException $e) {
  error_log('Product update failed: ' . $e->getMessage());
  fail('Could not save the product. Check the values and try again.');
}
