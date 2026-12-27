<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_student();
$ids = student_class_ids((int) $me['id']);
$slots = [];
if ($ids) {
    $stmt = db()->prepare('SELECT s.*, c.title AS class_title FROM schedule s JOIN classes c ON c.id = s.class_id
        WHERE s.class_id IN (' . placeholders($ids) . ') ORDER BY s.day_of_week, s.start_time');
    $stmt->execute($ids);
    $slots = $stmt->fetchAll();
}
$byDay = [];
foreach ($slots as $s) {
    $byDay[(int) $s['day_of_week']][] = $s;
}
$live = array_column(array_filter(upcoming_sessions($slots, 50), fn ($s) => $s['live']), 'id');
$today = (int) date('N');

$pageTitle = 'My timetable';
$active = 'timetable';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>My timetable</h1>
    <p class="muted">Weekly class times for the classes you've joined.</p>
  </div>
</div>

<section class="card">
  <?php if (!$slots): ?>
    <div class="empty"><p>No class times yet. Join a class, or check again after your teacher adds the timetable.</p></div>
  <?php else: foreach (DAY_NAMES as $n => $day): if (empty($byDay[$n])) { continue; } ?>
    <div class="tt-day<?= $n === $today ? ' today' : '' ?>">
      <h3><?= $day ?><?= $n === $today ? ' (today)' : '' ?></h3>
      <?php foreach ($byDay[$n] as $s): $isLive = in_array($s['id'], $live, true); ?>
      <div class="tt-slot">
        <span class="tt-time"><?= e(nice_time($s['start_time'])) ?> – <?= e(nice_time($s['end_time'])) ?></span>
        <div class="grow">
          <a href="class.php?id=<?= (int) $s['class_id'] ?>"><strong><?= e($s['class_title']) ?></strong></a>
          <span class="muted small"><?= $s['mode'] === 'online' ? 'Online' : 'In person: ' . e($s['location']) ?></span>
        </div>
        <?= $isLive ? '<span class="badge badge-live">Live now</span>' : '' ?>
        <?php if ($s['mode'] === 'online' && $s['meeting_url']): ?><a class="btn <?= $isLive ? 'btn-live' : 'btn-ghost' ?> btn-sm" href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener">Join online class</a><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
