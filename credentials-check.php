<?php
/**
 * Discord Credentials Validator
 * This script helps you verify your Discord OAuth credentials
 */

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load .env file manually for this diagnostic page
function loadEnv($path) {
    if (!file_exists($path)) {
        return [];
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }
        
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        $value = trim($value, '"\'');
        $env[$key] = $value;
    }
    
    return $env;
}

$envPath = __DIR__ . '/.env';
$env = loadEnv($envPath);

// Define constants from .env
define('DISCORD_CLIENT_ID', $env['DISCORD_CLIENT_ID'] ?? '');
define('DISCORD_CLIENT_SECRET', $env['DISCORD_CLIENT_SECRET'] ?? '');
define('DISCORD_REDIRECT_URI', $env['DISCORD_REDIRECT_URI'] ?? '');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discord Credentials Validator - TC Hub</title>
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
            max-width: 800px;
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
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .content {
            padding: 30px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .info-box h3 {
            color: #1f2937;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .credential-item {
            margin-bottom: 15px;
        }
        
        .credential-label {
            font-weight: 600;
            color: #4b5563;
            display: block;
            margin-bottom: 5px;
        }
        
        .credential-value {
            background: white;
            padding: 12px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 0.9rem;
            border: 1px solid #e5e7eb;
            word-break: break-all;
            position: relative;
        }
        
        .copy-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: #667eea;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        
        .copy-btn:hover {
            background: #5568d3;
        }
        
        .warning-box {
            background: #fef3c7;
            border: 2px solid #fbbf24;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .warning-box h3 {
            color: #92400e;
            margin-bottom: 10px;
        }
        
        .warning-box p {
            color: #78350f;
            line-height: 1.6;
        }
        
        .steps {
            background: #f0fdf4;
            border: 2px solid #10b981;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .steps h3 {
            color: #065f46;
            margin-bottom: 15px;
        }
        
        .steps ol {
            margin-left: 20px;
            color: #047857;
        }
        
        .steps li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .steps code {
            background: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
            color: #dc2626;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin: 5px;
            transition: transform 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6b7280;
        }
        
        .btn-success {
            background: #10b981;
        }
        
        .action-buttons {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔑 Discord Credentials Validator</h1>
            <p>Verify your Discord OAuth configuration</p>
        </div>
        
        <div class="content">
            <div class="info-box">
                <h3>Current Configuration</h3>
                
                <div class="credential-item">
                    <span class="credential-label">Client ID:</span>
                    <div class="credential-value">
                        <?php echo htmlspecialchars(DISCORD_CLIENT_ID); ?>
                        <button class="copy-btn" onclick="copyToClipboard('<?php echo DISCORD_CLIENT_ID; ?>')">Copy</button>
                    </div>
                </div>
                
                <div class="credential-item">
                    <span class="credential-label">Client Secret:</span>
                    <div class="credential-value">
                        <?php echo htmlspecialchars(DISCORD_CLIENT_SECRET); ?>
                        <button class="copy-btn" onclick="copyToClipboard('<?php echo DISCORD_CLIENT_SECRET; ?>')">Copy</button>
                    </div>
                </div>
                
                <div class="credential-item">
                    <span class="credential-label">Redirect URI:</span>
                    <div class="credential-value">
                        <?php echo htmlspecialchars(DISCORD_REDIRECT_URI); ?>
                        <button class="copy-btn" onclick="copyToClipboard('<?php echo DISCORD_REDIRECT_URI; ?>')">Copy</button>
                    </div>
                </div>
            </div>
            
            <div class="warning-box">
                <h3>⚠️ Important</h3>
                <p>
                    The "invalid_client" error means your <strong>Client ID</strong> or <strong>Client Secret</strong> 
                    doesn't match what's configured in the Discord Developer Portal. You need to verify these credentials.
                </p>
            </div>
            
            <div class="steps">
                <h3>✅ How to Verify & Fix</h3>
                <ol>
                    <li>
                        <strong>Open Discord Developer Portal:</strong><br>
                        Go to <a href="https://discord.com/developers/applications" target="_blank">https://discord.com/developers/applications</a>
                    </li>
                    <li>
                        <strong>Select Your Application:</strong><br>
                        Find and click on the application with ID: <code><?php echo DISCORD_CLIENT_ID; ?></code>
                    </li>
                    <li>
                        <strong>Verify Client ID:</strong><br>
                        On the "General Information" page, check if the "Application ID" matches the Client ID shown above.
                        If it doesn't match, update your <code>.env</code> file.
                    </li>
                    <li>
                        <strong>Reset Client Secret:</strong><br>
                        Click on "OAuth2" in the left sidebar, then click "Reset Secret" button.
                        Copy the new secret immediately (you won't see it again!).
                    </li>
                    <li>
                        <strong>Update .env File:</strong><br>
                        Open <code>c:\Users\sayed\OneDrive\Documents\[discord_bots]\tc-hubweb\.env</code><br>
                        Update the <code>DISCORD_CLIENT_SECRET</code> line with the new secret.
                    </li>
                    <li>
                        <strong>Add Redirect URI:</strong><br>
                        Still in the OAuth2 section, under "Redirects", add this exact URL:<br>
                        <code><?php echo DISCORD_REDIRECT_URI; ?></code><br>
                        Click "Save Changes".
                    </li>
                    <li>
                        <strong>Test Again:</strong><br>
                        Go back to the login page and try signing in with Discord again.
                    </li>
                </ol>
            </div>
            
            <div class="action-buttons">
                <a href="https://discord.com/developers/applications" target="_blank" class="btn">
                    Open Discord Developer Portal
                </a>
                <a href="setup-check.php" class="btn btn-success">
                    Run Setup Check
                </a>
                <a href="index.php" class="btn btn-secondary">
                    Back to Login
                </a>
            </div>
        </div>
    </div>
    
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('Copied to clipboard!');
            }, function(err) {
                console.error('Could not copy text: ', err);
            });
        }
    </script>
</body>
</html>
