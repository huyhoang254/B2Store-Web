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

$banType = $data['ban_type'] ?? '';
$discordId = $data['discord_id'] ?? null;
$ipAddress = $data['ip_address'] ?? null;
$userId = $data['user_id'] ?? null;
$reason = trim($data['reason'] ?? '');
$duration = $data['duration'] ?? 'permanent';

// Parse duration to calculate expiration
$isPermanent = 1;
$expiresAt = null;

if ($duration !== 'permanent') {
    $isPermanent = 0;
    
    // Parse duration string (e.g., "1h", "2d", "1w", "1m")
    preg_match('/^(\d+)([hdwm])$/', $duration, $matches);
    
    if (count($matches) === 3) {
        $amount = (int)$matches[1];
        $unit = $matches[2];
        
        $seconds = 0;
        switch ($unit) {
            case 'h': // hours
                $seconds = $amount * 3600;
                break;
            case 'd': // days
                $seconds = $amount * 86400;
                break;
            case 'w': // weeks
                $seconds = $amount * 604800;
                break;
            case 'm': // months (approximate)
                $seconds = $amount * 2592000; // 30 days
                break;
        }
        
        $expiresAt = date('Y-m-d H:i:s', time() + $seconds);
    }
}

// Validate input
if (empty($reason)) {
    echo json_encode(['success' => false, 'error' => 'Reason is required']);
    exit;
}

if ($banType === 'discord' && empty($discordId)) {
    echo json_encode(['success' => false, 'error' => 'Discord ID is required']);
    exit;
}

if ($banType === 'ip' && empty($ipAddress)) {
    echo json_encode(['success' => false, 'error' => 'IP Address is required']);
    exit;
}

if ($banType === 'user_id' && empty($userId)) {
    echo json_encode(['success' => false, 'error' => 'User ID is required']);
    exit;
}

try {
    $db = getDB();
    
    // Get username if available
    $username = null;
    if ($userId) {
        $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $userRow = $stmt->fetch();
        if ($userRow) {
            $username = $userRow['username'];
        }
    } elseif ($discordId) {
        $stmt = $db->prepare("SELECT id, username FROM users WHERE discord_id = ?");
        $stmt->execute([$discordId]);
        $userRow = $stmt->fetch();
        if ($userRow) {
            $userId = $userRow['id'];
            $username = $userRow['username'];
        }
    }
    
    // Insert ban
    $stmt = $db->prepare("
        INSERT INTO bans (user_id, discord_id, ip_address, username, reason, banned_by, is_permanent, expires_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $userId,
        $discordId,
        $ipAddress,
        $username,
        $reason,
        $user['db_id'],
        $isPermanent,
        $expiresAt
    ]);
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    error_log("Error banning user: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
