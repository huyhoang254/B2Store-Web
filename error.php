<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0a14 0%, #1a1a2e 100%);
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .container {
            text-align: center;
            padding: 40px;
            max-width: 600px;
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .icon {
            font-size: 120px;
            margin-bottom: 20px;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        h1 {
            font-size: 48px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .error-code {
            font-size: 24px;
            color: #888;
            margin-bottom: 20px;
            font-family: 'Courier New', monospace;
        }
        
        p {
            font-size: 18px;
            color: #ccc;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .details {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: left;
        }
        
        .details h3 {
            font-size: 18px;
            margin-bottom: 15px;
            color: #f5576c;
        }
        
        .details ul {
            list-style: none;
            padding: 0;
        }
        
        .details li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 14px;
            color: #aaa;
        }
        
        .details li:last-child {
            border-bottom: none;
        }
        
        .details li strong {
            color: #fff;
            margin-right: 10px;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            margin: 5px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
        }
        
        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(79, 172, 254, 0.6);
        }
        
        .info {
            font-size: 14px;
            color: #888;
            margin-top: 30px;
        }
        
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }
        
        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(245, 87, 108, 0.5);
            border-radius: 50%;
            animation: float 10s infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) translateX(0); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) translateX(100px); opacity: 0; }
        }
        
        .particle:nth-child(2) { left: 20%; animation-delay: 2s; }
        .particle:nth-child(3) { left: 40%; animation-delay: 4s; }
        .particle:nth-child(4) { left: 60%; animation-delay: 1s; }
        .particle:nth-child(5) { left: 80%; animation-delay: 3s; }
    </style>
</head>
<body>
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>
    
    <div class="container">
        <?php
        $code = $_GET['code'] ?? 403;
        $messages = [
            400 => ['icon' => '⚠️', 'title' => 'Bad Request', 'message' => 'The request could not be understood by the server.'],
            401 => ['icon' => '🔐', 'title' => 'Unauthorized', 'message' => 'Authentication is required to access this resource.'],
            403 => ['icon' => '🚫', 'title' => 'Access Denied', 'message' => 'Your request has been blocked by our security system.'],
            404 => ['icon' => '🔍', 'title' => 'Not Found', 'message' => 'The requested page could not be found.'],
            429 => ['icon' => '⏱️', 'title' => 'Too Many Requests', 'message' => 'You are sending requests too quickly. Please slow down.'],
            500 => ['icon' => '💥', 'title' => 'Server Error', 'message' => 'An internal server error occurred.'],
            503 => ['icon' => '🛠️', 'title' => 'Service Unavailable', 'message' => 'The service is temporarily unavailable.']
        ];
        
        $error = $messages[$code] ?? $messages[403];
        ?>
        
        <div class="icon"><?= $error['icon'] ?></div>
        <h1><?= $error['title'] ?></h1>
        <div class="error-code">Error Code: <?= $code ?></div>
        <p><?= $error['message'] ?></p>
        
        <div class="details">
            <h3>Why was I blocked?</h3>
            <ul>
                <li><strong>•</strong> Your request triggered our DDoS protection system</li>
                <li><strong>•</strong> You may be sending too many requests too quickly</li>
                <li><strong>•</strong> Your request contained suspicious patterns</li>
                <li><strong>•</strong> Your user agent or IP may be flagged</li>
            </ul>
        </div>
        
        <div class="details">
            <h3>What can I do?</h3>
            <ul>
                <li><strong>•</strong> Wait a few moments and try again</li>
                <li><strong>•</strong> Make sure you're using a modern web browser</li>
                <li><strong>•</strong> Disable any automation tools or scripts</li>
                <li><strong>•</strong> Contact support if you believe this is an error</li>
            </ul>
        </div>
        
        <a href="/" class="btn">🏠 Go Home</a>
        <a href="https://discord.gg/94M5KvczSh" class="btn btn-secondary">💬 Contact Support</a>
        
        <p class="info">
            Request ID: <?= md5(time() . $_SERVER['REMOTE_ADDR'] ?? '') ?><br>
            Timestamp: <?= date('Y-m-d H:i:s') ?> UTC
        </p>
    </div>
</body>
</html>
