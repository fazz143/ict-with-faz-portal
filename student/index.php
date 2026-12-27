<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_student();
$pdo = db();
$uid = (int) $me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['code'] ?? '')));
    $stmt = $pdo->prepare('SELECT id, title FROM classes WHERE join_code = ?');
    $stmt->execute([$code]);
    $class = $stmt->fetch();
    if (!$class) {
        flash('error', 'No class has that code. Check the six letters with your teacher and try again.');
    } elseif (student_in_class($uid, (int) $class['id'])) {
        flash('info', "You're already in {$class['title']}.");
    } else {
        $pdo->prepare('INSERT INTO enrollments (class_id, student_id) VALUES (?, ?)')->execute([$class['id'], $uid]);
        flash('success', "You joined {$class['title']}.");
        redirect('student/class.php?id=' . (int) $class['id']);
    }
    redirect('student/index.php');
}

$ids = student_class_ids($uid);
$in = placeholders($ids);

$classes = $slots = $toWatch = $notices = $exams = [];
$continue = null;
if ($ids) {
    $stmt = $pdo->prepare("SELECT c.id, c.title, c.description,
            (SELECT COUNT(*) FROM recordings r WHERE r.class_id = c.id) AS total,
            (SELECT COUNT(*) FROM progress p JOIN recordings r ON r.id = p.recording_id WHERE r.class_id = c.id AND p.student_id = ? AND p.watched_at IS NOT NULL) AS done
        FROM classes c WHERE c.id IN ($in) ORDER BY c.title");
    $stmt->execute([$uid, ...$ids]);
    $classes = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT s.*, c.title AS class_title FROM schedule s JOIN classes c ON c.id = s.class_id WHERE s.class_id IN ($in)");
    $stmt->execute($ids);
    $slots = upcoming_sessions($stmt->fetchAll(), 3);

    $stmt = $pdo->prepare("SELECT a.body, a.created_at, c.title AS class_title, c.id AS class_id FROM announcements a JOIN classes c ON c.id = a.class_id
        WHERE a.class_id IN ($in) ORDER BY a.created_at DESC LIMIT 4");
    $stmt->execute($ids);
    $notices = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT e.id, e.title, e.exam_date, e.exam_url, e.max_marks, c.title AS class_title, r.marks
        FROM exams e JOIN classes c ON c.id = e.class_id LEFT JOIN exam_results r ON r.exam_id = e.id AND r.student_id = ?
        WHERE e.class_id IN ($in) AND (e.exam_date >= CURDATE() OR r.marks IS NULL AND e.exam_date >= CURDATE() - INTERVAL 7 DAY)
        ORDER BY e.exam_date LIMIT 4");
    $stmt->execute([$uid, ...$ids]);
    $exams = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.id, r.title, r.class_date, c.title AS class_title, p.opened_at
        FROM recordings r JOIN classes c ON c.id = r.class_id
        LEFT JOIN progress p ON p.recording_id = r.id AND p.student_id = ?
        WHERE r.class_id IN ($in) AND p.watched_at IS NULL
        ORDER BY r.class_date DESC, r.id DESC LIMIT 5");
    $stmt->execute([$uid, ...$ids]);
    $toWatch = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.id, r.title, c.title AS class_title FROM progress p JOIN recordings r ON r.id = p.recording_id JOIN classes c ON c.id = r.class_id
        WHERE p.student_id = ? AND p.watched_at IS NULL AND r.class_id IN ($in) ORDER BY p.opened_at DESC LIMIT 1");
    $stmt->execute([$uid, ...$ids]);
    $continue = $stmt->fetch() ?: null;
}

$pageTitle = 'My classes';
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Hi, <?= e(explode(' ', $me['name'])[0]) ?></h1>
    <p class="muted"><?= $classes ? date('l, j F') : 'Join your first class with the code your teacher gave you.' ?></p>
  </div>
  <form method="post" class="join-form">
    <?= csrf_field() ?>
    <label class="sr-only" for="code">Class code</label>
    <input id="code" type="text" name="code" placeholder="Class code" maxlength="8" autocomplete="off" required class="code-input">
    <button class="btn btn-primary" type="submit">Join class</button>
  </form>
</div>

<?php if (!$classes): ?>
  <section class="card empty"><p>You're not in any classes yet. Ask <?= e(TEACHER_NAME) ?> for the six-letter class code and enter it above.</p></section>
<?php else: ?>

<?php if ($slots): $n = $slots[0]; ?>
<section class="card next-class<?= $n['live'] ? ' is-live' : '' ?>">
  <span class="icon-box big"><?= icon($n['mode'] === 'online' ? 'video' : 'calendar', 20) ?></span>
  <div class="grow">
    <span class="muted small"><?= $n['live'] ? 'Happening now' : 'Next class' ?></span>
    <strong><?= e($n['class_title']) ?></strong>
    <span class="muted small"><?= e($n['when']) ?>, <?= e(nice_time($n['start_time'])) ?> – <?= e(nice_time($n['end_time'])) ?> &middot; <?= $n['mode'] === 'online' ? 'Online' : e($n['location']) ?></span>
  </div>
  <?php if ($n['mode'] === 'online' && $n['meeting_url']): ?>
    <a class="btn <?= $n['live'] ? 'btn-live' : 'btn-primary' ?>" href="<?= e($n['meeting_url']) ?>" target="_blank" rel="noopener"><?= $n['live'] ? 'Join now' : 'Join online class' ?></a>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($continue): ?>
<a class="card continue" href="watch.php?id=<?= (int) $continue['id'] ?>">
  <span class="icon-box big"><?= icon('play', 18) ?></span>
  <div class="grow">
    <span class="muted small">Continue watching</span>
    <strong><?= e($continue['title']) ?></strong>
    <span class="muted small"><?= e($continue['class_title']) ?></span>
  </div>
  <span class="btn btn-ghost btn-sm">Resume</span>
</a>
<?php endif; ?>

<div class="grid-main">
  <div class="stack">
    <section>
      <h2 class="section-title">Your classes</h2>
      <div class="class-grid">
        <?php foreach ($classes as $c): $pct = percent((int) $c['done'], (int) $c['total']); ?>
        <a class="card class-card" href="class.php?id=<?= (int) $c['id'] ?>">
          <h3><?= e($c['title']) ?></h3>
          <?php if ($c['description']): ?><p class="muted small clamp"><?= e($c['description']) ?></p><?php endif; ?>
          <div class="progress-line">
            <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
            <span class="small"><?= (int) $c['done'] ?> / <?= (int) $c['total'] ?> watched</span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <h2>Not watched yet</h2>
      <?php if (!$toWatch): ?>
        <p class="muted">You're all caught up. New recordings will show up here.</p>
      <?php else: ?>
      <ul class="list">
        <?php foreach ($toWatch as $r): ?>
        <li>
          <a class="list-row link-row" href="watch.php?id=<?= (int) $r['id'] ?>">
            <span class="icon-box"><?= icon('play', 14) ?></span>
            <div class="grow"><strong><?= e($r['title']) ?></strong><div class="muted small"><?= e($r['class_title']) ?> &middot; <?= e(nice_date($r['class_date'])) ?></div></div>
            <?php if (!$r['opened_at']): ?><span class="badge badge-new">New</span><?php endif; ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <h2>Announcements</h2>
      <?php if (!$notices): ?>
        <p class="muted">No announcements right now.</p>
      <?php else: foreach ($notices as $a): ?>
        <div class="notice">
          <p><?= e($a['body']) ?></p>
          <span class="muted small"><a href="class.php?id=<?= (int) $a['class_id'] ?>&tab=announcements"><?= e($a['class_title']) ?></a> &middot; <?= e(nice_date($a['created_at'])) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h2>Exams</h2><a class="link" href="progress.php">My results</a></div>
      <?php if (!$exams): ?>
        <p class="muted">No upcoming exams.</p>
      <?php else: ?>
      <ul class="list">
        <?php foreach ($exams as $x): ?>
        <li class="list-row">
          <span class="icon-box"><?= icon('exam') ?></span>
          <div class="grow"><strong><?= e($x['title']) ?></strong><div class="muted small"><?= e($x['class_title']) ?> &middot; <?= e(nice_date($x['exam_date'])) ?></div></div>
          <?php if ($x['exam_url']): ?><a class="btn btn-ghost btn-sm" href="<?= e($x['exam_url']) ?>" target="_blank" rel="noopener">Open</a><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
