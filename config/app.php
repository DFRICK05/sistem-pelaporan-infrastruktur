<?php
/**
 * Konfigurasi Aplikasi & Session
 * Sistem Pelaporan Kerusakan Infrastruktur & Fasilitas Umum
 */

if (defined('APP_BOOTSTRAPPED')) {
    return;
}
define('APP_BOOTSTRAPPED', true);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SIPRASKU');
define('APP_FULL_NAME', 'Sistem Pelaporan Kerusakan Infrastruktur & Fasilitas Umum');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

// Auto-detect base URL agar jalan baik di Laragon (*.test), subfolder localhost, maupun php -S
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
    $appRoot = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);
    $base = '';
    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $base = substr($appRoot, strlen($docRoot));
    }
    $base = rtrim(str_replace('\\', '/', $base), '/');
    define('BASE_URL', $base);
}

// Konfigurasi session cookie aman
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/includes/helpers.php';
require_once APP_ROOT . '/includes/auth.php';
