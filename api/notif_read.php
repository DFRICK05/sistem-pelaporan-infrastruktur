<?php
/**
 * JSON API: Tandai Notifikasi Sudah Dibaca
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');

$user = current_user($pdo);
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}
if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if (!empty($payload['all'])) {
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([(int)$user['id']]);
} elseif (!empty($payload['id'])) {
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$payload['id'], (int)$user['id']]);
}

echo json_encode(['ok' => true, 'unread' => unread_notif_count($pdo, (int)$user['id'])]);
