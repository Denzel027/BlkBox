<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';
require_once __DIR__ . '/../../app/core/Database.php';
require_once __DIR__ . '/../../app/helpers/throttle.php';
header('Content-Type: application/json');

function fail(string $message, int $status = 422): never
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'msg' => $message]);
    exit;
}

function product_integer(string $key, string $message, int $max = 2147483647): int
{
    $value = filter_var($_POST[$key] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
    if (!$value) fail($message);
    return $value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Submit the product form.', 405);
if (!csrf_valid($_POST['csrf'] ?? '')) fail('Your session expired. Reload the page and try again.', 403);
$action = $_POST['action'] ?? '';
$price = is_string($_POST['price'] ?? null) ? trim($_POST['price']) : '';
if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $price) || (float)$price <= 0) {
    fail('Enter $0.01 to $99,999,999.99 with up to two decimal places. Use digits and a decimal point only.');
}
if (!in_array($_POST['available'] ?? null, ['0', '1'], true)) fail('Choose a valid availability.');
$available = $_POST['available'] === '1' ? 'true' : 'false';
if ($action === 'add') {
    $frame = product_integer('frame_type_id', 'Choose a frame type.');
    if (($_POST['size_id'] ?? '') === 'new') {
        $width = product_integer('width', 'Enter a whole width from 1 to 999 inches.', 999);
        $height = product_integer('height', 'Enter a whole height from 1 to 999 inches.', 999);
        $label = $width . 'x' . $height;
    } elseif (is_string($_POST['size_id'] ?? null) && preg_match('/\A[1-9]\d{0,2}x[1-9]\d{0,2}\z/', $_POST['size_id'])) {
        $label = $_POST['size_id'];
    } else {
        $size = product_integer('size_id', 'Choose a print size.');
    }
} elseif ($action === 'edit') {
    $id = product_integer('id', 'Select a product to edit.');
} else {
    fail('Unknown product action.');
}

if ($action === 'edit') {
    $password = $_POST['password'] ?? '';
    if (!is_string($password) || $password === '') fail('Enter your admin password.');
    $auth = Database::connection('auth');
    $account = throttle_key('account', strtolower($_SESSION['admin_name']));
    $source = throttle_key('source', $_SERVER['REMOTE_ADDR'] ?? '');
    if (!login_allowed($auth, $source, LOGIN_SOURCE_LIMIT) || !login_allowed($auth, $account, LOGIN_ACCOUNT_LIMIT)) {
        fail('Too many attempts. Wait a minute and try again.', 429);
    }
    $identity = $auth->prepare('SELECT id, kind, password_hash FROM public.fn_login_identity(?)');
    $identity->execute([$_SESSION['admin_name']]);
    $admin = $identity->fetch();
    if (!$admin || $admin['kind'] !== 'admin' || (int)$admin['id'] !== (int)$_SESSION['admin_id']
        || !password_verify($password, $admin['password_hash'])) {
        fail('Incorrect admin password. Please try again.', 403);
    }
    login_succeeded($auth, $account, $source);
}

$db = db();
try {
    $db->beginTransaction();
    if ($action === 'add') {
        if (isset($label)) {
            $lookup = $db->prepare('SELECT size_id FROM public.fn_get_size_options() WHERE label = ?');
            $lookup->execute([$label]);
            $size = $lookup->fetchColumn();
            if (!$size) {
                $insert = $db->prepare('CALL public.sp_add_size_option(?, NULL)');
                $insert->execute([$label]);
                $size = $insert->fetchColumn();
            }
        }
        $stmt = $db->prepare('CALL public.sp_add_product(?, ?, ?, ?, NULL)');
        $stmt->execute([$frame, $size, $price, $available]);
    } else {
        $stmt = $db->prepare('CALL public.sp_update_product(?, ?, ?)');
        $stmt->execute([$id, $price, $available]);
    }
    $db->commit();
    $_SESSION['inventory_saved'] = true;
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Product update failed ' . $e->getCode());
    match ($e->getCode()) {
        '23505' => fail('This size or product already exists. Refresh the list and edit the existing product or choose another size.', 409),
        '23503', 'P0002' => fail('The selected item is no longer available. Refresh the product list.', 409),
        '22023', '23514', '22003' => fail('Check the dimensions and price and try again.'),
        default => fail('Could not confirm the change. Refresh the product list before retrying.', 503)
    };
}
