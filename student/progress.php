<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_student();
$pdo = db();
$uid = (int) $me['id'];

$stmt = $pdo->prepare('SELECT c.id, c.title,
        (SELECT COUNT(*) FROM recordings r WHERE r.class_id = c.id) AS total,
        (SELECT COUNT(*) FROM progress p JOIN recordings r ON r.id = p.recording_id WHERE r.class_id = c.id AND p.student_id = ? AND p.watched_at IS NOT NULL) AS done,
        (SELECT AVG(er.marks / e.max_marks) FROM exam_results er JOIN exams e ON e.id = er.exam_id WHERE er.student_id = ? AND e.class_id = c.id) AS exam_avg
    FROM enrollments en JOIN classes c ON c.id = en.class_id WHERE en.student_id = ? ORDER BY c.title');
$stmt->execute([$uid, $uid, $uid]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT e.title, e.exam_date, e.max_marks, c.title AS class_title, r.marks, r.remark,
        (SELECT AVG(r2.marks) FROM exam_results r2 WHERE r2.exam_id = e.id) AS class_avg
    FROM exam_results r JOIN exams e ON e.id = r.exam_id JOIN classes c ON c.id = e.class_id
    JOIN enrollments en ON en.class_id = e.class_id AND en.student_id = r.student_id
    WHERE r.student_id = ? ORDER BY e.exam_date, e.id');
$stmt->execute([$uid]);
$results = $stmt->fetchAll();

$pcts = array_map(fn ($r) => $r['marks'] / $r['max_marks'] * 100, $results);
$avg = $pcts ? array_sum($pcts) / count($pcts) : null;
$best = $pcts ? max($pcts) : null;
$trend = null;
if (count($pcts) >= 2) {
    $trend = end($pcts) - $pcts[count($pcts) - 2];
}

$pageTitle = 'My progress';
$active = 'progress';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>My progress</h1>
    <p class="muted">Your recordings and exam results across all your classes.</p>
  </div>
</div>

<div class="stats">
  <div class="stat"><strong><?= array_sum(array_column($classes, 'done')) ?> / <?= array_sum(array_column($classes, 'total')) ?></strong><span>Recordings watched</span></div>
  <div class="stat"><strong><?= count($results) ?></strong><span>Exams marked</span></div>
  <div class="stat stat-good"><strong><?= $avg !== null ? (int) round($avg) . '%' : '–' ?></strong><span>Exam average</span></div>
  <div class="stat"><strong><?= $trend === null ? '–' : ($trend >= 0 ? '+' : '') . (int) round($trend) . '%' ?></strong><span>Change since last exam</span></div>
</div>

<div class="grid-main">
  <section class="card">
    <h2>Exam results</h2>
    <?php if (!$results): ?>
      <p class="muted">No marks yet. Your results show here after your teacher marks an exam.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Exam</th><th>My marks</th><th>Score</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($results) as $r): $p = percent((float) $r['marks'], (float) $r['max_marks']); $ca = $r['class_avg'] !== null ? percent((float) $r['class_avg'], (float) $r['max_marks']) : null; ?>
        <tr>
          <td><strong><?= e($r['title']) ?></strong><div class="muted small"><?= e($r['class_title']) ?> &middot; <?= e(nice_date($r['exam_date'])) ?><?= $r['remark'] ? ' &middot; ' . e($r['remark']) : '' ?></div></td>
          <td class="nowrap"><span class="score"><?= e(fmt_marks($r['marks'])) ?></span> / <?= (int) $r['max_marks'] ?></td>
          <td style="min-width:150px"><div class="meter"><span><?= $p ?>%<?= $ca !== null ? ' &middot; class average ' . $ca . '%' : '' ?></span><div class="bar green"><span style="width:<?= $p ?>%"></span></div></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>By class</h2>
    <?php if (!$classes): ?><p class="muted">You're not in any class yet.</p><?php else: ?>
    <ul class="list">
      <?php foreach ($classes as $c): $pct = percent((int) $c['done'], (int) $c['total']); ?>
      <li class="list-row">
        <div class="grow">
          <a href="class.php?id=<?= (int) $c['id'] ?>"><strong><?= e($c['title']) ?></strong></a>
          <div class="progress-line" style="padding-top:6px"><div class="bar"><span style="width:<?= $pct ?>%"></span></div><span class="small"><?= (int) $c['done'] ?> / <?= (int) $c['total'] ?> watched</span></div>
          <div class="muted small" style="margin-top:4px">Exam average: <?= $c['exam_avg'] !== null ? (int) round($c['exam_avg'] * 100) . '%' : 'no marks yet' ?></div>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
