<?php
require_once 'config.php';

try {
    $db = getDB();
    echo "Creating fixer_jobs table...<br>";

    $db->exec("
        CREATE TABLE IF NOT EXISTS `fixer_jobs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `discord_id` varchar(100) NOT NULL,
            `session_id` varchar(100) NOT NULL,
            `status` enum('queued','processing','done','error') NOT NULL DEFAULT 'queued',
            `error_msg` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `completed_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `idx_session` (`session_id`),
            KEY `idx_user` (`user_id`),
            CONSTRAINT `fixer_jobs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    
    echo "Checking users table for Fixer perks columns...<br>";
    $cols = $db->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('fixer_credits', $cols)) {
        $db->exec("ALTER TABLE `users` ADD COLUMN `fixer_credits` INT DEFAULT 0");
        echo "Added fixer_credits column.<br>";
    }
    if (!in_array('fixer_subscription_ends_at', $cols)) {
        $db->exec("ALTER TABLE `users` ADD COLUMN `fixer_subscription_ends_at` DATETIME NULL");
        echo "Added fixer_subscription_ends_at column.<br>";
    }

    echo "<br><strong style='color:green;'>Setup complete! You can safely leave this page.</strong>";
} catch (PDOException $e) {
    echo "<strong style='color:red;'>Database Error:</strong> " . $e->getMessage();
}
?>
