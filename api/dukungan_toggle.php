<?php
/**
 * JSON API: Toggle Dukungan Warga ("Saya Juga Terdampak")
 * Memanfaatkan trigger MySQL trg_dukungan_after_insert & trg_dukungan_after_delete
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$user = current_user($pdo);
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Silakan masuk terlebih dahulu untuk mendukung laporan ini.']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Token keamanan tidak valid.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$laporanId = (int)($payload['laporan_id'] ?? 0);
if ($laporanId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'ID laporan tidak valid.']);
    exit;
}

$chk = $pdo->prepare("SELECT id FROM dukungan_laporan WHERE laporan_id = ? AND user_id = ?");
$chk->execute([$laporanId, (int)$user['id']]);
$existing = $chk->fetchColumn();

if ($existing) {
    $del = $pdo->prepare("DELETE FROM dukungan_laporan WHERE id = ?");
    $del->execute([(int)$existing]);
    $supported = false;
} else {
    $ins = $pdo->prepare("INSERT INTO dukungan_laporan (laporan_id, user_id) VALUES (?, ?)");
    $ins->execute([$laporanId, (int)$user['id']]);
    $supported = true;
}

$cnt = $pdo->prepare("SELECT dukungan_count FROM laporan WHERE id = ?");
$cnt->execute([$laporanId]);
$count = (int)$cnt->fetchColumn();

echo json_encode(['ok' => true, 'supported' => $supported, 'count' => $count]);
