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
    // Use TRUNCATE or DELETE without WHERE to clear all logs
    $stmt = $db->prepare("TRUNCATE TABLE decryption_logs");
    $stmt->execute();
    
    echo json_encode([
        'success' => true,
        'message' => "Successfully reset limits for ALL users."
    ]);

} catch (PDOException $e) {
    error_log("Global Limit Reset Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
