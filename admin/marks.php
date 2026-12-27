<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$stmt = $pdo->prepare('SELECT e.*, c.title AS class_title FROM exams e JOIN classes c ON c.id = e.class_id WHERE e.id = ?');
$stmt->execute([$id]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('error', 'That exam doesn\'t exist any more.');
    redirect('admin/classes.php');
}
$max = (int) $exam['max_marks'];

$stmt = $pdo->prepare("SELECT u.id, u.name, u.email, r.marks, r.remark
    FROM enrollments en JOIN users u ON u.id = en.student_id AND u.status = 'active'
    LEFT JOIN exam_results r ON r.student_id = u.id AND r.exam_id = ?
    WHERE en.class_id = ? ORDER BY u.name");
$stmt->execute([$id, $exam['class_id']]);
$students = $stmt->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $marksIn = $_POST['marks'] ?? [];
    $remarksIn = $_POST['remark'] ?? [];
    $save = $pdo->prepare('INSERT INTO exam_results (exam_id, student_id, marks, remark) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE marks = VALUES(marks), remark = VALUES(remark)');
    $clear = $pdo->prepare('DELETE FROM exam_results WHERE exam_id = ? AND student_id = ?');
    $saved = 0;
    $pdo->beginTransaction();
    foreach ($students as $s) {
        $sid = (int) $s['id'];
        $raw = trim((string) ($marksIn[$sid] ?? ''));
        $remark = mb_substr(trim((string) ($remarksIn[$sid] ?? '')), 0, 200);
        if ($raw === '') {
            $clear->execute([$id, $sid]);
            continue;
        }
        if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > $max) {
            $errors[] = "{$s['name']}: marks must be a number from 0 to {$max}.";
            continue;
        }
        $save->execute([$id, $sid, round((float) $raw, 2), $remark]);
        $saved++;
    }
    if ($errors) {
        $pdo->rollBack();
    } else {
        $pdo->commit();
        flash('success', "Marks saved for {$saved} student" . ($saved === 1 ? '' : 's') . '. Students can see them on their progress page.');
        redirect('admin/marks.php?id=' . $id);
    }
}

$given = array_filter($students, fn ($s) => $s['marks'] !== null);
$avg = $given ? array_sum(array_column($given, 'marks')) / count($given) : null;
$best = $given ? max(array_column($given, 'marks')) : null;

$pageTitle = 'Marks: ' . $exam['title'];
$active = 'classes';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="classes.php">Classes</a> <span>/</span> <a href="class.php?id=<?= (int) $exam['class_id'] ?>&tab=exams"><?= e($exam['class_title']) ?></a> <span>/</span> Marks</nav>
<div class="page-head">
  <div>
    <h1><?= e($exam['title']) ?></h1>
    <p class="muted"><?= e(nice_date($exam['exam_date'])) ?> &middot; out of <?= $max ?><?= $exam['exam_url'] ? ' &middot; <a href="' . e($exam['exam_url']) . '" target="_blank" rel="noopener">Open exam link</a>' : '' ?></p>
  </div>
  <a class="btn btn-ghost" href="exam.php?id=<?= (int) $exam['id'] ?>">Edit exam</a>
</div>

<div class="stats stats-3">
  <div class="stat"><strong><?= count($given) ?> / <?= count($students) ?></strong><span>Students marked</span></div>
  <div class="stat"><strong><?= $avg !== null ? percent($avg, $max) . '%' : '–' ?></strong><span>Class average</span></div>
  <div class="stat stat-good"><strong><?= $best !== null ? percent((float) $best, $max) . '%' : '–' ?></strong><span>Highest</span></div>
</div>

<?php if ($errors): ?><div class="alert alert-error" role="alert"><div>Nothing was saved. Fix these and save again:</div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?>

<section class="card">
  <?php if (!$students): ?>
    <div class="empty"><p>No students in this class yet.</p></div>
  <?php else: ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Student</th><th>Marks (out of <?= $max ?>)</th><th>Remark <span class="hint">optional</span></th></tr></thead>
      <tbody>
      <?php foreach ($students as $s): $sid = (int) $s['id'];
          $val = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['marks'][$sid] ?? '') : ($s['marks'] !== null ? fmt_marks($s['marks']) : '');
          $rem = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['remark'][$sid] ?? '') : $s['remark']; ?>
        <tr>
          <td><strong><?= e($s['name']) ?></strong><div class="muted small"><?= e($s['email']) ?></div></td>
          <td><input type="number" name="marks[<?= $sid ?>]" value="<?= e($val) ?>" min="0" max="<?= $max ?>" step="0.5" aria-label="Marks for <?= e($s['name']) ?>"></td>
          <td><input type="text" name="remark[<?= $sid ?>]" value="<?= e($rem) ?>" maxlength="200" aria-label="Remark for <?= e($s['name']) ?>" placeholder="e.g. Revise Unit 3"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="actions" style="margin-top:18px">
      <button class="btn btn-primary" type="submit">Save marks</button>
      <span class="muted small">Leave a box empty if the student didn't sit the exam.</span>
    </div>
  </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
