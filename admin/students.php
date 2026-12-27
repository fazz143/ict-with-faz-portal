<?php
define('ROOT', '../');
require __DIR__ . '/../includes/bootstrap.php';

$me = require_admin();
$pdo = db();

$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'pending', 'active', 'blocked'], true)) {
    $status = 'all';
}
$q = trim((string) ($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $back = ($_POST['back'] ?? '') === 'dashboard' ? 'admin/index.php' : 'admin/students.php?status=' . urlencode($status);

    $sid = int_param('id', $_POST);
    $action = $_POST['action'] ?? '';
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ? AND role = 'student'");
    $stmt->execute([$sid]);
    $name = $stmt->fetchColumn();

    if ($name === false) {
        flash('error', 'That student account doesn\'t exist any more.');
    } elseif ($action === 'approve' || $action === 'unblock') {
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$sid]);
        flash('success', $action === 'approve' ? "{$name} is approved and can now join classes." : "{$name} is unblocked.");
    } elseif ($action === 'block') {
        $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$sid]);
        flash('success', "{$name} is blocked and can't log in.");
    } elseif ($action === 'reset') {
        $temp = temp_password();
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?')
            ->execute([password_hash($temp, PASSWORD_DEFAULT), $sid]);
        flash('success', "Temporary password for {$name}: {$temp}  Give it to them privately. They'll choose a new password when they log in.");
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$sid]);
        flash('success', "{$name}'s account was deleted.");
    }
    redirect($back);
}

$sql = "SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at,
        (SELECT COUNT(*) FROM enrollments en WHERE en.student_id = u.id) AS classes,
        (SELECT COUNT(*) FROM progress p WHERE p.student_id = u.id AND p.watched_at IS NOT NULL) AS watched
    FROM users u WHERE u.role = 'student'";
$params = [];
if ($status !== 'all') {
    $sql .= ' AND u.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY FIELD(u.status, 'pending', 'active', 'blocked'), u.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) AS n FROM users WHERE role = 'student' GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$counts['all'] = array_sum($counts);

$pageTitle = 'Students';
$active = 'students';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Students</h1>
    <p class="muted">Approve new sign-ups, and block anyone who shouldn't have access.</p>
  </div>
</div>

<div class="toolbar">
  <div class="tabs" role="tablist">
    <?php foreach (['all' => 'All', 'pending' => 'Waiting', 'active' => 'Approved', 'blocked' => 'Blocked'] as $key => $label): ?>
      <a role="tab" href="students.php?status=<?= $key ?>" class="<?= $status === $key ? 'active' : '' ?>" aria-selected="<?= $status === $key ? 'true' : 'false' ?>"><?= $label ?> <span class="count"><?= (int) ($counts[$key] ?? 0) ?></span></a>
    <?php endforeach; ?>
  </div>
  <form class="search" method="get" role="search">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email or phone" aria-label="Search students">
    <button class="btn btn-ghost btn-sm" type="submit">Search</button>
  </form>
</div>

<section class="card">
  <?php if (!$students): ?>
    <div class="empty"><p><?= $q !== '' ? 'No students match "' . e($q) . '".' : 'No students here yet.' ?></p></div>
  <?php else: ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Student</th><th>Status</th><th>Classes</th><th>Lessons finished</th><th>Signed up</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td><a href="student.php?id=<?= (int) $s['id'] ?>"><strong><?= e($s['name']) ?></strong></a><div class="muted small"><?= e($s['email']) ?><?= $s['phone'] ? ' &middot; ' . e($s['phone']) : '' ?></div></td>
        <td><span class="badge badge-<?= e($s['status']) ?>"><?= ['pending' => 'Waiting', 'active' => 'Approved', 'blocked' => 'Blocked'][$s['status']] ?></span></td>
        <td><?= (int) $s['classes'] ?></td>
        <td><?= (int) $s['watched'] ?></td>
        <td class="nowrap muted"><?= e(nice_date($s['created_at'])) ?></td>
        <td class="right nowrap">
          <form method="post" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <?php if ($s['status'] === 'pending'): ?>
              <button class="btn btn-primary btn-sm" name="action" value="approve">Approve</button>
            <?php elseif ($s['status'] === 'active'): ?>
              <button class="btn btn-ghost btn-sm" name="action" value="block" data-confirm="Block <?= e($s['name']) ?>? They won't be able to log in.">Block</button>
            <?php else: ?>
              <button class="btn btn-ghost btn-sm" name="action" value="unblock">Unblock</button>
            <?php endif; ?>
            <button class="btn btn-ghost btn-sm" name="action" value="reset" data-confirm="Make a temporary password for <?= e($s['name']) ?>? Their current password will stop working.">Reset password</button>
            <button class="btn btn-danger-ghost btn-sm" name="action" value="delete" data-confirm="Delete <?= e($s['name']) ?>'s account and their watch history? This can't be undone.">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
