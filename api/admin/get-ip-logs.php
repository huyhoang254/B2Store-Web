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
    
    // Get filter parameters
    $limit = min((int)($_GET['limit'] ?? 100), 1000); // Max 1000
    $offset = (int)($_GET['offset'] ?? 0);
    $action = $_GET['action'] ?? null;
    $userId = $_GET['user_id'] ?? null;
    $ipAddress = $_GET['ip_address'] ?? null;
    
    // Build query
    $where = [];
    $params = [];
    
    if ($action) {
        $where[] = "action = ?";
        $params[] = $action;
    }
    
    if ($userId) {
        $where[] = "user_id = ?";
        $params[] = $userId;
    }
    
    if ($ipAddress) {
        $where[] = "ip_address = ?";
        $params[] = $ipAddress;
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Get logs
    $stmt = $db->prepare("
        SELECT 
            il.*,
            u.username,
            u.discord_id
        FROM ip_logs il
        LEFT JOIN users u ON il.user_id = u.id
        $whereClause
        ORDER BY il.created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $params[] = $limit;
    $params[] = $offset;
    $stmt->execute($params);
    
    $logs = $stmt->fetchAll();
    
    // Get total count
    $stmt = $db->prepare("
        SELECT COUNT(*) as total
        FROM ip_logs
        $whereClause
    ");
    
    if ($where) {
        $countParams = array_slice($params, 0, count($params) - 2); // Remove limit and offset
        $stmt->execute($countParams);
    } else {
        $stmt->execute();
    }
    
    $total = $stmt->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching IP logs: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
