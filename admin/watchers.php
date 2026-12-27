<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$stmt = $pdo->prepare('SELECT r.*, c.title AS class_title FROM recordings r JOIN classes c ON c.id = r.class_id WHERE r.id = ?');
$stmt->execute([$id]);
$rec = $stmt->fetch();
if (!$rec) {
    flash('error', 'That recording doesn\'t exist any more.');
    redirect('admin/classes.php');
}

$stmt = $pdo->prepare("SELECT u.id, u.name, u.email, p.opened_at, p.watched_at
    FROM enrollments en
    JOIN users u ON u.id = en.student_id AND u.status = 'active'
    LEFT JOIN progress p ON p.student_id = u.id AND p.recording_id = ?
    WHERE en.class_id = ?
    ORDER BY (p.watched_at IS NULL), (p.opened_at IS NULL), u.name");
$stmt->execute([$id, $rec['class_id']]);
$rows = $stmt->fetchAll();

$watched = count(array_filter($rows, fn ($r) => $r['watched_at'] !== null));
$opened = count(array_filter($rows, fn ($r) => $r['watched_at'] === null && $r['opened_at'] !== null));
$notYet = count($rows) - $watched - $opened;
$embed = video_embed($rec['video_url']);

$pageTitle = 'Who watched: ' . $rec['title'];
$active = 'classes';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="classes.php">Classes</a> <span>/</span> <a href="class.php?id=<?= (int) $rec['class_id'] ?>"><?= e($rec['class_title']) ?></a> <span>/</span> Who watched</nav>

<div class="page-head">
  <div>
    <h1><?= e($rec['title']) ?></h1>
    <p class="muted"><?= e(nice_date($rec['class_date'])) ?> &middot; <?= e($embed['type'] ?? 'Link') ?></p>
  </div>
  <div class="actions">
    <a class="btn btn-ghost" href="recording.php?id=<?= (int) $rec['id'] ?>">Edit recording</a>
  </div>
</div>

<div class="stats stats-3">
  <div class="stat stat-good"><strong><?= $watched ?></strong><span>Finished</span></div>
  <div class="stat"><strong><?= $opened ?></strong><span>Started, not finished</span></div>
  <div class="stat stat-warn"><strong><?= $notYet ?></strong><span>Haven't opened it</span></div>
</div>

<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No students in this class yet.</p></div>
  <?php else: ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Student</th><th>Status</th><th>When</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['name']) ?></strong><div class="muted small"><?= e($r['email']) ?></div></td>
        <td>
          <?php if ($r['watched_at']): ?><span class="badge badge-active">Finished</span>
          <?php elseif ($r['opened_at']): ?><span class="badge badge-pending">Started</span>
          <?php else: ?><span class="badge badge-blocked">Not opened</span><?php endif; ?>
        </td>
        <td class="nowrap muted"><?= e(nice_date($r['watched_at'] ?? $r['opened_at'])) ?: '–' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
