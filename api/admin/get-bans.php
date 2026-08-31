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
    
    // Get all bans (simplified query without JOIN)
    $stmt = $db->query("
        SELECT *
        FROM bans 
        ORDER BY banned_at DESC
    ");
    $bans = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'bans' => $bans
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching bans: " . $e->getMessage());
    
    // Check if it's a "table doesn't exist" error
    if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "Table") !== false) {
        echo json_encode([
            'success' => false, 
            'error' => 'Bans table not found. Please run setup-bans-table.php to create it.',
            'setup_required' => true
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'error' => 'Database error: ' . $e->getMessage()
        ]);
    }
}
