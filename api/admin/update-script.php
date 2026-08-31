<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

// Check if user has admin access
if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$scriptId = $data['script_id'] ?? 0;
$title = trim($data['title'] ?? '');
$description = trim($data['description'] ?? '');
$price = isset($data['price']) ? max(0, (float)$data['price']) : 0.00;
$categoryId = $data['category_id'] ?? 0;
$thumbnailUrl = trim($data['thumbnail_url'] ?? '');
$downloadUrl = trim($data['download_url'] ?? '');
$youtubeUrl = trim($data['youtube_url'] ?? '');
$tebexUrl = trim($data['tebex_url'] ?? '');
$isHot = isset($data['is_hot']) && $data['is_hot'] ? 1 : 0;

// Validate input
if (!$scriptId || empty($title) || empty($description) || !$categoryId) {
    echo json_encode(['success' => false, 'error' => 'Required fields missing']);
    exit;
}

try {
    $db = getDB();
    
    // Update script
    $stmt = $db->prepare("
        UPDATE scripts 
        SET title = ?, 
            description = ?, 
            price = ?,
            category_id = ?, 
            thumbnail_url = ?, 
            download_url = ?,
            youtube_url = ?,
            tebex_url = ?,
            is_hot = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $title,
        $description,
        $price,
        $categoryId,
        $thumbnailUrl ?: null,
        $downloadUrl ?: null,
        $youtubeUrl ?: null,
        $tebexUrl ?: null,
        $isHot,
        $scriptId
    ]);
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    error_log("Error updating script: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
