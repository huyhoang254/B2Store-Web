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

$name = trim($data['name'] ?? '');
$slug = trim($data['slug'] ?? '');
$icon = trim($data['icon'] ?? '');
$isVip = isset($data['is_vip']) ? (int)$data['is_vip'] : 0;
$isBooster = isset($data['is_booster']) ? (int)$data['is_booster'] : 0;

// Validate input
if (empty($name) || empty($slug) || empty($icon)) {
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit;
}

// Validate slug format (lowercase, numbers, hyphens only)
if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
    echo json_encode(['success' => false, 'error' => 'Slug must contain only lowercase letters, numbers, and hyphens']);
    exit;
}

try {
    $db = getDB();
    
    // Check if slug already exists
    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'A category with this slug already exists']);
        exit;
    }
    
    // Insert new category
    $stmt = $db->prepare("
        INSERT INTO categories (name, slug, icon, is_vip, is_booster)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$name, $slug, $icon, $isVip, $isBooster]);
    
    echo json_encode([
        'success' => true,
        'category_id' => $db->lastInsertId()
    ]);
    
} catch (PDOException $e) {
    error_log("Error adding category: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
