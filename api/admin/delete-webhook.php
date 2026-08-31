<?php
/**
 * Delete Webhook Message
 * Deletes a sent webhook from Discord and marks it as deleted in the database
 */

require_once '../../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id'])) {
    echo json_encode(['success' => false, 'error' => 'Missing message ID']);
    exit;
}

$id = (int)$data['id'];

try {
    $db = getDB();
    
    // Get the webhook message details
    $stmt = $db->prepare("SELECT id, message_id, webhook_url FROM discord_webhook_messages WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        echo json_encode(['success' => false, 'error' => 'Webhook message not found or already deleted']);
        exit;
    }
    
    $messageId = $message['message_id'];
    $webhookUrl = $message['webhook_url'];
    
    // Extract webhook ID and token from URL
    if (preg_match('/webhooks\/(\d+)\/([a-zA-Z0-9_-]+)/', $webhookUrl, $matches)) {
        $webhookId = $matches[1];
        $webhookToken = $matches[2];
        
        // Delete the message using Discord API
        $deleteUrl = "https://discord.com/api/webhooks/$webhookId/$webhookToken/messages/$messageId";
        
        $ch = curl_init($deleteUrl);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 204 || $httpCode === 404) {
            // 204 = Successfully deleted, 404 = Already deleted (treat as success)
            
            // Mark as deleted in database
            $updateStmt = $db->prepare("UPDATE discord_webhook_messages SET deleted_at = NOW() WHERE id = ?");
            $updateStmt->execute([$id]);
            
            echo json_encode(['success' => true]);
        } else {
            error_log("Failed to delete webhook message from Discord. HTTP $httpCode: $response");
            echo json_encode(['success' => false, 'error' => 'Failed to delete from Discord (HTTP ' . $httpCode . ')']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid webhook URL format stored in database']);
    }
} catch (Exception $e) {
    error_log("Error deleting webhook: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'An error occurred while deleting the webhook']);
}
