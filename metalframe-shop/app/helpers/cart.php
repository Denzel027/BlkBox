<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/Database.php';

const MAX_QTY = 10;
const MAX_UPLOAD_BYTES = 8 * 1024 * 1024;
const UPLOAD_TOO_LARGE = 'Your image is too large. The limit is 8 MB.';

function money($amount)
{
    return '$' . number_format((float) $amount, 2);
}

function upload_dir()
{
    return (require __DIR__ . '/../config/config.php')['upload_dir'];
}

function customer_transaction($work)
{
    $pdo = Database::connection('customer');
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT set_config('metalframe.customer_id', CAST(:id AS text), true)");
        $stmt->execute([':id' => $_SESSION['customer_id']]);
        $result = $work($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function catalog()
{
    $stmt = Database::connection('customer')->query('SELECT * FROM public.fn_get_catalog()');
    return $stmt->fetchAll();
}

function cart_items()
{
    if (!is_logged_in()) {
        return [];
    }
    return customer_transaction(function ($pdo) {
        $stmt = $pdo->prepare('SELECT * FROM public.fn_get_cart(:id)');
        $stmt->execute([':id' => $_SESSION['customer_id']]);
        return $stmt->fetchAll();
    });
}

function cart_total()
{
    if (!is_logged_in()) {
        return 0;
    }
    return customer_transaction(function ($pdo) {
        $stmt = $pdo->prepare('SELECT public.fn_get_cart_total(:id)');
        $stmt->execute([':id' => $_SESSION['customer_id']]);
        return $stmt->fetchColumn();
    });
}

function cart_count()
{
    $count = 0;
    foreach (cart_items() as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

function cart_add($product_id, $qty, $file_name)
{
    return customer_transaction(function ($pdo) use ($product_id, $qty, $file_name) {
        $stmt = $pdo->prepare('CALL public.sp_upload_photo(:id, :path, NULL::integer)');
        $stmt->execute([':id' => $_SESSION['customer_id'], ':path' => $file_name]);
        $photo_id = $stmt->fetchColumn();

        $stmt = $pdo->prepare('CALL public.sp_add_to_cart(:id, :photo, :product, :qty, NULL::integer)');
        $stmt->execute([
            ':id'      => $_SESSION['customer_id'],
            ':photo'   => $photo_id,
            ':product' => $product_id,
            ':qty'     => $qty,
        ]);
        return (int)$stmt->fetchColumn();
    });
}

function cart_update($cart_item_id, $qty)
{
    customer_transaction(function ($pdo) use ($cart_item_id, $qty) {
        if ($qty < 1) {
            $stmt = $pdo->prepare('CALL public.sp_remove_cart_item(:item, :id)');
            $stmt->execute([':item' => $cart_item_id, ':id' => $_SESSION['customer_id']]);
        } else {
            $stmt = $pdo->prepare('CALL public.sp_update_cart_quantity(:item, :id, :qty)');
            $stmt->execute([':item' => $cart_item_id, ':id' => $_SESSION['customer_id'], ':qty' => min($qty, MAX_QTY)]);
        }
    });
}

function cart_remove($cart_item_id)
{
    customer_transaction(function ($pdo) use ($cart_item_id) {
        $stmt = $pdo->prepare('CALL public.sp_remove_cart_item(:item, :id)');
        $stmt->execute([':item' => $cart_item_id, ':id' => $_SESSION['customer_id']]);
    });
}

function customer_photo_file($photo_id)
{
    $path = customer_transaction(function ($pdo) use ($photo_id) {
        $stmt = $pdo->prepare('SELECT public.fn_get_photo_path(:id, :photo)');
        $stmt->execute([':id' => $_SESSION['customer_id'], ':photo' => $photo_id]);
        return $stmt->fetchColumn();
    });
    return $path ? upload_dir() . '/' . basename($path) : null;
}

function upload_too_large($file)
{
    return $file && (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_UPLOAD_BYTES);
}

function save_photo($file)
{
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || upload_too_large($file)) {
        return false;
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = getimagesize($file['tmp_name']);
    if (!$info || !isset($types[$info['mime']])) {
        return false;
    }
    if (!is_dir(upload_dir())) {
        mkdir(upload_dir(), 0755, true);
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], upload_dir() . '/' . $name)) {
        return false;
    }
    return $name;
}
