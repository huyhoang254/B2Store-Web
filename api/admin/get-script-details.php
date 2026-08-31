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

// Get script ID
$scriptId = $_GET['id'] ?? 0;

if (!$scriptId) {
    echo json_encode(['success' => false, 'error' => 'Script ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Get script details
    $stmt = $db->prepare("
        SELECT * FROM scripts WHERE id = ?
    ");
    $stmt->execute([$scriptId]);
    $script = $stmt->fetch();
    
    if (!$script) {
        echo json_encode(['success' => false, 'error' => 'Script not found']);
        exit;
    }
    
    // Get all categories
    $categories = $db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
    
    echo json_encode([
        'success' => true,
        'script' => $script,
        'categories' => $categories
    ]);
    
} catch (PDOException $e) {
    error_log("Error fetching script details: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
