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

$userId = intval($_POST['user_id'] ?? 0);
$tier = trim($_POST['tier'] ?? 'dong');

if ($userId <= 0 || !in_array($tier, ['dong', 'bac', 'vang', 'kim_cuong'])) {
    echo json_encode(['success' => false, 'error' => 'Hạng thành viên không hợp lệ']);
    exit;
}

$db = getDB();

try {
    $stmt = $db->prepare("UPDATE users SET membership_tier = ? WHERE id = ?");
    $stmt->execute([$tier, $userId]);

    echo json_encode([
        'success' => true,
        'message' => 'Đã đổi hạng thành viên thành ' . strtoupper($tier) . ' thành công!'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
