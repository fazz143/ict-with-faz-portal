<?php
declare(strict_types=1);

/* ---------- output and navigation ---------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return ROOT . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function int_param(string $key, array $from): int
{
    return isset($from[$key]) && ctype_digit((string) $from[$key]) ? (int) $from[$key] : 0;
}

function nice_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out ?: '?';
}

function icon(string $name, int $size = 16): string
{
    $paths = [
        'play'     => '<path d="M8 5l11 7-11 7z" fill="currentColor" stroke="none"/>',
        'note'     => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'exam'     => '<path d="M9 4h6a1 1 0 0 1 1 1v1H8V5a1 1 0 0 1 1-1z"/><path d="M8 6H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-2"/><path d="M8 13l2.5 2.5L16 10"/>',
        'megaphone'=> '<path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M16 8.5a4 4 0 0 1 0 7M19 6a8 8 0 0 1 0 12"/>',
        'video'    => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3z"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('This form has expired. Please go back, refresh the page and try again.');
    }
}

/* ---------- login protection ---------- */

const LOGIN_MAX_FAILS = 8;      // wrong passwords allowed for one email...
const LOGIN_MAX_IP_FAILS = 40;  // ...and from one network (students often share school Wi-Fi)
const LOGIN_WINDOW_MIN = 15;    // ...within this many minutes

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function login_locked(string $email): bool
{
    $since = 'attempted_at > NOW() - INTERVAL ' . LOGIN_WINDOW_MIN . ' MINUTE';
    $byEmail = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND $since");
    $byEmail->execute([mb_strtolower($email)]);
    $byIp = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND $since");
    $byIp->execute([client_ip()]);
    return (int) $byEmail->fetchColumn() >= LOGIN_MAX_FAILS || (int) $byIp->fetchColumn() >= LOGIN_MAX_IP_FAILS;
}

function record_failed_login(string $email): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([mb_strtolower($email), client_ip()]);
    if (random_int(1, 20) === 1) {
        db()->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    }
}

function clear_failed_logins(string $email): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([mb_strtolower($email)]);
}

function temp_password(): string
{
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < 10; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

/* ---------- users and access ---------- */

function current_user(): ?array
{
    static $loaded = false, $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, phone, role, status, must_change_password, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['uid']]);
    $user = $stmt->fetch() ?: null;
    if ($user === null || $user['status'] === 'blocked') {
        unset($_SESSION['uid']);
        $user = null;
    }
    return $user;
}

function home_for(array $user): string
{
    if ($user['role'] === 'admin') {
        return 'admin/index.php';
    }
    return $user['status'] === 'pending' ? 'pending.php' : 'student/index.php';
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    if ($user['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'profile.php') {
        flash('info', 'Please set a new password before you continue.');
        redirect('profile.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        redirect(home_for($user));
    }
    return $user;
}

function require_student(): array
{
    $user = require_login();
    if ($user['role'] !== 'student') {
        redirect(home_for($user));
    }
    if ($user['status'] === 'pending') {
        redirect('pending.php');
    }
    return $user;
}

/* ---------- classes ---------- */

function new_join_code(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $stmt = db()->prepare('SELECT 1 FROM classes WHERE join_code = ?');
        $stmt->execute([$code]);
    } while ($stmt->fetchColumn());
    return $code;
}

function student_in_class(int $studentId, int $classId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM enrollments WHERE student_id = ? AND class_id = ?');
    $stmt->execute([$studentId, $classId]);
    return (bool) $stmt->fetchColumn();
}

/* ---------- links, dates and times ---------- */

/** Accepts only full http(s) links, e.g. Zoom, Google Meet or Google Forms. */
function valid_link(string $link): bool
{
    $link = trim($link);
    if ($link === '' || strlen($link) > 500 || !filter_var($link, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

/** Google Drive files and Google Docs/Slides/Sheets can be shown inside the page. */
function doc_embed(string $link): ?string
{
    $parts = parse_url(trim($link));
    if (!$parts || empty($parts['host'])) {
        return null;
    }
    $host = strtolower($parts['host']);
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);
    if ($host === 'drive.google.com') {
        if (preg_match('~/file/d/([A-Za-z0-9_-]{10,})~', $path, $m)) {
            return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
        }
        if (!empty($query['id']) && preg_match('/^[A-Za-z0-9_-]{10,}$/', $query['id'])) {
            return 'https://drive.google.com/file/d/' . $query['id'] . '/preview';
        }
    }
    if ($host === 'docs.google.com' && preg_match('~^/(document|presentation|spreadsheets)/d/([A-Za-z0-9_-]{10,})~', $path, $m)) {
        return 'https://docs.google.com/' . $m[1] . '/d/' . $m[2] . '/preview';
    }
    return null;
}

const DAY_NAMES = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

function nice_time(string $time): string
{
    return date('g:i A', strtotime($time));
}

function fmt_marks($marks): string
{
    return rtrim(rtrim(number_format((float) $marks, 2, '.', ''), '0'), '.');
}

function percent(float $part, float $whole): int
{
    return $whole > 0 ? (int) round($part / $whole * 100) : 0;
}

/**
 * The next class sessions from a list of timetable rows, soonest first.
 * Each result gets 'starts' (timestamp), 'live' (happening now) and 'when' (Today / Tomorrow / day name).
 */
function upcoming_sessions(array $slots, int $limit = 3): array
{
    $now = time();
    $out = [];
    foreach ($slots as $slot) {
        for ($add = 0; $add <= 7; $add++) {
            $day = strtotime("+{$add} day", strtotime('today'));
            if ((int) date('N', $day) !== (int) $slot['day_of_week']) {
                continue;
            }
            $start = strtotime(date('Y-m-d', $day) . ' ' . $slot['start_time']);
            $end = strtotime(date('Y-m-d', $day) . ' ' . $slot['end_time']);
            if ($end <= $now) {
                continue;
            }
            $slot['starts'] = $start;
            $slot['live'] = $start <= $now && $now < $end;
            $slot['when'] = $add === 0 ? 'Today' : ($add === 1 ? 'Tomorrow' : DAY_NAMES[(int) $slot['day_of_week']]);
            $out[] = $slot;
            break;
        }
    }
    usort($out, fn ($a, $b) => $a['starts'] <=> $b['starts']);
    return array_slice($out, 0, $limit);
}

/** Classes a student is in (ids only). */
function student_class_ids(int $studentId): array
{
    $stmt = db()->prepare('SELECT class_id FROM enrollments WHERE student_id = ?');
    $stmt->execute([$studentId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Builds "?, ?, ?" for an IN (...) list. */
function placeholders(array $items): string
{
    return implode(', ', array_fill(0, max(1, count($items)), '?'));
}

/* ---------- video links ---------- */

/**
 * Turns a YouTube or Google Drive share link into an embeddable player address.
 * Returns ['type' => 'YouTube'|'Google Drive', 'src' => ...] or null if the link is not supported.
 */
function video_embed(string $link): ?array
{
    $link = trim($link);
    $parts = parse_url($link);
    if (!$parts || empty($parts['host'])) {
        return null;
    }
    $host = strtolower(preg_replace('/^(www\.|m\.)/', '', $parts['host']));
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);

    $youtubeId = null;
    if ($host === 'youtu.be') {
        $youtubeId = trim($path, '/');
    } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
        if (!empty($query['v'])) {
            $youtubeId = $query['v'];
        } elseif (preg_match('~^/(embed|shorts|live)/([^/?]+)~', $path, $m)) {
            $youtubeId = $m[2];
        }
    }
    if ($youtubeId !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $youtubeId)) {
        return ['type' => 'YouTube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $youtubeId . '?rel=0'];
    }

    if ($host === 'drive.google.com') {
        $driveId = null;
        if (preg_match('~/file/d/([A-Za-z0-9_-]{10,})~', $path, $m)) {
            $driveId = $m[1];
        } elseif (!empty($query['id']) && preg_match('/^[A-Za-z0-9_-]{10,}$/', $query['id'])) {
            $driveId = $query['id'];
        }
        if ($driveId !== null) {
            return ['type' => 'Google Drive', 'src' => 'https://drive.google.com/file/d/' . $driveId . '/preview'];
        }
    }
    return null;
}
