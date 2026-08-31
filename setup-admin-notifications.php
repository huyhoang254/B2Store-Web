<?php
/**
 * Setup Admin Notifications System
 * Run this once to create the notifications management table
 */

require_once 'config.php';

echo "Setting up Admin Notifications System...\n\n";

try {
    $db = getDB();
    
    // Create admin_notifications table
    $sql = "
    CREATE TABLE IF NOT EXISTS admin_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type ENUM('announcement', 'release', 'info', 'warning') DEFAULT 'info',
        icon VARCHAR(50) DEFAULT 'fa-bell',
        discord_message_id VARCHAR(255) NULL,
        discord_webhook_url TEXT NULL,
        created_by INT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        deleted_at DATETIME NULL,
        is_active BOOLEAN DEFAULT 1,
        INDEX idx_created_at (created_at),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($sql);
    echo "✅ admin_notifications table created!\n\n";
    
    echo "=== Setup Complete! ===\n";
    echo "You can now:\n";
    echo "1. Go to Admin Panel → Notifications\n";
    echo "2. Create, edit, and delete notifications\n";
    echo "3. Send notifications to Discord automatically\n\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
