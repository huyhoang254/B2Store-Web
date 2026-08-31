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

// Only owners can unblock IPs
if (!$isOwner) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized - Owner access required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$ipAddress = $data['ip_address'] ?? '';

if (empty($ipAddress)) {
    echo json_encode(['success' => false, 'error' => 'IP address required']);
    exit;
}

// Unblock the IP
if (unblockIP($ipAddress)) {
    // Log the action
    logIPActivity($user['db_id'], 'ip_unblocked', '/api/admin/unblock-ip.php', [
        'unblocked_ip' => $ipAddress
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'IP unblocked successfully'
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to unblock IP']);
}
