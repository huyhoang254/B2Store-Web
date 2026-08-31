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
$type = trim($_POST['type'] ?? 'set'); // 'set', 'add', 'subtract'
$amount = (float)($_POST['amount'] ?? 0);

if ($userId <= 0) {
    echo json_encode(['success' => false, 'error' => 'User ID không hợp lệ']);
    exit;
}

$db = getDB();

try {
    $stmt = $db->prepare("SELECT id, username, balance FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$u) {
        echo json_encode(['success' => false, 'error' => 'Người dùng không tồn tại']);
        exit;
    }

    $currentBalance = (float)($u['balance'] ?? 0);
    $newBalance = $currentBalance;

    if ($type === 'set') {
        $newBalance = max(0, $amount);
    } elseif ($type === 'add') {
        $newBalance = $currentBalance + max(0, $amount);
    } elseif ($type === 'subtract') {
        $newBalance = max(0, $currentBalance - max(0, $amount));
    }

    $up = $db->prepare("UPDATE users SET balance = ? WHERE id = ?");
    $up->execute([$newBalance, $userId]);

    echo json_encode([
        'success' => true,
        'message' => 'Đã cập nhật số dư cho ' . $u['username'] . ' thành ' . number_format($newBalance, 0, ',', '.') . ' VNĐ.',
        'new_balance' => $newBalance
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
