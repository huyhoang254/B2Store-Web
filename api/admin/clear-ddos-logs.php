<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

// Clear DDoS logs
$logFile = __DIR__ . '/../../logs/ddos-blocks.log';
if (file_exists($logFile)) {
    unlink($logFile);
}

// Clear rate limit cache
$rateLimitDir = __DIR__ . '/../../cache/ratelimit';
if (is_dir($rateLimitDir)) {
    $files = glob($rateLimitDir . '/*.txt');
    foreach ($files as $file) {
        unlink($file);
    }
}

echo json_encode(['success' => true, 'message' => 'Logs cleared successfully']);
