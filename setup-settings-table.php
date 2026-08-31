<?php
require_once 'config.php';

try {
    $db = getDB();
    
    // Create the settings table
    $query = "
    CREATE TABLE IF NOT EXISTS `settings` (
        `setting_key` VARCHAR(100) NOT NULL,
        `setting_value` TEXT NOT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $db->exec($query);
    echo "<div>Table 'settings' created or already exists.</div>";

    // Pre-populate with default Ad settings
    $stmt = $db->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (:key, :val)");
    
    $defaultSettings = [
        'ad_active' => '1',
        'ad_image_url' => 'https://i.ibb.co/8L8wrmF2/img.png',
        'ad_link_url' => 'https://discord.gg/tchub'
    ];
    
    foreach($defaultSettings as $key => $val) {
        $stmt->execute(['key' => $key, 'val' => $val]);
        echo "<div>Setting '{$key}' populated (if not exists).</div>";
    }

    echo "<h3>Setup completed successfully!</h3>";
    echo "<a href='admin.php'>Return to Admin Panel</a>";

} catch (PDOException $e) {
    die("Error creating settings table: " . $e->getMessage());
}
?>
