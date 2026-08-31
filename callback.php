<?php
require_once 'config.php';

// Security: Check if IP is blocked
$ipBlock = isIPBlocked();
if ($ipBlock) {
    logIPActivity(null, 'login_blocked', '/callback.php', ['reason' => $ipBlock['reason']]);
    die('Access denied. Your IP has been blocked. Reason: ' . htmlspecialchars($ipBlock['reason']));
}

// Security: Rate limiting - Max 10 login attempts per 15 minutes
$rateLimit = checkRateLimit('login_attempt', 10, 900);
if (!$rateLimit['allowed']) {
    logIPActivity(null, 'login_rate_limited', '/callback.php');
    die('Too many login attempts. Please try again in ' . ceil($rateLimit['retry_after'] / 60) . ' minutes.');
}

// Verify state to prevent CSRF
if (!isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    // Log failed login attempt
    logIPActivity(null, 'login_failed', '/callback.php', ['reason' => 'invalid_state']);
    
    // Debug info
    echo "<h1>Debug Info</h1>";
    echo "Filesystem Session Path: " . session_save_path() . "<br>";
    echo "Session ID: " . session_id() . "<br>";
    echo "<pre>ALL SESSION DATA:\n";
    print_r($_SESSION);
    echo "\nALL GET DATA:\n";
    print_r($_GET);
    echo "</pre>";
    die('Invalid state parameter.');
}

// Check for authorization code
if (!isset($_GET['code'])) {
    die('No authorization code received');
}

$code = $_GET['code'];

// Exchange code for access token
$tokenParams = [
    'client_id' => DISCORD_CLIENT_ID,
    'client_secret' => DISCORD_CLIENT_SECRET,
    'grant_type' => 'authorization_code',
    'code' => $code,
    'redirect_uri' => DISCORD_REDIRECT_URI
];

$ch = curl_init(DISCORD_TOKEN_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenParams));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    error_log("Discord OAuth Token Exchange Failed: HTTP $httpCode - Response: $response");
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Lỗi xác thực Discord - TC Hub</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                background: #0d1117;
                color: #e6edf3;
                font-family: 'Poppins', sans-serif;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
                box-sizing: border-box;
            }
            .error-card {
                background: #161b22;
                border: 1px solid #30363d;
                border-radius: 12px;
                padding: 35px;
                max-width: 500px;
                width: 100%;
                text-align: center;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            }
            .error-icon {
                font-size: 50px;
                color: #f85149;
                margin-bottom: 15px;
            }
            .error-title {
                font-size: 1.4rem;
                font-weight: 600;
                margin-bottom: 10px;
                color: #fff;
            }
            .error-desc {
                font-size: 0.9rem;
                color: #8b949e;
                line-height: 1.5;
                margin-bottom: 25px;
            }
            .btn-group {
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 12px 20px;
                border-radius: 6px;
                font-weight: 500;
                text-decoration: none;
                font-size: 0.95rem;
                cursor: pointer;
                transition: all 0.2s ease;
            }
            .btn-primary {
                background: #5865F2;
                color: #fff;
            }
            .btn-primary:hover {
                background: #4752c4;
            }
            .btn-secondary {
                background: #21262d;
                color: #c9d1d9;
                border: 1px solid #30363d;
            }
            .btn-secondary:hover {
                background: #30363d;
                color: #fff;
            }
            .debug-box {
                margin-top: 25px;
                text-align: left;
                background: #0d1117;
                padding: 12px;
                border-radius: 6px;
                border: 1px solid #30363d;
                font-size: 0.78rem;
                color: #8b949e;
                overflow-x: auto;
            }
        </style>
    </head>
    <body>
        <div class="error-card">
            <div class="error-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="error-title">Xác thực Discord không thành công</div>
            <div class="error-desc">
                Mã xác thực từ Discord (OAuth Code) đã hết hạn hoặc đã được sử dụng (do tải lại trang F5). Vui lòng thử lại hoặc đăng nhập bằng tài khoản cơ bản.
            </div>
            <div class="btn-group">
                <a href="auth.php" class="btn btn-primary">
                    <i class="fab fa-discord"></i> Thử đăng nhập lại với Discord
                </a>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-key"></i> Đăng nhập tài khoản cơ bản
                </a>
            </div>
            <div class="debug-box">
                <strong>Chi tiết lỗi:</strong> HTTP <?php echo htmlspecialchars((string)$httpCode); ?><br>
                <code><?php echo htmlspecialchars((string)$response); ?></code>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$tokenData = json_decode($response, true);
$accessToken = $tokenData['access_token'];

// Get user information
$ch = curl_init(DISCORD_API_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $accessToken
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die('Failed to get user information');
}

$userData = json_decode($response, true);

// Check if user has VIP role by fetching guild member data
$hasVipRole = false;
$hasBoosterRole = false;
$hasMemberRole = false;
$userRoles = [];
$isMemberInServer = false;

try {
    $guildMemberUrl = 'https://discord.com/api/v10/users/@me/guilds/' . DISCORD_SERVER_ID . '/member';
    $ch = curl_init($guildMemberUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken
    ]);
    
    $memberResponse = curl_exec($ch);
    $memberHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    error_log("Discord Member API Response - HTTP Code: " . $memberHttpCode);
    error_log("Discord Member API Response Body: " . substr($memberResponse, 0, 500));
    
    if ($memberHttpCode === 200) {
        $memberData = json_decode($memberResponse, true);
        $userRoles = $memberData['roles'] ?? [];
        
        error_log("User verified in server. Roles: " . json_encode($userRoles));
        
        // Check for VIP role
        $hasVipRole = in_array(DISCORD_VIP_ROLE_ID, $userRoles);
        
        // Check for Booster role
        $hasBoosterRole = in_array(DISCORD_BOOSTER_ROLE_ID, $userRoles);
        
        // Check for Member role (if configured)
        if (defined('DISCORD_MEMBER_ROLE_ID') && DISCORD_MEMBER_ROLE_ID && DISCORD_MEMBER_ROLE_ID !== 'YOUR_MEMBER_ROLE_ID_HERE') {
            $hasMemberRole = in_array(DISCORD_MEMBER_ROLE_ID, $userRoles);
            
            if (!$hasMemberRole) {
                error_log("User missing required role: " . DISCORD_MEMBER_ROLE_ID);
            }
        } else {
            // Member role not configured, allow all server members
            $hasMemberRole = true;
        }
    } elseif ($memberHttpCode === 401 || $memberHttpCode === 403) {
        // Critical Bot Error (Token invalid or Bot missing permissions)
        // We should FAIL OPEN (Allow access) so we don't lock everyone out due to bot config error
        error_log("CRITICAL: Discord Bot API failed with $memberHttpCode. Check Bot Token and Permissions! allowing access as fallback.");
        $hasMemberRole = true; // Temporary bypass
        $hasVipRole = false;
    } elseif ($memberHttpCode === 404) {
        // User not in server
        error_log("User not found in Discord server (404).");
        $hasMemberRole = false;
        $hasVipRole = false;
    } else {
        // Other API errors (rate limits, discord down)
        error_log("Discord API Error: $memberHttpCode. Response: $memberResponse");
        // Default to allow if it's likely a server error, or deny? 
        // Safer to deny, but frustrating. Let's deny for random errors to be safe.
        $hasMemberRole = false;
        $hasVipRole = false;
    }
} catch (Exception $e) {
    // If we can't fetch roles due to code error
    error_log("Callback Exception: " . $e->getMessage());
    $hasVipRole = false;
    $hasMemberRole = false;
}


// Handle Discord Account Linking (from profile.php)
if (isset($_SESSION['discord_link_user_id'])) {
    $linkUserId = (int)$_SESSION['discord_link_user_id'];
    unset($_SESSION['discord_link_user_id']);
    unset($_SESSION['oauth_state']);
    
    $discordId = $userData['id'];
    $db = getDB();
    
    // Strict 1:1 Check: Is this Discord ID already linked to ANY OTHER user?
    $stmt = $db->prepare("SELECT id, username FROM users WHERE discord_id = ? AND id != ?");
    $stmt->execute([$discordId, $linkUserId]);
    $existingUser = $stmt->fetch();
    
    if ($existingUser) {
        // Block duplicate linking!
        $_SESSION['profile_flash_error'] = 'Lỗi liên kết: Tài khoản Discord này đã được liên kết với một tài khoản khác trên hệ thống (' . htmlspecialchars($existingUser['username']) . ')!';
        header('Location: profile.php?tab=discord&error=discord_already_linked');
        exit;
    }
    
    // Link Discord permanently to current user
    $avatarUrl = getDiscordAvatar($userData['id'], $userData['avatar']);
    $stmt = $db->prepare("
        UPDATE users SET 
            discord_id = :discord_id,
            avatar_url = COALESCE(NULLIF(avatar_url, ''), :avatar_url),
            access_token = :access_token,
            has_vip_role = :has_vip_role,
            has_booster_role = :has_booster_role,
            discord_roles = :discord_roles,
            vip_checked_at = NOW()
        WHERE id = :id
    ");
    $stmt->execute([
        'discord_id' => $discordId,
        'avatar_url' => $avatarUrl,
        'access_token' => $accessToken,
        'has_vip_role' => $hasVipRole ? 1 : 0,
        'has_booster_role' => $hasBoosterRole ? 1 : 0,
        'discord_roles' => json_encode($userRoles),
        'id' => $linkUserId
    ]);
    
    syncUserSession($linkUserId);
    $_SESSION['profile_flash_success'] = 'Liên kết tài khoản Discord thành công! Tài khoản đã được liên kết vĩnh viễn với Discord: ' . htmlspecialchars($userData['username']);
    header('Location: profile.php?tab=discord&success=1');
    exit;
}

// Security: Discord's guild membership API is unreliable
// Instead of checking if user is in server, we'll just check their role
// If they successfully authenticated via Discord OAuth, that's good enough
// The member role check below provides the actual access control

// Check if user is Owner or Admin (they bypass member role requirement)
$discordId = $userData['id'];
$isOwner = in_array($discordId, OWNER_DISCORD_IDS);
$isAdmin = in_array($discordId, ADMIN_DISCORD_IDS);

// Security: Check if user has required member role (UNLESS they're Owner/Admin)
if (!$isOwner && !$isAdmin && !$hasMemberRole) {
    error_log("Access denied - Discord ID: {$userData['id']}, isOwner: " . ($isOwner ? 'yes' : 'no') . ", isAdmin: " . ($isAdmin ? 'yes' : 'no') . ", hasMemberRole: " . ($hasMemberRole ? 'yes' : 'no'));
    
    logIPActivity(null, 'login_failed', '/callback.php', [
        'reason' => 'missing_member_role',
        'discord_id' => $userData['id'],
        'username' => $userData['username'],
        'user_roles' => $userRoles,
        'is_owner' => $isOwner,
        'is_admin' => $isAdmin,
        'has_member_role' => $hasMemberRole
    ]);
    
    $_SESSION['verification_error'] = 'missing_member_role';
    $_SESSION['verification_username'] = $userData['username'];
    $_SESSION['verification_user_roles'] = count($userRoles);
    header('Location: verification-required.php');
    exit;
}

// Log if Owner/Admin bypassed member check
if (($isOwner || $isAdmin) && !$hasMemberRole) {
    logIPActivity(null, 'login_bypass_admin', '/callback.php', [
        'discord_id' => $userData['id'],
        'username' => $userData['username'],
        'role' => $isOwner ? 'owner' : 'admin',
        'note' => 'Bypassed member role check'
    ]);
}

// Security: Check if user is banned
$ban = isUserBanned($userData['id'], null, getClientIP());
if ($ban) {
    logIPActivity(null, 'login_banned', '/callback.php', [
        'discord_id' => $userData['id'],
        'username' => $userData['username'],
        'ban_id' => $ban['id'],
        'ban_reason' => $ban['reason']
    ]);
    
    // Store ban info in session and redirect
    $_SESSION['ban_info'] = $ban;
    header('Location: banned.php');
    exit;
}

// Prepare user data
$userDataToSave = [
    'id' => $userData['id'],
    'username' => $userData['username'],
    'discriminator' => $userData['discriminator'] ?? '0',
    'email' => $userData['email'] ?? '',
    'avatar' => getDiscordAvatar($userData['id'], $userData['avatar']),
    'access_token' => $accessToken,
    'has_vip_role' => $hasVipRole,
    'has_booster_role' => $hasBoosterRole,
    'discord_roles' => json_encode($userRoles)
];

// Save user to database
$dbUserId = saveUser($userDataToSave);

// Store user data in session
$_SESSION['user'] = $userDataToSave;
$_SESSION['user']['db_id'] = $dbUserId;
$_SESSION['user']['discord_id'] = $userData['id']; // Add discord_id for easy access

// Clean up state
unset($_SESSION['oauth_state']);

// Log successful login
logIPActivity($dbUserId, 'login_success', '/callback.php', [
    'discord_id' => $userData['id'],
    'username' => $userData['username'],
    'has_vip' => $hasVipRole
]);

// Redirect to dashboard
header('Location: dashboard.php');
exit;

