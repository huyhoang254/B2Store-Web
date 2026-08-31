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

$identifier = trim($_POST['user_identifier'] ?? '');

if (empty($identifier)) {
    echo json_encode(['success' => false, 'error' => 'No User ID or Discord ID provided']);
    exit;
}

try {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM decryption_logs WHERE discord_id = :identifier OR user_id = :identifierInt");
    $stmt->execute([
        'identifier' => $identifier,
        'identifierInt' => is_numeric($identifier) ? (int)$identifier : -1
    ]);
    
    $deleted = $stmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'message' => "Reset limits for user '{$identifier}'. Deleted {$deleted} limits."
    ]);

} catch (PDOException $e) {
    error_log("Limit Reset Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
