<?php
/** @var string $pageTitle  @var string $active */
$me = current_user();
$active = $active ?? '';
$links = [];
if ($me && !$me['must_change_password']) {
    if ($me['role'] === 'admin') {
        $links = [
            'dashboard' => ['admin/index.php', 'Dashboard'],
            'classes'   => ['admin/classes.php', 'Classes'],
            'timetable' => ['admin/timetable.php', 'Timetable'],
            'students'  => ['admin/students.php', 'Students'],
        ];
    } elseif ($me['status'] === 'active') {
        $links = [
            'dashboard' => ['student/index.php', 'My classes'],
            'timetable' => ['student/timetable.php', 'Timetable'],
            'progress'  => ['student/progress.php', 'My progress'],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
<meta name="description" content="<?= e(APP_NAME) ?>: <?= e(APP_TAGLINE) ?>. Class recordings, notes, timetable and exams for students of <?= e(TEACHER_NAME) ?>.">
<meta name="theme-color" content="#111111">
<meta property="og:title" content="<?= e(APP_NAME) ?>">
<meta property="og:description" content="<?= e(APP_TAGLINE) ?>">
<meta property="og:image" content="<?= url('assets/logo.png') ?>">
<link rel="icon" type="image/png" href="<?= url('assets/favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= url('assets/apple-touch-icon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/style.css?v=4') ?>">
</head>
<body>
<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="<?= url($me ? home_for($me) : 'index.php') ?>">
      <img src="<?= url('assets/emblem.png') ?>" alt="" width="42" height="42" class="brand-logo">
      <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_TAGLINE) ?></small></span>
    </a>
    <?php if ($links || !$me): ?>
    <button class="nav-toggle" id="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button>
    <?php endif; ?>
    <nav class="main-nav" id="main-nav" aria-label="Main">
      <?php foreach ($links as $key => [$href, $label]): ?>
        <a href="<?= url($href) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($me): ?>
        <a href="<?= url('profile.php') ?>" class="nav-user<?= $active === 'profile' ? ' active' : '' ?>" title="Profile">
          <span class="avatar"><?= e(initials($me['name'])) ?></span><span class="nav-user-name"><?= e($me['name']) ?></span>
        </a>
        <form method="post" action="<?= url('logout.php') ?>" class="inline">
          <?= csrf_field() ?>
          <button class="btn btn-ghost btn-sm" type="submit">Log out</button>
        </form>
      <?php else: ?>
        <a href="<?= url('login.php') ?>"<?= $active === 'login' ? ' class="active"' : '' ?>>Log in</a>
        <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Sign up</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap page">
<?php foreach (take_flashes() as [$type, $msg]): ?>
  <div class="alert alert-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
<?php endforeach; ?>
