<?php
require __DIR__ . '/includes/bootstrap.php';

if ($me = current_user()) {
    redirect(home_for($me));
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (login_locked($email)) {
        $error = 'Too many wrong attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again, or ask your teacher to reset your password.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash, status, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] === 'blocked') {
                $error = 'This account has been blocked. Please contact your teacher.';
            } else {
                clear_failed_logins($email);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $user['id'];
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                redirect(home_for($user));
            }
        } else {
            record_failed_login($email);
            $error = 'That email and password don\'t match. Check them and try again.';
        }
    }
}

$pageTitle = 'Log in';
$active = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="card auth-card">
    <img class="auth-logo" src="assets/logo.png" alt="<?= e(APP_NAME) ?>" width="92" height="92">
    <h1>Log in</h1>
    <p class="muted">Welcome back. Log in to see your classes.</p>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form" novalidate>
      <?= csrf_field() ?>
      <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <p class="muted center">New student? <a href="register.php">Create an account</a></p>
    <p class="muted center small">Forgot your password? Ask <?= e(TEACHER_NAME) ?> to reset it for you.</p>
  </div>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
