<?php
ini_set('display_errors', '0');
$initialBufferLevel = ob_get_level();
ob_start();

set_exception_handler(function (Throwable $exception) use ($initialBufferLevel) {
    error_log(sprintf('Shop failure %s (%s) in %s:%d', get_class($exception), $exception->getCode(),
        basename($exception->getFile()), $exception->getLine()));
    while (ob_get_level() > $initialBufferLevel) ob_end_clean();
    http_response_code(503);
    header('Cache-Control: no-store');
    $page = basename($_SERVER['SCRIPT_NAME']);
    if ($page === 'photo.php') return;
    if ($page === 'paypal.php' || $page === 'customer-session.php' ||
        ($page === 'cart.php' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')) {
        header('Content-Type: application/json');
        $message = $page === 'paypal.php'
            ? 'Check this order in My orders before attempting payment again.'
            : 'Service temporarily unavailable. Check your cart before trying again.';
        echo json_encode(['state' => 'error', 'ok' => false, 'message' => $message]);
        return;
    }
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Temporarily unavailable | BLKBOX PRINT</title>
      <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body>
      <main style="max-width:36rem;margin:12vh auto;padding:1.5rem">
        <h1 class="font-display">We couldn’t load this page.</h1>
        <p>Please try again in a moment. If you were checking out, check My orders before placing another order.</p>
        <a href="index.php">Return home</a> · <a href="account.php">My orders</a>
      </main>
    </body>
    </html>
    <?php
});
