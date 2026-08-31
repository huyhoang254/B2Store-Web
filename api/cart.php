<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Vui lòng đăng nhập để sử dụng giỏ hàng.']);
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$db = getDB();
$userId = $_SESSION['user']['db_id'] ?? 0;

// Fetch fresh user balance from DB
$userBalance = 0;
if ($userId > 0) {
    $uStmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
    $uStmt->execute([$userId]);
    $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
    if ($uRow) {
        $userBalance = (float)($uRow['balance'] ?? 0);
        $_SESSION['user']['balance'] = $userBalance;
    }
}

$action = $_REQUEST['action'] ?? 'get';

if ($action === 'get') {
    $cartItems = [];
    $totalAmount = 0;

    if (!empty($_SESSION['cart'])) {
        $ids = array_map('intval', array_keys($_SESSION['cart']));
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare("
                SELECT s.id, s.title, s.price, s.thumbnail_url, c.name as category_name 
                FROM scripts s 
                LEFT JOIN categories c ON s.category_id = c.id 
                WHERE s.id IN ($placeholders)
            ");
            $stmt->execute($ids);
            $scripts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($scripts as $s) {
                $p = (float)($s['price'] ?? 0);
                $totalAmount += $p;
                $cartItems[] = [
                    'id' => (int)$s['id'],
                    'title' => $s['title'],
                    'price' => $p,
                    'formatted_price' => $p > 0 ? number_format($p, 0, ',', '.') . ' VNĐ' : 'Miễn phí',
                    'thumbnail_url' => $s['thumbnail_url'] ?: 'https://via.placeholder.com/100x70?text=No+Image',
                    'category_name' => $s['category_name'] ?? 'General'
                ];
            }
        }
    }

    echo json_encode([
        'success' => true,
        'items' => $cartItems,
        'count' => count($cartItems),
        'total_amount' => $totalAmount,
        'formatted_total' => number_format($totalAmount, 0, ',', '.') . ' VNĐ',
        'user_balance' => $userBalance,
        'formatted_balance' => number_format($userBalance, 0, ',', '.') . ' VNĐ',
        'can_checkout' => $userBalance >= $totalAmount && count($cartItems) > 0,
        'missing_amount' => max(0, $totalAmount - $userBalance),
        'formatted_missing' => number_format(max(0, $totalAmount - $userBalance), 0, ',', '.') . ' VNĐ'
    ]);
    exit;
}

if ($action === 'add') {
    $scriptId = intval($_POST['script_id'] ?? 0);
    if ($scriptId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Sản phẩm không hợp lệ.']);
        exit;
    }

    // Check if script exists
    $stmt = $db->prepare("SELECT s.id, s.title, s.price FROM scripts s WHERE s.id = ?");
    $stmt->execute([$scriptId]);
    $script = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$script) {
        echo json_encode(['success' => false, 'error' => 'Sản phẩm không tồn tại.']);
        exit;
    }

    // Check if user already purchased this script
    if ($userId > 0) {
        $pStmt = $db->prepare("SELECT id FROM user_purchases WHERE user_id = ? AND script_id = ?");
        $pStmt->execute([$userId, $scriptId]);
        if ($pStmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Bạn đã sở hữu sản phẩm này rồi, có thể tải về trực tiếp!']);
            exit;
        }
    }

    $_SESSION['cart'][$scriptId] = [
        'id' => $scriptId,
        'added_at' => time()
    ];

    echo json_encode([
        'success' => true,
        'message' => 'Đã thêm "' . $script['title'] . '" vào giỏ hàng.',
        'cart_count' => count($_SESSION['cart'])
    ]);
    exit;
}

if ($action === 'remove') {
    $scriptId = intval($_POST['script_id'] ?? 0);
    if (isset($_SESSION['cart'][$scriptId])) {
        unset($_SESSION['cart'][$scriptId]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
        'cart_count' => count($_SESSION['cart'])
    ]);
    exit;
}

if ($action === 'remove_selected') {
    $ids = $_POST['script_ids'] ?? [];
    if (is_string($ids)) {
        $ids = json_decode($ids, true) ?: explode(',', $ids);
    }
    if (is_array($ids)) {
        foreach ($ids as $id) {
            $id = intval($id);
            if (isset($_SESSION['cart'][$id])) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Đã xóa các sản phẩm đã chọn.',
        'cart_count' => count($_SESSION['cart'])
    ]);
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    echo json_encode([
        'success' => true,
        'message' => 'Đã làm trống giỏ hàng.',
        'cart_count' => 0
    ]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Hành động không hợp lệ.']);
