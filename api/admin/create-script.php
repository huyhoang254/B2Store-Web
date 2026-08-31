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

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$title = trim($data['title'] ?? '');
$description = trim($data['description'] ?? '');
$price = isset($data['price']) ? max(0, (float)$data['price']) : 0.00;
$categoryId = intval($data['category_id'] ?? 0);
$thumbnailUrl = trim($data['thumbnail_url'] ?? '');
$downloadUrl = trim($data['download_url'] ?? '');
$youtubeUrl = trim($data['youtube_url'] ?? '');
$tebexUrl = trim($data['tebex_url'] ?? '');
$isHot = !empty($data['is_hot']) ? 1 : 0;
$userId = $_SESSION['user']['db_id'] ?? 1;

if (empty($title) || empty($description) || $categoryId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Vui lòng điền đầy đủ Tiêu đề, Mô tả và chọn Danh mục.']);
    exit;
}

try {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO scripts (user_id, category_id, title, description, price, thumbnail_url, download_url, youtube_url, tebex_url, is_hot, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $userId,
        $categoryId,
        $title,
        $description,
        $price,
        $thumbnailUrl ?: null,
        $downloadUrl ?: null,
        $youtubeUrl ?: null,
        $tebexUrl ?: null,
        $isHot
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Thêm sản phẩm mới thành công!',
        'script_id' => $db->lastInsertId()
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Lỗi tạo sản phẩm: ' . $e->getMessage()]);
}
