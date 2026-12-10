<?php
$title = 'Sign Up';
$accountPage = true;
$accountEyebrow = 'Your next great print starts here';
$accountHeading = 'Make room for<br>more memories.';
$accountIntro = 'An account for the images you love, and the prints you’ll keep.';
$benefits = [
    ['Keep your favorites close', 'Save your images and return whenever inspiration strikes.'],
    ['Follow every order', 'See your print’s journey, from production to your door.'],
    ['Make the next one easier', 'Keep your details ready for a faster checkout.'],
];
include 'shared/header.php';
?>

<main class="d-flex flex-grow-1 align-items-center py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4 g-xl-5">
      <div class="col-12 col-lg-7">
        <?php include 'shared/account-intro.php'; ?>
      </div>
      <div class="col-12 col-lg-5">
        <div class="account-card rounded-4 p-3 p-sm-4 p-xl-5">
          <h1 class="font-display display-5">Sign up</h1>
          <p class="text-muted mb-4">Your moments. All in one place.</p>
          <?php foreach ($benefits as $index => [$heading, $text]): ?>
            <div class="d-flex gap-3 mb-3">
              <span class="small fw-bold text-dark-gold"><?= sprintf('%02d', $index + 1) ?></span>
              <div>
                <h2 class="fs-6 fw-bold mb-1"><?= $heading ?></h2>
                <p class="small text-muted mb-0"><?= $text ?></p>
              </div>
            </div>
          <?php endforeach; ?>
          <a href="create-account.php" class="btn btn-dark w-100 mb-3">Create Account</a>
          <a href="login.php" class="btn btn-light w-100">Login</a>
          <p class="small text-muted mt-3 mb-0">Already have an account? Login to see your orders.</p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'shared/footer.php'; ?>
