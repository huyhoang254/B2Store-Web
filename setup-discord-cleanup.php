<?php
/**
 * Setup Discord Messages Table
 * Run this once to create the table for storing webhook message IDs
 */

require_once 'config.php';

echo "Creating discord_webhook_messages table...\n";

try {
    $db = getDB();
    
    $sql = "
    CREATE TABLE IF NOT EXISTS discord_webhook_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        message_id VARCHAR(255) NOT NULL,
        webhook_url TEXT NOT NULL,
        created_at DATETIME NOT NULL,
        deleted_at DATETIME NULL,
        INDEX idx_created_at (created_at),
        INDEX idx_deleted_at (deleted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql);
    
    echo "✅ Table created successfully!\n";
    echo "\nNext steps:\n";
    echo "1. Upload a script to test webhook storage\n";
    echo "2. Set up a cron job to run cleanup-discord-messages.php daily\n";
    echo "   Example: 0 0 * * * /usr/bin/php " . __DIR__ . "/cleanup-discord-messages.php\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
