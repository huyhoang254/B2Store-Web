<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $db = getDB();
    
    $stmt = $db->query("
        SELECT d.*, u.username, u.email, u.full_name, u.membership_tier, u.balance as current_balance
        FROM deposits d
        LEFT JOIN users u ON d.user_id = u.id
        ORDER BY d.created_at DESC
    ");
    
    $deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Summary stats for deposits
    $stats = [
        'total_completed' => (float)$db->query("SELECT SUM(amount) FROM deposits WHERE status = 'completed'")->fetchColumn(),
        'month_completed' => (float)$db->query("SELECT SUM(amount) FROM deposits WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn(),
        'pending_count' => (int)$db->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn(),
        'pending_amount' => (float)$db->query("SELECT SUM(amount) FROM deposits WHERE status = 'pending'")->fetchColumn(),
    ];
    
    echo json_encode([
        'success' => true,
        'deposits' => $deposits,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
