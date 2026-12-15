<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/helpers/throttle.php';
require_once __DIR__ . '/../app/helpers/admin_auth.php';
require_once __DIR__ . '/../app/helpers/admin_factor.php';
start_session();

if (admin_logged_in()) { header('Location: admin/index.php'); exit; }
if (isset($_SESSION['pending_admin']) && $_SESSION['pending_admin']['expires'] <= time()) {
  unset($_SESSION['pending_admin']);
  $_SESSION['warning'] = 'Verification timed out. Enter your password to start again.';
}
$pending = $_SESSION['pending_admin'] ?? null;

if (is_logged_in()) {
  header('Location: product.php');
  exit;
}

$error = '';
$errors = [];
$email = $_SESSION['new_customer'] ?? '';
unset($_SESSION['new_customer']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
  $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

  if (!csrf_valid($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please try again.';
  } elseif ($pending && (!is_string($_POST['code'] ?? null) || trim($_POST['code']) === '')) {
    $errors['code'] = 'Enter your authenticator or recovery code.';
  } elseif (!$pending && ($email === '' || $password === '')) {
    if ($email === '') $errors['email'] = 'Enter your email or username.';
    if ($password === '') $errors['password'] = 'Enter your password.';
  } else {
    $account = $pending ? throttle_key('admin-factor', (string)$pending['id']) : throttle_key('account', $email);
    $source = throttle_key('source', $_SERVER['REMOTE_ADDR'] ?? '');

    try {
      $db = Database::connection('auth');

      if (!login_allowed($db, $source, LOGIN_SOURCE_LIMIT) || !login_allowed($db, $account, LOGIN_ACCOUNT_LIMIT)) {
        $error = 'Unable to log in right now. Please wait a minute and try again.';
      } elseif ($pending) {
        if (verify_admin_factor($db, $pending['id'], trim(is_string($_POST['code'] ?? null) ? $_POST['code'] : ''))) {
          login_succeeded($db, $account, $source);
          session_regenerate_id(true);
          $_SESSION = ['admin_id' => $pending['id'], 'admin_name' => $pending['display_name'], 'mfa_verified' => true, 'admin_since' => time(), 'admin_seen' => time()];
          header('Location: admin/index.php');
          exit;
        }
        $errors['code'] = 'That code didn’t work. Use the latest authenticator code or an unused recovery code.';
      } else {
        $stmt = $db->prepare('SELECT * FROM public.fn_login_identity(?)');
        $stmt->execute([$email]);
        $matches = $stmt->fetchAll();
        $identity = count($matches) === 1 ? $matches[0] : null;
        $hash = $identity['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (password_verify($password, $hash) && $identity) {
          login_succeeded($db, $account, $source);
          session_regenerate_id(true);
          if ($identity['kind'] === 'admin') {
            $_SESSION = ['pending_admin' => ['id' => (int)$identity['id'],
              'display_name' => $identity['display_name'], 'expires' => time() + 300]];
            header('Location: login.php');
          } else {
            $_SESSION = ['notice' => 'You’re signed in. Your saved items are in your cart.', 'customer_id' => $identity['id'], 'customer_seen' => time(), 'customer_name' => $identity['display_name']];
            header('Location: product.php');
          }
          exit;
        }
        $error = 'Incorrect email, username, or password.';
      }
    } catch (Throwable $e) {
      error_log('Login failed: ' . $e->getMessage());
      http_response_code(503);
      $error = 'Login is temporarily unavailable. Please try again later.';
    }
  }
}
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
          <form data-validate class="account-form" method="post" action="login.php">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <?php if ($error): ?>
              <div class="form-error mb-3" role="alert">
                <p class="small mb-0"><?= h($error) ?></p>
              </div>
            <?php endif; ?>

            <?php if ($pending): ?>
            <label for="code">Authenticator or recovery code</label>
            <input <?= field_attrs('code', $errors) ?> name="code" autocomplete="one-time-code" required autofocus>
            <?= field_feedback('code', $errors) ?>
            <?php else: ?>
            <label for="email" class="form-label fw-semibold">Email or username</label>
            <input <?= field_attrs('email', $errors) ?> name="email" value="<?= h($email) ?>" type="text" autocomplete="username" placeholder="Email or username" required>
            <?= field_feedback('email', $errors) ?>

            <label for="password" class="mt-3 form-label fw-semibold">Password</label>
            <div class="input-group password">
              <input <?= field_attrs('password', $errors) ?> name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
              <button class="btn btn-light" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>
            <?= field_feedback('password', $errors) ?>

            <?php endif; ?>
            <button class="btn btn-dark w-100 my-3" type="submit">Login</button>
          </form>
          <?php if ($pending): ?>
          <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="btn" type="submit">Use another account</button></form>
          <?php else: ?>
          <p class="small mb-0">New to BLKBOX? <a href="create-account.php" class="fw-bold">Create Account</a></p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'shared/footer.php'; ?>