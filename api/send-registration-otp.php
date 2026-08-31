<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Phương thức không hợp lệ.']);
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$fullName = trim($_POST['full_name'] ?? '');

if (empty($email)) {
    echo json_encode(['success' => false, 'error' => 'Vui lòng nhập địa chỉ email trước khi nhận mã.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Địa chỉ email không đúng định dạng.']);
    exit;
}

$db = getDB();

// Check if email is already registered and verified
$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND is_email_verified = 1");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Email này đã được đăng ký trên hệ thống. Vui lòng chuyển sang tab Đăng nhập.']);
    exit;
}

// 60-second cooldown check
$lastSent = $_SESSION['reg_otp_last_sent'] ?? 0;
$timeSinceLast = time() - $lastSent;
if ($timeSinceLast < 60) {
    $remaining = 60 - $timeSinceLast;
    echo json_encode([
        'success' => false,
        'error' => "Vui lòng đợi {$remaining} giây nữa trước khi yêu cầu mã mới.",
        'cooldown_remaining' => $remaining
    ]);
    exit;
}

// Generate new 6-digit OTP
$otp = sprintf("%06d", random_int(100000, 999999));
$_SESSION['reg_otp'] = $otp;
$_SESSION['reg_otp_email'] = $email;
$_SESSION['reg_otp_expires'] = time() + (15 * 60); // 15 mins
$_SESSION['reg_otp_last_sent'] = time();

// Send email via mailer
require_once __DIR__ . '/../includes/mailer.php';
$mailRes = sendVerificationOtpEmail($email, $fullName ?: 'Bạn', $otp);

echo json_encode([
    'success' => true,
    'message' => 'Mã xác thực OTP đã được gửi đến email của bạn!',
    // 'debug_otp' => $otp, // Useful for local testing/dev
    'mail_status' => $mailRes
]);
exit;
