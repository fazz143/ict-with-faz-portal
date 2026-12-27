<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$slots = db()->query('SELECT s.*, c.title AS class_title FROM schedule s JOIN classes c ON c.id = s.class_id ORDER BY s.day_of_week, s.start_time')->fetchAll();
$byDay = [];
foreach ($slots as $s) {
    $byDay[(int) $s['day_of_week']][] = $s;
}
$today = (int) date('N');

$pageTitle = 'Timetable';
$active = 'timetable';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Weekly timetable</h1>
    <p class="muted">All class times. Students see only the classes they've joined.</p>
  </div>
  <a class="btn btn-primary" href="slot.php">Add class time</a>
</div>

<section class="card">
  <?php if (!$slots): ?>
    <div class="empty"><p>No class times yet. Add one for each weekly class.</p><a class="btn btn-primary" href="slot.php">Add class time</a></div>
  <?php else: foreach (DAY_NAMES as $n => $day): if (empty($byDay[$n])) { continue; } ?>
    <div class="tt-day<?= $n === $today ? ' today' : '' ?>">
      <h3><?= $day ?><?= $n === $today ? ' (today)' : '' ?></h3>
      <?php foreach ($byDay[$n] as $s): ?>
      <div class="tt-slot">
        <span class="tt-time"><?= e(nice_time($s['start_time'])) ?> – <?= e(nice_time($s['end_time'])) ?></span>
        <div class="grow">
          <a href="class.php?id=<?= (int) $s['class_id'] ?>&tab=timetable"><strong><?= e($s['class_title']) ?></strong></a>
          <span class="muted small"><?= $s['mode'] === 'online' ? 'Online' . ($s['meeting_url'] ? '' : ' (no meeting link yet)') : 'In person: ' . e($s['location']) ?></span>
        </div>
        <?php if ($s['mode'] === 'online' && $s['meeting_url']): ?><a class="btn btn-ghost btn-sm" href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener">Start class</a><?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="slot.php?id=<?= (int) $s['id'] ?>">Edit</a>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
