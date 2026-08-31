<?php
header('Content-Type: application/json');
require_once '../../config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';

// Check admin access
$isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

try {
    $db = getDB();
    
    // Process settings updates
    $allowedSettings = [
        'ad_active', 'ad_image_url', 'ad_link_url',
        'ad_small_1_active', 'ad_small_1_image_url', 'ad_small_1_link_url',
        'ad_small_2_active', 'ad_small_2_image_url', 'ad_small_2_link_url',
        'ad_small_3_active', 'ad_small_3_image_url', 'ad_small_3_link_url',
        'ad_small_4_active', 'ad_small_4_image_url', 'ad_small_4_link_url'
    ];
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (:key, :val) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    
    $updates = 0;
    foreach ($allowedSettings as $key) {
        if (isset($_POST[$key])) {
            $stmt->execute([
                'key' => $key,
                'val' => trim($_POST[$key])
            ]);
            $updates++;
        }
    }
    
    if ($updates > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No settings provided']);
    }

} catch (PDOException $e) {
    error_log("Settings Save Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
