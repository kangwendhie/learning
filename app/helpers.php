<?php
/**
 * Fungsi-fungsi bantu global.
 */

// ---------------------------------------------------------------------------
// Polyfill (PHP 7.4)
// ---------------------------------------------------------------------------
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) { return $needle === '' || strpos((string) $haystack, (string) $needle) !== false; }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) { return strncmp((string) $haystack, (string) $needle, strlen((string) $needle)) === 0; }
}

// ---------------------------------------------------------------------------
// Konfigurasi & path
// ---------------------------------------------------------------------------
function config($key, $default = null)
{
    $cfg = isset($GLOBALS['__config']) ? $GLOBALS['__config'] : [];
    foreach (explode('.', $key) as $k) {
        if (!is_array($cfg) || !array_key_exists($k, $cfg)) {
            return $default;
        }
        $cfg = $cfg[$k];
    }
    return $cfg;
}

function base_path()
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = rtrim($dir, '/.');
    }
    return $base;
}

function url($path = '')
{
    $prefix = base_path() . (config('index_php') ? '/index.php' : '');
    $path = ltrim((string) $path, '/');
    return $path === '' ? $prefix . '/' : $prefix . '/' . $path;
}

function asset($path)
{
    return base_path() . '/assets/' . ltrim($path, '/') . '?v=' . APP_VERSION;
}

function public_upload_url($path)
{
    return base_path() . '/uploads/' . ltrim((string) $path, '/');
}

function current_path()
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $uri = rawurldecode($uri ?: '/');
    $base = base_path();
    if ($base !== '' && strpos($uri, $base) === 0) {
        $uri = substr($uri, strlen($base));
    }
    if (strpos($uri, '/index.php') === 0) {
        $uri = substr($uri, 10);
    }
    return '/' . trim((string) $uri, '/');
}

function is_path($prefix)
{
    $p = current_path();
    if ($prefix === '/') {
        return $p === '/';
    }
    return $p === $prefix || strpos($p, rtrim($prefix, '/') . '/') === 0;
}

// ---------------------------------------------------------------------------
// Database
// ---------------------------------------------------------------------------
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int) ($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET SESSION sql_mode = REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', '')");
    }
    return $pdo;
}

function db_query($sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function db_all($sql, array $params = [])
{
    return db_query($sql, $params)->fetchAll();
}

function db_one($sql, array $params = [])
{
    $r = db_query($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function db_val($sql, array $params = [])
{
    $v = db_query($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function db_insert($table, array $data)
{
    $cols = array_keys($data);
    $sql = sprintf(
        'INSERT INTO `%s` (`%s`) VALUES (%s)',
        $table,
        implode('`,`', $cols),
        implode(',', array_fill(0, count($cols), '?'))
    );
    db_query($sql, array_values($data));
    return (int) db()->lastInsertId();
}

function db_update($table, array $data, $where, array $params = [])
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = "`$col` = ?";
    }
    $sql = sprintf('UPDATE `%s` SET %s WHERE %s', $table, implode(', ', $sets), $where);
    return db_query($sql, array_merge(array_values($data), $params))->rowCount();
}

function db_in(array $values)
{
    return implode(',', array_fill(0, max(1, count($values)), '?'));
}

function now()
{
    return date('Y-m-d H:i:s');
}

// ---------------------------------------------------------------------------
// Pengaturan situs
// ---------------------------------------------------------------------------
function settings_all($reload = false)
{
    if ($reload || !isset($GLOBALS['__settings'])) {
        $GLOBALS['__settings'] = [];
        try {
            foreach (db_all('SELECT setting_key, setting_value FROM settings') as $r) {
                $GLOBALS['__settings'][$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) {
            // abaikan saat tabel belum ada
        }
    }
    return $GLOBALS['__settings'];
}

function setting($key, $default = null)
{
    $all = settings_all();
    return (isset($all[$key]) && $all[$key] !== '') ? $all[$key] : $default;
}

function setting_save($key, $value)
{
    db_query(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}

function term($key)
{
    switch ($key) {
        case 'student':
            return setting('label_student', 'Siswa/Mahasiswa');
        case 'teacher':
            return setting('label_teacher', 'Guru/Dosen');
    }
    return $key;
}

function role_label($role)
{
    switch ($role) {
        case 'admin':
            return 'Administrator';
        case 'teacher':
            return term('teacher');
        default:
            return term('student');
    }
}

function site_name()
{
    return setting('site_name', 'EduNusa LMS');
}

// ---------------------------------------------------------------------------
// HTTP & tampilan
// ---------------------------------------------------------------------------
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect($path)
{
    if (!preg_match('#^https?://#', $path) && strpos($path, base_path() . '/') !== 0) {
        $path = url($path);
    }
    header('Location: ' . $path);
    exit;
}

function back($fallback = '/')
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function view($template, array $data = [], $layout = 'app')
{
    extract($data, EXTR_SKIP);
    ob_start();
    include BASE_PATH . '/app/views/' . $template . '.php';
    $content = ob_get_clean();
    if ($layout) {
        include BASE_PATH . '/app/views/layouts/' . $layout . '.php';
    } else {
        echo $content;
    }
}

function partial($template, array $data = [])
{
    extract($data, EXTR_SKIP);
    include BASE_PATH . '/app/views/partials/' . $template . '.php';
}

function abort($code = 404, $message = '')
{
    http_response_code($code);
    $titles = [403 => 'Akses Ditolak', 404 => 'Halaman Tidak Ditemukan', 405 => 'Metode Tidak Diizinkan', 419 => 'Sesi Kedaluwarsa', 500 => 'Terjadi Kesalahan'];
    $defaults = [
        403 => 'Anda tidak memiliki izin untuk membuka halaman ini.',
        404 => 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.',
        405 => 'Permintaan tidak valid.',
        419 => 'Sesi formulir sudah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.',
        500 => 'Server mengalami gangguan. Silakan coba beberapa saat lagi.',
    ];
    view('errors/error', [
        'title' => $titles[$code] ?? 'Error',
        'code' => $code,
        'message' => $message ?: ($defaults[$code] ?? ''),
    ], user() ? 'app' : 'auth');
    exit;
}

function json_response($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function is_post()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input($key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function input_int($key, $default = 0)
{
    $v = input($key, $default);
    return is_numeric($v) ? (int) $v : (int) $default;
}

function input_bool($key)
{
    return !empty($_POST[$key]) ? 1 : 0;
}

function input_datetime($key)
{
    $v = input($key);
    if ($v === '' || $v === null) {
        return null;
    }
    $ts = strtotime(str_replace('T', ' ', $v));
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function dt_local($value)
{
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
}

// ---------------------------------------------------------------------------
// Sesi, flash, CSRF, input lama
// ---------------------------------------------------------------------------
function flash($type, $message)
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes()
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function with_input()
{
    $data = $_POST;
    unset($data['password'], $data['password_confirmation'], $data['_token']);
    $_SESSION['_old'] = $data;
}

function old($key, $default = '')
{
    if (isset($GLOBALS['__old'][$key])) {
        return $GLOBALS['__old'][$key];
    }
    return $default;
}

function csrf_token()
{
    if (empty($_SESSION['_token'])) {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && !empty($_SESSION['_token']) && hash_equals($_SESSION['_token'], $token);
}

function client_ip()
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ---------------------------------------------------------------------------
// Autentikasi & otorisasi
// ---------------------------------------------------------------------------
function user($refresh = false)
{
    static $cached = false;
    if ($cached === false || $refresh) {
        $cached = null;
        if (!empty($_SESSION['uid'])) {
            $cached = db_one("SELECT * FROM users WHERE id = ? AND is_active = 1 AND approval_status = 'approved'", [(int) $_SESSION['uid']]);
            if (!$cached) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $cached;
}

/** Jumlah pendaftaran siswa yang menunggu verifikasi (untuk admin). */
function pending_registrations_count()
{
    static $n = null;
    if ($n === null) {
        $n = (int) db_val("SELECT COUNT(*) FROM users WHERE approval_status = 'pending'");
    }
    return $n;
}

function uid()
{
    $u = user();
    return $u ? (int) $u['id'] : 0;
}

function is_role($role)
{
    $u = user();
    return $u && $u['role'] === $role;
}

function is_admin() { return is_role('admin'); }
function is_teacher() { return is_role('teacher'); }
function is_student() { return is_role('student'); }
function is_staff() { return is_admin() || is_teacher(); }

function require_login()
{
    if (!user()) {
        $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
        flash('info', 'Silakan masuk terlebih dahulu.');
        redirect('/login');
    }
    return user();
}

function require_role()
{
    $roles = func_get_args();
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        abort(403);
    }
    return $u;
}

// ---------------------------------------------------------------------------
// Kelas (course) & izin akses
// ---------------------------------------------------------------------------
function find_course($id)
{
    return db_one(
        'SELECT c.*, u.name AS teacher_name, u.avatar AS teacher_avatar, u.email AS teacher_email,
                cat.name AS category_name, cat.color AS category_color
         FROM courses c
         LEFT JOIN users u ON u.id = c.teacher_id
         LEFT JOIN categories cat ON cat.id = c.category_id
         WHERE c.id = ?',
        [(int) $id]
    );
}

function can_manage_course($course)
{
    $u = user();
    if (!$u || !$course) {
        return false;
    }
    return $u['role'] === 'admin' || ($u['role'] === 'teacher' && (int) $course['teacher_id'] === (int) $u['id']);
}

function is_enrolled($courseId, $userId = null)
{
    $userId = $userId ?: uid();
    return (bool) db_val('SELECT 1 FROM enrollments WHERE course_id = ? AND user_id = ?', [(int) $courseId, (int) $userId]);
}

/**
 * Memuat kelas dan memastikan hak akses.
 * $need: 'view' (peserta/pengelola) | 'manage' (pengelola) | 'preview' (semua yang login)
 */
function load_course($id, $need = 'view')
{
    require_login();
    $course = find_course($id);
    if (!$course) {
        abort(404);
    }
    $course['can_manage'] = can_manage_course($course);
    $course['is_enrolled'] = !$course['can_manage'] && is_enrolled($course['id']);
    if (!$course['can_manage'] && !$course['is_published'] && !$course['is_enrolled']) {
        abort(404);
    }
    if ($need === 'manage' && !$course['can_manage']) {
        abort(403);
    }
    if ($need === 'view' && !$course['can_manage'] && !$course['is_enrolled']) {
        flash('warning', 'Bergabunglah dengan kelas ini terlebih dahulu untuk mengakses isinya.');
        redirect('/courses/' . $course['id']);
    }
    return $course;
}

function course_progress($courseId, $userId)
{
    $total = (int) db_val('SELECT COUNT(*) FROM lessons WHERE course_id = ? AND is_published = 1', [$courseId]);
    if ($total === 0) {
        return ['done' => 0, 'total' => 0, 'percent' => 0];
    }
    $done = (int) db_val(
        'SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id
         WHERE lp.course_id = ? AND lp.user_id = ? AND l.is_published = 1',
        [$courseId, $userId]
    );
    return ['done' => $done, 'total' => $total, 'percent' => (int) round($done / $total * 100)];
}

function course_student_ids($courseId)
{
    return array_map('intval', array_column(
        db_all("SELECT e.user_id FROM enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? AND u.is_active = 1", [$courseId]),
        'user_id'
    ));
}

function generate_enroll_code()
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
    } while (db_val('SELECT 1 FROM courses WHERE enroll_code = ?', [$code]));
    return $code;
}

function course_colors()
{
    return ['#4f46e5', '#7c3aed', '#db2777', '#e11d48', '#ea580c', '#d97706', '#059669', '#0d9488', '#0284c7', '#2563eb', '#475569'];
}

function course_cover_style($course)
{
    $color = preg_match('/^#[0-9a-fA-F]{6}$/', $course['color'] ?? '') ? $course['color'] : '#4f46e5';
    $style = '--c:' . $color . ';';
    if (!empty($course['cover_image'])) {
        $style .= "background-image:linear-gradient(180deg,rgba(0,0,0,.05),rgba(0,0,0,.55)),url('" . e(public_upload_url($course['cover_image'])) . "');";
    }
    return $style;
}

// ---------------------------------------------------------------------------
// Notifikasi
// ---------------------------------------------------------------------------
function notify($userIds, $title, $link = null, $icon = 'bell')
{
    $userIds = array_unique(array_filter(array_map('intval', (array) $userIds)));
    if (!$userIds) {
        return;
    }
    $now = now();
    $st = db()->prepare('INSERT INTO notifications (user_id, title, link, icon, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)');
    foreach ($userIds as $id) {
        if ($id === uid()) {
            continue;
        }
        $st->execute([$id, mb_substr($title, 0, 250), $link, $icon, $now]);
    }
}

function unread_notifications_count()
{
    return uid() ? (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [uid()]) : 0;
}

// ---------------------------------------------------------------------------
// Format & teks
// ---------------------------------------------------------------------------
function fmt_date($value, $withTime = true)
{
    if (!$value) {
        return '-';
    }
    $ts = is_numeric($value) ? (int) $value : strtotime($value);
    $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ', ' . date('H:i', $ts);
    }
    return $out;
}

function fmt_date_long($value)
{
    $ts = $value ? strtotime($value) : time();
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $days[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function time_ago($value)
{
    if (!$value) {
        return '-';
    }
    $diff = time() - strtotime($value);
    if ($diff < 60) {
        return 'baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    return fmt_date($value, false);
}

function due_status($dueAt)
{
    if (!$dueAt) {
        return ['label' => 'Tanpa tenggat', 'class' => 'badge-muted'];
    }
    $diff = strtotime($dueAt) - time();
    if ($diff < 0) {
        return ['label' => 'Lewat tenggat', 'class' => 'badge-danger'];
    }
    if ($diff < 86400) {
        $h = max(1, (int) floor($diff / 3600));
        return ['label' => $h . ' jam lagi', 'class' => 'badge-warning'];
    }
    if ($diff < 86400 * 3) {
        return ['label' => (int) ceil($diff / 86400) . ' hari lagi', 'class' => 'badge-warning'];
    }
    return ['label' => (int) ceil($diff / 86400) . ' hari lagi', 'class' => 'badge-info'];
}

function str_limit($text, $limit = 120)
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
    return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) . '…' : $text;
}

function initials($name)
{
    $parts = preg_split('/\s+/', trim((string) $name));
    $i = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1));
    if (count($parts) > 1) {
        $i .= mb_strtoupper(mb_substr(end($parts), 0, 1));
    }
    return $i;
}

function avatar($u, $size = 'md')
{
    $name = $u['name'] ?? ($u['user_name'] ?? '?');
    $img = $u['avatar'] ?? ($u['user_avatar'] ?? null);
    if ($img) {
        return '<img class="avatar avatar-' . $size . '" src="' . e(public_upload_url($img)) . '" alt="' . e($name) . '">';
    }
    $hue = crc32((string) $name) % 360;
    return '<span class="avatar avatar-' . $size . '" style="--h:' . $hue . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function plain_text($text)
{
    $html = nl2br(e($text));
    return preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener">$1</a>', $html);
}

function format_bytes($bytes)
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $bytes = (float) $bytes;
    while ($bytes >= 1024 && $i < 3) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, $i ? 1 : 0) . ' ' . $units[$i];
}

function score_fmt($score)
{
    if ($score === null || $score === '') {
        return '-';
    }
    $s = (float) $score;
    return floor($s) == $s ? (string) (int) $s : number_format($s, 1, ',', '');
}

function score_class($score)
{
    if ($score === null) {
        return 'badge-muted';
    }
    if ($score >= 80) {
        return 'badge-success';
    }
    if ($score >= 60) {
        return 'badge-warning';
    }
    return 'badge-danger';
}

function youtube_id($url)
{
    if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', (string) $url, $m)) {
        return $m[1];
    }
    return null;
}

function video_embed_url($url)
{
    if ($id = youtube_id($url)) {
        return 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0';
    }
    if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', (string) $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    if (preg_match('~drive\.google\.com/file/d/([A-Za-z0-9_-]+)~', (string) $url, $m)) {
        return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
    }
    return null;
}

function safe_url($url)
{
    $url = trim((string) $url);
    return preg_match('~^https?://~i', $url) ? $url : '';
}

/**
 * Membersihkan HTML dari editor (whitelist tag & atribut).
 */
function sanitize_html($html)
{
    $html = trim((string) $html);
    if ($html === '') {
        return '';
    }
    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'pre' => [],
        'code' => [], 'hr' => [], 'sub' => [], 'sup' => [], 'span' => [], 'div' => [], 'mark' => [],
        'a' => ['href', 'title', 'target'], 'img' => ['src', 'alt', 'title', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'width', 'height', 'allowfullscreen', 'frameborder'],
    ];
    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><blockquote><pre><code><hr>');
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $dom->getElementById('__root');
    if (!$root) {
        return e(strip_tags($html));
    }
    $drop = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'svg', 'math', 'frame', 'frameset', 'base'];
    $walk = function (DOMNode $node) use (&$walk, $allowed, $drop) {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, $drop, true)) {
                $node->removeChild($child);
                continue;
            }
            $walk($child);
            if (!isset($allowed[$tag])) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $keep = $allowed[$tag];
            for ($a = $child->attributes->length - 1; $a >= 0; $a--) {
                $attr = $child->attributes->item($a);
                if (!in_array(strtolower($attr->name), $keep, true)) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if ($href !== '' && !preg_match('~^(https?:|mailto:|/|#)~i', $href)) {
                    $child->removeAttribute('href');
                }
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img') {
                $src = trim($child->getAttribute('src'));
                if (!preg_match('~^(https?:|/)~i', $src)) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('loading', 'lazy');
            }
            if ($tag === 'iframe') {
                $src = trim($child->getAttribute('src'));
                if (!preg_match('~^https://(www\.youtube\.com|www\.youtube-nocookie\.com|player\.vimeo\.com|docs\.google\.com|drive\.google\.com)/~i', $src)) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('allowfullscreen', 'allowfullscreen');
                $child->setAttribute('loading', 'lazy');
            }
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) {
        $out .= $dom->saveHTML($c);
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Upload berkas
// ---------------------------------------------------------------------------
function upload_error_message($code)
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'Ukuran berkas melebihi batas server (' . ini_get('upload_max_filesize') . ').';
        case UPLOAD_ERR_PARTIAL:
            return 'Berkas hanya terunggah sebagian. Silakan coba lagi.';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
            return 'Server tidak dapat menyimpan berkas. Periksa izin folder.';
        default:
            return 'Gagal mengunggah berkas.';
    }
}

function has_upload($field)
{
    return isset($_FILES[$field]) && is_array($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function allowed_file_exts()
{
    return ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'txt', 'rtf', 'csv',
        'zip', 'rar', '7z', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp3', 'mp4', 'm4a', 'wav', 'webm'];
}

/**
 * Validasi berkas unggahan dan kembalikan [tmp, ext, original, size, mime].
 */
function validate_upload($field, array $exts)
{
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($f['error']));
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Berkas unggahan tidak valid.');
    }
    $maxMb = (int) setting('max_upload_mb', 20);
    if ($f['size'] > $maxMb * 1024 * 1024) {
        throw new RuntimeException('Ukuran berkas maksimal ' . $maxMb . ' MB.');
    }
    $original = basename(str_replace('\\', '/', $f['name']));
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) {
        throw new RuntimeException('Tipe berkas .' . e($ext) . ' tidak diizinkan. Diizinkan: ' . implode(', ', $exts) . '.');
    }
    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($fi, $f['tmp_name']) ?: $mime;
        finfo_close($fi);
    }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && strpos($mime, 'image/') !== 0) {
        throw new RuntimeException('Berkas bukan gambar yang valid.');
    }
    return ['tmp' => $f['tmp_name'], 'ext' => $ext, 'original' => $original, 'size' => (int) $f['size'], 'mime' => $mime];
}

/** Simpan berkas privat (akses lewat /files/{id}). Mengembalikan id berkas. */
function store_private_upload($field, $exts = null)
{
    $info = validate_upload($field, $exts ?: allowed_file_exts());
    $sub = date('Y/m');
    $dir = BASE_PATH . '/storage/uploads/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder storage/uploads tidak dapat ditulis.');
    }
    $stored = $sub . '/' . bin2hex(random_bytes(16)) . '.' . $info['ext'];
    if (!move_uploaded_file($info['tmp'], BASE_PATH . '/storage/uploads/' . $stored)) {
        throw new RuntimeException('Gagal menyimpan berkas.');
    }
    return db_insert('files', [
        'user_id' => uid() ?: null,
        'original_name' => mb_substr($info['original'], 0, 250),
        'stored_name' => $stored,
        'mime' => $info['mime'],
        'size' => $info['size'],
        'created_at' => now(),
    ]);
}

/** Simpan gambar publik (avatar, sampul, logo). Mengembalikan path relatif ke /uploads. */
function store_public_image($field, $folder)
{
    $info = validate_upload($field, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    $dir = BASE_PATH . '/uploads/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder uploads tidak dapat ditulis.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $info['ext'];
    if (!move_uploaded_file($info['tmp'], $dir . '/' . $name)) {
        throw new RuntimeException('Gagal menyimpan gambar.');
    }
    return $folder . '/' . $name;
}

function delete_public_image($path)
{
    if ($path && strpos($path, '..') === false) {
        $full = BASE_PATH . '/uploads/' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

function delete_file_record($fileId)
{
    if (!$fileId) {
        return;
    }
    $f = db_one('SELECT * FROM files WHERE id = ?', [$fileId]);
    if ($f) {
        $path = BASE_PATH . '/storage/uploads/' . $f['stored_name'];
        if (is_file($path) && strpos($f['stored_name'], '..') === false) {
            @unlink($path);
        }
        db_query('DELETE FROM files WHERE id = ?', [$fileId]);
    }
}

function file_info($fileId)
{
    return $fileId ? db_one('SELECT id, original_name, size, mime FROM files WHERE id = ?', [$fileId]) : null;
}

function file_icon($name)
{
    $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        return 'image';
    }
    if (in_array($ext, ['mp4', 'webm'], true)) {
        return 'video';
    }
    return 'file';
}

// ---------------------------------------------------------------------------
// Paginasi
// ---------------------------------------------------------------------------
function paginate($total, $perPage = 15)
{
    $page = max(1, input_int('page', 1));
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function pagination_links($p)
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $q = $_GET;
    $html = '<nav class="pagination">';
    $link = function ($page, $label, $active = false, $disabled = false) use ($q) {
        $q['page'] = $page;
        $href = '?' . http_build_query($q);
        $cls = 'page-link' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '');
        return $disabled ? '<span class="' . $cls . '">' . $label . '</span>' : '<a class="' . $cls . '" href="' . e($href) . '">' . $label . '</a>';
    };
    $html .= $link($p['page'] - 1, '&lsaquo;', false, $p['page'] <= 1);
    for ($i = max(1, $p['page'] - 2); $i <= min($p['pages'], $p['page'] + 2); $i++) {
        $html .= $link($i, (string) $i, $i === $p['page']);
    }
    $html .= $link($p['page'] + 1, '&rsaquo;', false, $p['page'] >= $p['pages']);
    return $html . '</nav>';
}

// ---------------------------------------------------------------------------
// Ikon SVG (gaya garis)
// ---------------------------------------------------------------------------
function icon($name, $class = '')
{
    static $icons = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'book-open' => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'layers' => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'user-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'user-plus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1"/><path d="M19 8v6M16 11h6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'x-circle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
        'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h4"/>',
        'quiz' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-7"/>',
        'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.48 12.89 17 22l-5-3-5 3 1.52-9.11"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
        'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'video' => '<rect x="2" y="5" width="14" height="14" rx="2"/><path d="m22 8-6 4 6 4z"/>',
        'play' => '<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-up' => '<path d="m18 15-6-6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/>',
        'key' => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'tag' => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'star' => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
        'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0z"/>',
        'graduation' => '<path d="M22 10 12 5 2 10l10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/><path d="M22 10v6"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'more' => '<circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>',
        'refresh' => '<path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12A9 9 0 0 1 18.5 5.8L21 8"/><path d="M21 3v5h-5M3 21v-5h5"/>',
        'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'pin' => '<path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>',
        'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'school' => '<path d="m4 6 8-4 8 4"/><path d="m18 10 4 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8l4-2"/><path d="M14 22v-4a2 2 0 0 0-4 0v4"/><path d="M18 5v17M6 5v17"/><circle cx="12" cy="9" r="2"/>',
        'sparkles' => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/>',
        'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'flag' => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/>',
        'save' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
        'filter' => '<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
        'circle' => '<circle cx="12" cy="12" r="9"/>',
    ];
    $paths = $icons[$name] ?? $icons['circle'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
}
