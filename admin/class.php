<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
$stmt->execute([$id]);
$class = $stmt->fetch();
if (!$class) {
    flash('error', 'That class doesn\'t exist any more.');
    redirect('admin/classes.php');
}

$tabs = ['recordings' => 'Recordings', 'notes' => 'Notes', 'timetable' => 'Timetable', 'exams' => 'Exams', 'announcements' => 'Announcements', 'students' => 'Students'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'recordings';
$back = 'admin/class.php?id=' . $id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $itemId = int_param('item_id', $_POST);
    $returnTab = $tab;

    switch ($action) {
        case 'update':
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            if (mb_strlen($title) < 2 || mb_strlen($title) > 120 || mb_strlen($description) > 1000) {
                flash('error', 'Give the class a name between 2 and 120 characters and a description under 1000 characters.');
            } else {
                $pdo->prepare('UPDATE classes SET title = ?, description = ? WHERE id = ?')->execute([$title, $description, $id]);
                flash('success', 'Class details saved.');
            }
            break;
        case 'new_code':
            $code = new_join_code();
            $pdo->prepare('UPDATE classes SET join_code = ? WHERE id = ?')->execute([$code, $id]);
            flash('success', "New join code: {$code}. The old code no longer works. Students already in the class stay in it.");
            break;
        case 'delete_class':
            $pdo->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
            flash('success', 'Class deleted, with everything in it. Student accounts are kept.');
            redirect('admin/classes.php');
        case 'delete_recording':
            $pdo->prepare('DELETE FROM recordings WHERE id = ? AND class_id = ?')->execute([$itemId, $id]);
            flash('success', 'Recording deleted.');
            break;
        case 'delete_note':
            $pdo->prepare('DELETE FROM notes WHERE id = ? AND class_id = ?')->execute([$itemId, $id]);
            flash('success', 'Note deleted.');
            break;
        case 'delete_slot':
            $pdo->prepare('DELETE FROM schedule WHERE id = ? AND class_id = ?')->execute([$itemId, $id]);
            flash('success', 'Removed from the timetable.');
            break;
        case 'delete_exam':
            $pdo->prepare('DELETE FROM exams WHERE id = ? AND class_id = ?')->execute([$itemId, $id]);
            flash('success', 'Exam deleted, with its marks.');
            break;
        case 'post_announcement':
            $body = trim((string) ($_POST['body'] ?? ''));
            if (mb_strlen($body) < 2 || mb_strlen($body) > 2000) {
                flash('error', 'Write an announcement between 2 and 2000 characters.');
            } else {
                $pdo->prepare('INSERT INTO announcements (class_id, body) VALUES (?, ?)')->execute([$id, $body]);
                flash('success', 'Announcement posted. Students in this class will see it on their dashboard.');
            }
            break;
        case 'delete_announcement':
            $pdo->prepare('DELETE FROM announcements WHERE id = ? AND class_id = ?')->execute([$itemId, $id]);
            flash('success', 'Announcement deleted.');
            break;
        case 'remove_student':
            $pdo->prepare('DELETE FROM enrollments WHERE student_id = ? AND class_id = ?')->execute([$itemId, $id]);
            flash('success', 'Student removed from this class. They can rejoin only with the join code.');
            break;
    }
    redirect($back . '&tab=' . $returnTab);
}

$q = fn (string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s; })();

$enrolled = (int) $q("SELECT COUNT(*) FROM enrollments en JOIN users u ON u.id = en.student_id AND u.status = 'active' WHERE en.class_id = ?", [$id])->fetchColumn();
$counts = [
    'recordings'    => (int) $q('SELECT COUNT(*) FROM recordings WHERE class_id = ?', [$id])->fetchColumn(),
    'notes'         => (int) $q('SELECT COUNT(*) FROM notes WHERE class_id = ?', [$id])->fetchColumn(),
    'timetable'     => (int) $q('SELECT COUNT(*) FROM schedule WHERE class_id = ?', [$id])->fetchColumn(),
    'exams'         => (int) $q('SELECT COUNT(*) FROM exams WHERE class_id = ?', [$id])->fetchColumn(),
    'announcements' => (int) $q('SELECT COUNT(*) FROM announcements WHERE class_id = ?', [$id])->fetchColumn(),
    'students'      => (int) $q('SELECT COUNT(*) FROM enrollments WHERE class_id = ?', [$id])->fetchColumn(),
];

$pageTitle = $class['title'];
$active = 'classes';
require __DIR__ . '/../includes/header.php';

function delete_button(string $action, int $itemId, string $label, string $confirm): string
{
    return '<form method="post" class="inline">' . csrf_field()
        . '<input type="hidden" name="item_id" value="' . $itemId . '">'
        . '<button class="btn btn-danger-ghost btn-sm" name="action" value="' . e($action) . '" data-confirm="' . e($confirm) . '">' . e($label) . '</button></form>';
}
?>
<nav class="crumbs"><a href="classes.php">Classes</a> <span>/</span> <?= e($class['title']) ?></nav>

<div class="page-head">
  <div>
    <h1><?= e($class['title']) ?></h1>
    <?php if ($class['description']): ?><p class="muted"><?= e($class['description']) ?></p><?php endif; ?>
  </div>
</div>

<div class="code-box card">
  <div>
    <span class="muted small">Join code</span>
    <div class="code-big"><?= e($class['join_code']) ?></div>
    <span class="muted small">Students enter this code on their dashboard to join. <?= $enrolled ?> student<?= $enrolled === 1 ? '' : 's' ?> in this class.</span>
  </div>
  <div class="actions">
    <button class="btn btn-ghost btn-sm" type="button" data-copy="<?= e($class['join_code']) ?>">Copy code</button>
    <form method="post" class="inline">
      <?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm" name="action" value="new_code" data-confirm="Make a new join code? The old code will stop working, but students already in the class stay in it.">Make new code</button>
    </form>
  </div>
</div>

<div class="tabs" role="tablist">
  <?php foreach ($tabs as $key => $label): ?>
    <a role="tab" href="class.php?id=<?= $id ?>&tab=<?= $key ?>" class="<?= $tab === $key ? 'active' : '' ?>" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>"><?= $label ?> <span class="count"><?= $counts[$key] ?></span></a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'recordings'):
    $rows = $q("SELECT r.*, (SELECT COUNT(*) FROM progress p JOIN enrollments en ON en.student_id = p.student_id AND en.class_id = r.class_id
            JOIN users u ON u.id = p.student_id AND u.status = 'active' WHERE p.recording_id = r.id AND p.watched_at IS NOT NULL) AS watched
        FROM recordings r WHERE r.class_id = ? ORDER BY r.class_date DESC, r.id DESC", [$id])->fetchAll(); ?>
<div class="tab-actions"><a class="btn btn-primary" href="recording.php?class_id=<?= $id ?>">Add recording</a></div>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No recordings yet. Add a YouTube or Google Drive link after each class.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Class date</th><th>Recording</th><th>Watched</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $embed = video_embed($r['video_url']); $pct = percent((int) $r['watched'], $enrolled); ?>
      <tr>
        <td class="nowrap"><?= e(nice_date($r['class_date'])) ?></td>
        <td><strong><?= e($r['title']) ?></strong><div class="muted small"><?= e($embed['type'] ?? 'Link') ?></div></td>
        <td><a class="meter" href="watchers.php?id=<?= (int) $r['id'] ?>"><span><?= (int) $r['watched'] ?> / <?= $enrolled ?></span><div class="bar"><span style="width:<?= $pct ?>%"></span></div></a></td>
        <td class="right nowrap">
          <a class="btn btn-ghost btn-sm" href="watchers.php?id=<?= (int) $r['id'] ?>">Who watched</a>
          <a class="btn btn-ghost btn-sm" href="recording.php?id=<?= (int) $r['id'] ?>">Edit</a>
          <?= delete_button('delete_recording', (int) $r['id'], 'Delete', 'Delete "' . $r['title'] . '"? Students will no longer see it.') ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'notes'):
    $rows = $q('SELECT * FROM notes WHERE class_id = ? ORDER BY created_at DESC, id DESC', [$id])->fetchAll(); ?>
<div class="tab-actions"><a class="btn btn-primary" href="note.php?class_id=<?= $id ?>">Add note</a></div>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No notes yet. Add a Google Drive PDF, a Google Doc, or type a short note.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Note</th><th>Type</th><th>Added</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $n): ?>
      <tr>
        <td><strong><?= e($n['title']) ?></strong><?php if ($n['body']): ?><div class="muted small clamp"><?= e(mb_strimwidth($n['body'], 0, 120, '…')) ?></div><?php endif; ?></td>
        <td><?= $n['file_url'] ? '<span class="badge badge-new">File</span>' : '<span class="badge badge-grey">Text</span>' ?></td>
        <td class="nowrap muted"><?= e(nice_date($n['created_at'])) ?></td>
        <td class="right nowrap">
          <a class="btn btn-ghost btn-sm" href="note.php?id=<?= (int) $n['id'] ?>">Edit</a>
          <?= delete_button('delete_note', (int) $n['id'], 'Delete', 'Delete the note "' . $n['title'] . '"?') ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'timetable'):
    $rows = $q('SELECT * FROM schedule WHERE class_id = ? ORDER BY day_of_week, start_time', [$id])->fetchAll(); ?>
<div class="tab-actions"><a class="btn btn-primary" href="slot.php?class_id=<?= $id ?>">Add class time</a></div>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No class times yet. Add the weekly day and time, with a Zoom or Google Meet link for online classes.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Day</th><th>Time</th><th>Where</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><strong><?= DAY_NAMES[(int) $s['day_of_week']] ?></strong></td>
        <td class="nowrap"><?= e(nice_time($s['start_time'])) ?> – <?= e(nice_time($s['end_time'])) ?></td>
        <td><?php if ($s['mode'] === 'online'): ?><span class="badge badge-new">Online</span> <?php if ($s['meeting_url']): ?><a href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener" class="small">Meeting link</a><?php else: ?><span class="muted small">No link yet</span><?php endif; ?>
            <?php else: ?><span class="badge badge-grey">In person</span> <span class="small"><?= e($s['location']) ?></span><?php endif; ?></td>
        <td class="right nowrap">
          <a class="btn btn-ghost btn-sm" href="slot.php?id=<?= (int) $s['id'] ?>">Edit</a>
          <?= delete_button('delete_slot', (int) $s['id'], 'Delete', 'Remove this class time from the timetable?') ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'exams'):
    $rows = $q("SELECT e.*, (SELECT COUNT(*) FROM exam_results r WHERE r.exam_id = e.id) AS marked,
            (SELECT AVG(r.marks) FROM exam_results r WHERE r.exam_id = e.id) AS avg_marks
        FROM exams e WHERE e.class_id = ? ORDER BY e.exam_date DESC, e.id DESC", [$id])->fetchAll(); ?>
<div class="tab-actions"><a class="btn btn-primary" href="exam.php?class_id=<?= $id ?>">Add exam</a></div>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No exams yet. Add an exam with its Google Form link, then enter marks after students finish.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Date</th><th>Exam</th><th>Marked</th><th>Class average</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $x): ?>
      <tr>
        <td class="nowrap"><?= e(nice_date($x['exam_date'])) ?></td>
        <td><strong><?= e($x['title']) ?></strong><div class="muted small">Out of <?= (int) $x['max_marks'] ?><?= $x['exam_url'] ? ' &middot; <a href="' . e($x['exam_url']) . '" target="_blank" rel="noopener">Exam link</a>' : '' ?></div></td>
        <td><?= (int) $x['marked'] ?> / <?= $enrolled ?></td>
        <td><?= $x['avg_marks'] !== null ? percent((float) $x['avg_marks'], (float) $x['max_marks']) . '%' : '<span class="muted">–</span>' ?></td>
        <td class="right nowrap">
          <a class="btn btn-primary btn-sm" href="marks.php?id=<?= (int) $x['id'] ?>">Enter marks</a>
          <a class="btn btn-ghost btn-sm" href="exam.php?id=<?= (int) $x['id'] ?>">Edit</a>
          <?= delete_button('delete_exam', (int) $x['id'], 'Delete', 'Delete "' . $x['title'] . '" and all its marks?') ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'announcements'):
    $rows = $q('SELECT * FROM announcements WHERE class_id = ? ORDER BY created_at DESC, id DESC', [$id])->fetchAll(); ?>
<div class="grid-main">
  <section class="card">
    <h2>Posted</h2>
    <?php if (!$rows): ?>
      <p class="muted">Nothing posted yet. Use announcements for changed class times, holidays or reminders.</p>
    <?php else: foreach ($rows as $a): ?>
      <div class="notice">
        <p><?= e($a['body']) ?></p>
        <span class="muted small"><?= e(date('j M Y, g:i A', strtotime($a['created_at']))) ?> &middot; <?= delete_button('delete_announcement', (int) $a['id'], 'Delete', 'Delete this announcement?') ?></span>
      </div>
    <?php endforeach; endif; ?>
  </section>
  <section class="card">
    <h2>New announcement</h2>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Message
        <textarea name="body" rows="5" maxlength="2000" required placeholder="e.g. No class this Saturday. Next class is on Tuesday at 4 PM."></textarea>
      </label>
      <button class="btn btn-primary" name="action" value="post_announcement">Post to class</button>
    </form>
  </section>
</div>

<?php else:
    $total = $counts['recordings'];
    $rows = $q("SELECT u.id, u.name, u.email, u.phone, u.status, en.joined_at,
            (SELECT COUNT(*) FROM progress p JOIN recordings r ON r.id = p.recording_id WHERE p.student_id = u.id AND r.class_id = en.class_id AND p.watched_at IS NOT NULL) AS watched,
            (SELECT AVG(er.marks / e.max_marks) FROM exam_results er JOIN exams e ON e.id = er.exam_id WHERE er.student_id = u.id AND e.class_id = en.class_id) AS exam_avg
        FROM enrollments en JOIN users u ON u.id = en.student_id WHERE en.class_id = ? ORDER BY u.name", [$id])->fetchAll(); ?>
<section class="card">
  <?php if (!$rows): ?>
    <div class="empty"><p>No students in this class yet. Share the join code <strong><?= e($class['join_code']) ?></strong> with them.</p></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Student</th><th>Recordings watched</th><th>Exam average</th><th>Joined</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): $pct = percent((int) $s['watched'], $total); ?>
      <tr>
        <td>
          <a href="student.php?id=<?= (int) $s['id'] ?>"><strong><?= e($s['name']) ?></strong></a>
          <?php if ($s['status'] !== 'active'): ?><span class="badge badge-<?= e($s['status']) ?>"><?= $s['status'] === 'pending' ? 'Waiting' : 'Blocked' ?></span><?php endif; ?>
          <div class="muted small"><?= e($s['email']) ?><?= $s['phone'] ? ' &middot; ' . e($s['phone']) : '' ?></div>
        </td>
        <td><div class="meter"><span><?= (int) $s['watched'] ?> / <?= $total ?></span><div class="bar"><span style="width:<?= $pct ?>%"></span></div></div></td>
        <td><?= $s['exam_avg'] !== null ? (int) round($s['exam_avg'] * 100) . '%' : '<span class="muted">–</span>' ?></td>
        <td class="nowrap muted"><?= e(nice_date($s['joined_at'])) ?></td>
        <td class="right nowrap">
          <a class="btn btn-ghost btn-sm" href="student.php?id=<?= (int) $s['id'] ?>">Progress</a>
          <?= delete_button('remove_student', (int) $s['id'], 'Remove', 'Remove ' . $s['name'] . ' from this class?') ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>

<details class="card settings">
  <summary>Class settings</summary>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Class name
      <input type="text" name="title" value="<?= e($class['title']) ?>" required maxlength="120">
    </label>
    <label>Description
      <textarea name="description" rows="3" maxlength="1000"><?= e($class['description']) ?></textarea>
    </label>
    <div class="actions"><button class="btn btn-primary" name="action" value="update">Save changes</button></div>
  </form>
  <div class="danger-zone">
    <div>
      <strong>Delete this class</strong>
      <p class="muted small">This removes the class with its recordings, notes, timetable, exams, marks and student list. Student accounts are kept.</p>
    </div>
    <form method="post" class="inline">
      <?= csrf_field() ?>
      <button class="btn btn-danger btn-sm" name="action" value="delete_class" data-confirm="Delete &quot;<?= e($class['title']) ?>&quot; and everything in it? This can't be undone.">Delete class</button>
    </form>
  </div>
</details>
<?php require __DIR__ . '/../includes/footer.php'; ?>
