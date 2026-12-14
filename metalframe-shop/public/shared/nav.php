<?php
$cartCount = cart_count();
$page = basename($_SERVER['SCRIPT_NAME']);

$links = [
  'index.php'   => 'Home',
  'product.php' => 'Products',
  'gallery.php' => 'Gallery',
  'about.php'   => 'About',
];
if (is_logged_in()) $links['account.php'] = 'My orders';
?>
<nav class="navbar d-print-none navbar-expand-xl site-nav py-3" aria-label="Main navigation">
  <div class="container-xxl px-4 px-xl-5">
    <a class="brand d-inline-flex align-items-center gap-2" href="index.php">
      <img src="assets/img/logo.png" alt="" width="40" height="40">
      BLKBOX PRINT
    </a>
    <button class="navbar-toggler nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#storeNav"
      aria-controls="storeNav" aria-expanded="false" aria-label="Toggle menu">☰</button>
    <div class="collapse navbar-collapse flex-xl-grow-0" id="storeNav">
      <ul class="navbar-nav gap-1 gap-xl-3 align-items-xl-center pt-3 pt-xl-0">
        <?php foreach ($links as $file => $label): ?>
          <li><a class="<?= $page === $file ? 'active' : '' ?>" <?= $page === $file ? 'aria-current="page"' : '' ?> href="<?= $file ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
        <li>
          <a class="cart" href="cart.php" aria-label="Cart (<?= $cartCount ?> items)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="8" cy="21" r="1" />
              <circle cx="19" cy="21" r="1" />
              <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.85H5.12" />
            </svg>
            <span class="cart-count" id="cartCount" <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span>
          </a>
        </li>
        <?php if (is_logged_in()): ?>
          <li>
            <form class="m-0" method="post" action="logout.php">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <button class="signin" type="submit">Logout</button>
            </form>
          </li>
        <?php elseif (!empty($_SESSION['admin_id']) && !empty($_SESSION['mfa_verified'])): ?>
          <li><a class="signin" href="admin/index.php">Dashboard</a></li>
        <?php else: ?>
          <li><a class="signin" href="login.php">Sign in</a></li>
        <?php endif; ?>
        <li>
          <button class="theme-toggle d-inline-flex align-items-center justify-content-center" id="themeToggle" type="button" aria-label="Dark mode" aria-pressed="false" title="Switch to dark mode">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path data-moon d="M20.8 13A9 9 0 0 1 11 3.2 9 9 0 1 0 20.8 13Z"/>
              <g data-sun class="d-none"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
            </svg>
          </button>
        </li>
      </ul>
    </div>
  </div>
</nav>