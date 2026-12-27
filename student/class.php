<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_student();
$pdo = db();
$uid = (int) $me['id'];
$id = int_param('id', $_GET);

if (!student_in_class($uid, $id)) {
    flash('error', 'You\'re not in that class. Join it with its class code first.');
    redirect('student/index.php');
}
$stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
$stmt->execute([$id]);
$class = $stmt->fetch();

$tabs = ['recordings' => 'Recordings', 'notes' => 'Notes', 'timetable' => 'Timetable', 'exams' => 'Exams', 'announcements' => 'Announcements'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'recordings';

$run = function (string $sql, array $params) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s;
};
$counts = [
    'recordings'    => (int) $run('SELECT COUNT(*) FROM recordings WHERE class_id = ?', [$id])->fetchColumn(),
    'notes'         => (int) $run('SELECT COUNT(*) FROM notes WHERE class_id = ?', [$id])->fetchColumn(),
    'timetable'     => (int) $run('SELECT COUNT(*) FROM schedule WHERE class_id = ?', [$id])->fetchColumn(),
    'exams'         => (int) $run('SELECT COUNT(*) FROM exams WHERE class_id = ?', [$id])->fetchColumn(),
    'announcements' => (int) $run('SELECT COUNT(*) FROM announcements WHERE class_id = ?', [$id])->fetchColumn(),
];
$done = (int) $run('SELECT COUNT(*) FROM progress p JOIN recordings r ON r.id = p.recording_id WHERE r.class_id = ? AND p.student_id = ? AND p.watched_at IS NOT NULL', [$id, $uid])->fetchColumn();
$pct = percent($done, $counts['recordings']);

$pageTitle = $class['title'];
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="index.php">My classes</a> <span>/</span> <?= e($class['title']) ?></nav>

<div class="page-head">
  <div>
    <h1><?= e($class['title']) ?></h1>
    <?php if ($class['description']): ?><p class="muted"><?= e($class['description']) ?></p><?php endif; ?>
  </div>
  <div class="progress-card">
    <span class="small muted">Recordings watched</span>
    <strong><?= $done ?> of <?= $counts['recordings'] ?></strong>
    <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
  </div>
</div>

<div class="tabs" role="tablist">
  <?php foreach ($tabs as $key => $label): ?>
    <a role="tab" href="class.php?id=<?= $id ?>&tab=<?= $key ?>" class="<?= $tab === $key ? 'active' : '' ?>" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>"><?= $label ?> <span class="count"><?= $counts[$key] ?></span></a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'recordings'):
    $q = trim((string) ($_GET['q'] ?? ''));
    $sql = 'SELECT r.id, r.title, r.description, r.class_date, p.opened_at, p.watched_at
        FROM recordings r LEFT JOIN progress p ON p.recording_id = r.id AND p.student_id = ? WHERE r.class_id = ?';
    $params = [$uid, $id];
    if ($q !== '') {
        $sql .= ' AND (r.title LIKE ? OR r.description LIKE ?)';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
        array_push($params, $like, $like);
    }
    $rows = $run($sql . ' ORDER BY r.class_date DESC, r.id DESC', $params)->fetchAll(); ?>
<form class="search wide" method="get" role="search">
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search recordings" aria-label="Search recordings">
  <button class="btn btn-ghost btn-sm" type="submit">Search</button>
  <?php if ($q !== ''): ?><a class="btn btn-ghost btn-sm" href="class.php?id=<?= $id ?>">Clear</a><?php endif; ?>
</form>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p><?= $q !== '' ? 'No recordings match "' . e($q) . '".' : 'No recordings in this class yet.' ?></p></div>
  <?php else: ?>
  <ul class="list">
    <?php foreach ($rows as $r): ?>
    <li>
      <a class="list-row link-row<?= $r['watched_at'] ? ' is-done' : '' ?>" href="watch.php?id=<?= (int) $r['id'] ?>">
        <span class="status-dot<?= $r['watched_at'] ? ' done' : '' ?>" aria-hidden="true"><?= $r['watched_at'] ? '&#10003;' : icon('play', 11) ?></span>
        <div class="grow">
          <strong><?= e($r['title']) ?></strong>
          <div class="muted small"><?= e(nice_date($r['class_date'])) ?><?= $r['description'] ? ' &middot; ' . e(mb_strimwidth($r['description'], 0, 90, '…')) : '' ?></div>
        </div>
        <?php if ($r['watched_at']): ?><span class="badge badge-active">Watched</span><?php elseif ($r['opened_at']): ?><span class="badge badge-pending">Started</span><?php else: ?><span class="badge badge-new">New</span><?php endif; ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'notes'):
    $rows = $run('SELECT id, title, body, file_url, created_at FROM notes WHERE class_id = ? ORDER BY created_at DESC, id DESC', [$id])->fetchAll(); ?>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No notes in this class yet.</p></div>
  <?php else: ?>
  <ul class="list">
    <?php foreach ($rows as $n): ?>
    <li>
      <a class="list-row link-row" href="note.php?id=<?= (int) $n['id'] ?>">
        <span class="icon-box"><?= icon('note') ?></span>
        <div class="grow"><strong><?= e($n['title']) ?></strong><div class="muted small"><?= e(nice_date($n['created_at'])) ?><?= $n['body'] ? ' &middot; ' . e(mb_strimwidth($n['body'], 0, 80, '…')) : '' ?></div></div>
        <span class="badge <?= $n['file_url'] ? 'badge-new' : 'badge-grey' ?>"><?= $n['file_url'] ? 'File' : 'Note' ?></span>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'timetable'):
    $rows = $run('SELECT * FROM schedule WHERE class_id = ? ORDER BY day_of_week, start_time', [$id])->fetchAll();
    $live = array_column(array_filter(upcoming_sessions($rows, 20), fn ($s) => $s['live']), 'id'); ?>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>Your teacher hasn't added class times yet.</p></div>
  <?php else: foreach ($rows as $s): $isLive = in_array($s['id'], $live, true); ?>
    <div class="tt-slot">
      <span class="tt-time"><?= DAY_NAMES[(int) $s['day_of_week']] ?>, <?= e(nice_time($s['start_time'])) ?> – <?= e(nice_time($s['end_time'])) ?></span>
      <div class="grow"><?= $s['mode'] === 'online' ? '<span class="badge badge-new">Online</span>' : '<span class="badge badge-grey">In person</span> <span class="small">' . e($s['location']) . '</span>' ?> <?= $isLive ? '<span class="badge badge-live">Live now</span>' : '' ?></div>
      <?php if ($s['mode'] === 'online' && $s['meeting_url']): ?><a class="btn <?= $isLive ? 'btn-live' : 'btn-ghost' ?> btn-sm" href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener">Join online class</a><?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</section>

<?php elseif ($tab === 'exams'):
    $rows = $run('SELECT e.*, r.marks, r.remark FROM exams e LEFT JOIN exam_results r ON r.exam_id = e.id AND r.student_id = ? WHERE e.class_id = ? ORDER BY e.exam_date DESC, e.id DESC', [$uid, $id])->fetchAll(); ?>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No exams in this class yet.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Exam</th><th>Date</th><th>My marks</th><th class="right"></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $x): ?>
      <tr>
        <td><strong><?= e($x['title']) ?></strong><?php if ($x['description']): ?><div class="muted small"><?= e(mb_strimwidth($x['description'], 0, 120, '…')) ?></div><?php endif; ?></td>
        <td class="nowrap"><?= e(nice_date($x['exam_date'])) ?></td>
        <td class="nowrap"><?php if ($x['marks'] !== null): ?><span class="score"><?= e(fmt_marks($x['marks'])) ?></span> / <?= (int) $x['max_marks'] ?> <span class="muted small">(<?= percent((float) $x['marks'], (float) $x['max_marks']) ?>%)</span><?= $x['remark'] ? '<div class="muted small">' . e($x['remark']) . '</div>' : '' ?><?php else: ?><span class="muted">Not marked yet</span><?php endif; ?></td>
        <td class="right"><?php if ($x['exam_url']): ?><a class="btn btn-ghost btn-sm" href="<?= e($x['exam_url']) ?>" target="_blank" rel="noopener">Open exam</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php else:
    $rows = $run('SELECT body, created_at FROM announcements WHERE class_id = ? ORDER BY created_at DESC, id DESC', [$id])->fetchAll(); ?>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No announcements in this class.</p></div>
  <?php else: foreach ($rows as $a): ?>
    <div class="notice"><p><?= e($a['body']) ?></p><span class="muted small"><?= e(date('j M Y, g:i A', strtotime($a['created_at']))) ?></span></div>
  <?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
