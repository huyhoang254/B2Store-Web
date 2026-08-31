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

try {
    $db = getDB();
    
    // Get all blocked IPs
    $stmt = $db->query("
        SELECT *
        FROM ip_blocks
        ORDER BY created_at DESC
    ");
    
    $blocks = $stmt->fetchAll();
    
    // Check which ones are expired
    foreach ($blocks as &$block) {
        $block['is_expired'] = $block['expires_at'] && strtotime($block['expires_at']) < time();
    }
    
    echo json_encode([
        'success' => true,
        'blocks' => $blocks
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching IP blocks: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
