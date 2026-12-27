<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$classes = $pdo->query('SELECT id, title FROM classes ORDER BY title')->fetchAll();
if (!$classes) {
    flash('info', 'Create a class first, then you can add recordings to it.');
    redirect('admin/classes.php');
}

$rec = [
    'class_id'    => int_param('class_id', $_GET) ?: (int) $classes[0]['id'],
    'title'       => '',
    'description' => '',
    'video_url'   => '',
    'class_date'  => date('Y-m-d'),
];
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM recordings WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('error', 'That recording doesn\'t exist any more.');
        redirect('admin/classes.php');
    }
    $rec = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $rec['class_id'] = int_param('class_id', $_POST);
    $rec['title'] = trim((string) ($_POST['title'] ?? ''));
    $rec['description'] = trim((string) ($_POST['description'] ?? ''));
    $rec['video_url'] = trim((string) ($_POST['video_url'] ?? ''));
    $rec['class_date'] = (string) ($_POST['class_date'] ?? '');

    if (!in_array($rec['class_id'], array_map('intval', array_column($classes, 'id')), true)) {
        $errors[] = 'Choose a class for this recording.';
    }
    if (mb_strlen($rec['title']) < 2 || mb_strlen($rec['title']) > 150) {
        $errors[] = 'Give the recording a title between 2 and 150 characters.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $rec['class_date']);
    if (!$d || $d->format('Y-m-d') !== $rec['class_date']) {
        $errors[] = 'Pick the date the class was held.';
    }
    if (strlen($rec['video_url']) > 500 || video_embed($rec['video_url']) === null) {
        $errors[] = 'Paste a YouTube or Google Drive video link. A Drive link looks like drive.google.com/file/d/…/view.';
    }
    if (mb_strlen($rec['description']) > 2000) {
        $errors[] = 'Keep the description under 2000 characters.';
    }

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE recordings SET class_id = ?, title = ?, description = ?, video_url = ?, class_date = ? WHERE id = ?')
                ->execute([$rec['class_id'], $rec['title'], $rec['description'], $rec['video_url'], $rec['class_date'], $id]);
            flash('success', 'Recording updated.');
        } else {
            $pdo->prepare('INSERT INTO recordings (class_id, title, description, video_url, class_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$rec['class_id'], $rec['title'], $rec['description'], $rec['video_url'], $rec['class_date']]);
            flash('success', 'Recording added. Students in the class can watch it now.');
        }
        redirect('admin/class.php?id=' . $rec['class_id'] . '&tab=recordings');
    }
}

$pageTitle = $id ? 'Edit recording' : 'Add recording';
$active = 'classes';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="classes.php">Classes</a> <span>/</span> <?= $id ? 'Edit recording' : 'Add recording' ?></nav>

<div class="page-head">
  <h1><?= $id ? 'Edit recording' : 'Add recording' ?></h1>
</div>

<div class="grid-main">
  <section class="card">
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Class
        <select name="class_id" required>
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $rec['class_id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="form-row">
        <label class="grow">Title
          <input type="text" name="title" value="<?= e($rec['title']) ?>" required maxlength="150" placeholder="e.g. Lesson 5: Photosynthesis">
        </label>
        <label>Class date
          <input type="date" name="class_date" value="<?= e($rec['class_date']) ?>" required>
        </label>
      </div>
      <label>Video link <span class="hint">YouTube or Google Drive</span>
        <input type="url" name="video_url" id="video-url" value="<?= e($rec['video_url']) ?>" required maxlength="500" placeholder="https://drive.google.com/file/d/…/view">
        <span class="field-note" id="video-check" aria-live="polite"></span>
      </label>
      <label>Description <span class="hint">Optional</span>
        <textarea name="description" rows="4" maxlength="2000" placeholder="What this lesson covers, homework, or page numbers"><?= e($rec['description']) ?></textarea>
      </label>
      <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Add recording' ?></button>
        <a class="btn btn-ghost" href="class.php?id=<?= (int) $rec['class_id'] ?>">Cancel</a>
      </div>
    </form>
  </section>

  <aside class="card help">
    <h2>How to get the link</h2>
    <h3>Google Drive</h3>
    <ol>
      <li>Upload the video to Google Drive.</li>
      <li>Right-click it and choose <strong>Share</strong>.</li>
      <li>Under General access, choose <strong>Anyone with the link</strong> and keep the role as <strong>Viewer</strong>.</li>
      <li>Click <strong>Copy link</strong> and paste it here.</li>
    </ol>
    <p class="muted small">New uploads can take a few minutes to process in Drive before they play.</p>
    <h3>YouTube</h3>
    <ol>
      <li>Upload the video and set visibility to <strong>Unlisted</strong>.</li>
      <li>Click <strong>Share</strong>, copy the link and paste it here.</li>
    </ol>
    <p class="muted small">Unlisted videos don't show up in YouTube search. Only people with the link can watch them.</p>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
