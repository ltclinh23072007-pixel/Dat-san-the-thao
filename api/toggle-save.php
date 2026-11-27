<?php
/**
 * SportBook — API Lưu / Bỏ lưu Sân và Giải đấu
 */
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode([
        'ok'        => false,
        'error'     => 'Vui lòng đăng nhập để lưu mục này.',
        'login_url' => url('login.php'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw      = file_get_contents('php://input');
$payload  = json_decode((string) $raw, true);
$itemType = (string) ($payload['item_type'] ?? '');
$itemId   = (int) ($payload['item_id'] ?? 0);

if (!in_array($itemType, ['court', 'tournament'], true) || $itemId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Dữ liệu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$uid   = (int) $user['id'];
$check = db()->prepare('SELECT id FROM saved_items WHERE user_id = :uid AND item_type = :type AND item_id = :iid LIMIT 1');
$check->execute([':uid' => $uid, ':type' => $itemType, ':iid' => $itemId]);
$existingId = $check->fetchColumn();

if ($existingId) {
    $del = db()->prepare('DELETE FROM saved_items WHERE id = :id');
    $del->execute([':id' => (int) $existingId]);
    echo json_encode(['ok' => true, 'saved' => false], JSON_UNESCAPED_UNICODE);
} else {
    $ins = db()->prepare('INSERT INTO saved_items (user_id, item_type, item_id) VALUES (:uid, :type, :iid)');
    $ins->execute([':uid' => $uid, ':type' => $itemType, ':iid' => $itemId]);
    echo json_encode(['ok' => true, 'saved' => true], JSON_UNESCAPED_UNICODE);
}
