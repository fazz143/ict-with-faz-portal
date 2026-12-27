<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$errors = [];
$title = $description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
        $errors[] = 'Give the class a name between 2 and 120 characters.';
    }
    if (mb_strlen($description) > 1000) {
        $errors[] = 'Keep the description under 1000 characters.';
    }
    if (!$errors) {
        $code = new_join_code();
        db()->prepare('INSERT INTO classes (title, description, join_code) VALUES (?, ?, ?)')
            ->execute([$title, $description, $code]);
        $id = (int) db()->lastInsertId();
        flash('success', "Class created. Share the join code {$code} with your students.");
        redirect('admin/class.php?id=' . $id);
    }
}

$classes = db()->query("SELECT c.*,
        (SELECT COUNT(*) FROM enrollments en JOIN users u ON u.id = en.student_id AND u.status = 'active' WHERE en.class_id = c.id) AS students,
        (SELECT COUNT(*) FROM recordings r WHERE r.class_id = c.id) AS recordings,
        (SELECT COUNT(*) FROM notes n WHERE n.class_id = c.id) AS notes,
        (SELECT COUNT(*) FROM exams x WHERE x.class_id = c.id) AS exams,
        (SELECT MAX(class_date) FROM recordings r WHERE r.class_id = c.id) AS last_date
    FROM classes c ORDER BY c.created_at DESC")->fetchAll();

$pageTitle = 'Classes';
$active = 'classes';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Classes</h1>
    <p class="muted">Each class has its own join code, recordings, notes, timetable and exams. Students enter the code to join.</p>
  </div>
</div>

<div class="grid-main">
  <section>
    <?php if (!$classes): ?>
      <div class="card empty"><p>You haven't created a class yet. Use the form to create your first one.</p></div>
    <?php else: ?>
    <div class="class-grid">
      <?php foreach ($classes as $c): ?>
      <a class="card class-card" href="class.php?id=<?= (int) $c['id'] ?>">
        <h3><?= e($c['title']) ?></h3>
        <?php if ($c['description']): ?><p class="muted small clamp"><?= e($c['description']) ?></p><?php endif; ?>
        <div class="class-meta">
          <span><?= (int) $c['students'] ?> students</span>
          <span><?= (int) $c['recordings'] ?> recordings</span>
          <span><?= (int) $c['notes'] ?> notes</span>
          <span><?= (int) $c['exams'] ?> exams</span>
        </div>
        <div class="class-foot">
          <span class="code-pill"><?= e($c['join_code']) ?></span>
          <span class="muted small"><?= $c['last_date'] ? 'Last class ' . e(nice_date($c['last_date'])) : 'No recordings yet' ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Create a class</h2>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Class name
        <input type="text" name="title" value="<?= e($title) ?>" required maxlength="120" placeholder="e.g. 2027 A/L ICT Theory">
      </label>
      <label>Description <span class="hint">Optional</span>
        <textarea name="description" rows="3" maxlength="1000" placeholder="What this class covers, or when it meets"><?= e($description) ?></textarea>
      </label>
      <button class="btn btn-primary btn-block" type="submit">Create class</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
