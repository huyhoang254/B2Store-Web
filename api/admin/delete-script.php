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
$isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);

// Check if user has admin access
if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$scriptId = $input['script_id'] ?? 0;

if (!$scriptId) {
    echo json_encode(['success' => false, 'error' => 'Script ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Delete script and all related data (cascading deletes should handle this)
    $stmt = $db->prepare("DELETE FROM scripts WHERE id = ?");
    $stmt->execute([$scriptId]);
    
    // Reset AUTO_INCREMENT so the next inserted script reuses the last available ID
    $db->query("ALTER TABLE scripts AUTO_INCREMENT = 1");
    
    echo json_encode([
        'success' => true,
        'message' => 'Script deleted successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
