<?php
// ============================================
// DDOS PROTECTION - MUST BE FIRST
// ============================================
require_once __DIR__ . '/ddos-protection.php';

// Include security utilities (with error handling for DDoS protection)
try {
    require_once __DIR__ . '/security.php';
} catch (Exception $e) {
    // Log error but don't crash the site
    error_log("Security module error: " . $e->getMessage());
}

// Discord OAuth Configuration
define('DISCORD_CLIENT_ID', '1420400504806183034');
define('DISCORD_CLIENT_SECRET', '2dVStb8zWRekEi7tcL0xhtc0lF46KqYq');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false);
$protocol = $isHttps ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$basePath = ($scriptDir === '' || $scriptDir === '/') ? '' : $scriptDir;
$computedBaseUrl = rtrim($protocol . $host . $basePath, '/');
define('APP_BASE_URL', $computedBaseUrl);
define('DISCORD_REDIRECT_URI', APP_BASE_URL . '/callback.php');

define('DISCORD_WEBHOOK_URL', 'https://discord.com/api/webhooks/1459264545062387817/SCkYnTrp2F99C5BcwPtgq8g3AdXmQwOf4m8xhHz2mKo9MAEkna-hhK7RvDEn88O3RTSB'); // For reports
define('DISCORD_RELEASES_WEBHOOK_URL', 'https://discord.com/api/webhooks/1461008148654456923/lw_5c1HrrvNE5k2yWkYiySURt-CDNdfOTuEhsZkYrsE0c8IwHHy0oAmw2D72RzXhZDkH'); // For new script releases - REPLACE THIS
define('DISCORD_INVITE_URL', 'https://discord.gg/mqA7WuGmj'); // Replace YOUR_INVITE_CODE with your actual Discord invite code

// FXAP Download Portal URL — use 127.0.0.1 for PC testing (avoids IPv6 issues), change to VPS IP for production
define('FXAP_PORTAL_URL', 'http://87.237.54.229:3002'); // ← Production VPS
// define('FXAP_PORTAL_URL', 'http://127.0.0.1:3002'); // ← Local testing (IPv4 explicit)

// FiveM Decrypt Service (Node.js, port 3003 — internal only)
define('DECRYPT_SERVICE_URL', 'http://127.0.0.1:3003');
define('FIXER_SERVICE_URL', 'http://127.0.0.1:3004'); // Note: 3D Fixer runs on 3004
define('DECRYPT_API_SECRET',  'tc-hub-decrypt-secret-k9x2m7'); // Must match DECRYPT_API_SECRET in PM2 env



// VIP System Configuration
define('DISCORD_SERVER_ID', '1428240050168266764');
define('DISCORD_VIP_ROLE_ID', '1428240050168266769');
define('DISCORD_BOOSTER_ROLE_ID', '1453025560166138098'); // Server Booster role

// Member Role Requirement (users MUST have this role to access the website)
// Set to null to disable member role requirement
define('DISCORD_MEMBER_ROLE_ID', '1543633956707242134'); // ⚠️ REPLACE WITH YOUR ACTUAL MEMBER ROLE ID

// Owner & Admin Configuration
define('OWNER_DISCORD_IDS', [
    '688912174894416154' // Owner 1 sayed
     // Owner 2 Quantum7
]);
define('ADMIN_DISCORD_IDS', [
    '688912174894416154'
]);

// ============================================
// LOGIN METHOD FLAGS
// ============================================
define('ENABLE_BASIC_LOGIN', true);   // Enable username/email + password login
define('ENABLE_DISCORD_LOGIN', defined('DISCORD_CLIENT_ID') && DISCORD_CLIENT_ID !== ''); // Auto-enable if Discord is configured


// IMPORTANT: These must match your Plesk database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // ⚠️ REPLACE WITH YOUR ACTUAL PLESK PASSWORD
define('DB_NAME', 'tc_hub');
 
// Session Configuration
$sessionPath = __DIR__ . '/sessions';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0777, true);
}
if (is_dir($sessionPath) && is_writable($sessionPath)) {
    session_save_path($sessionPath);
}

// Configure session cookies
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', $isHttps ? 1 : 0);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.gc_maxlifetime', 86400 * 7); // 7 days

// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize last activity timestamp
if (isset($_SESSION['user']) && !isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
}

// Check for session timeout (30 minutes of inactivity)
if (isset($_SESSION['last_activity'])) {
    $inactivityTimeout = 1800; // 30 minutes in seconds
    if ((time() - $_SESSION['last_activity']) > $inactivityTimeout) {
        // Session expired - logout
        session_unset();
        session_destroy();
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            // AJAX request - return JSON
            header('Content-Type: application/json');
            echo json_encode(['session_expired' => true]);
            exit;
        }
    } else {
        // Update last activity time
        $_SESSION['last_activity'] = time();
    }
}

// ============================================
// MAINTENANCE MODE CHECK
// ============================================
$maintenanceFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tc-hub-maintenance.flag';
clearstatcache(true, $maintenanceFile);
$isMaintenance = file_exists($maintenanceFile);
$currentFile = basename($_SERVER['PHP_SELF']);

// Files that must remain accessible during maintenance
$allowedFiles = ['auth.php', 'callback.php', 'index.php']; 

if ($isMaintenance && !in_array($currentFile, $allowedFiles)) {
    $isAdmin = false;
    
    if (isset($_SESSION['user'])) {
        $discordId = $_SESSION['user']['discord_id'] ?? $_SESSION['user']['id'] ?? '';
        $isOwner = defined('OWNER_DISCORD_IDS') && in_array($discordId, OWNER_DISCORD_IDS);
        $isRegularAdmin = defined('ADMIN_DISCORD_IDS') && in_array($discordId, ADMIN_DISCORD_IDS);
        $isSessionAdmin = $_SESSION['user']['is_admin'] ?? false;
        
        $isAdmin = $isOwner || $isRegularAdmin || $isSessionAdmin;
    }
    
    // API endpoints should return JSON error
    if (!$isAdmin) {
        if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Site is in maintenance mode']);
            exit;
        }
        
        // Include maintenance.html and exit
        if (file_exists(__DIR__ . '/maintenance.html')) {
            readfile(__DIR__ . '/maintenance.html');
            exit;
        } else {
            die("Site is currently undergoing maintenance. Please check back later.");
        }
    }
}

// Discord API Endpoints
define('DISCORD_OAUTH_URL', 'https://discord.com/api/oauth2/authorize');
define('DISCORD_TOKEN_URL', 'https://discord.com/api/oauth2/token');
define('DISCORD_API_URL', 'https://discord.com/api/users/@me');

// Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 1024 * 1024 * 50); // 50MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_FILE_TYPES', ['application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed']);

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_DIR . 'images')) {
    mkdir(UPLOAD_DIR . 'images', 0755, true);
}
if (!file_exists(UPLOAD_DIR . 'files')) {
    mkdir(UPLOAD_DIR . 'files', 0755, true);
}

// Database Connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $hosts = [DB_HOST];
        if (DB_HOST === '127.0.0.1') {
            $hosts[] = 'localhost';
        } elseif (DB_HOST === 'localhost') {
            $hosts[] = '127.0.0.1';
        }
        
        $lastException = null;
        foreach ($hosts as $host) {
            try {
                $pdo = new PDO(
                    "mysql:host=" . $host . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::ATTR_TIMEOUT => 5
                    ]
                );
                break;
            } catch (PDOException $e) {
                $lastException = $e;
            }
        }
        
        if (!$pdo) {
            // Log the error
            error_log("Database connection failed: " . ($lastException ? $lastException->getMessage() : ''));
            die("
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Database Connection Error</title>
                    <style>
                        body { font-family: Arial; text-align: center; padding: 50px; background: #0a0a14; color: #fff; }
                        h1 { color: #ef4444; }
                        p { color: #ccc; }
                    </style>
                </head>
                <body>
                    <h1>⚠️ Database Connection Error</h1>
                    <p>Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra lại cấu hình CSDL trong config.php.</p>
                </body>
                </html>
            ");
        }
    }
    return $pdo;
}

// Helper function to get Discord avatar URL
function getDiscordAvatar($userId, $avatarHash) {
    if ($avatarHash) {
        return "https://cdn.discordapp.com/avatars/{$userId}/{$avatarHash}.png";
    }
    return "https://cdn.discordapp.com/embed/avatars/0.png";
}

// Helper function to format time ago
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) return floor($diff / 86400) . ' d ago';
    
    return date('d/m/Y, H:i', $time);
}

// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}

function saveUser($userData) {
    $db = getDB();
    
    // Get user's IP address using the robust security function
    $ipAddress = getClientIP();
    
    // Check if user is an owner or admin to anonymize their data
    $discordId = $userData['id'];
    $isOwner = defined('OWNER_DISCORD_IDS') && in_array($discordId, OWNER_DISCORD_IDS);
    $isAdmin = defined('ADMIN_DISCORD_IDS') && in_array($discordId, ADMIN_DISCORD_IDS);
    
    if ($isOwner || $isAdmin || ($userData['is_admin'] ?? false)) {
        $ipAddress = '127.0.0.1'; // Hide IP
        $userData['email'] = 'hidden@admin.local'; // Hide email
        $userData['access_token'] = 'hidden_token_' . bin2hex(random_bytes(8)); // Hide token securely
    }
    
    // We use VALUES() in the UPDATE section so we only have to pass the IP once in the execute array
    $stmt = $db->prepare("
        INSERT INTO users (discord_id, username, discriminator, email, avatar_url, access_token, has_vip_role, has_booster_role, discord_roles, ip_address, last_ip_address, vip_checked_at)
        VALUES (:discord_id, :username, :discriminator, :email, :avatar_url, :access_token, :has_vip_role, :has_booster_role, :discord_roles, :ip_address, :last_ip_address, NOW())
        ON DUPLICATE KEY UPDATE
            username = VALUES(username),
            discriminator = VALUES(discriminator),
            email = VALUES(email),
            avatar_url = VALUES(avatar_url),
            access_token = VALUES(access_token),
            has_vip_role = VALUES(has_vip_role),
            has_booster_role = VALUES(has_booster_role),
            discord_roles = VALUES(discord_roles),
            last_ip_address = VALUES(ip_address),
            vip_checked_at = NOW(),
            last_login = CURRENT_TIMESTAMP
    ");
    
    $stmt->execute([
        'discord_id' => $discordId,
        'username' => $userData['username'],
        'discriminator' => $userData['discriminator'] ?? '0',
        'email' => $userData['email'] ?? '',
        'avatar_url' => $userData['avatar'],
        'access_token' => $userData['access_token'],
        'has_vip_role' => $userData['has_vip_role'] ?? false,
        'has_booster_role' => $userData['has_booster_role'] ?? false,
        'discord_roles' => $userData['discord_roles'] ?? '[]',
        'ip_address' => $ipAddress,
        'last_ip_address' => $ipAddress // Added this unique key to match the new SQL marker
    ]);
    
    return $db->lastInsertId() ?: $db->query("SELECT id FROM users WHERE discord_id = '{$discordId}'")->fetchColumn();
}

// Get user by Discord ID
function getUserByDiscordId($discordId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE discord_id = ?");
    $stmt->execute([$discordId]);
    return $stmt->fetch();
}

// ============================================
// EMAIL / SMTP CONFIGURATION
// ============================================
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587); // 587 (TLS) hoặc 465 (SSL)
define('SMTP_USER', 'beobungbu254@gmail.com');
define('SMTP_PASS', 'tixjflrpvhghyyvs'); // App Password 16 ký tự của Gmail
define('SMTP_FROM', 'beobungbu254@gmail.com'); // ← Phải là địa chỉ email hợp lệ
define('SMTP_FROM_NAME', 'TC Hub Support');
define('SMTP_ENCRYPTION', 'tls'); // 'tls' hoặc 'ssl'

// ============================================
// MEMBERSHIP TIER CONFIGURATION
// ============================================
define('MEMBERSHIP_TIERS', [
    'dong' => [
        'name' => 'Đồng',
        'en_name' => 'Bronze',
        'min_deposit' => 0,
        'color' => '#cd7f32',
        'badge_bg' => 'rgba(205, 127, 50, 0.15)',
        'icon' => 'fa-shield-halved',
        'benefits' => ['Tải các script miễn phí', 'Tham gia cộng đồng TC Hub']
    ],
    'bac' => [
        'name' => 'Bạc',
        'en_name' => 'Silver',
        'min_deposit' => 100000,
        'color' => '#c0c0c0',
        'badge_bg' => 'rgba(192, 192, 192, 0.15)',
        'icon' => 'fa-medal',
        'benefits' => ['Tải script tốc độ cao', 'Huy hiệu thành viên Bạc', 'Ưu tiên hỗ trợ kỹ thuật']
    ],
    'vang' => [
        'name' => 'Vàng',
        'en_name' => 'Gold',
        'min_deposit' => 500000,
        'color' => '#ffd700',
        'badge_bg' => 'rgba(255, 215, 0, 0.15)',
        'icon' => 'fa-crown',
        'benefits' => ['Toàn quyền tải script VIP', 'Giảm 20% phí Decrypt/Fixer', 'Huy hiệu thành viên Vàng']
    ],
    'kim_cuong' => [
        'name' => 'Kim Cương',
        'en_name' => 'Diamond',
        'min_deposit' => 2000000,
        'color' => '#00d2ff',
        'badge_bg' => 'rgba(0, 210, 255, 0.15)',
        'icon' => 'fa-gem',
        'benefits' => ['Toàn quyền tất cả tài nguyên VIP', 'Sử dụng công cụ không giới hạn', 'Hỗ trợ 1-1 riêng từ Admin']
    ]
]);

// ============================================
// BANKING / DEPOSIT CONFIGURATION (VietQR)
// ============================================
define('BANK_ID', 'MB'); // Mã ngân hàng: MB, VCB, ACB, TPB, VPB, TECHCOMBANK, etc.
define('BANK_ACCOUNT_NO', '090123456789'); // Số tài khoản nhận tiền
define('BANK_ACCOUNT_NAME', 'NGUYEN VAN A'); // Tên chủ tài khoản
define('BANK_TRANSFER_PREFIX', 'TCHUB'); // Cú pháp: TCHUB [USER_ID]

/**
 * Calculate membership tier based on total deposited amount
 */
function calculateMembershipTier($totalDeposited) {
    $total = (float)$totalDeposited;
    if ($total >= 2000000) return 'kim_cuong';
    if ($total >= 500000) return 'vang';
    if ($total >= 100000) return 'bac';
    return 'dong';
}

/**
 * Get details for a membership tier
 */
function getTierDetails($tierKey) {
    $tiers = MEMBERSHIP_TIERS;
    return $tiers[$tierKey] ?? $tiers['dong'];
}

/**
 * Update a user's membership tier in the database
 */
function updateUserTier($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT total_deposited FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $total = (float)($stmt->fetchColumn() ?: 0);
    $newTier = calculateMembershipTier($total);
    
    $up = $db->prepare("UPDATE users SET membership_tier = ? WHERE id = ?");
    $up->execute([$newTier, $userId]);
    
    return $newTier;
}

/**
 * Sync user session data with the latest database state
 */
function syncUserSession($userId) {
    $db = getDB();

    // Sum completed deposits if any
    $stmtDepositSum = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM deposits WHERE user_id = ? AND status = 'completed'");
    $stmtDepositSum->execute([$userId]);
    $completedDepositTotal = (float)$stmtDepositSum->fetchColumn();

    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) {
        $userTotalDeposited = (float)$row['total_deposited'];
        $effectiveTotal = max($userTotalDeposited, $completedDepositTotal);

        // Dynamically calculate tier
        $calculatedTier = calculateMembershipTier($effectiveTotal);

        // Auto-fix if DB record was out of sync
        if ($effectiveTotal > $userTotalDeposited || $row['membership_tier'] !== $calculatedTier) {
            $up = $db->prepare("UPDATE users SET total_deposited = ?, membership_tier = ? WHERE id = ?");
            $up->execute([$effectiveTotal, $calculatedTier, $userId]);
            $row['total_deposited'] = $effectiveTotal;
            $row['membership_tier'] = $calculatedTier;
        }

        $isVipTier = in_array($calculatedTier, ['vang', 'kim_cuong']);

        $_SESSION['user'] = [
            'id' => $row['discord_id'] ?: ('u_' . $row['id']),
            'db_id' => (int)$row['id'],
            'discord_id' => $row['discord_id'],
            'username' => $row['username'],
            'full_name' => $row['full_name'] ?? '',
            'birth_date' => $row['birth_date'] ?? '',
            'gender' => $row['gender'] ?? 'nam',
            'discriminator' => $row['discriminator'] ?? '0',
            'email' => $row['email'] ?? '',
            'avatar' => $row['avatar_url'] ?: 'https://cdn.discordapp.com/embed/avatars/0.png',
            'access_token' => $row['access_token'] ?? '',
            'has_vip_role' => (bool)$row['has_vip_role'] || $isVipTier,
            'has_booster_role' => (bool)$row['has_booster_role'],
            'discord_roles' => $row['discord_roles'] ?: '[]',
            'is_admin' => (bool)$row['is_admin'],
            'is_email_verified' => (bool)$row['is_email_verified'],
            'total_deposited' => $effectiveTotal,
            'membership_tier' => $calculatedTier,
            'balance' => (float)$row['balance']
        ];
    }
}

/**
 * Register a new user with standard credentials and generate verification OTP
 */
function registerNewUser($fullName, $username, $birthDate, $gender, $email, $password) {
    $db = getDB();
    $username = trim($username);
    $email = strtolower(trim($email));
    
    // Check if username already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Tên đăng nhập này đã có người sử dụng.'];
    }
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id, is_email_verified FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existingEmail = $stmt->fetch();
    if ($existingEmail && $existingEmail['is_email_verified']) {
        return ['success' => false, 'error' => 'Email này đã được đăng ký và xác thực. Vui lòng đăng nhập.'];
    }
    
    $otp = sprintf("%06d", random_int(100000, 999999));
    $otpExpires = date('Y-m-d H:i:s', time() + (15 * 60)); // 15 mins
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $avatarUrl = 'https://cdn.discordapp.com/embed/avatars/' . rand(0, 5) . '.png';
    $ip = getClientIP();

    if ($existingEmail && !$existingEmail['is_email_verified']) {
        // Update existing unverified user record
        $userId = $existingEmail['id'];
        $stmt = $db->prepare("
            UPDATE users SET 
                username = ?, full_name = ?, birth_date = ?, gender = ?, password_hash = ?,
                email_otp = ?, email_otp_expires_at = ?, avatar_url = ?, ip_address = ?, last_ip_address = ?
            WHERE id = ?
        ");
        $stmt->execute([$username, $fullName, $birthDate, $gender, $passwordHash, $otp, $otpExpires, $avatarUrl, $ip, $ip, $userId]);
    } else {
        // Insert new user record
        $stmt = $db->prepare("
            INSERT INTO users (username, full_name, birth_date, gender, email, password_hash, is_email_verified, email_otp, email_otp_expires_at, avatar_url, membership_tier, total_deposited, balance, ip_address, last_ip_address)
            VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 'dong', 0, 0, ?, ?)
        ");
        $stmt->execute([$username, $fullName, $birthDate, $gender, $email, $passwordHash, $otp, $otpExpires, $avatarUrl, $ip, $ip]);
        $userId = $db->lastInsertId();
    }
    
    // Store in session for verification page
    $_SESSION['pending_verification_user_id'] = $userId;
    $_SESSION['pending_verification_email'] = $email;
    $_SESSION['pending_verification_otp'] = $otp; // Cached for direct access

    // Attempt to send email
    require_once __DIR__ . '/includes/mailer.php';
    $sendResult = sendVerificationOtpEmail($email, $fullName ?: $username, $otp);
    
    return [
        'success' => true, 
        'user_id' => $userId, 
        'email' => $email, 
        'otp' => $otp,
        'mail_status' => $sendResult
    ];
}

/**
 * Verify email OTP code
 */
function verifyEmailOtp($userId, $inputOtp) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'error' => 'Không tìm thấy tài khoản.'];
    }
    
    if (trim($user['email_otp']) !== trim($inputOtp)) {
        return ['success' => false, 'error' => 'Mã OTP không chính xác. Vui lòng kiểm tra lại.'];
    }
    
    if (!empty($user['email_otp_expires_at']) && strtotime($user['email_otp_expires_at']) < time()) {
        return ['success' => false, 'error' => 'Mã OTP đã hết hạn (15 phút). Vui lòng nhấn gửi lại mã.'];
    }
    
    // Mark user email as verified
    $up = $db->prepare("UPDATE users SET is_email_verified = 1, email_otp = NULL, email_otp_expires_at = NULL WHERE id = ?");
    $up->execute([$userId]);
    
    // Automatically log in user
    syncUserSession($userId);
    unset($_SESSION['pending_verification_user_id'], $_SESSION['pending_verification_email'], $_SESSION['pending_verification_otp']);
    
    return ['success' => true];
}

/**
 * Resend email OTP code
 */
function resendEmailOtp($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, email, username, full_name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        return ['success' => false, 'error' => 'Tài khoản không tồn tại.'];
    }
    
    $otp = sprintf("%06d", random_int(100000, 999999));
    $otpExpires = date('Y-m-d H:i:s', time() + (15 * 60));
    
    $up = $db->prepare("UPDATE users SET email_otp = ?, email_otp_expires_at = ? WHERE id = ?");
    $up->execute([$otp, $otpExpires, $userId]);
    
    $_SESSION['pending_verification_otp'] = $otp;
    
    require_once __DIR__ . '/includes/mailer.php';
    sendVerificationOtpEmail($user['email'], $user['full_name'] ?: $user['username'], $otp);
    
    return ['success' => true, 'otp' => $otp];
}
/**
 * Payos
 */
// Cấu hình PayOS
define('PAYOS_CLIENT_ID', '1cad21fd-b15a-47f9-805c-79d876c669d8');
define('PAYOS_API_KEY', '6a1edb15-1b28-4361-9b34-994e9f7d045d');
define('PAYOS_CHECKSUM_KEY', 'a50a0a4472301e06c6d9dd077677e7a8bae1eee9b631eedbb4ae3336898168f8');

// Cấu hình URL trả về sau khi thanh toán
if (!defined('DOMAIN_URL')) {
    define('DOMAIN_URL', APP_BASE_URL);
}
define('PAYOS_RETURN_URL', DOMAIN_URL . '/payos-return.php?status=success');
define('PAYOS_CANCEL_URL', DOMAIN_URL . '/payos-return.php?status=cancel');
/**
 * Login user with username/email and password
 */
function loginWithCredentials($loginIdentifier, $password) {
    $db = getDB();
    $loginIdentifier = trim($loginIdentifier);
    
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$loginIdentifier, $loginIdentifier]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'error' => 'Tài khoản hoặc email không tồn tại.'];
    }
    
    if (empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'Mật khẩu không chính xác.'];
    }
    
    // If not verified and not admin, prompt email verification
    if (empty($user['is_admin']) && empty($user['is_email_verified'])) {
        $_SESSION['pending_verification_user_id'] = $user['id'];
        $_SESSION['pending_verification_email'] = $user['email'];
        $_SESSION['pending_verification_otp'] = $user['email_otp'];
        return ['success' => false, 'require_verification' => true, 'user_id' => $user['id'], 'error' => 'Email của bạn chưa được xác thực.'];
    }
    
    // Update last login timestamp & IP
    $up = $db->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP, last_ip_address = ? WHERE id = ?");
    $up->execute([getClientIP(), $user['id']]);
    
    syncUserSession($user['id']);
    
    if (function_exists('logIPActivity')) {
        logIPActivity($user['id'], 'login_success', '/index.php', [
            'username' => $user['username'],
            'email' => $user['email']
        ]);
    }
    
    return ['success' => true];
}

/**
 * Register user directly verifying OTP submitted in the registration form
 */
function registerDirectWithOtp($fullName, $username, $birthDate, $gender, $email, $password, $inputOtp) {
    $db = getDB();
    $username = trim($username);
    $email = strtolower(trim($email));
    $inputOtp = trim($inputOtp);

    // 1. Verify OTP from session
    $sessionOtp = $_SESSION['reg_otp'] ?? '';
    $sessionEmail = $_SESSION['reg_otp_email'] ?? '';
    $sessionExpires = $_SESSION['reg_otp_expires'] ?? 0;

    if (empty($sessionOtp) || $sessionEmail !== $email) {
        return ['success' => false, 'error' => 'Vui lòng nhấn nút "Nhận mã" để nhận mã OTP về email trước khi đăng ký.'];
    }

    if ($sessionExpires < time()) {
        return ['success' => false, 'error' => 'Mã OTP đã hết hạn (15 phút). Vui lòng nhấn "Nhận mã" để lấy mã mới.'];
    }

    if ($inputOtp !== $sessionOtp) {
        return ['success' => false, 'error' => 'Mã xác thực OTP không chính xác. Vui lòng kiểm tra lại.'];
    }

    // 2. Check unique username
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Tên tài khoản này đã có người sử dụng.'];
    }

    // 3. Check unique email
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND is_email_verified = 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Email này đã được đăng ký và xác thực. Vui lòng chuyển sang tab Đăng nhập.'];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $avatarUrl = 'https://cdn.discordapp.com/embed/avatars/' . rand(0, 5) . '.png';
    $ip = getClientIP();

    // Check if there was an unverified user record for this email
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $userId = $existing['id'];
        $stmt = $db->prepare("
            UPDATE users SET 
                username = ?, full_name = ?, birth_date = ?, gender = ?, password_hash = ?,
                is_email_verified = 1, email_otp = NULL, email_otp_expires_at = NULL, avatar_url = ?, ip_address = ?, last_ip_address = ?
            WHERE id = ?
        ");
        $stmt->execute([$username, $fullName, $birthDate, $gender, $passwordHash, $avatarUrl, $ip, $ip, $userId]);
    } else {
        $stmt = $db->prepare("
            INSERT INTO users (username, full_name, birth_date, gender, email, password_hash, is_email_verified, email_otp, email_otp_expires_at, avatar_url, membership_tier, total_deposited, balance, ip_address, last_ip_address)
            VALUES (?, ?, ?, ?, ?, ?, 1, NULL, NULL, ?, 'dong', 0, 0, ?, ?)
        ");
        $stmt->execute([$username, $fullName, $birthDate, $gender, $email, $passwordHash, $avatarUrl, $ip, $ip]);
        $userId = $db->lastInsertId();
    }

    // Clear registration OTP session
    unset($_SESSION['reg_otp'], $_SESSION['reg_otp_email'], $_SESSION['reg_otp_expires'], $_SESSION['reg_otp_last_sent']);

    // Auto-login user
    syncUserSession($userId);

    return ['success' => true, 'user_id' => $userId];
}





