<?php
/**
 * setup-user-quota.php
 * Adds a user-specific 'weekly_quota' column to the 'users' table allowing custom decryption limits.
 */
require_once 'config.php';

try {
    $db = getDB();
    
    echo "Checking users table for 'weekly_quota' column...<br>";
    
    // Check if column exists
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'weekly_quota'");
    $exists = $stmt->fetch();
    
    if (!$exists) {
        echo "Adding 'weekly_quota' column (INT, default 1)...<br>";
        // Default to 1 so regular users still get 1 free decryption a week
        $db->exec("ALTER TABLE users ADD COLUMN weekly_quota INT NOT NULL DEFAULT 1 AFTER credits");
        echo "Column 'weekly_quota' added successfully.<br>";
    } else {
        echo "Column 'weekly_quota' already exists.<br>";
    }
    
    echo "<br><strong style='color:green;'>Database update complete! You can now close this page.</strong>";
    
} catch (PDOException $e) {
    echo "<strong style='color:red;'>Error updating database:</strong> " . $e->getMessage();
}
?>
