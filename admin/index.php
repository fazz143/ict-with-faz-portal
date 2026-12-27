<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();

$stats = $pdo->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active') AS students,
    (SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'pending') AS pending,
    (SELECT COUNT(*) FROM classes) AS classes,
    (SELECT COUNT(*) FROM recordings) AS recordings,
    (SELECT COUNT(*) FROM notes) AS notes")->fetch();

$slots = $pdo->query('SELECT s.*, c.title AS class_title FROM schedule s JOIN classes c ON c.id = s.class_id')->fetchAll();
$next = upcoming_sessions($slots, 4);

$exams = $pdo->query("SELECT e.id, e.title, e.exam_date, e.max_marks, c.title AS class_title,
        (SELECT COUNT(*) FROM exam_results r WHERE r.exam_id = e.id) AS marked,
        (SELECT COUNT(*) FROM enrollments en JOIN users u ON u.id = en.student_id AND u.status = 'active' WHERE en.class_id = e.class_id) AS enrolled
    FROM exams e JOIN classes c ON c.id = e.class_id
    WHERE e.exam_date >= CURDATE() - INTERVAL 14 DAY
    ORDER BY e.exam_date DESC LIMIT 5")->fetchAll();

$recent = $pdo->query("SELECT r.id, r.title, r.class_date, c.id AS class_id, c.title AS class_title,
        (SELECT COUNT(*) FROM enrollments en JOIN users u ON u.id = en.student_id AND u.status = 'active' WHERE en.class_id = c.id) AS enrolled,
        (SELECT COUNT(*) FROM progress p JOIN enrollments en ON en.student_id = p.student_id AND en.class_id = c.id
            JOIN users u ON u.id = p.student_id AND u.status = 'active'
            WHERE p.recording_id = r.id AND p.watched_at IS NOT NULL) AS watched
    FROM recordings r JOIN classes c ON c.id = r.class_id
    ORDER BY r.class_date DESC, r.id DESC LIMIT 5")->fetchAll();

$pending = $pdo->query("SELECT id, name, email, phone, created_at FROM users
    WHERE role = 'student' AND status = 'pending' ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Teacher dashboard';
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Welcome, <?= e($me['name']) ?></h1>
    <p class="muted"><?= date('l, j F Y') ?></p>
  </div>
  <div class="actions">
    <a class="btn btn-ghost" href="note.php">Add note</a>
    <a class="btn btn-ghost" href="exam.php">Add exam</a>
    <a class="btn btn-primary" href="recording.php">Add recording</a>
  </div>
</div>

<div class="stats">
  <a class="stat" href="students.php?status=active"><strong><?= (int) $stats['students'] ?></strong><span>Students</span></a>
  <a class="stat" href="classes.php"><strong><?= (int) $stats['classes'] ?></strong><span>Classes</span></a>
  <a class="stat" href="classes.php"><strong><?= (int) $stats['recordings'] ?></strong><span>Recordings</span></a>
  <a class="stat" href="classes.php"><strong><?= (int) $stats['notes'] ?></strong><span>Notes</span></a>
</div>

<?php if ($pending): ?>
<section class="card card-accent">
  <div class="card-head">
    <h2><?= (int) $stats['pending'] ?> student<?= $stats['pending'] == 1 ? '' : 's' ?> waiting for approval</h2>
    <a href="students.php?status=pending" class="link">See all</a>
  </div>
  <ul class="list">
    <?php foreach ($pending as $p): ?>
    <li class="list-row">
      <span class="avatar"><?= e(initials($p['name'])) ?></span>
      <div class="grow"><strong><?= e($p['name']) ?></strong><div class="muted small"><?= e($p['email']) ?><?= $p['phone'] ? ' &middot; ' . e($p['phone']) : '' ?> &middot; signed up <?= e(nice_date($p['created_at'])) ?></div></div>
      <form method="post" action="students.php" class="inline">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="back" value="dashboard">
        <button class="btn btn-primary btn-sm" name="action" value="approve">Approve</button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<div class="grid-main">
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2>Coming up</h2><a href="timetable.php" class="link">Full timetable</a></div>
      <?php if (!$next): ?>
        <p class="muted">No class times yet. <a href="slot.php">Add your weekly classes</a> so students know when to join.</p>
      <?php else: ?>
      <ul class="list">
        <?php foreach ($next as $s): ?>
        <li class="list-row">
          <span class="icon-box"><?= icon('calendar') ?></span>
          <div class="grow">
            <strong><?= e($s['class_title']) ?></strong> <?= $s['live'] ? '<span class="badge badge-live">Live now</span>' : '' ?>
            <div class="muted small"><?= e($s['when']) ?>, <?= e(nice_time($s['start_time'])) ?> – <?= e(nice_time($s['end_time'])) ?> &middot; <?= $s['mode'] === 'online' ? 'Online' : e($s['location']) ?></div>
          </div>
          <?php if ($s['mode'] === 'online' && $s['meeting_url']): ?><a class="btn <?= $s['live'] ? 'btn-live' : 'btn-ghost' ?> btn-sm" href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener">Start class</a><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h2>Latest recordings</h2><a href="recording.php" class="link">Add recording</a></div>
      <?php if (!$recent): ?>
        <div class="empty"><p>No recordings yet. Create a class, then add your first recording.</p><a class="btn btn-primary" href="classes.php">Go to classes</a></div>
      <?php else: ?>
      <ul class="list">
        <?php foreach ($recent as $r): $pct = percent((int) $r['watched'], (int) $r['enrolled']); ?>
        <li class="list-row">
          <span class="icon-box"><?= icon('play', 14) ?></span>
          <div class="grow">
            <a href="watchers.php?id=<?= (int) $r['id'] ?>"><strong><?= e($r['title']) ?></strong></a>
            <div class="muted small"><?= e($r['class_title']) ?> &middot; <?= e(nice_date($r['class_date'])) ?></div>
          </div>
          <div class="meter"><span><?= (int) $r['watched'] ?> / <?= (int) $r['enrolled'] ?> watched</span><div class="bar"><span style="width:<?= $pct ?>%"></span></div></div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <section class="card">
    <div class="card-head"><h2>Exams</h2><a href="exam.php" class="link">Add exam</a></div>
    <?php if (!$exams): ?>
      <p class="muted">No recent or upcoming exams.</p>
    <?php else: ?>
    <ul class="list">
      <?php foreach ($exams as $x): ?>
      <li class="list-row">
        <span class="icon-box"><?= icon('exam') ?></span>
        <div class="grow">
          <strong><?= e($x['title']) ?></strong>
          <div class="muted small"><?= e($x['class_title']) ?> &middot; <?= e(nice_date($x['exam_date'])) ?> &middot; <?= (int) $x['marked'] ?> / <?= (int) $x['enrolled'] ?> marked</div>
        </div>
        <a class="btn btn-ghost btn-sm" href="marks.php?id=<?= (int) $x['id'] ?>">Marks</a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
