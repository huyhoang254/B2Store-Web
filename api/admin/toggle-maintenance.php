<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';

// Check if user has admin access
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && (!$isAdmin)) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get JSON post data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['enable'])) {
    echo json_encode(['success' => false, 'error' => 'Missing enable parameter']);
    exit;
}

$enable = (bool)$input['enable'];
$flagFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tc-hub-maintenance.flag';

try {
    if ($enable) {
        // Create the flag file
        if (file_put_contents($flagFile, time()) === false) {
            throw new Exception("Failed to write maintenance flag file.");
        }
    } else {
        // Remove the flag file
        if (file_exists($flagFile)) {
            if (!unlink($flagFile)) {
                throw new Exception("Failed to delete maintenance flag file.");
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'maintenance_enabled' => $enable
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
