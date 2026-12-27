<?php
require __DIR__ . '/includes/bootstrap.php';

$me = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'name') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Enter a name between 2 and 100 characters.';
        } elseif ($phone !== '' && !preg_match('/^[0-9 +()-]{9,20}$/', $phone)) {
            $errors[] = 'Enter a phone number with 9 to 20 digits, or leave it empty.';
        } else {
            db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone, $me['id']]);
            flash('success', 'Your details have been updated.');
            redirect('profile.php');
        }
    }

    if ($action === 'email') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$me['id']]);
        $taken = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $taken->execute([$email, $me['id']]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors[] = 'Enter a valid email address.';
        } elseif (!password_verify((string) ($_POST['current'] ?? ''), (string) $stmt->fetchColumn())) {
            $errors[] = 'Your current password isn\'t right.';
        } elseif ($taken->fetchColumn()) {
            $errors[] = 'Another account already uses that email.';
        } else {
            db()->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, $me['id']]);
            flash('success', 'Your login email is now ' . $email . '.');
            redirect('profile.php');
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$me['id']]);
        if (!password_verify($current, (string) $stmt->fetchColumn())) {
            $errors[] = 'Your current password isn\'t right.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'Use a new password with at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'The two new passwords don\'t match.';
        } elseif ($new === $current) {
            $errors[] = 'Choose a new password that is different from the current one.';
        } else {
            db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('success', 'Your password has been changed.');
            redirect($me['must_change_password'] ? home_for($me) : 'profile.php');
        }
    }
}

$pageTitle = 'Profile';
$active = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Profile</h1>
    <p class="muted"><?= e($me['email']) ?> &middot; <?= $me['role'] === 'admin' ? 'Teacher' : 'Student' ?> since <?= e(nice_date($me['created_at'])) ?></p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="grid-2">
  <?php if (!$me['must_change_password']): ?>
  <section class="card">
    <h2>Your details</h2>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="name">
      <label>Full name
        <input type="text" name="name" value="<?= e($me['name']) ?>" required maxlength="100">
      </label>
      <label>Phone or WhatsApp <span class="hint">Optional</span>
        <input type="tel" name="phone" value="<?= e($me['phone']) ?>" maxlength="20" autocomplete="tel">
      </label>
      <button class="btn btn-primary" type="submit">Save details</button>
    </form>
  </section>

  <section class="card">
    <h2>Login email</h2>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="email">
      <label>Email
        <input type="email" name="email" value="<?= e($me['email']) ?>" required maxlength="150" autocomplete="email">
      </label>
      <label>Current password <span class="hint">To confirm it's you</span>
        <input type="password" name="current" required autocomplete="current-password">
      </label>
      <button class="btn btn-primary" type="submit">Save email</button>
    </form>
  </section>
  <?php endif; ?>

  <section class="card">
    <h2><?= $me['must_change_password'] ? 'Set a new password' : 'Change password' ?></h2>
    <?php if ($me['must_change_password']): ?>
      <p class="muted">You're using a starting or temporary password. Choose your own password to continue.</p>
    <?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <label>Current password
        <input type="password" name="current" required autocomplete="current-password">
      </label>
      <label>New password <span class="hint">At least 8 characters</span>
        <input type="password" name="new" required minlength="8" autocomplete="new-password">
      </label>
      <label>Confirm new password
        <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
      </label>
      <button class="btn btn-primary" type="submit">Change password</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
