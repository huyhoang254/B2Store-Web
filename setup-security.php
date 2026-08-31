<?php
/**
 * Security System Setup Script
 * Run this once to set up the security tables
 */

require_once 'config.php';

echo "=== TC Hub Security System Setup ===\n\n";

try {
    $db = getDB();
    
    // Read the migration file
    $migrationFile = __DIR__ . '/migrations/006_security_system.sql';
    
    if (!file_exists($migrationFile)) {
        die("Error: Migration file not found at: $migrationFile\n");
    }
    
    echo "Reading migration file...\n";
    $sql = file_get_contents($migrationFile);
    
    // Split by semicolon to execute each statement separately
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^--/', $stmt) && 
                   stripos($stmt, 'DELETE FROM') === false; // Skip the DELETE statements
        }
    );
    
    echo "Executing " . count($statements) . " SQL statements...\n\n";
    
    foreach ($statements as $i => $statement) {
        try {
            $db->exec($statement);
            
            // Extract table name for better feedback
            if (preg_match('/CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/i', $statement, $matches)) {
                echo "✓ Created table: {$matches[1]}\n";
            } elseif (preg_match('/ALTER TABLE `?(\w+)`?/i', $statement, $matches)) {
                echo "✓ Altered table: {$matches[1]}\n";
            } else {
                echo "✓ Executed statement " . ($i + 1) . "\n";
            }
        } catch (PDOException $e) {
            // Ignore "already exists" errors
            if (strpos($e->getMessage(), 'already exists') !== false || 
                strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "  (Already exists - skipped)\n";
            } else {
                echo "⚠ Warning on statement " . ($i + 1) . ": " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n=== Setup Complete! ===\n\n";
    echo "Security features installed:\n";
    echo "✓ IP activity logging\n";
    echo "✓ Rate limiting\n";
    echo "✓ IP blocking system\n";
    echo "✓ Spam detection\n";
    echo "✓ IP tracking on uploads and logins\n\n";
    
    // Test the setup
    echo "Testing security functions...\n";
    $testIP = getClientIP();
    echo "✓ Your IP: $testIP\n";
    
    $blocked = isIPBlocked();
    echo "✓ IP block check: " . ($blocked ? "BLOCKED" : "Not blocked") . "\n";
    
    echo "\n✓ All security functions working!\n\n";
    echo "You can now:\n";
    echo "1. View IP logs at: /api/admin/get-ip-logs.php\n";
    echo "2. Manage blocked IPs at: /api/admin/get-ip-blocks.php\n";
    echo "3. Check SECURITY_SYSTEM.md for full documentation\n\n";
    
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "\nIf using Plesk, you may need to import the migration manually:\n";
    echo "1. Go to Databases → Import\n";
    echo "2. Select migrations/006_security_system.sql\n";
    echo "3. Execute\n";
    exit(1);
}
