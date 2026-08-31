<?php
/**
 * Setup Booster System
 * Adds has_booster_role column to users table
 */

require_once 'config.php';

echo "Setting up Booster System...\n\n";

try {
    $db = getDB();
    
    // Add has_booster_role column
    $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS has_booster_role BOOLEAN DEFAULT 0 AFTER has_vip_role");
    echo "✅ Added has_booster_role column to users table\n";
    
    // Add index
    $db->exec("ALTER TABLE users ADD INDEX IF NOT EXISTS idx_has_booster_role (has_booster_role)");
    echo "✅ Added index for booster role\n";
    
    // Add is_booster column to categories
    $db->exec("ALTER TABLE categories ADD COLUMN IF NOT EXISTS is_booster BOOLEAN DEFAULT 0 AFTER is_vip");
    echo "✅ Added is_booster column to categories table\n";
    
    // Add index
    $db->exec("ALTER TABLE categories ADD INDEX IF NOT EXISTS idx_is_booster (is_booster)");
    echo "✅ Added index for booster categories\n\n";
    
    echo "=== Setup Complete! ===\n";
    echo "Booster role ID: " . DISCORD_BOOSTER_ROLE_ID . "\n";
    echo "Users who boost your Discord server will now be detected automatically!\n\n";
    echo "Next steps:\n";
    echo "1. Create a 'Booster' category in Admin Panel → Categories\n";
    echo "2. Check the 'Booster Only' checkbox when creating it\n";
    echo "3. Upload scripts to that category - only boosters can download them!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
