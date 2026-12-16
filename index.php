<?php
/**
 * EduNusa LMS - Front controller
 */

// Dukungan server bawaan PHP (php -S) untuk pengembangan lokal
if (PHP_SAPI === 'cli-server') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = __DIR__ . $uriPath;
    $isSubIndex = trim($uriPath, '/') !== '' && is_file(rtrim($file, '/') . '/index.php');
    if ((is_file($file) || $isSubIndex) && realpath($file) !== __FILE__ && !preg_match('#/(app|config|storage)/|\.sql$#', $file)) {
        return false;
    }
}

define('BASE_PATH', __DIR__);
require BASE_PATH . '/app/bootstrap.php';

$router = new Router();
require BASE_PATH . '/app/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', current_path());
