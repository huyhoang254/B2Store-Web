<?php
/**
 * Discord Webhook Auto-Cleanup
 * Deletes webhook messages older than 24 hours
 * 
 * Run this script daily via cron job:
 * 0 0 * * * /usr/bin/php /path/to/cleanup-discord-messages.php
 */

require_once __DIR__ . '/config.php';

echo "Starting Discord webhook cleanup...\n";

try {
    $db = getDB();
    
    // Get messages older than 24 hours that haven't been deleted yet
    $stmt = $db->query("
        SELECT id, message_id, webhook_url
        FROM discord_webhook_messages
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
        AND deleted_at IS NULL
    ");
    
    $messages = $stmt->fetchAll();
    $deletedCount = 0;
    $failedCount = 0;
    
    foreach ($messages as $message) {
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
                // 204 = Successfully deleted
                // 404 = Already deleted (treat as success)
                
                // Mark as deleted in database
                $updateStmt = $db->prepare("
                    UPDATE discord_webhook_messages
                    SET deleted_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([$message['id']]);
                
                $deletedCount++;
                echo "✅ Deleted message ID: $messageId\n";
            } else {
                $failedCount++;
                echo "❌ Failed to delete message ID: $messageId (HTTP $httpCode)\n";
            }
            
            // Rate limit: Wait 1 second between deletions
            sleep(1);
        }
    }
    
    echo "\n=== Cleanup Complete ===\n";
    echo "Deleted: $deletedCount messages\n";
    echo "Failed: $failedCount messages\n";
    
    // Clean up old records (older than 7 days)
    $db->exec("
        DELETE FROM discord_webhook_messages
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
