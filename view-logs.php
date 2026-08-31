<?php
require_once 'config.php';

// Check if user is logged in and is owner/admin
if (!isset($_SESSION['user'])) {
    die('Not logged in');
}

$user = $_SESSION['user'];
$discordId = $user['discord_id'] ?? $user['id'];
$isOwner = in_array($discordId, OWNER_DISCORD_IDS);
$isAdmin = in_array($discordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    die('Only owners/admins can view logs');
}

// Get last 100 lines of PHP error log
$logFile = ini_get('error_log');

if (!$logFile || !file_exists($logFile)) {
    // Try common log locations
    $possibleLogs = [
        '/var/log/php_errors.log',
        dirname(__FILE__) . '/error_log',
        dirname(__FILE__) . '/logs/error_log',
        'C:/xampp/php/logs/php_error_log.txt'
    ];
    
    foreach ($possibleLogs as $log) {
        if (file_exists($log)) {
            $logFile = $log;
            break;
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Error Logs - TC Hub</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            background: #1a1a2e;
            color: #eee;
            padding: 20px;
        }
        h1 {
            color: #ea3943;
        }
        .log-container {
            background: #0f0f1e;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
        }
        .log-line {
            padding: 5px;
            border-bottom: 1px solid #333;
            font-size: 13px;
        }
        .error {
            color: #ea3943;
        }
        .info {
            color: #3498db;
        }
        .warning {
            color: #f39c12;
        }
    </style>
</head>
<body>
    <h1>🔍 PHP Error Logs</h1>
    <p>Log File: <code><?php echo $logFile ?? 'Not found'; ?></code></p>
    
    <div class="log-container">
        <?php
        if ($logFile && file_exists($logFile)) {
            $lines = file($logFile);
            $lines = array_reverse(array_slice($lines, -100)); // Last 100 lines
            
            foreach ($lines as $line) {
                $line = htmlspecialchars($line);
                $class = 'log-line';
                
                if (stripos($line, 'error') !== false) {
                    $class .= ' error';
                } elseif (stripos($line, 'warning') !== false) {
                    $class .= ' warning';
                } elseif (stripos($line, 'Discord') !== false) {
                    $class .= ' info';
                }
                
                echo "<div class='$class'>$line</div>";
            }
        } else {
            echo '<p style="color: #f39c12;">⚠️ Could not find error log file.</p>';
            echo '<p>Try looking in Plesk: <strong>Websites & Domains → Logs → Error Log</strong></p>';
        }
        ?>
    </div>
    
    <p style="margin-top: 20px;">
        <a href="dashboard.php" style="color: #3498db;">← Back to Dashboard</a>
    </p>
</body>
</html>
