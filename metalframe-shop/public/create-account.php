<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['account_csrf'] = $_SESSION['account_csrf'] ?? bin2hex(random_bytes(32));

$title = 'Create Account';
$accountPage = true;
$accountEyebrow = 'Join the BLKBOX community';
$accountHeading = 'A little detail.<br>A lasting impression.';
$accountIntro = 'Create your account and make every step from image to metal a little easier.';

$errors = [];
$old = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email']     = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($_SESSION['account_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 254) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/\d/', $password)) {
        $errors[] = 'Use at least 8 characters for your password, including a number.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Your password can be up to 72 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Your passwords must match.';
    }
    if (empty($_POST['terms'])) {
        $errors[] = 'Please agree to the Terms & Conditions and Privacy Policy to create your account.';
    }

    if (!$errors) {
        // No database yet: the account is not saved. When you add one,
        // insert the user here using password_hash($password, PASSWORD_DEFAULT).
        unset($_SESSION['account_csrf']);
        header('Location: login.php?registered=1');
        exit;
    }
}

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
          <form class="account-form" method="post" action="create-account.php" data-live>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['account_csrf']) ?>">
            <?php if ($errors): ?>
              <div class="form-error mb-3" role="alert">
                <?php foreach ($errors as $error): ?>
                  <p class="small mb-1"><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <label for="fullName" class="form-label fw-semibold">Full name</label>
            <input class="form-control mb-3" id="fullName" name="full_name" value="<?= htmlspecialchars($old['full_name']) ?>" maxlength="100" autocomplete="name" placeholder="Enter your full name" required>

            <label for="email" class="form-label fw-semibold">Email address</label>
            <input class="form-control mb-3" id="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" maxlength="254" type="email" autocomplete="email" placeholder="you@example.com" required>

            <label for="password" class="form-label fw-semibold">Password</label>
            <div class="input-group password">
              <input class="form-control" id="password" name="password" maxlength="72" type="password" autocomplete="new-password" placeholder="Create a password"
                     minlength="8" pattern="(?=.*[0-9]).{8,}" aria-describedby="passwordHelp" required>
              <button class="btn btn-light" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>
            <p id="passwordHelp" class="small text-muted mt-2">Use at least 8 characters, including a number.</p>

            <label for="confirmPassword" class="form-label fw-semibold">Confirm password</label>
            <div class="input-group password mb-3">
              <input class="form-control" id="confirmPassword" name="confirm_password" maxlength="72" type="password" autocomplete="new-password" placeholder="Re-enter your password" required>
              <button class="btn btn-light" type="button" aria-controls="confirmPassword" aria-pressed="false">Show</button>
            </div>

            <input type="hidden" id="terms" name="terms" value="<?= !empty($_POST['terms']) ? '1' : '' ?>">

            <button class="btn btn-dark w-100 mb-3" type="submit">Create Account</button>
          </form>
          <p class="small mb-0">Already have an account? <a href="login.php" class="fw-bold">Login</a></p>
        </div>
      </div>
    </div>
  </div>
</main>

<dialog id="termsDialog" class="terms-dialog" aria-labelledby="termsTitle">
  <div class="p-4 p-sm-5">
    <h2 class="font-display h2 mb-2" id="termsTitle">Before you create your account</h2>
    <p class="text-muted">Please review and agree to our Terms &amp; Conditions and Privacy Policy.</p>
    <ul class="text-muted small terms-points">
      <li>You are responsible for keeping your account and password secure.</li>
      <li>You confirm you own, or have the right to print, any image you upload.</li>
      <li>Prints are made to order, so colors on screen and metal may differ slightly.</li>
      <li>We use your details only to run your account and make your prints. We never sell them.</li>
    </ul>
    <p class="small mb-4">
      Read the full
      <a href="terms.php" target="_blank" rel="noopener" class="fw-semibold">Terms &amp; Conditions</a> and
      <a href="privacy.php" target="_blank" rel="noopener" class="fw-semibold">Privacy Policy</a>.
    </p>
    <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end">
      <button type="button" class="btn btn-light btn-18" id="termsCancel">Cancel</button>
      <button type="button" class="btn btn-dark btn-18" id="termsAgree" autofocus>I Agree &amp; Create Account</button>
    </div>
  </div>
</dialog>

<?php include 'shared/footer.php'; ?>