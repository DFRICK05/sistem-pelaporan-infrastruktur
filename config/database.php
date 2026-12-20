<?php
/**
 * Konfigurasi koneksi database MySQL (PDO)
 * Default cocok untuk Laragon / XAMPP lokal
 */

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'db_lapor_infrastruktur';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>';
    echo '<style>body{font-family:system-ui,sans-serif;background:#f1f5f8;color:#132336;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:1rem}.box{max-width:540px;background:#fff;border:1px solid #d5dfe8;border-radius:12px;padding:2rem;box-shadow:0 4px 16px rgba(15,39,68,.06)}h1{margin:0 0 .5rem;color:#c9362e;font-size:1.3rem}code{background:#eef3f7;padding:.15rem .4rem;border-radius:4px;font-size:.9rem}</style></head><body>';
    echo '<div class="box"><h1>Koneksi Database Gagal</h1>';
    echo '<p>Pastikan layanan <strong>MySQL</strong> di Laragon sudah dijalankan dan database <code>' . htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') . '</code> sudah diimpor dari <code>database/schema.sql</code> dan <code>database/seed.sql</code>.</p>';
    echo '<p style="font-size:.85rem;color:#4f6276;margin-top:1rem">Detail: <code>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</code></p></div></body></html>';
    exit;
}
