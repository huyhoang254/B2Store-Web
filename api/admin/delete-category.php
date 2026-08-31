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

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$categoryId = $data['category_id'] ?? 0;

if (!$categoryId) {
    echo json_encode(['success' => false, 'error' => 'Category ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Check if category has scripts and delete them (cascade delete)
    $stmt = $db->prepare("SELECT COUNT(*) FROM scripts WHERE category_id = ?");
    $stmt->execute([$categoryId]);
    $scriptCount = $stmt->fetchColumn();
    
    if ($scriptCount > 0) {
        // Delete all scripts in this category
        $stmt = $db->prepare("DELETE FROM scripts WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        
        // Reset AUTO_INCREMENT so the next inserted script reuses the last available ID
        $db->query("ALTER TABLE scripts AUTO_INCREMENT = 1");
        
        error_log("Deleted {$scriptCount} script(s) from category {$categoryId}");
    }
    
    // Prevent deletion of "All Scripts" category
    $stmt = $db->prepare("SELECT slug FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch();
    
    if ($category && $category['slug'] === 'all-scripts') {
        echo json_encode(['success' => false, 'error' => 'Cannot delete the "All Scripts" category']);
        exit;
    }
    
    // Delete category
    $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    
    // Reset AUTO_INCREMENT so the next inserted category reuses the last available ID
    $db->query("ALTER TABLE categories AUTO_INCREMENT = 1");
    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    error_log("Error deleting category: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
