<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/helpers/throttle.php';
start_session();

if (is_logged_in()) {
  header('Location: product.php');
  exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(trim($_POST['email'] ?? ''));
  $password = $_POST['password'] ?? '';

  if (!csrf_valid($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please try again.';
  } else {
    $account = throttle_key('account', $email);
    $source = throttle_key('source', $_SERVER['REMOTE_ADDR'] ?? '');

    try {
      $db = Database::connection('auth');

      if (!login_allowed($db, $source, LOGIN_SOURCE_LIMIT) || !login_allowed($db, $account, LOGIN_ACCOUNT_LIMIT)) {
        $error = 'Unable to log in right now. Please wait a minute and try again.';
      } else {
        $stmt = $db->prepare('SELECT customer_id, fname, lname, email, password_hash FROM public.fn_get_login_customer(:email)');
        $stmt->execute([':email' => $email]);
        $customer = $stmt->fetch();

        if ($customer && password_verify($password, $customer['password_hash'])) {
          login_succeeded($db, $account, $source);
          session_regenerate_id(true);
          $_SESSION['customer_id'] = $customer['customer_id'];
          $_SESSION['customer_name'] = $customer['fname'];
          header('Location: product.php');
          exit;
        }
        $error = 'Incorrect email or password.';
      }
    } catch (Throwable $e) {
      error_log('Customer login failed: ' . $e->getMessage());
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
          <form class="account-form" method="post" action="login.php">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <?php if ($error): ?>
              <div class="form-error mb-3" role="alert">
                <p class="small mb-0"><?= h($error) ?></p>
              </div>
            <?php elseif (isset($_GET['registered'])): ?>
              <p class="small text-muted mb-3" role="status">Account created. You can log in now.</p>
            <?php endif; ?>

            <label for="email" class="form-label fw-semibold">Email address</label>
            <input class="form-control mb-3" id="email" name="email" value="<?= h($email) ?>" type="email" autocomplete="username" placeholder="you@example.com" required>

            <label for="password" class="form-label fw-semibold">Password</label>
            <div class="input-group password mb-3">
              <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
              <button class="btn btn-light" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>

            <button class="btn btn-dark w-100 mb-3" type="submit">Login</button>
          </form>
          <p class="small mb-0">New to BLKBOX? <a href="create-account.php" class="fw-bold">Create Account</a></p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'shared/footer.php'; ?>