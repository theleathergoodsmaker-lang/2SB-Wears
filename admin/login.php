<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

if (admin_user()) redirect(ADMIN_URL . '/index.php');
$error = '';

if (is_post()) {
    csrf_verify();
    $email = trim((string)($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $user = db_one('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
    if ($user && $user['status'] === 'active' && password_verify($pass, $user['password_hash'])) {
        login_admin($user);
        log_activity('login', 'user', $user['id'], 'Admin logged in');
        redirect(ADMIN_URL . '/index.php');
    }
    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login – 2SB Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(ADMIN_URL) ?>/assets/admin.css">
</head>
<body>
  <div class="login-wrap">
    <div class="login-card">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
        <div class="brand-mark">2S</div>
        <div><div class="brand-name" style="color:#161816;">2SB Wears</div><div class="brand-sub" style="color:#6d7268;">Admin Panel</div></div>
      </div>
      <h1>Sign in</h1>
      <p>Manage products, categories, blogs, SEO and inquiries.</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" required value="<?= e((string)old('email')) ?>" autocomplete="username">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <div class="form-actions" style="border:0;padding-top:8px;margin-top:8px;">
          <button class="btn btn-primary" type="submit">Sign in</button>
          <a class="btn btn-outline" href="<?= e(base_url()) ?>/">View site</a>
        </div>
      </form>
      <p class="muted mt-16 mb-0" style="font-size:11px;">Default local login: <strong>admin@2sbwears.com</strong> / <strong>Admin@12345</strong> (change after login).</p>
    </div>
  </div>
</body>
</html>
