<?php
$cartCount = cart_count();
$page = basename($_SERVER['SCRIPT_NAME']);

$links = [
  'index.php'   => 'Home',
  'product.php' => 'Products',
  'gallery.php' => 'Gallery',
  'about.php'   => 'About',
];
?>
<nav class="navbar navbar-expand-lg site-nav py-3" aria-label="Main navigation">
  <div class="container-xxl px-4 px-xl-5">
    <a class="brand d-inline-flex align-items-center gap-2" href="index.php">
      <img src="assets/img/logo.png" alt="" width="40" height="40">
      BLKBOX PRINT
    </a>
    <button class="navbar-toggler nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#storeNav"
      aria-controls="storeNav" aria-expanded="false" aria-label="Toggle menu">☰</button>
    <div class="collapse navbar-collapse flex-lg-grow-0" id="storeNav">
      <ul class="navbar-nav gap-1 gap-lg-3 gap-xl-4 align-items-lg-center pt-3 pt-lg-0">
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
        <?php else: ?>
          <li><a class="signin" href="signup.php">Sign in</a></li>
        <?php endif; ?>
        <li><button class="theme-toggle" id="themeToggle" type="button" aria-pressed="false">Dark mode</button></li>
      </ul>
    </div>
  </div>
</nav>