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
    // Get logs from ip_logs table (last 100 entries)
    $db = getDB();
    
    $stmt = $db->query("
        SELECT 
            id,
            user_id,
            ip_address,
            action,
            endpoint,
            metadata,
            created_at
        FROM ip_logs
        ORDER BY created_at DESC
        LIMIT 200
    ");
    
    $logs = [];
    while ($row = $stmt->fetch()) {
        $metadata = json_decode($row['metadata'] ?? '{}', true);
        
        // Determine log type
        $type = 'info';
        $message = '';
        
        if (strpos($row['action'], 'error') !== false || strpos($row['action'], 'failed') !== false) {
            $type = 'error';
        } elseif (strpos($row['action'], 'warning') !== false) {
            $type = 'warning';
        }
        
        // Format message based on action
        switch ($row['action']) {
            case 'login_success':
                $message = "✓ User logged in: " . ($metadata['username'] ?? 'Unknown');
                $type = 'info';
                break;
            case 'login_failed':
                $reason = $metadata['reason'] ?? 'unknown';
                $message = "✗ Login failed: {$reason} - " . ($metadata['username'] ?? $metadata['discord_id'] ?? 'Unknown');
                $type = 'error';
                break;
            case 'login_banned':
                $message = "⛔ Banned user tried to login: " . ($metadata['username'] ?? 'Unknown');
                $type = 'warning';
                break;
            case 'login_bypass_admin':
                $message = "👑 Admin/Owner bypassed checks: " . ($metadata['username'] ?? 'Unknown');
                $type = 'info';
                break;
            default:
                $message = "{$row['action']} at {$row['endpoint']}";
                break;
        }
        
        $logs[] = [
            'id' => $row['id'],
            'type' => $type,
            'message' => $message,
            'action' => $row['action'],
            'endpoint' => $row['endpoint'],
            'ip' => $row['ip_address'],
            'metadata' => $metadata,
            'timestamp' => $row['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'logs' => $logs
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching logs: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
