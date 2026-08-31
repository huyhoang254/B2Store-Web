<?php
/**
 * Get Script Download History
 * Returns list of users who downloaded a specific script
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

$scriptId = $_GET['script_id'] ?? null;

if (!$scriptId) {
    echo json_encode(['success' => false, 'error' => 'Script ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Get download history with user details
    $stmt = $db->prepare("
        SELECT 
            sd.id,
            sd.downloaded_at,
            sd.ip_address,
            u.id as user_id,
            u.username,
            u.avatar_url,
            u.discord_id,
            u.has_vip_role,
            u.has_booster_role
        FROM script_downloads sd
        LEFT JOIN users u ON sd.user_id = u.id
        WHERE sd.script_id = ?
        ORDER BY sd.downloaded_at DESC
        LIMIT 100
    ");
    
    $stmt->execute([$scriptId]);
    $downloads = $stmt->fetchAll();
    
    // Get script info
    $stmt = $db->prepare("SELECT title, downloads FROM scripts WHERE id = ?");
    $stmt->execute([$scriptId]);
    $script = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'script' => $script,
        'downloads' => $downloads,
        'total' => count($downloads)
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching download history: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
