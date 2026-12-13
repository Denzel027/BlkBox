<?php
require_once __DIR__ . '/../../app/helpers/admin_auth.php';
require_once __DIR__ . '/../../app/core/Database.php';
start_session();

if (admin_logged_in()) {
  header('Location: index.php');
  exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = strtolower(trim($_POST['username'] ?? ''));
  $password = $_POST['password'] ?? '';
  $_SESSION['admin_tries'] = $_SESSION['admin_tries'] ?? 0;

  if (!csrf_valid($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please try again.';
  } elseif (($_SESSION['admin_lock'] ?? 0) > time()) {
    $error = 'Too many attempts. Wait a minute and try again.';
  } else {
    $stmt = Database::connection('auth')->prepare('SELECT admin_id, username, password_hash FROM public.fn_get_login_admin(:u)');
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();
    // Always run password_verify so response time doesn't reveal valid usernames.
    $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringforsaltuQ0pQ2x3oGm1H9Y3pQ0e6Qe1tq7yK';
    if (password_verify($password, $hash) && $admin) {
      session_regenerate_id(true);
      $_SESSION['admin_id'] = (int) $admin['admin_id'];
      $_SESSION['admin_name'] = $admin['username'];
      $_SESSION['admin_tries'] = 0;
      header('Location: index.php');
      exit;
    }
    if (++$_SESSION['admin_tries'] >= 5) {
      $_SESSION['admin_lock'] = time() + 60;
      $_SESSION['admin_tries'] = 0;
    }
    $error = 'Incorrect username or password.';
  }
}
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin login | BLKBOX Studio</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/admin.css" rel="stylesheet">
  <script>try{document.documentElement.dataset.theme=localStorage.getItem('bx-theme')||'light'}catch(e){}</script>
</head>
<body class="login-page">
  <main class="login-card">
    <img class="login-logo" src="../assets/img/logo.png" alt="BLKBOX logo">
    <h1>Admin login</h1>
    <p class="muted">Sign in to manage orders and production.</p>
    <form method="post" action="login.php">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <?php if ($error): ?><p class="login-error" role="alert"><?= h($error) ?></p><?php endif; ?>
      <label for="username">Username or email</label>
      <input id="username" name="username" type="text" value="<?= h($username) ?>" autocomplete="username" required autofocus>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="btn-primary" type="submit">Log in</button>
    </form>
  </main>
</body>
</html>
