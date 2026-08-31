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

$db = getDB();

try {
    // 1. Overall Deposit Revenue
    $allTimeDeposit = (float)$db->query("SELECT SUM(amount) FROM deposits WHERE status = 'completed'")->fetchColumn();
    $monthDeposit = (float)$db->query("
        SELECT SUM(amount) FROM deposits 
        WHERE status = 'completed' 
          AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
          AND YEAR(created_at) = YEAR(CURRENT_DATE())
    ")->fetchColumn();

    // 2. Orders Revenue
    $allTimeOrders = (float)$db->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn();
    $monthOrders = (float)$db->query("
        SELECT SUM(total_amount) FROM orders 
        WHERE status = 'completed' 
          AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
          AND YEAR(created_at) = YEAR(CURRENT_DATE())
    ")->fetchColumn();
    $totalOrdersCount = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();

    // 3. User Stats
    $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $newUsersThisMonth = (int)$db->query("
        SELECT COUNT(*) FROM users 
        WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
          AND YEAR(created_at) = YEAR(CURRENT_DATE())
    ")->fetchColumn();

    // 4. Performance & Scripts
    $totalScripts = (int)$db->query("SELECT COUNT(*) FROM scripts")->fetchColumn();
    $totalDownloads = (int)$db->query("SELECT SUM(downloads) FROM scripts")->fetchColumn();
    $totalViews = (int)$db->query("SELECT SUM(views) FROM scripts")->fetchColumn();

    // 5. Daily revenue breakdown for this month
    $dailyStats = $db->query("
        SELECT DATE(created_at) as date_day, 
               SUM(amount) as day_revenue, 
               COUNT(*) as tx_count
        FROM deposits 
        WHERE status = 'completed' 
          AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
          AND YEAR(created_at) = YEAR(CURRENT_DATE())
        GROUP BY DATE(created_at)
        ORDER BY date_day DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 6. Recent Orders
    $recentOrders = $db->query("
        SELECT o.*, u.username, u.email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC 
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'stats' => [
            'month_deposit_revenue' => $monthDeposit,
            'all_time_deposit_revenue' => $allTimeDeposit,
            'month_orders_revenue' => $monthOrders,
            'all_time_orders_revenue' => $allTimeOrders,
            'total_orders_count' => $totalOrdersCount,
            'total_users' => $totalUsers,
            'new_users_month' => $newUsersThisMonth,
            'total_scripts' => $totalScripts,
            'total_downloads' => $totalDownloads,
            'total_views' => $totalViews,
            'formatted_month_deposit' => number_format($monthDeposit, 0, ',', '.') . ' VNĐ',
            'formatted_all_deposit' => number_format($allTimeDeposit, 0, ',', '.') . ' VNĐ',
            'formatted_month_orders' => number_format($monthOrders, 0, ',', '.') . ' VNĐ',
        ],
        'daily_stats' => $dailyStats,
        'recent_orders' => $recentOrders
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
