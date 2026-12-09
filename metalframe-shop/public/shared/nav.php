<?php
$page = basename($_SERVER['SCRIPT_NAME']);

$links = [
    'index.php'   => 'Home',
    'product.php' => 'Products',
    'gallery.php' => 'Gallery',
    'about.php'   => 'About',
];
?>
<nav class="site-nav" aria-label="Main navigation">
  <div class="container">
    <a class="brand" href="index.php">
      <img src="assets/img/logo.png" alt="" width="40" height="40">
      BLKBOX PRINT
    </a>
    <button class="nav-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#storeNav"
            aria-controls="storeNav" aria-expanded="false" aria-label="Toggle menu">☰</button>
    <div class="collapse d-lg-flex nav-links" id="storeNav">
      <ul>
        <?php foreach ($links as $file => $label): ?>
          <li><a class="<?= $page === $file ? 'active' : '' ?>" <?= $page === $file ? 'aria-current="page"' : '' ?> href="<?= $file ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
        <li>
          <a class="cart" href="product.php#cartNote" aria-label="Cart">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="8" cy="21" r="1"/>
              <circle cx="19" cy="21" r="1"/>
              <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.85H5.12"/>
            </svg>
          </a>
        </li>
        <li><a class="signin" href="signup.php">Sign in</a></li>
        <li><button class="theme-toggle" id="themeToggle" type="button" aria-pressed="false">Dark mode</button></li>
      </ul>
    </div>
  </div>
</nav>
