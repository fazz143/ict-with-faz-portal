<?php
require __DIR__ . '/includes/bootstrap.php';

$me = require_login();
if ($me['role'] !== 'student' || $me['status'] !== 'pending') {
    redirect(home_for($me));
}

$pageTitle = 'Waiting for approval';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="card auth-card center">
    <img class="auth-logo" src="assets/logo.png" alt="" width="92" height="92">
    <h1>Your account is waiting for approval</h1>
    <p class="muted">Hi <?= e($me['name']) ?>, your teacher needs to approve your account before you can join classes and watch recordings. Check back later, or ask <?= e(TEACHER_NAME) ?> to approve <strong><?= e($me['email']) ?></strong> on <a href="tel:<?= e(CONTACT_PHONE_INTL) ?>"><?= e(CONTACT_PHONE) ?></a>.</p>
    <a class="btn btn-primary" href="pending.php">Check again</a>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
