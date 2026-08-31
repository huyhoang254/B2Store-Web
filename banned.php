<?php
require_once 'config.php';

// If not logged in, redirect to home
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$banInfo = $_SESSION['ban_info'] ?? null;

// Clear ban info from session
unset($_SESSION['ban_info']);

// If no ban info, redirect to home
if (!$banInfo) {
    header('Location: index.php');
    exit;
}

$discordInvite = DISCORD_INVITE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Banned - TC Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #c0392b 0%, #8e44ad 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .ban-container {
            background: rgba(20, 20, 30, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 50px 40px;
            max-width: 700px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            border: 2px solid rgba(234, 57, 67, 0.5);
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .icon-ban {
            font-size: 80px;
            color: #ea3943;
            margin-bottom: 20px;
            text-align: center;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }
        }

        h1 {
            margin: 0 0 15px 0;
            font-size: 32px;
            color: #ea3943;
            font-weight: 700;
            text-align: center;
        }

        .subtitle {
            color: #ccc;
            font-size: 18px;
            margin-bottom: 30px;
            text-align: center;
            line-height: 1.6;
        }

        .ban-details {
            background: rgba(234, 57, 67, 0.1);
            border-left: 4px solid #ea3943;
            border-radius: 10px;
            padding: 20px;
            margin: 30px 0;
        }

        .ban-details h3 {
            color: #ea3943;
            margin: 0 0 15px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .ban-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .ban-detail-row:last-child {
            border-bottom: none;
        }

        .ban-detail-label {
            color: #aaa;
            font-weight: 500;
        }

        .ban-detail-value {
            color: #fff;
            font-weight: 600;
            text-align: right;
            max-width: 60%;
            word-wrap: break-word;
        }

        .ban-reason {
            background: rgba(0, 0, 0, 0.3);
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }

        .ban-reason-text {
            color: #fff;
            margin: 0;
            line-height: 1.6;
            font-size: 15px;
        }

        .appeal-section {
            background: rgba(41, 128, 185, 0.1);
            border-left: 4px solid #2980b9;
            border-radius: 10px;
            padding: 20px;
            margin: 30px 0;
        }

        .appeal-section h3 {
            color: #3498db;
            margin: 0 0 15px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .appeal-steps {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }

        .appeal-steps li {
            padding: 10px 0;
            color: #ccc;
            line-height: 1.6;
            display: flex;
            align-items: flex-start;
        }

        .appeal-steps li::before {
            content: '→';
            color: #3498db;
            font-weight: bold;
            margin-right: 10px;
            font-size: 20px;
        }

        .discord-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: #5865F2;
            color: white;
            padding: 16px 32px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 18px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(88, 101, 242, 0.4);
            margin-top: 20px;
            width: 100%;
            justify-content: center;
        }

        .discord-btn:hover {
            background: #4752C4;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(88, 101, 242, 0.5);
        }

        .discord-btn i {
            font-size: 24px;
        }

        .warning-box {
            background: rgba(241, 196, 15, 0.1);
            border-left: 4px solid #f1c40f;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .warning-box p {
            margin: 0;
            color: #f39c12;
            font-size: 14px;
            line-height: 1.6;
        }

        .logout-btn {
            display: block;
            text-align: center;
            color: #aaa;
            text-decoration: none;
            margin-top: 30px;
            font-size: 14px;
            transition: color 0.3s;
        }

        .logout-btn:hover {
            color: #fff;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge-permanent {
            background: rgba(234, 57, 67, 0.2);
            color: #ea3943;
        }

        .badge-temporary {
            background: rgba(241, 196, 15, 0.2);
            color: #f1c40f;
        }

        @media (max-width: 600px) {
            .ban-container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 26px;
            }

            .subtitle {
                font-size: 16px;
            }

            .icon-ban {
                font-size: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="ban-container">
        <div class="icon-ban">
            <i class="fas fa-ban"></i>
        </div>
        
        <h1>Account Banned</h1>
        <p class="subtitle">
            Your account has been suspended from TC Hub. You cannot access the website until your ban expires or is lifted.
        </p>

        <div class="ban-details">
            <h3><i class="fas fa-info-circle"></i> Ban Information</h3>
            
            <div class="ban-detail-row">
                <span class="ban-detail-label">Ban Type:</span>
                <span class="ban-detail-value">
                    <?php if ($banInfo['is_permanent']): ?>
                        <span class="badge badge-permanent">⛔ Permanent</span>
                    <?php else: ?>
                        <span class="badge badge-temporary">⏱️ Temporary</span>
                    <?php endif; ?>
                </span>
            </div>

            <?php if (!$banInfo['is_permanent'] && $banInfo['expires_at']): ?>
            <div class="ban-detail-row">
                <span class="ban-detail-label">Expires At:</span>
                <span class="ban-detail-value"><?php echo date('F j, Y, g:i A', strtotime($banInfo['expires_at'])); ?></span>
            </div>
            <?php endif; ?>

            <div class="ban-detail-row">
                <span class="ban-detail-label">Banned On:</span>
                <span class="ban-detail-value"><?php echo date('F j, Y, g:i A', strtotime($banInfo['banned_at'])); ?></span>
            </div>

            <div class="ban-reason">
                <strong style="color: #ea3943; display: block; margin-bottom: 8px;">Reason:</strong>
                <p class="ban-reason-text"><?php echo htmlspecialchars($banInfo['reason']); ?></p>
            </div>
        </div>

        <div class="appeal-section">
            <h3><i class="fas fa-ticket-alt"></i> Want to Appeal This Ban?</h3>
            <p style="color: #ccc; margin: 0 0 15px 0;">
                If you believe this ban was issued in error or would like to appeal, please follow these steps:
            </p>

            <ul class="appeal-steps">
                <li>Join our Discord server (if you haven't already)</li>
                <li>Navigate to the <strong>#support</strong> or <strong>#tickets</strong> channel</li>
                <li>Open a new support ticket</li>
                <li>Explain your situation and why you believe the ban should be lifted</li>
                <li>Wait for a staff member to review your appeal</li>
            </ul>

            <a href="<?php echo htmlspecialchars($discordInvite); ?>" target="_blank" class="discord-btn">
                <i class="fab fa-discord"></i>
                Open Discord Support
            </a>
        </div>

        <div class="warning-box">
            <p>
                <strong><i class="fas fa-exclamation-triangle"></i> Important:</strong>
                Creating alt accounts or attempting to bypass this ban may result in a permanent ban across all accounts.
            </p>
        </div>

        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</body>
</html>
