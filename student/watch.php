<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_student();
$pdo = db();
$id = int_param('id', $_GET);

$stmt = $pdo->prepare('SELECT r.*, c.title AS class_title FROM recordings r JOIN classes c ON c.id = r.class_id WHERE r.id = ?');
$stmt->execute([$id]);
$rec = $stmt->fetch();
if (!$rec || !student_in_class((int) $me['id'], (int) $rec['class_id'])) {
    flash('error', 'You can\'t watch that recording. It may have been removed, or you\'re not in its class.');
    redirect('student/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'watched') {
        $pdo->prepare('INSERT INTO progress (student_id, recording_id, watched_at) VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE watched_at = NOW()')->execute([$me['id'], $id]);
        flash('success', 'Marked as watched.');
    } else {
        $pdo->prepare('UPDATE progress SET watched_at = NULL WHERE student_id = ? AND recording_id = ?')->execute([$me['id'], $id]);
        flash('info', 'Marked as not watched.');
    }
    redirect('student/watch.php?id=' . $id);
}

// Remember that the student opened this lesson.
$pdo->prepare('INSERT INTO progress (student_id, recording_id) VALUES (?, ?)
    ON DUPLICATE KEY UPDATE opened_at = CURRENT_TIMESTAMP')->execute([$me['id'], $id]);

$stmt = $pdo->prepare('SELECT watched_at FROM progress WHERE student_id = ? AND recording_id = ?');
$stmt->execute([$me['id'], $id]);
$watchedAt = $stmt->fetchColumn();

// All lessons in this class, oldest first, for the playlist and previous/next.
$stmt = $pdo->prepare('SELECT r.id, r.title, r.class_date, p.watched_at
    FROM recordings r LEFT JOIN progress p ON p.recording_id = r.id AND p.student_id = ?
    WHERE r.class_id = ? ORDER BY r.class_date, r.id');
$stmt->execute([$me['id'], $rec['class_id']]);
$playlist = $stmt->fetchAll();
$ids = array_map('intval', array_column($playlist, 'id'));
$pos = array_search($id, $ids, true);
$prev = $pos > 0 ? $playlist[$pos - 1] : null;
$next = $pos !== false && $pos < count($playlist) - 1 ? $playlist[$pos + 1] : null;

$embed = video_embed($rec['video_url']);

$pageTitle = $rec['title'];
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="index.php">My classes</a> <span>/</span> <a href="class.php?id=<?= (int) $rec['class_id'] ?>"><?= e($rec['class_title']) ?></a> <span>/</span> Lesson <?= $pos + 1 ?></nav>

<div class="watch-layout">
  <div>
    <div class="player">
      <?php if ($embed): ?>
        <iframe src="<?= e($embed['src']) ?>" title="<?= e($rec['title']) ?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
      <?php else: ?>
        <div class="player-error">This video link can't be played here. Ask your teacher to check it.</div>
      <?php endif; ?>
    </div>

    <div class="watch-head">
      <div>
        <h1><?= e($rec['title']) ?></h1>
        <p class="muted"><?= e($rec['class_title']) ?> &middot; class on <?= e(nice_date($rec['class_date'])) ?></p>
      </div>
      <form method="post">
        <?= csrf_field() ?>
        <?php if ($watchedAt): ?>
          <button class="btn btn-done" name="action" value="unwatched" title="Click to mark as not watched">&#10003; Watched</button>
        <?php else: ?>
          <button class="btn btn-primary" name="action" value="watched">Mark as watched</button>
        <?php endif; ?>
      </form>
    </div>

    <?php if ($rec['description']): ?>
      <div class="card description"><?= nl2br(e($rec['description'])) ?></div>
    <?php endif; ?>

    <?php if ($embed && $embed['type'] === 'Google Drive'): ?>
      <p class="muted small">If the video says it's still processing, try again in a few minutes. If it asks you to sign in, tell your teacher to share it as "Anyone with the link".</p>
    <?php endif; ?>

    <div class="pager">
      <?php if ($prev): ?><a class="btn btn-ghost" href="watch.php?id=<?= (int) $prev['id'] ?>">&larr; Previous lesson</a><?php else: ?><span></span><?php endif; ?>
      <?php if ($next): ?><a class="btn btn-ghost" href="watch.php?id=<?= (int) $next['id'] ?>">Next lesson &rarr;</a><?php endif; ?>
    </div>
  </div>

  <aside class="card playlist">
    <h2>Lessons in this class</h2>
    <ol class="list">
      <?php foreach ($playlist as $i => $p): ?>
      <li>
        <a class="list-row link-row<?= (int) $p['id'] === $id ? ' current' : '' ?>" href="watch.php?id=<?= (int) $p['id'] ?>"<?= (int) $p['id'] === $id ? ' aria-current="true"' : '' ?>>
          <span class="status-dot<?= $p['watched_at'] ? ' done' : '' ?>" aria-hidden="true"><?= $p['watched_at'] ? '&#10003;' : $i + 1 ?></span>
          <div class="grow"><strong><?= e($p['title']) ?></strong><div class="muted small"><?= e(nice_date($p['class_date'])) ?></div></div>
        </a>
      </li>
      <?php endforeach; ?>
    </ol>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
