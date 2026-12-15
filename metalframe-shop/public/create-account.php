<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/core/Database.php';
start_session();

$title = 'Create Account';
$accountPage = true;
$accountEyebrow = 'Join the BLKBOX community';
$accountHeading = 'A little detail.<br>A lasting impression.';
$accountIntro = 'Create your account and make every step from image to metal a little easier.';

$errors = [];
$old = ['fname' => '', 'lname' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach (['fname','lname','email','phone','password','confirm_password'] as $field) {
    if (!is_string($_POST[$field] ?? null)) $_POST[$field] = '';
  }
  $old['fname'] = trim($_POST['fname'] ?? '');
  $old['lname'] = trim($_POST['lname'] ?? '');
  $old['email'] = strtolower(trim($_POST['email'] ?? ''));
  $old['phone'] = trim($_POST['phone'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm = $_POST['confirm_password'] ?? '';

  if (!csrf_valid($_POST['csrf'] ?? '')) {
    $errors['form'] = 'Your session expired. Please try again.';
  }
  foreach (['fname' => 50, 'lname' => 50, 'phone' => 20] as $key => $limit) {
    if ($message = field_error($key, $old[$key], $limit)) $errors[$key] = $message;
  }
  if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) {
    $errors['email'] = 'Please enter a valid email address.';
  }
  if (mb_strlen($password) < 8 || !preg_match('/\d/', $password)) {
    $errors['password'] = 'Use at least 8 characters for your password, including a number.';
  } elseif (strlen($password) > 72) {
    $errors['password'] = 'Shorten your password. Some symbols use more than one byte of the 72-byte limit.';
  }
  if ($password !== $confirm) {
    $errors['confirmPassword'] = 'Your passwords must match.';
  }
  if (($_POST['terms'] ?? '') !== '1') {
    $errors['form'] = 'Please agree to the Terms & Conditions and Privacy Policy to create your account.';
  }

  if (!$errors) {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
      $stmt = Database::connection('auth')->prepare('CALL public.sp_register_customer(:fname, :lname, :email, :phone, :hash, NULL::integer)');
      $stmt->execute([
        ':fname' => $old['fname'],
        ':lname' => $old['lname'],
        ':email' => $old['email'],
        ':phone' => $old['phone'],
        ':hash'  => $hash,
      ]);
      $_SESSION['notice'] = 'Account created successfully. Enter your password below to sign in.';
      $_SESSION['new_customer'] = $old['email'];
      header('Location: login.php?registered=1', true, 303);
      exit;
    } catch (PDOException $e) {
      if ($e->getCode() === '23505') {
        $errors['email'] = 'That email is already registered. Use the Login link below or enter a different email.';
      } else {
        $errors['form'] = 'We could not create your account. Please try again.';
      }
    }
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
          <form class="account-form" method="post" action="create-account.php" data-live data-validate>
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <?php if ($errors): ?>
              <div class="form-error mb-3" role="alert">
                <?= h($errors['form'] ?? 'Check the highlighted fields below.') ?>
                Please re-enter both passwords.
              </div>
            <?php endif; ?>

            <div class="row g-3 mb-3">
              <div class="col-6">
                <label for="fname" class="form-label fw-semibold">First name</label>
                <input <?= field_attrs('fname', $errors) ?> name="fname" value="<?= h($old['fname']) ?>" maxlength="50" autocomplete="given-name" placeholder="First name" required>
                <?= field_feedback('fname', $errors) ?>
              </div>
              <div class="col-6">
                <label for="lname" class="form-label fw-semibold">Last name</label>
                <input <?= field_attrs('lname', $errors) ?> name="lname" value="<?= h($old['lname']) ?>" maxlength="50" autocomplete="family-name" placeholder="Last name" required>
                <?= field_feedback('lname', $errors) ?>
              </div>
            </div>
            <label for="email" class="form-label fw-semibold">Email address</label>
            <input <?= field_attrs('email', $errors) ?> name="email" value="<?= htmlspecialchars($old['email']) ?>" maxlength="100" type="email" autocomplete="email" placeholder="you@example.com" required>
            <?= field_feedback('email', $errors) ?>
            <label for="phone" class="mt-3 form-label fw-semibold">Phone number</label>
            <input <?= field_attrs('phone', $errors, 'form-control', 'phoneHelp') ?> name="phone" value="<?= h($old['phone']) ?>" maxlength="20" type="tel" autocomplete="tel" placeholder="+1 (206) 427-6353" required>
            <?= field_feedback('phone', $errors) ?>
            <p id="phoneHelp" class="small text-muted mt-1">We’ll use this number to contact you about your order.</p>
            <label for="password" class="form-label fw-semibold">Password</label>
            <div class="input-group password">
              <input <?= field_attrs('password', $errors, 'form-control', 'passwordHelp') ?> name="password" maxlength="72" type="password" autocomplete="new-password" placeholder="Create a password"
                minlength="8" pattern="(?=.*[0-9]).{8,}" required>
              <button class="btn btn-light" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>
            <?= field_feedback('password', $errors) ?>
            <p id="passwordHelp" class="small text-muted mt-2">Use at least 8 characters, including a number.</p>

            <label for="confirmPassword" class="form-label fw-semibold">Confirm password</label>
            <div class="input-group password">
              <input <?= field_attrs('confirmPassword', $errors) ?> name="confirm_password" maxlength="72" type="password" autocomplete="new-password" placeholder="Re-enter your password" required>
              <button class="btn btn-light" type="button" aria-controls="confirmPassword" aria-pressed="false">Show</button>
            </div>
            <?= field_feedback('confirmPassword', $errors) ?>

            <input type="hidden" id="terms" name="terms" value="<?= ($_POST['terms'] ?? '') === '1' ? '1' : '' ?>">

            <button class="btn btn-dark w-100 my-3" type="submit">Create Account</button>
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