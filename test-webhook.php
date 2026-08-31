<?php
/**
 * Quick Webhook Test
 * Visit this page to test if your Discord webhook is working
 */

require_once 'config.php';

// Only allow owners/admins
if (!isset($_SESSION['user'])) {
    die('Please login first');
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    die('Access denied. Only owners and admins can test webhooks.');
}

$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/discord-webhook.php';
    
    // Test data
    $testScript = [
        'id' => 999,
        'title' => '🧪 Test Script - Webhook Working!',
        'description' => 'This is a test notification from TC Hub. If you see this, your webhook is configured correctly!',
        'category_name' => 'Test Category',
        'author_name' => $user['username'] ?? 'Test User',
        'thumbnail_url' => 'https://i.imgur.com/AfFp7pu.png',
        'youtube_url' => '',
        'tebex_url' => ''
    ];
    
    $success = sendDiscordScriptNotification($testScript, 'new');
    
    if ($success) {
        $result = 'SUCCESS! Check your Discord channel for the test notification.';
    } else {
        $error = 'FAILED! Check the error logs or verify your webhook URL.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Webhook - TC Hub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        h1 {
            color: #2d3748;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #718096;
            margin-bottom: 30px;
        }
        
        .info {
            background: #f7fafc;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .webhook-url {
            background: #edf2f7;
            padding: 10px;
            border-radius: 6px;
            font-family: monospace;
            word-break: break-all;
            font-size: 12px;
            margin: 10px 0;
        }
        
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        .result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
        }
        
        .success {
            background: #c6f6d5;
            border-left: 4px solid #48bb78;
            color: #22543d;
        }
        
        .error {
            background: #fed7d7;
            border-left: 4px solid #f56565;
            color: #742a2a;
        }
        
        a {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Discord Webhook</h1>
        <p class="subtitle">Send a test notification to verify your webhook is working</p>
        
        <div class="info">
            <p><strong>Webhook URL:</strong></p>
            <div class="webhook-url"><?= htmlspecialchars(DISCORD_RELEASES_WEBHOOK_URL) ?></div>
        </div>
        
        <form method="POST">
            <button type="submit">Send Test Notification</button>
        </form>
        
        <?php if ($result): ?>
            <div class="result success">
                ✅ <?= htmlspecialchars($result) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="result error">
                ❌ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <a href="dashboard.php">← Back to Dashboard</a>
    </div>
</body>
</html>
