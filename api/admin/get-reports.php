<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin/owner
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

$db = getDB();

try {
    // Get all reports with script and user information
    $stmt = $db->query("
        SELECT 
            r.*,
            s.title as script_title,
            s.thumbnail_url as script_thumbnail,
            u.username as reporter_username,
            u.avatar_url as reporter_avatar,
            u.discord_id as reporter_discord_id,
            su.username as script_author
        FROM reports r
        JOIN scripts s ON r.script_id = s.id
        JOIN users u ON r.user_id = u.id
        JOIN users su ON s.user_id = su.id
        ORDER BY r.created_at DESC
    ");
    
    $reports = $stmt->fetchAll();
    
    // Get counts by status
    $statusCounts = [
        'pending' => 0,
        'reviewed' => 0,
        'resolved' => 0,
        'dismissed' => 0
    ];
    
    foreach ($reports as $report) {
        $statusCounts[$report['status']]++;
    }
    
    echo json_encode([
        'success' => true,
        'reports' => $reports,
        'counts' => $statusCounts
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
