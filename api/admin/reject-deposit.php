<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$depositId = intval($_POST['deposit_id'] ?? 0);
if ($depositId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Mã giao dịch không hợp lệ']);
    exit;
}

$db = getDB();

try {
    $stmt = $db->prepare("UPDATE deposits SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$depositId]);

    echo json_encode([
        'success' => true,
        'message' => 'Đã từ chối / hủy giao dịch nạp.'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
