<?php
require_once 'config.php';

// Check if user is admin
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    header('Location: dashboard.php');
    exit;
}

// Read DDoS block logs
$logFile = __DIR__ . '/logs/ddos-blocks.log';
$blocks = [];
if (file_exists($logFile)) {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $blocks = array_slice(array_reverse($lines), 0, 100); // Last 100 blocks
}

// Get rate limit stats
$rateLimitDir = __DIR__ . '/cache/ratelimit';
$activeIPs = 0;
if (is_dir($rateLimitDir)) {
    $files = glob($rateLimitDir . '/*.txt');
    $activeIPs = count($files);
}

// Parse blocks for statistics
$stats = [
    'total_blocks' => count($blocks),
    'blocks_last_hour' => 0,
    'blocks_last_day' => 0,
    'top_ips' => [],
    'top_reasons' => []
];

$oneHourAgo = time() - 3600;
$oneDayAgo = time() - 86400;

foreach ($blocks as $block) {
    // Parse log entry: [2026-02-11 01:42:11] BLOCKED: IP=1.2.3.4, Reason=..., UA=..., URI=...
    if (preg_match('/\[(.*?)\].*IP=(.*?),.*Reason=(.*?),/', $block, $matches)) {
        $timestamp = strtotime($matches[1]);
        $ip = trim($matches[2]);
        $reason = trim($matches[3]);
        
        if ($timestamp > $oneHourAgo) $stats['blocks_last_hour']++;
        if ($timestamp > $oneDayAgo) $stats['blocks_last_day']++;
        
        // Count IPs
        if (!isset($stats['top_ips'][$ip])) {
            $stats['top_ips'][$ip] = 0;
        }
        $stats['top_ips'][$ip]++;
        
        // Count reasons
        if (!isset($stats['top_reasons'][$reason])) {
            $stats['top_reasons'][$reason] = 0;
        }
        $stats['top_reasons'][$reason]++;
    }
}

// Sort top IPs and reasons
arsort($stats['top_ips']);
arsort($stats['top_reasons']);
$stats['top_ips'] = array_slice($stats['top_ips'], 0, 10, true);
$stats['top_reasons'] = array_slice($stats['top_reasons'], 0, 5, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DDoS Protection Dashboard - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .ddos-dashboard {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(102, 126, 234, 0.5);
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #888;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .value {
            font-size: 36px;
            font-weight: bold;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .log-container {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .log-container h2 {
            margin-bottom: 20px;
            color: #fff;
        }
        
        .log-entry {
            background: rgba(0, 0, 0, 0.3);
            border-left: 3px solid #f5576c;
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: #ccc;
        }
        
        .log-entry:hover {
            background: rgba(0, 0, 0, 0.5);
        }
        
        .top-list {
            list-style: none;
            padding: 0;
        }
        
        .top-list li {
            padding: 10px;
            margin-bottom: 5px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .top-list .badge {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .btn-clear {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.2s;
        }
        
        .btn-clear:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="ddos-dashboard">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>🛡️ DDoS Protection Dashboard</h1>
            <div>
                <a href="admin.php" class="btn-clear" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); text-decoration: none; margin-right: 10px;">
                    <i class="fas fa-arrow-left"></i> Back to Admin
                </a>
                <button class="btn-clear" onclick="clearLogs()">
                    <i class="fas fa-trash"></i> Clear Logs
                </button>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3><i class="fas fa-shield-alt"></i> Total Blocks</h3>
                <div class="value"><?= number_format($stats['total_blocks']) ?></div>
            </div>
            
            <div class="stat-card">
                <h3><i class="fas fa-clock"></i> Last Hour</h3>
                <div class="value"><?= number_format($stats['blocks_last_hour']) ?></div>
            </div>
            
            <div class="stat-card">
                <h3><i class="fas fa-calendar-day"></i> Last 24 Hours</h3>
                <div class="value"><?= number_format($stats['blocks_last_day']) ?></div>
            </div>
            
            <div class="stat-card">
                <h3><i class="fas fa-network-wired"></i> Active IPs</h3>
                <div class="value"><?= number_format($activeIPs) ?></div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
            <div class="log-container">
                <h2><i class="fas fa-fire"></i> Top Blocked IPs</h2>
                <ul class="top-list">
                    <?php foreach ($stats['top_ips'] as $ip => $count): ?>
                    <li>
                        <span><?= htmlspecialchars($ip) ?></span>
                        <span class="badge"><?= $count ?> blocks</span>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($stats['top_ips'])): ?>
                    <li style="text-align: center; color: #888;">No blocks recorded yet</li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="log-container">
                <h2><i class="fas fa-exclamation-triangle"></i> Top Block Reasons</h2>
                <ul class="top-list">
                    <?php foreach ($stats['top_reasons'] as $reason => $count): ?>
                    <li>
                        <span><?= htmlspecialchars($reason) ?></span>
                        <span class="badge"><?= $count ?> times</span>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($stats['top_reasons'])): ?>
                    <li style="text-align: center; color: #888;">No blocks recorded yet</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <div class="log-container">
            <h2><i class="fas fa-list"></i> Recent Blocks (Last 100)</h2>
            <div style="max-height: 500px; overflow-y: auto;">
                <?php foreach ($blocks as $block): ?>
                <div class="log-entry"><?= htmlspecialchars($block) ?></div>
                <?php endforeach; ?>
                <?php if (empty($blocks)): ?>
                <div style="text-align: center; color: #888; padding: 40px;">
                    <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 20px;"></i>
                    <p>No blocks recorded yet. Your site is secure!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function clearLogs() {
            if (confirm('Are you sure you want to clear all DDoS protection logs?')) {
                fetch('api/admin/clear-ddos-logs.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Logs cleared successfully!');
                        location.reload();
                    } else {
                        alert('Failed to clear logs: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error);
                });
            }
        }
        
        // Auto-refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
