<?php
$title = 'Create Account';
$accountPage = true;
$accountEyebrow = 'Join the BLKBOX community';
$accountHeading = 'A little detail.<br>A lasting impression.';
$accountIntro = 'Create your account and make every step from image to metal a little easier.';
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
          <h1 class="font-display display-5">Create Account</h1>
          <p class="text-muted mb-4">A few details, then you’re ready to create.</p>
          <form class="account-form" method="post">
            <label for="fullName" class="form-label fw-semibold">Full name</label>
            <input class="form-control mb-3" id="fullName" autocomplete="name" placeholder="Enter your full name" required>

            <label for="email" class="form-label fw-semibold">Email address</label>
            <input class="form-control mb-3" id="email" type="email" autocomplete="email" placeholder="you@example.com" required>

            <label for="password" class="form-label fw-semibold">Password</label>
            <div class="input-group password">
              <input class="form-control" id="password" type="password" autocomplete="new-password" placeholder="Create a password"
                     minlength="8" pattern="(?=.*[0-9]).{8,}" aria-describedby="passwordHelp" required>
              <button class="btn btn-light" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>
            <p id="passwordHelp" class="small text-muted mt-2">Use at least 8 characters, including a number.</p>

            <label for="confirmPassword" class="form-label fw-semibold">Confirm password</label>
            <div class="input-group password mb-3">
              <input class="form-control" id="confirmPassword" type="password" autocomplete="new-password" placeholder="Re-enter your password" required>
              <button class="btn btn-light" type="button" aria-controls="confirmPassword" aria-pressed="false">Show</button>
            </div>

            <button class="btn btn-dark w-100 mb-3" type="submit">Create Account</button>
            <p class="small text-muted mb-3" role="status" hidden></p>
          </form>
          <p class="small mb-0">Already have an account? <a href="login.php" class="fw-bold">Login</a></p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'shared/footer.php'; ?>
