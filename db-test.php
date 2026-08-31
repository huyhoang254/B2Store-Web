<?php
// Simple database test
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Connection Test</h1>";

try {
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
    echo "✅ MySQL connection successful!<br>";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE 'tc_hub'");
    $result = $stmt->fetch();
    
    if ($result) {
        echo "✅ Database 'tc_hub' exists!<br>";
        
        // Connect to tc_hub
        $pdo = new PDO("mysql:host=localhost;dbname=tc_hub;charset=utf8mb4", "root", "");
        echo "✅ Connected to tc_hub database!<br>";
        
        // Check tables
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($tables) > 0) {
            echo "✅ Found " . count($tables) . " tables:<br>";
            foreach ($tables as $table) {
                echo "- $table<br>";
            }
        } else {
            echo "⚠️ Database is empty. Run database.sql in HeidiSQL!<br>";
        }
    } else {
        echo "❌ Database 'tc_hub' does NOT exist!<br>";
        echo "<br><strong>Solution:</strong><br>";
        echo "1. Open HeidiSQL<br>";
        echo "2. Create database: tc_hub<br>";
        echo "3. Import database.sql<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Connection failed: " . $e->getMessage() . "<br>";
    echo "<br><strong>Solution:</strong><br>";
    echo "1. Make sure MySQL is running in XAMPP (green light)<br>";
    echo "2. Check XAMPP Control Panel<br>";
}
?>
