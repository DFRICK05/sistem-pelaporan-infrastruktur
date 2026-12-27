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

// Batas wilayah layanan peta: Kecamatan Kiaracondong, Kota Bandung
define('MAP_CENTER_LAT', -6.9236);
define('MAP_CENTER_LNG', 107.6462);
define('MAP_MIN_LAT', -6.9460);
define('MAP_MAX_LAT', -6.8960);
define('MAP_MIN_LNG', 107.6280);
define('MAP_MAX_LNG', 107.6680);
define('MAP_MIN_ZOOM', 13);
define('MAP_MAX_ZOOM', 18);

function is_in_kiaracondong(float $lat, float $lng): bool
{
    return $lat >= MAP_MIN_LAT && $lat <= MAP_MAX_LAT && $lng >= MAP_MIN_LNG && $lng <= MAP_MAX_LNG;
}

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
