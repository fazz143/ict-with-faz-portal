<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();
$id = int_param('id', $_GET);

$classes = $pdo->query('SELECT id, title FROM classes ORDER BY title')->fetchAll();
if (!$classes) {
    flash('info', 'Create a class first, then you can add its class times.');
    redirect('admin/classes.php');
}

$slot = ['class_id' => int_param('class_id', $_GET) ?: (int) $classes[0]['id'], 'day_of_week' => 6, 'start_time' => '09:00', 'end_time' => '11:00', 'mode' => 'online', 'meeting_url' => '', 'location' => ''];
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM schedule WHERE id = ?');
    $stmt->execute([$id]);
    $slot = $stmt->fetch() ?: null;
    if (!$slot) {
        flash('error', 'That class time doesn\'t exist any more.');
        redirect('admin/timetable.php');
    }
    $slot['start_time'] = substr($slot['start_time'], 0, 5);
    $slot['end_time'] = substr($slot['end_time'], 0, 5);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $slot['class_id'] = int_param('class_id', $_POST);
    $slot['day_of_week'] = int_param('day_of_week', $_POST);
    $slot['start_time'] = (string) ($_POST['start_time'] ?? '');
    $slot['end_time'] = (string) ($_POST['end_time'] ?? '');
    $slot['mode'] = ($_POST['mode'] ?? '') === 'physical' ? 'physical' : 'online';
    $slot['meeting_url'] = trim((string) ($_POST['meeting_url'] ?? ''));
    $slot['location'] = trim((string) ($_POST['location'] ?? ''));

    if (!in_array($slot['class_id'], array_map('intval', array_column($classes, 'id')), true)) {
        $errors[] = 'Choose a class.';
    }
    if (!isset(DAY_NAMES[$slot['day_of_week']])) {
        $errors[] = 'Choose the day of the week.';
    }
    $timeOk = fn ($t) => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
    if (!$timeOk($slot['start_time']) || !$timeOk($slot['end_time'])) {
        $errors[] = 'Pick a start and end time.';
    } elseif ($slot['end_time'] <= $slot['start_time']) {
        $errors[] = 'The end time must be after the start time.';
    }
    if ($slot['mode'] === 'online' && $slot['meeting_url'] !== '' && !valid_link($slot['meeting_url'])) {
        $errors[] = 'The meeting link must be a full link starting with https://';
    }
    if ($slot['mode'] === 'physical' && (mb_strlen($slot['location']) < 2 || mb_strlen($slot['location']) > 150)) {
        $errors[] = 'Add where the class happens (2 to 150 characters).';
    }
    if ($slot['mode'] === 'online') {
        $slot['location'] = '';
    } else {
        $slot['meeting_url'] = '';
    }

    if (!$errors) {
        $params = [$slot['class_id'], $slot['day_of_week'], $slot['start_time'], $slot['end_time'], $slot['mode'], $slot['meeting_url'], $slot['location']];
        if ($id) {
            $pdo->prepare('UPDATE schedule SET class_id = ?, day_of_week = ?, start_time = ?, end_time = ?, mode = ?, meeting_url = ?, location = ? WHERE id = ?')
                ->execute([...$params, $id]);
            flash('success', 'Class time updated.');
        } else {
            $pdo->prepare('INSERT INTO schedule (class_id, day_of_week, start_time, end_time, mode, meeting_url, location) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute($params);
            flash('success', 'Class time added to the timetable.');
        }
        redirect('admin/class.php?id=' . $slot['class_id'] . '&tab=timetable');
    }
}

$pageTitle = $id ? 'Edit class time' : 'Add class time';
$active = 'timetable';
require __DIR__ . '/../includes/header.php';
?>
<nav class="crumbs"><a href="timetable.php">Timetable</a> <span>/</span> <?= e($pageTitle) ?></nav>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>

<div class="grid-main">
  <section class="card">
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Class
        <select name="class_id" required>
          <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $slot['class_id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="form-row">
        <label>Day
          <select name="day_of_week" required>
            <?php foreach (DAY_NAMES as $n => $day): ?><option value="<?= $n ?>"<?= $n === (int) $slot['day_of_week'] ? ' selected' : '' ?>><?= $day ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Starts
          <input type="time" name="start_time" value="<?= e($slot['start_time']) ?>" required>
        </label>
        <label>Ends
          <input type="time" name="end_time" value="<?= e($slot['end_time']) ?>" required>
        </label>
      </div>
      <fieldset class="form" style="border:0">
        <legend class="hint" style="margin-bottom:8px">How is this class held?</legend>
        <div class="radio-row">
          <label><input type="radio" name="mode" value="online"<?= $slot['mode'] === 'online' ? ' checked' : '' ?> data-mode> Online</label>
          <label><input type="radio" name="mode" value="physical"<?= $slot['mode'] === 'physical' ? ' checked' : '' ?> data-mode> In person</label>
        </div>
      </fieldset>
      <label data-for-mode="online">Meeting link <span class="hint">Zoom or Google Meet. You can add it later.</span>
        <input type="url" name="meeting_url" value="<?= e($slot['meeting_url']) ?>" maxlength="500" placeholder="https://meet.google.com/abc-defg-hij">
      </label>
      <label data-for-mode="physical">Place
        <input type="text" name="location" value="<?= e($slot['location']) ?>" maxlength="150" placeholder="e.g. Hall 2, Main Street, Batticaloa">
      </label>
      <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Add to timetable' ?></button>
        <a class="btn btn-ghost" href="class.php?id=<?= (int) $slot['class_id'] ?>&tab=timetable">Cancel</a>
      </div>
    </form>
  </section>
  <aside class="card help">
    <h2>Online classes</h2>
    <p class="muted">Use the same Zoom or Google Meet link every week. On class day, students see a <strong>Join online class</strong> button on their dashboard, and it turns red while the class is on.</p>
    <p class="muted">If the time changes for one week, post an announcement to the class.</p>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
