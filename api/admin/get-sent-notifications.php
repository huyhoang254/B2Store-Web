<?php
/**
 * Get Sent Notifications
 * Returns list of all notifications sent by admins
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
    
    // Get all sent notifications
    $stmt = $db->query("
        SELECT 
            an.*,
            u.username as created_by_name
        FROM admin_notifications an
        LEFT JOIN users u ON an.created_by = u.id
        WHERE an.deleted_at IS NULL
        ORDER BY an.created_at DESC
    ");
    
    $notifications = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching sent notifications: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
