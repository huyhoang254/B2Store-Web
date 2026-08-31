<?php
require_once 'config.php';

try {
    $db = getDB();
    
    // Check if 'credits' column exists
    $stmt = $db->query("SHOW COLUMNS FROM `users` LIKE 'credits'");
    if ($stmt->rowCount() == 0) {
        $db->exec("ALTER TABLE `users` ADD `credits` INT NOT NULL DEFAULT 0");
        echo "<div>Added 'credits' column to 'users' table.</div>";
    } else {
        echo "<div>Column 'credits' already exists.</div>";
    }

    // Check if 'subscription_ends_at' column exists
    $stmt = $db->query("SHOW COLUMNS FROM `users` LIKE 'subscription_ends_at'");
    if ($stmt->rowCount() == 0) {
        $db->exec("ALTER TABLE `users` ADD `subscription_ends_at` DATETIME NULL DEFAULT NULL");
        echo "<div>Added 'subscription_ends_at' column to 'users' table.</div>";
    } else {
        echo "<div>Column 'subscription_ends_at' already exists.</div>";
    }

    echo "<h3>User Perks Setup Completed Successfully!</h3>";
    echo "<a href='admin.php'>Return to Admin Panel</a>";

} catch (PDOException $e) {
    die("Error updating users table: " . $e->getMessage());
}
?>
