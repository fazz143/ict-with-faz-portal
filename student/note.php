<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_student();
$id = int_param('id', $_GET);

$stmt = db()->prepare('SELECT n.*, c.title AS class_title FROM notes n JOIN classes c ON c.id = n.class_id WHERE n.id = ?');
$stmt->execute([$id]);
$note = $stmt->fetch();
if (!$note || !student_in_class((int) $me['id'], (int) $note['class_id'])) {
    flash('error', 'You can\'t open that note. It may have been removed, or you\'re not in its class.');
    redirect('student/index.php');
}
$embed = $note['file_url'] ? doc_embed($note['file_url']) : null;

$pageTitle = $note['title'];
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="index.php">My classes</a> <span>/</span> <a href="class.php?id=<?= (int) $note['class_id'] ?>&tab=notes"><?= e($note['class_title']) ?></a> <span>/</span> Notes</nav>

<div class="page-head">
  <div>
    <h1><?= e($note['title']) ?></h1>
    <p class="muted"><?= e($note['class_title']) ?> &middot; added <?= e(nice_date($note['created_at'])) ?></p>
  </div>
  <?php if ($note['file_url']): ?><a class="btn btn-ghost" href="<?= e($note['file_url']) ?>" target="_blank" rel="noopener">Open in new tab</a><?php endif; ?>
</div>

<?php if ($note['body']): ?>
  <section class="card description"><?= e($note['body']) ?></section>
<?php endif; ?>

<?php if ($embed): ?>
  <iframe class="doc-frame" src="<?= e($embed) ?>" title="<?= e($note['title']) ?>" allow="autoplay" referrerpolicy="strict-origin-when-cross-origin"></iframe>
  <p class="muted small" style="margin-top:10px">Can't see the file? Use "Open in new tab". If it asks you to sign in, tell your teacher to share it as "Anyone with the link".</p>
<?php elseif ($note['file_url']): ?>
  <section class="card"><p>This note is a link to another site.</p><a class="btn btn-primary" style="margin-top:12px" href="<?= e($note['file_url']) ?>" target="_blank" rel="noopener">Open the note</a></section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
