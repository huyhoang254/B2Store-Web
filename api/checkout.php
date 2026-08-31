<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Vui lòng đăng nhập để thanh toán.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Phương thức yêu cầu không hợp lệ.']);
    exit;
}

$userId = $_SESSION['user']['db_id'] ?? 0;
if ($userId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Không tìm thấy thông tin tài khoản.']);
    exit;
}

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'error' => 'Giỏ hàng của bạn đang trống.']);
    exit;
}

$db = getDB();

try {
    $rawInput = json_decode(file_get_contents('php://input'), true);
    $selectedIdsInput = $_POST['selected_ids'] ?? ($rawInput['selected_ids'] ?? null);

    $cartScriptIds = array_map('intval', array_keys($_SESSION['cart']));
    if (empty($cartScriptIds)) {
        echo json_encode(['success' => false, 'error' => 'Giỏ hàng trống.']);
        exit;
    }

    if (!empty($selectedIdsInput)) {
        if (is_string($selectedIdsInput)) {
            $selectedIdsInput = json_decode($selectedIdsInput, true) ?: explode(',', $selectedIdsInput);
        }
        $selectedIds = array_map('intval', (array)$selectedIdsInput);
        $scriptIds = array_values(array_intersect($cartScriptIds, $selectedIds));
        if (empty($scriptIds)) {
            echo json_encode(['success' => false, 'error' => 'Không có sản phẩm hợp lệ nào được chọn để thanh toán.']);
            exit;
        }
    } else {
        $scriptIds = $cartScriptIds;
    }

    $placeholders = implode(',', array_fill(0, count($scriptIds), '?'));
    $stmt = $db->prepare("SELECT id, title, price FROM scripts WHERE id IN ($placeholders)");
    $stmt->execute($scriptIds);
    $scripts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($scripts)) {
        echo json_encode(['success' => false, 'error' => 'Các sản phẩm đã chọn không còn tồn tại.']);
        exit;
    }

    $totalAmount = 0;
    foreach ($scripts as $s) {
        $totalAmount += (float)($s['price'] ?? 0);
    }

    // Begin Transaction with row locking
    $db->beginTransaction();

    $uStmt = $db->prepare("SELECT id, balance FROM users WHERE id = ? FOR UPDATE");
    $uStmt->execute([$userId]);
    $userRow = $uStmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRow) {
        $db->rollBack();
        echo json_encode(['success' => false, 'error' => 'Tài khoản người dùng không tồn tại.']);
        exit;
    }

    $currentBalance = (float)($userRow['balance'] ?? 0);

    if ($currentBalance < $totalAmount) {
        $db->rollBack();
        $missing = $totalAmount - $currentBalance;
        echo json_encode([
            'success' => false,
            'error' => 'Số dư không đủ để thanh toán. Bạn còn thiếu ' . number_format($missing, 0, ',', '.') . ' VNĐ.',
            'missing_amount' => $missing,
            'current_balance' => $currentBalance,
            'total_amount' => $totalAmount
        ]);
        exit;
    }

    // Deduct balance
    $newBalance = $currentBalance - $totalAmount;
    $upStmt = $db->prepare("UPDATE users SET balance = ? WHERE id = ?");
    $upStmt->execute([$newBalance, $userId]);

    // Create Order
    $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    $orderStmt = $db->prepare("
        INSERT INTO orders (user_id, order_code, total_amount, items_count, status) 
        VALUES (?, ?, ?, ?, 'completed')
    ");
    $orderStmt->execute([$userId, $orderCode, $totalAmount, count($scripts)]);
    $orderId = $db->lastInsertId();

    // Insert user purchases and automatically add to My Collection (saved_scripts)
    $purchStmt = $db->prepare("
        INSERT INTO user_purchases (user_id, script_id, price) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE price = VALUES(price)
    ");
    $saveStmt = $db->prepare("
        INSERT IGNORE INTO saved_scripts (user_id, script_id) 
        VALUES (?, ?)
    ");
    foreach ($scripts as $s) {
        $purchStmt->execute([$userId, $s['id'], (float)($s['price'] ?? 0)]);
        $saveStmt->execute([$userId, $s['id']]);
    }

    $db->commit();

    // Remove only purchased scripts from session cart
    foreach ($scriptIds as $purchasedId) {
        unset($_SESSION['cart'][$purchasedId]);
    }

    // Sync session user
    if (function_exists('syncUserSession')) {
        syncUserSession($userId);
    } else {
        $_SESSION['user']['balance'] = $newBalance;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Thanh toán thành công! Bạn có thể tải ngay các sản phẩm đã mua.',
        'order_code' => $orderCode,
        'total_amount' => $totalAmount,
        'formatted_total' => number_format($totalAmount, 0, ',', '.') . ' VNĐ',
        'remaining_balance' => $newBalance,
        'formatted_balance' => number_format($newBalance, 0, ',', '.') . ' VNĐ',
        'purchased_count' => count($scripts)
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Lỗi xử lý thanh toán: ' . $e->getMessage()]);
}
