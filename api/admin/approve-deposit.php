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
    $db->beginTransaction();

    $stmt = $db->prepare("SELECT * FROM deposits WHERE id = ? FOR UPDATE");
    $stmt->execute([$depositId]);
    $deposit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$deposit) {
        $db->rollBack();
        echo json_encode(['success' => false, 'error' => 'Không tìm thấy giao dịch']);
        exit;
    }

    if ($deposit['status'] === 'completed') {
        $db->rollBack();
        echo json_encode(['success' => false, 'error' => 'Giao dịch này đã được duyệt trước đó rồi']);
        exit;
    }

    $amount = (float)$deposit['amount'];
    $userId = (int)$deposit['user_id'];

    // Update deposit status
    $upDep = $db->prepare("UPDATE deposits SET status = 'completed', updated_at = NOW() WHERE id = ?");
    $upDep->execute([$depositId]);

    // Update user balance & total_deposited
    $uStmt = $db->prepare("SELECT id, balance, total_deposited FROM users WHERE id = ? FOR UPDATE");
    $uStmt->execute([$userId]);
    $userRow = $uStmt->fetch(PDO::FETCH_ASSOC);

    if ($userRow) {
        $newBalance = (float)($userRow['balance'] ?? 0) + $amount;
        $newTotalDeposited = (float)($userRow['total_deposited'] ?? 0) + $amount;
        
        $newTier = 'dong';
        if (function_exists('calculateMembershipTier')) {
            $newTier = calculateMembershipTier($newTotalDeposited);
        }

        $upUser = $db->prepare("UPDATE users SET balance = ?, total_deposited = ?, membership_tier = ? WHERE id = ?");
        $upUser->execute([$newBalance, $newTotalDeposited, $newTier, $userId]);
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Đã duyệt nạp ' . number_format($amount, 0, ',', '.') . ' VNĐ thành công cho user!'
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'error' => 'Lỗi xử lý duyệt nạp: ' . $e->getMessage()]);
}
