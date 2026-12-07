<?php
$page = basename($_SERVER['SCRIPT_NAME']);

$links = [
    'index.php'   => 'Home',
    'product.php' => 'Products',
    'gallery.php' => 'Gallery',
    'about.php'   => 'About',
];
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-ink py-3">
  <div class="container">

    <a class="navbar-brand d-flex align-items-center gap-2 text-gold fw-bold" href="index.php">
    <img src="assets/img/logo.png" alt="" width="40" height="40">
      BLKBOX PRINT
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="menu">
      <ul class="navbar-nav gap-lg-4">
        <?php foreach ($links as $file => $label): ?>
          <li class="nav-item">
            <a class="nav-link <?= $page === $file ? 'active' : '' ?>" href="<?= $file ?>">
              <?= $label ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

  </div>
</nav>