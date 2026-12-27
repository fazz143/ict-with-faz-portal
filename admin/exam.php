<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$classes = $pdo->query('SELECT id, title FROM classes ORDER BY title')->fetchAll();
if (!$classes) {
    flash('info', 'Create a class first, then you can add exams to it.');
    redirect('admin/classes.php');
}

$exam = ['class_id' => int_param('class_id', $_GET) ?: (int) $classes[0]['id'], 'title' => '', 'description' => '', 'exam_url' => '', 'exam_date' => date('Y-m-d'), 'max_marks' => 100];
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM exams WHERE id = ?');
    $stmt->execute([$id]);
    $exam = $stmt->fetch() ?: null;
    if (!$exam) {
        flash('error', 'That exam doesn\'t exist any more.');
        redirect('admin/classes.php');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $exam['class_id'] = int_param('class_id', $_POST);
    $exam['title'] = trim((string) ($_POST['title'] ?? ''));
    $exam['description'] = trim((string) ($_POST['description'] ?? ''));
    $exam['exam_url'] = trim((string) ($_POST['exam_url'] ?? ''));
    $exam['exam_date'] = (string) ($_POST['exam_date'] ?? '');
    $exam['max_marks'] = int_param('max_marks', $_POST);

    if (!in_array($exam['class_id'], array_map('intval', array_column($classes, 'id')), true)) {
        $errors[] = 'Choose a class for this exam.';
    }
    if (mb_strlen($exam['title']) < 2 || mb_strlen($exam['title']) > 150) {
        $errors[] = 'Give the exam a title between 2 and 150 characters.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $exam['exam_date']);
    if (!$d || $d->format('Y-m-d') !== $exam['exam_date']) {
        $errors[] = 'Pick the exam date.';
    }
    if ($exam['max_marks'] < 1 || $exam['max_marks'] > 1000) {
        $errors[] = 'Total marks must be between 1 and 1000.';
    }
    if ($exam['exam_url'] !== '' && !valid_link($exam['exam_url'])) {
        $errors[] = 'The exam link must be a full link starting with https://';
    }
    if (mb_strlen($exam['description']) > 2000) {
        $errors[] = 'Keep the instructions under 2000 characters.';
    }
    if ($id && !$errors) {
        $over = $pdo->prepare('SELECT COUNT(*) FROM exam_results WHERE exam_id = ? AND marks > ?');
        $over->execute([$id, $exam['max_marks']]);
        if ($over->fetchColumn()) {
            $errors[] = 'Some students already have more marks than this total. Fix their marks first.';
        }
    }
    if (!$errors) {
        $params = [$exam['class_id'], $exam['title'], $exam['description'], $exam['exam_url'], $exam['exam_date'], $exam['max_marks']];
        if ($id) {
            $pdo->prepare('UPDATE exams SET class_id = ?, title = ?, description = ?, exam_url = ?, exam_date = ?, max_marks = ? WHERE id = ?')->execute([...$params, $id]);
            flash('success', 'Exam updated.');
            redirect('admin/class.php?id=' . $exam['class_id'] . '&tab=exams');
        }
        $pdo->prepare('INSERT INTO exams (class_id, title, description, exam_url, exam_date, max_marks) VALUES (?, ?, ?, ?, ?, ?)')->execute($params);
        flash('success', 'Exam added. Students in the class can see it now. Enter marks when they finish.');
        redirect('admin/class.php?id=' . $exam['class_id'] . '&tab=exams');
    }
}

$pageTitle = $id ? 'Edit exam' : 'Add exam';
$active = 'classes';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="classes.php">Classes</a> <span>/</span> <a href="class.php?id=<?= (int) $exam['class_id'] ?>&tab=exams">Exams</a> <span>/</span> <?= e($pageTitle) ?></nav>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>

<div class="grid-main">
  <section class="card">
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Class
        <select name="class_id" required>
          <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $exam['class_id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Exam title
        <input type="text" name="title" value="<?= e($exam['title']) ?>" required maxlength="150" placeholder="e.g. Unit 3 paper: Data representation">
      </label>
      <div class="form-row">
        <label>Exam date
          <input type="date" name="exam_date" value="<?= e($exam['exam_date']) ?>" required>
        </label>
        <label>Total marks
          <input type="number" name="max_marks" value="<?= (int) $exam['max_marks'] ?>" min="1" max="1000" required>
        </label>
      </div>
      <label>Exam link <span class="hint">Optional. A Google Form, or a Drive link to the paper.</span>
        <input type="url" name="exam_url" value="<?= e($exam['exam_url']) ?>" maxlength="500" placeholder="https://forms.gle/…">
      </label>
      <label>Instructions <span class="hint">Optional</span>
        <textarea name="description" rows="4" maxlength="2000" placeholder="Time allowed, which units it covers, how to submit"><?= e($exam['description']) ?></textarea>
      </label>
      <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Add exam' ?></button>
        <a class="btn btn-ghost" href="class.php?id=<?= (int) $exam['class_id'] ?>&tab=exams">Cancel</a>
      </div>
    </form>
  </section>
  <aside class="card help">
    <h2>How exams work</h2>
    <ol>
      <li>Make the paper as a Google Form (or share a PDF from Drive).</li>
      <li>Add it here with its link. Students see it under <strong>Exams</strong>.</li>
      <li>After they finish, open <strong>Enter marks</strong> and type each student's marks.</li>
      <li>Students then see their marks and progress on their <strong>My progress</strong> page.</li>
    </ol>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
