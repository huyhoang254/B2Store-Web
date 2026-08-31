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

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$banId = $data['ban_id'] ?? 0;

if (!$banId) {
    echo json_encode(['success' => false, 'error' => 'Ban ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Delete ban
    $stmt = $db->prepare("DELETE FROM bans WHERE id = ?");
    $stmt->execute([$banId]);
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    error_log("Error unbanning user: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
