<?php
/**
 * Get Sent Webhooks
 * Returns list of all discord webhooks sent for new script uploads
 */

require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $db = getDB();
    
    // Get all webhook messages
    $stmt = $db->query("
        SELECT id, message_id, webhook_url, created_at, deleted_at 
        FROM discord_webhook_messages
        ORDER BY created_at DESC
        LIMIT 100
    ");
    
    $webhooks = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'webhooks' => $webhooks
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching webhooks: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
