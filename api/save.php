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

if ($script_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid script ID']);
    exit;
}

$db = getDB();

try {
    // Check if already saved
    $stmt = $db->prepare("
        SELECT id FROM saved_scripts 
        WHERE user_id = ? AND script_id = ?
    ");
    $stmt->execute([$user['db_id'], $script_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Remove from saved
        $stmt = $db->prepare("
            DELETE FROM saved_scripts 
            WHERE user_id = ? AND script_id = ?
        ");
        $stmt->execute([$user['db_id'], $script_id]);
        $saved = false;
    } else {
        // Add to saved
        $stmt = $db->prepare("
            INSERT INTO saved_scripts (user_id, script_id)
            VALUES (?, ?)
        ");
        $stmt->execute([$user['db_id'], $script_id]);
        $saved = true;
    }
    
    echo json_encode([
        'success' => true,
        'saved' => $saved,
        'message' => $saved ? 'Script saved' : 'Script unsaved'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
