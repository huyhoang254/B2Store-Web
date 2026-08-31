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
$comment = trim($data['comment'] ?? '');

if ($script_id <= 0 || empty($comment)) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$db = getDB();

try {
    // Insert comment
    $stmt = $db->prepare("
        INSERT INTO comments (script_id, user_id, comment)
        VALUES (?, ?, ?)
    ");
    
    $stmt->execute([$script_id, $user['db_id'], $comment]);
    
    $comment_id = $db->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'comment_id' => $comment_id,
        'message' => 'Comment posted successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
