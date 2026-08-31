<?php
require_once __DIR__ . '/config.php';


// Function to test Discord API connection
function testDiscordCredentials() {
    $results = [];
    
    // Test 1: Check if .env file exists
    $results['env_file'] = [
        'status' => file_exists(__DIR__ . '/.env'),
        'message' => '.env file exists'
    ];
    
    // Test 2: Check if credentials are set
    $results['credentials_set'] = [
        'status' => !empty(DISCORD_CLIENT_ID) && !empty(DISCORD_CLIENT_SECRET),
        'message' => 'Discord credentials are configured'
    ];
    
    // Test 3: Validate Client ID format (should be numeric)
    $results['client_id_format'] = [
        'status' => is_numeric(DISCORD_CLIENT_ID) && strlen(DISCORD_CLIENT_ID) >= 17,
        'message' => 'Client ID format is valid',
        'value' => DISCORD_CLIENT_ID
    ];
    
    // Test 4: Check redirect URI
    $results['redirect_uri'] = [
        'status' => !empty(DISCORD_REDIRECT_URI),
        'message' => 'Redirect URI is configured',
        'value' => DISCORD_REDIRECT_URI
    ];
    
    // Test 5: Test OAuth URL generation
    $state = bin2hex(random_bytes(16));
    $params = [
        'client_id' => DISCORD_CLIENT_ID,
        'redirect_uri' => DISCORD_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'identify email guilds.members.read',
        'state' => $state
    ];
    $authUrl = DISCORD_OAUTH_URL . '?' . http_build_query($params);
    
    $results['oauth_url'] = [
        'status' => !empty($authUrl),
        'message' => 'OAuth URL can be generated',
        'value' => substr($authUrl, 0, 100) . '...'
    ];
    
    // Test 6: Check database connection
    try {
        $db = getDB();
        $results['database'] = [
            'status' => true,
            'message' => 'Database connection successful'
        ];
    } catch (Exception $e) {
        $results['database'] = [
            'status' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ];
    }
    
    // Test 7: Check sessions directory
    $sessionsDir = session_save_path() ?: __DIR__ . '/sessions';
    $results['sessions_dir'] = [
        'status' => is_dir($sessionsDir) && is_writable($sessionsDir),
        'message' => 'Sessions directory is writable',
        'value' => $sessionsDir
    ];
    
    // Test 8: Check uploads directory
    $uploadsDir = __DIR__ . '/uploads';
    $results['uploads_dir'] = [
        'status' => is_dir($uploadsDir) && is_writable($uploadsDir),
        'message' => 'Uploads directory is writable',
        'value' => $uploadsDir
    ];
    
    return $results;
}

$testResults = testDiscordCredentials();
$allPassed = true;
foreach ($testResults as $test) {
    if (!$test['status']) {
        $allPassed = false;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TC Hub - Setup Verification</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .content {
            padding: 30px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        
        .status-badge.success {
            background: #10b981;
            color: white;
        }
        
        .status-badge.error {
            background: #ef4444;
            color: white;
        }
        
        .test-item {
            background: #f8f9fa;
            border-left: 4px solid #ddd;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .test-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .test-item.pass {
            border-left-color: #10b981;
            background: #f0fdf4;
        }
        
        .test-item.fail {
            border-left-color: #ef4444;
            background: #fef2f2;
        }
        
        .test-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .test-icon {
            font-size: 1.5rem;
        }
        
        .test-title {
            font-weight: 600;
            font-size: 1.1rem;
            color: #1f2937;
        }
        
        .test-message {
            color: #6b7280;
            margin-left: 35px;
        }
        
        .test-value {
            margin-left: 35px;
            margin-top: 10px;
            padding: 10px;
            background: white;
            border-radius: 5px;
            font-family: monospace;
            font-size: 0.9rem;
            word-break: break-all;
            border: 1px solid #e5e7eb;
        }
        
        .action-buttons {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .instructions {
            background: #fef3c7;
            border: 2px solid #fbbf24;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .instructions h3 {
            color: #92400e;
            margin-bottom: 15px;
        }
        
        .instructions ol {
            margin-left: 20px;
            color: #78350f;
        }
        
        .instructions li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .instructions code {
            background: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
            color: #dc2626;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎅 TC Hub Setup Verification</h1>
            <p>System Configuration Check</p>
        </div>
        
        <div class="content">
            <?php if ($allPassed): ?>
                <div class="status-badge success">✓ All Tests Passed!</div>
            <?php else: ?>
                <div class="status-badge error">✗ Some Tests Failed</div>
            <?php endif; ?>
            
            <?php foreach ($testResults as $key => $result): ?>
                <div class="test-item <?php echo $result['status'] ? 'pass' : 'fail'; ?>">
                    <div class="test-header">
                        <span class="test-icon"><?php echo $result['status'] ? '✓' : '✗'; ?></span>
                        <span class="test-title"><?php echo ucwords(str_replace('_', ' ', $key)); ?></span>
                    </div>
                    <div class="test-message"><?php echo htmlspecialchars($result['message']); ?></div>
                    <?php if (isset($result['value'])): ?>
                        <div class="test-value"><?php echo htmlspecialchars($result['value']); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <?php if (!$allPassed): ?>
                <div class="instructions">
                    <h3>⚠️ How to Fix Discord OAuth Issues:</h3>
                    <ol>
                        <li>Go to <a href="https://discord.com/developers/applications" target="_blank">Discord Developer Portal</a></li>
                        <li>Select your application (ID: <code><?php echo DISCORD_CLIENT_ID; ?></code>)</li>
                        <li>Click on <strong>"OAuth2"</strong> in the left sidebar</li>
                        <li>Under <strong>"Redirects"</strong>, add this exact URL:
                            <br><code><?php echo DISCORD_REDIRECT_URI; ?></code>
                        </li>
                        <li>Click <strong>"Save Changes"</strong></li>
                        <li>If the Client Secret is wrong, click <strong>"Reset Secret"</strong> and update your <code>.env</code> file</li>
                        <li>Make sure your application has the following OAuth2 scopes enabled:
                            <br><code>identify</code>, <code>email</code>, <code>guilds.members.read</code>
                        </li>
                    </ol>
                </div>
            <?php endif; ?>
            
            <div class="action-buttons">
                <?php if ($allPassed): ?>
                    <a href="index.php" class="btn btn-primary">Go to Login Page</a>
                    <a href="auth.php" class="btn btn-primary">Test Discord Login</a>
                <?php endif; ?>
                <a href="credentials-check.php" class="btn btn-secondary">Check Credentials</a>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary">Refresh Tests</a>
            </div>
        </div>
    </div>
</body>
</html>
