<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$user = $_SESSION['user'];
$data = json_decode(file_get_contents('php://input'), true);

$script_id = intval($data['script_id'] ?? 0);
$emoji = $data['emoji'] ?? '';

if ($script_id <= 0 || empty($emoji)) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$db = getDB();

try {
    // Check if user already reacted with ANY emoji on this script
    $stmt = $db->prepare("
        SELECT emoji FROM reactions 
        WHERE script_id = ? AND user_id = ?
    ");
    $stmt->execute([$script_id, $user['db_id']]);
    $existingEmoji = $stmt->fetchColumn();
    
    // If no existing emoji, this is a new reaction
    if ($existingEmoji === false || $existingEmoji === null || $existingEmoji === '') {
        // Add new reaction
        $stmt = $db->prepare("
            INSERT INTO reactions (script_id, user_id, emoji)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$script_id, $user['db_id'], $emoji]);
        $action = 'added';
    } elseif ($existingEmoji == $emoji) {
        // User clicked the SAME emoji -> Remove it (Toggle OFF)
        $stmt = $db->prepare("
            DELETE FROM reactions 
            WHERE script_id = ? AND user_id = ?
        ");
        $stmt->execute([$script_id, $user['db_id']]);
        $action = 'removed';
    } else {
        // User clicked a DIFFERENT emoji -> Switch vote
        
        // 1. Remove previous reaction
        $stmt = $db->prepare("
            DELETE FROM reactions 
            WHERE script_id = ? AND user_id = ?
        ");
        $stmt->execute([$script_id, $user['db_id']]);
        
        // 2. Add new reaction
        $stmt = $db->prepare("
            INSERT INTO reactions (script_id, user_id, emoji)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$script_id, $user['db_id'], $emoji]);
        $action = 'added';
    }
    
    // Get ALL counts for this script to update UI correctly
    $stmt = $db->prepare("
        SELECT emoji, COUNT(*) as count 
        FROM reactions 
        WHERE script_id = ? 
        GROUP BY emoji
    ");
    $stmt->execute([$script_id]);
    $allCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Ensure counts is always an object, not an array (for JavaScript)
    if (empty($allCounts)) {
        $allCounts = new stdClass();
    }
    
    echo json_encode([
        'success' => true,
        'action' => $action,
        'counts' => $allCounts
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
