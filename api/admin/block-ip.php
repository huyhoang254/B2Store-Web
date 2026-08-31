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

// Only owners can block IPs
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
$reason = $data['reason'] ?? 'Blocked by admin';
$duration = isset($data['duration']) ? (int)$data['duration'] : null; // Duration in seconds, null for permanent

if (empty($ipAddress)) {
    echo json_encode(['success' => false, 'error' => 'IP address required']);
    exit;
}

// Validate IP address
if (!filter_var($ipAddress, FILTER_VALIDATE_IP)) {
    echo json_encode(['success' => false, 'error' => 'Invalid IP address']);
    exit;
}

// Block the IP
if (blockIP($ipAddress, $reason, $duration)) {
    // Log the action
    logIPActivity($user['db_id'], 'ip_blocked', '/api/admin/block-ip.php', [
        'blocked_ip' => $ipAddress,
        'reason' => $reason,
        'duration' => $duration
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'IP blocked successfully'
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to block IP']);
}
