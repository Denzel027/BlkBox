<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';
header('Content-Type: application/json');

function fail($m) { echo json_encode(['ok' => false, 'msg' => $m]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf'] ?? '')) fail('Your session expired. Reload the page and try again.');
$d = db();
if (!$d) fail('Could not connect to the database.');
$price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
if ($price === false || $price < 0) fail('Enter a price of zero or more.');
$av = ($_POST['available'] ?? '1') === '1' ? 'true' : 'false';

try {
  if (($_POST['action'] ?? '') === 'add') {
    $s = $d->prepare('CALL public.sp_add_product(CAST(:f AS integer), CAST(:s AS integer), CAST(:p AS numeric), CAST(:a AS boolean), NULL::integer)');
    $s->execute([':f' => (int) ($_POST['frame_type_id'] ?? 0), ':s' => (int) ($_POST['size_id'] ?? 0), ':p' => $price, ':a' => $av]);
  } else {
    $s = $d->prepare('CALL public.sp_update_product(CAST(:i AS integer), CAST(:p AS numeric), CAST(:a AS boolean))');
    $s->execute([':i' => (int) ($_POST['id'] ?? 0), ':p' => $price, ':a' => $av]);
  }
  echo json_encode(['ok' => true]);
} catch (PDOException $e) {
  fail(preg_match('/ERROR:\s+([^\r\n]+)/', $e->getMessage(), $m) ? $m[1] : 'Could not save the product.');
}
