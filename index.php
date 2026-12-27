<?php
require __DIR__ . '/includes/bootstrap.php';

if ($me = current_user()) {
    redirect(home_for($me));
}

$pageTitle = APP_TAGLINE;
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-text">
    <p class="eyebrow-name"><?= e(APP_NAME) ?> &middot; A/L ICT with <?= e(TEACHER_NAME) ?></p>
    <h1>Everything for your A/L ICT class, in one place.</h1>
    <p class="lead">Watch class recordings, read notes, check your class timetable, join online classes and see your exam results. Sign up, then join your class with the code from your teacher.</p>
    <div class="actions">
      <a class="btn btn-primary btn-lg" href="register.php">Create student account</a>
      <a class="btn btn-ghost btn-lg" href="login.php">Log in</a>
    </div>
  </div>
  <div class="hero-logo">
    <img src="assets/logo.png" alt="<?= e(APP_NAME) ?>: <?= e(APP_TAGLINE) ?>" width="320" height="320">
  </div>
</section>

<section class="features">
  <div class="feature">
    <span class="icon-box"><?= icon('video', 18) ?></span>
    <h3>Class recordings</h3>
    <p>Missed a class? Watch every lesson in order and mark what you've finished.</p>
  </div>
  <div class="feature">
    <span class="icon-box"><?= icon('note', 18) ?></span>
    <h3>Notes</h3>
    <p>Short notes, past papers and handouts for each class, ready to read on your phone.</p>
  </div>
  <div class="feature">
    <span class="icon-box"><?= icon('calendar', 18) ?></span>
    <h3>Timetable and online classes</h3>
    <p>See when your next class is, and join online classes with one tap.</p>
  </div>
  <div class="feature">
    <span class="icon-box"><?= icon('chart', 18) ?></span>
    <h3>Exams and progress</h3>
    <p>Open exam papers, then see your marks and how you're improving.</p>
  </div>
</section>

<section class="card contact-strip">
  <div>
    <h2>Join the class</h2>
    <p>For class times, fees or your class code, contact <?= e(TEACHER_NAME) ?>. Follow us on Instagram for class updates.</p>
  </div>
  <div class="actions">
    <a class="btn btn-primary" href="tel:<?= e(CONTACT_PHONE_INTL) ?>">Call <?= e(CONTACT_PHONE) ?></a>
    <a class="btn btn-ghost" href="https://wa.me/<?= e(ltrim(CONTACT_PHONE_INTL, '+')) ?>" target="_blank" rel="noopener">WhatsApp</a>
    <a class="btn btn-ghost" href="<?= e(INSTAGRAM_URL) ?>" target="_blank" rel="noopener">Instagram</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
