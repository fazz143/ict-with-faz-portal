<?php
require __DIR__ . '/includes/bootstrap.php';

if ($me = current_user()) {
    redirect(home_for($me));
}

$name = $email = $phone = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Enter your full name (2 to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^[0-9 +()-]{9,20}$/', $phone)) {
        $errors[] = 'Enter a phone number with 9 to 20 digits, or leave it empty.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Use a password with at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords don\'t match.';
    }
    if (!$errors) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'An account with this email already exists. Try logging in instead.';
        }
    }
    if (!$errors) {
        db()->prepare("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'student', 'pending')")
            ->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) db()->lastInsertId();
        redirect('pending.php');
    }
}

$pageTitle = 'Create student account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="card auth-card">
    <img class="auth-logo" src="assets/logo.png" alt="<?= e(APP_NAME) ?>" width="92" height="92">
    <h1>Create student account</h1>
    <p class="muted">Your teacher approves new accounts before you can watch recordings.</p>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" class="form" novalidate>
      <?= csrf_field() ?>
      <label>Full name
        <input type="text" name="name" value="<?= e($name) ?>" required maxlength="100" autocomplete="name">
      </label>
      <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" required maxlength="150" autocomplete="email">
      </label>
      <label>Phone or WhatsApp <span class="hint">Optional, so your teacher can contact you</span>
        <input type="tel" name="phone" value="<?= e($phone) ?>" maxlength="20" autocomplete="tel" placeholder="07X XXX XXXX">
      </label>
      <label>Password <span class="hint">At least 8 characters</span>
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
      </label>
      <label>Confirm password
        <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
      </label>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
    <p class="muted center">Already have an account? <a href="login.php">Log in</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
