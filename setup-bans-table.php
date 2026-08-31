<?php
/**
 * Setup Bans Table
 * Run this to create the bans table if it doesn't exist
 */

require_once 'config.php';

echo "=== Bans Table Setup ===\n\n";

try {
    $db = getDB();
    
    echo "Creating bans table...\n";
    
    // Create bans table
    $db->exec("
        CREATE TABLE IF NOT EXISTS `bans` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) DEFAULT NULL,
            `discord_id` varchar(255) DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `username` varchar(255) DEFAULT NULL,
            `reason` text NOT NULL,
            `banned_by` int(11) NOT NULL,
            `banned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `expires_at` timestamp NULL DEFAULT NULL,
            `is_permanent` tinyint(1) DEFAULT 1,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `discord_id` (`discord_id`),
            KEY `ip_address` (`ip_address`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    echo "✓ Bans table created successfully\n\n";
    
    // Try to create indexes (ignore if they already exist)
    try {
        $db->exec("CREATE INDEX idx_discord_id ON bans(discord_id)");
        echo "✓ Added index: idx_discord_id\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') === false) {
            echo "  Index idx_discord_id already exists\n";
        }
    }
    
    try {
        $db->exec("CREATE INDEX idx_ip_address ON bans(ip_address)");
        echo "✓ Added index: idx_ip_address\n\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') === false) {
            echo "  Index idx_ip_address already exists\n\n";
        }
    }
    
    // Test the table
    echo "Testing bans table...\n";
    $stmt = $db->query("SELECT COUNT(*) as count FROM bans");
    $result = $stmt->fetch();
    echo "✓ Bans table working! Current bans: " . $result['count'] . "\n\n";
    
    echo "=== Setup Complete! ===\n\n";
    echo "The bans table is ready.\n";
    echo "Go to Admin Panel → Bans to manage user bans.\n\n";
    echo "You can delete this file after successful setup:\n";
    echo "rm setup-bans-table.php\n";
    
} catch (PDOException $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "\nIf you're on Plesk, you may need to run the migration manually:\n";
    echo "1. Go to Databases → Import\n";
    echo "2. Select migrations/add_bans_table.sql\n";
    echo "3. Execute\n";
    exit(1);
}
