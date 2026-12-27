<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$classes = $pdo->query('SELECT id, title FROM classes ORDER BY title')->fetchAll();
if (!$classes) {
    flash('info', 'Create a class first, then you can add notes to it.');
    redirect('admin/classes.php');
}

$note = ['class_id' => int_param('class_id', $_GET) ?: (int) $classes[0]['id'], 'title' => '', 'body' => '', 'file_url' => ''];
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = ?');
    $stmt->execute([$id]);
    $note = $stmt->fetch() ?: null;
    if (!$note) {
        flash('error', 'That note doesn\'t exist any more.');
        redirect('admin/classes.php');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $note['class_id'] = int_param('class_id', $_POST);
    $note['title'] = trim((string) ($_POST['title'] ?? ''));
    $note['body'] = trim((string) ($_POST['body'] ?? ''));
    $note['file_url'] = trim((string) ($_POST['file_url'] ?? ''));

    if (!in_array($note['class_id'], array_map('intval', array_column($classes, 'id')), true)) {
        $errors[] = 'Choose a class for this note.';
    }
    if (mb_strlen($note['title']) < 2 || mb_strlen($note['title']) > 150) {
        $errors[] = 'Give the note a title between 2 and 150 characters.';
    }
    if ($note['file_url'] !== '' && !valid_link($note['file_url'])) {
        $errors[] = 'The file link must be a full link starting with https://';
    }
    if ($note['file_url'] === '' && mb_strlen($note['body']) < 2) {
        $errors[] = 'Add a file link, or write the note in the text box.';
    }
    if (mb_strlen($note['body']) > 20000) {
        $errors[] = 'Keep the written note under 20,000 characters.';
    }
    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE notes SET class_id = ?, title = ?, body = ?, file_url = ? WHERE id = ?')
                ->execute([$note['class_id'], $note['title'], $note['body'], $note['file_url'], $id]);
            flash('success', 'Note updated.');
        } else {
            $pdo->prepare('INSERT INTO notes (class_id, title, body, file_url) VALUES (?, ?, ?, ?)')
                ->execute([$note['class_id'], $note['title'], $note['body'], $note['file_url']]);
            flash('success', 'Note added. Students in the class can read it now.');
        }
        redirect('admin/class.php?id=' . $note['class_id'] . '&tab=notes');
    }
}

$pageTitle = $id ? 'Edit note' : 'Add note';
$active = 'classes';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="classes.php">Classes</a> <span>/</span> <a href="class.php?id=<?= (int) $note['class_id'] ?>&tab=notes">Notes</a> <span>/</span> <?= e($pageTitle) ?></nav>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>

<div class="grid-main">
  <section class="card">
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Class
        <select name="class_id" required>
          <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $note['class_id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Title
        <input type="text" name="title" value="<?= e($note['title']) ?>" required maxlength="150" placeholder="e.g. Unit 5: Networking short notes">
      </label>
      <label>File link <span class="hint">Google Drive PDF, Google Doc or Slides. Optional if you write the note below.</span>
        <input type="url" name="file_url" id="doc-url" value="<?= e($note['file_url']) ?>" maxlength="500" placeholder="https://drive.google.com/file/d/…/view">
        <span class="field-note" id="doc-check" aria-live="polite"></span>
      </label>
      <label>Written note <span class="hint">Optional. Short notes, key points or homework.</span>
        <textarea name="body" rows="10" maxlength="20000"><?= e($note['body']) ?></textarea>
      </label>
      <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Add note' ?></button>
        <a class="btn btn-ghost" href="class.php?id=<?= (int) $note['class_id'] ?>&tab=notes">Cancel</a>
      </div>
    </form>
  </section>
  <aside class="card help">
    <h2>How to share a file</h2>
    <h3>PDF or Word file</h3>
    <ol>
      <li>Upload it to Google Drive.</li>
      <li>Right-click it and choose <strong>Share</strong>.</li>
      <li>Set General access to <strong>Anyone with the link</strong> (Viewer).</li>
      <li>Click <strong>Copy link</strong> and paste it here.</li>
    </ol>
    <h3>Google Docs or Slides</h3>
    <ol>
      <li>Click <strong>Share</strong> and set <strong>Anyone with the link</strong>.</li>
      <li>Copy the link and paste it here.</li>
    </ol>
    <p class="muted small">Files stay in your Google Drive. The site only keeps the link, so free hosting limits don't matter.</p>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
