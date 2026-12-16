<?php
/**
 * Inisialisasi aplikasi.
 */
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    http_response_code(500);
    exit('Aplikasi ini membutuhkan PHP 7.4 atau lebih baru. Versi saat ini: ' . PHP_VERSION);
}

define('APP_VERSION', '1.1.0');

require BASE_PATH . '/app/helpers.php';
require BASE_PATH . '/app/Router.php';
require BASE_PATH . '/app/migrations.php';

spl_autoload_register(function ($class) {
    $file = BASE_PATH . '/app/Controllers/' . basename(str_replace('\\', '/', $class)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Belum terpasang? Arahkan ke installer.
$configFile = BASE_PATH . '/config/config.php';
if (!is_file($configFile) || !is_file(BASE_PATH . '/storage/installed.lock')) {
    header('Location: ' . base_path() . '/install/');
    exit;
}

$GLOBALS['__config'] = require $configFile;

if (config('debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}
ini_set('log_errors', '1');
if (is_writable(BASE_PATH . '/storage/logs')) {
    ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
}

set_exception_handler(function ($ex) {
    error_log('[EduNusa] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (ob_get_level()) {
        while (ob_get_level()) {
            ob_end_clean();
        }
    }
    http_response_code(500);
    if (config('debug')) {
        echo '<pre style="padding:20px;font:14px monospace;white-space:pre-wrap">' . e((string) $ex) . '</pre>';
        exit;
    }
    try {
        abort(500);
    } catch (Throwable $t) {
        echo 'Terjadi kesalahan pada server.';
    }
});

// Perbarui struktur database bila aplikasi baru diperbarui
run_migrations();

// Zona waktu
try {
    date_default_timezone_set(setting('timezone', 'Asia/Jakarta'));
} catch (Throwable $e) {
    date_default_timezone_set('Asia/Jakarta');
}

// Sesi
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('edunusa_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => base_path() . '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
$sessionDir = BASE_PATH . '/storage/sessions';
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
    ini_set('session.gc_maxlifetime', '86400');
}
session_start();

// Input lama dari redirect sebelumnya
$GLOBALS['__old'] = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);

// Header keamanan
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
