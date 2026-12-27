<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
$stmt->execute([$id]);
$student = $stmt->fetch();
if (!$student) {
    flash('error', 'That student account doesn\'t exist any more.');
    redirect('admin/students.php');
}

$stmt = $pdo->prepare('SELECT c.id, c.title, en.joined_at,
        (SELECT COUNT(*) FROM recordings r WHERE r.class_id = c.id) AS total,
        (SELECT COUNT(*) FROM progress p JOIN recordings r ON r.id = p.recording_id WHERE r.class_id = c.id AND p.student_id = ? AND p.watched_at IS NOT NULL) AS done
    FROM enrollments en JOIN classes c ON c.id = en.class_id WHERE en.student_id = ? ORDER BY c.title');
$stmt->execute([$id, $id]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT e.title, e.exam_date, e.max_marks, c.title AS class_title, r.marks, r.remark
    FROM exam_results r JOIN exams e ON e.id = r.exam_id JOIN classes c ON c.id = e.class_id
    WHERE r.student_id = ? ORDER BY e.exam_date DESC');
$stmt->execute([$id]);
$results = $stmt->fetchAll();
$avg = $results ? array_sum(array_map(fn ($r) => $r['marks'] / $r['max_marks'], $results)) / count($results) * 100 : null;

$pageTitle = $student['name'];
$active = 'students';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="students.php">Students</a> <span>/</span> <?= e($student['name']) ?></nav>
<div class="page-head">
  <div>
    <h1><?= e($student['name']) ?></h1>
    <p class="muted"><?= e($student['email']) ?><?= $student['phone'] ? ' &middot; <a href="tel:' . e($student['phone']) . '">' . e($student['phone']) . '</a>' : '' ?> &middot; joined <?= e(nice_date($student['created_at'])) ?></p>
  </div>
  <span class="badge badge-<?= e($student['status']) ?>"><?= ['pending' => 'Waiting for approval', 'active' => 'Approved', 'blocked' => 'Blocked'][$student['status']] ?></span>
</div>

<div class="stats stats-3">
  <div class="stat"><strong><?= count($classes) ?></strong><span>Classes</span></div>
  <div class="stat"><strong><?= array_sum(array_column($classes, 'done')) ?> / <?= array_sum(array_column($classes, 'total')) ?></strong><span>Recordings watched</span></div>
  <div class="stat stat-good"><strong><?= $avg !== null ? (int) round($avg) . '%' : '–' ?></strong><span>Exam average</span></div>
</div>

<div class="grid-2">
  <section class="card">
    <h2>Classes</h2>
    <?php if (!$classes): ?><p class="muted">Not in any class yet.</p><?php else: ?>
    <ul class="list">
      <?php foreach ($classes as $c): $pct = percent((int) $c['done'], (int) $c['total']); ?>
      <li class="list-row">
        <div class="grow"><a href="class.php?id=<?= (int) $c['id'] ?>&tab=students"><strong><?= e($c['title']) ?></strong></a>
          <div class="progress-line" style="padding-top:6px"><div class="bar"><span style="width:<?= $pct ?>%"></span></div><span class="small"><?= (int) $c['done'] ?> / <?= (int) $c['total'] ?></span></div></div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2>Exam results</h2>
    <?php if (!$results): ?><p class="muted">No marks yet.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Exam</th><th>Marks</th></tr></thead>
      <tbody>
      <?php foreach ($results as $r): $p = percent((float) $r['marks'], (float) $r['max_marks']); ?>
        <tr>
          <td><strong><?= e($r['title']) ?></strong><div class="muted small"><?= e($r['class_title']) ?> &middot; <?= e(nice_date($r['exam_date'])) ?><?= $r['remark'] ? ' &middot; ' . e($r['remark']) : '' ?></div></td>
          <td class="nowrap"><span class="score"><?= e(fmt_marks($r['marks'])) ?></span> / <?= (int) $r['max_marks'] ?> <span class="muted small">(<?= $p ?>%)</span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
