<?php
$title = 'Login';
$accountPage = true;
$accountEyebrow = 'Welcome back to BLKBOX';
$accountHeading = 'Your memories.<br>Ready when you are.';
$accountIntro = 'Pick up where you left off and bring your next favorite image to life.';
include 'shared/header.php';
?>

<main class="d-flex flex-grow-1 align-items-center py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4 g-xl-5">
      <div class="col-12 col-lg-7 order-2 order-lg-1">
        <?php include 'shared/account-intro.php'; ?>
      </div>
      <div class="col-12 col-lg-5 order-1 order-lg-2">
        <div class="account-card rounded-4 p-3 p-sm-4 p-xl-5">
          <h1 class="font-display display-5">Login</h1>
          <p class="text-muted mb-4">Welcome back. Let’s make something lasting.</p>
          <form class="account-form" method="post">
            <label for="email" class="form-label fw-semibold">Email address</label>
            <input class="form-control mb-3" id="email" type="email" autocomplete="username" placeholder="you@example.com" required>

            <label for="password" class="form-label fw-semibold">Password</label>
            <div class="input-group password mb-3">
              <input class="form-control" id="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
              <button class="btn btn-light" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>

            <button class="btn btn-dark w-100 mb-3" type="submit">Login</button>
            <p class="small text-muted mb-3" role="status" hidden></p>
          </form>
          <p class="small mb-0">New to BLKBOX? <a href="create-account.php" class="fw-bold">Create Account</a></p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'shared/footer.php'; ?>
