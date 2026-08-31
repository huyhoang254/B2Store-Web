<?php
/**
 * Delete Sent Notification
 * Marks a notification as deleted (soft delete)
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

$data = json_decode(file_get_contents('php://input'), true);
$notificationId = $data['id'] ?? null;

if (!$notificationId) {
    echo json_encode(['success' => false, 'error' => 'Notification ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Get the notification details first
    $stmt = $db->prepare("SELECT title, message FROM admin_notifications WHERE id = ?");
    $stmt->execute([$notificationId]);
    $notification = $stmt->fetch();
    
    if (!$notification) {
        echo json_encode(['success' => false, 'error' => 'Notification not found']);
        exit;
    }
    
    // Soft delete from admin_notifications table
    $stmt = $db->prepare("
        UPDATE admin_notifications
        SET deleted_at = NOW(), is_active = 0
        WHERE id = ?
    ");
    $stmt->execute([$notificationId]);
    
    // Also delete from users' notifications table (matching title and message)
    $stmt = $db->prepare("
        DELETE FROM notifications
        WHERE title = ? AND message = ?
    ");
    $stmt->execute([$notification['title'], $notification['message']]);
    
    $deletedCount = $stmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'deleted_from_users' => $deletedCount
    ]);
    
} catch (PDOException $e) {
    error_log("Error deleting notification: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
