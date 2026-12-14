<?php
require_once __DIR__ . '/../../app/helpers/cart.php';
start_session();
$title = $title ?? 'BLKBOX PRINT';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | BLKBOX PRINT</title>
  <link rel="icon" type="image/png" href="assets/img/logo.png">
  <script src="assets/js/main.js"></script>
  <?php if (is_logged_in()): ?>
    <script defer src="assets/js/customer-session.js" data-idle="<?= IDLE_SECONDS ?>" data-csrf="<?= h(csrf_token()) ?>"></script>
  <?php endif; ?>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Instrument+Serif&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>

<body class="d-flex flex-column min-vh-100 page-<?= htmlspecialchars(basename($_SERVER['SCRIPT_NAME'], '.php'), ENT_QUOTES, 'UTF-8') ?>">

  <?php include 'shared/nav.php'; ?>
  <?php if (isset($_SESSION['notice']) || isset($_SESSION['warning'])): ?>
    <div class="container-xxl px-4 px-xl-5 mt-3">
      <div class="alert <?= isset($_SESSION['warning']) ? 'alert-warning' : 'alert-success' ?> alert-dismissible mb-0" role="status">
        <?= h($_SESSION['warning'] ?? $_SESSION['notice']) ?>
        <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Dismiss"></button>
      </div>
    </div>
  <?php unset($_SESSION['notice'], $_SESSION['warning']); endif; ?>