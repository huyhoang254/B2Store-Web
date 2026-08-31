<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];

try {
    $db = getDB();

    // Mark all personal as read
    $stmt = $db->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$user['db_id']]);

    // Track all global notifications as read
    $stmt = $db->prepare("
        INSERT IGNORE INTO user_notification_reads (user_id, notification_id)
        SELECT ?, id FROM notifications WHERE is_global = 1
    ");
    $stmt->execute([$user['db_id']]);

    echo json_encode(['success' => true]);


}
catch (PDOException $e) {
    error_log("Error marking all notifications as read: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
