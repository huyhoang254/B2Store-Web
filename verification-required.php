<?php
require_once 'config.php';

// If user is already logged in and verified, redirect to dashboard
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

// Get error details from session
$verificationError = $_SESSION['verification_error'] ?? null;
$username = $_SESSION['verification_username'] ?? null;
$userRolesCount = $_SESSION['verification_user_roles'] ?? 0;

// Clear session variables
unset($_SESSION['verification_error']);
unset($_SESSION['verification_username']);
unset($_SESSION['verification_user_roles']);

$discordInvite = DISCORD_INVITE_URL;

// Determine the message based on error type
$isNotInServer = ($verificationError === 'not_in_server');
$isMissingRole = ($verificationError === 'missing_member_role');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Required - TC Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .verification-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 50px 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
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

        .icon-shield {
            font-size: 80px;
            color: #667eea;
            margin-bottom: 20px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        h1 {
            margin: 0 0 15px 0;
            font-size: 32px;
            color: #2d3748;
            font-weight: 700;
        }

        .subtitle {
            color: #718096;
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .steps-container {
            background: #f7fafc;
            border-radius: 12px;
            padding: 30px;
            margin: 30px 0;
            text-align: left;
        }

        .step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 20px;
            padding: 15px;
            background: white;
            border-radius: 10px;
            transition: transform 0.2s;
        }

        .step:hover {
            transform: translateX(5px);
        }

        .step:last-child {
            margin-bottom: 0;
        }

        .step-number {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            flex-shrink: 0;
            margin-right: 15px;
        }

        .step-content h3 {
            margin: 0 0 8px 0;
            color: #2d3748;
            font-size: 18px;
            font-weight: 600;
        }

        .step-content p {
            margin: 0;
            color: #718096;
            font-size: 15px;
            line-height: 1.5;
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
        }

        .discord-btn:hover {
            background: #4752C4;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(88, 101, 242, 0.5);
        }

        .discord-btn i {
            font-size: 24px;
        }

        .already-member {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #e2e8f0;
        }

        .already-member p {
            color: #718096;
            margin-bottom: 15px;
        }

        .login-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 28px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .note {
            background: #fff5e6;
            border-left: 4px solid #ffa500;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            text-align: left;
        }

        .note p {
            margin: 0;
            color: #855a00;
            font-size: 14px;
            line-height: 1.6;
        }

        .note strong {
            color: #ff8c00;
        }

        @media (max-width: 600px) {
            .verification-container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 26px;
            }

            .subtitle {
                font-size: 16px;
            }

            .icon-shield {
                font-size: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <div class="icon-shield">
            <i class="fas fa-shield-alt"></i>
        </div>
        
        <h1>
            <?php if ($isNotInServer): ?>
                Join Our Discord Server
            <?php elseif ($isMissingRole): ?>
                Verification Required
            <?php else: ?>
                Discord Verification Required
            <?php endif; ?>
        </h1>
        
        <?php if ($username): ?>
            <p class="subtitle">
                <?php if ($isNotInServer): ?>
                    Hi <strong><?php echo htmlspecialchars($username); ?></strong>! You need to join our Discord server to access TC Hub.
                <?php elseif ($isMissingRole): ?>
                    Hi <strong><?php echo htmlspecialchars($username); ?></strong>! You're in our Discord, but you need to get verified to access TC Hub.
                <?php else: ?>
                    Hi <strong><?php echo htmlspecialchars($username); ?></strong>! To access TC Hub, you need to be a verified member of our Discord server.
                <?php endif; ?>
            </p>
        <?php else: ?>
            <p class="subtitle">
                To access TC Hub, you need to be a verified member of our Discord server.
            </p>
        <?php endif; ?>

        <div class="steps-container">
            <?php if ($isNotInServer): ?>
                <!-- User is not in the server -->
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Join Our Discord Server</h3>
                        <p>Click the button below to join our community Discord server.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>Get Verified</h3>
                        <p>Follow the verification process in the server to get the <strong>Member</strong> role.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Login to TC Hub</h3>
                        <p>Once you have the Member role, come back here and login with Discord.</p>
                    </div>
                </div>
            
            <?php elseif ($isMissingRole): ?>
                <!-- User is in server but missing member role -->
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Complete Server Verification</h3>
                        <p>Go to our Discord server and complete the verification process.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>Get the Member Role</h3>
                        <p>Once verified, you'll receive the <strong>Member</strong> role automatically.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Try Logging In Again</h3>
                        <p>After getting the Member role, click "Login with Discord" below to access TC Hub.</p>
                    </div>
                </div>
            
            <?php else: ?>
                <!-- General instructions -->
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Join Our Discord Server</h3>
                        <p>Click the button below to join our community Discord server.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>Get Verified</h3>
                        <p>Follow the verification process in the server to get the <strong>Member</strong> role.</p>
                    </div>
                </div>

                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Login to TC Hub</h3>
                        <p>Once you have the Member role, come back here and login with Discord.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <a href="<?php echo htmlspecialchars($discordInvite); ?>" target="_blank" class="discord-btn">
            <i class="fab fa-discord"></i>
            <?php echo $isNotInServer ? 'Join Discord Server' : 'Open Discord Server'; ?>
        </a>

        <div class="note">
            <p>
                <strong><i class="fas fa-info-circle"></i> 
                <?php if ($isMissingRole): ?>
                    Current Status:
                <?php else: ?>
                    Note:
                <?php endif; ?>
                </strong>
                <?php if ($isMissingRole): ?>
                    You're in our Discord server<?php echo $userRolesCount > 0 ? " with $userRolesCount role(s)" : ""; ?>, but you still need the <strong>Member</strong> role to access TC Hub. Please complete the verification process in Discord.
                <?php else: ?>
                    After getting verified in Discord, you'll be able to login and access all TC Hub features including script uploads, downloads, and VIP content.
                <?php endif; ?>
            </p>
        </div>

        <div class="already-member">
            <p><?php echo $isMissingRole ? 'Already verified?' : 'Already a verified member?'; ?></p>
            <a href="auth.php" class="login-btn">
                <i class="fab fa-discord"></i>
                Login with Discord
            </a>
        </div>
    </div>
</body>
</html>
