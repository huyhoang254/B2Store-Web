<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$data = json_decode(file_get_contents('php://input'), true);
$notifId = $data['notification_id'] ?? 0;

if (!$notifId) {
    echo json_encode(['success' => false, 'error' => 'Notification ID required']);
    exit;
}

try {
    $db = getDB();

    // Check if it's a global notification
    $stmt = $db->prepare("SELECT is_global FROM notifications WHERE id = ?");
    $stmt->execute([$notifId]);
    $notif = $stmt->fetch();

    if ($notif && $notif['is_global']) {
        // Track read status for global notification
        $stmt = $db->prepare("INSERT IGNORE INTO user_notification_reads (user_id, notification_id) VALUES (?, ?)");
        $stmt->execute([$user['db_id'], $notifId]);
    } else {
        // Mark as read (only if it belongs to the user)
        $stmt = $db->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$notifId, $user['db_id']]);
    }

    echo json_encode(['success' => true]);


}
catch (PDOException $e) {
    error_log("Error marking notification as read: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
