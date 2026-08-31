<?php
require_once 'config.php';

// If already logged in and verified, redirect to dashboard
if (isset($_SESSION['user']) && !empty($_SESSION['user']['is_email_verified'])) {
    header('Location: dashboard.php');
    exit;
}

$userId = $_SESSION['pending_verification_user_id'] ?? null;
$userEmail = $_SESSION['pending_verification_email'] ?? '';
$cachedOtp = $_SESSION['pending_verification_otp'] ?? '';

if (!$userId) {
    // If no pending user in session, redirect to login
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// Handle OTP submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'verify') {
        $otp = trim($_POST['otp'] ?? '');
        if (empty($otp)) {
            $error = 'Vui lòng nhập mã xác thực OTP 6 số.';
        } else {
            $res = verifyEmailOtp($userId, $otp);
            if ($res['success']) {
                header('Location: dashboard.php');
                exit;
            } else {
                $error = $res['error'] ?? 'Xác thực không thành công.';
            }
        }
    } elseif ($action === 'resend') {
        $res = resendEmailOtp($userId);
        if ($res['success']) {
            $success = 'Đã gửi lại mã OTP mới về email của bạn.';
            $cachedOtp = $res['otp'];
        } else {
            $error = $res['error'] ?? 'Không thể gửi lại mã.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác thực Email - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="icon.ico">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .verify-card {
            background: rgba(10, 10, 15, 0.88);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 35px 30px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
            z-index: 10;
        }
        .otp-input-field {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255,255,255,0.4);
            border-radius: 10px;
            color: #ffffff;
            padding: 14px;
            font-size: 1.8rem;
            letter-spacing: 12px;
            text-align: center;
            outline: none;
            font-family: monospace;
            font-weight: 700;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .otp-input-field:focus {
            border-color: #ffffff;
            box-shadow: 0 0 15px rgba(255,255,255,0.3);
        }
        .btn-verify-submit {
            width: 100%;
            background: #ffffff;
            color: #000;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s, transform 0.1s;
            margin-top: 15px;
        }
        .btn-verify-submit:hover {
            background: #e0e0e0;
            color: #fff;
        }
        .resend-box {
            margin-top: 20px;
            font-size: 0.85rem;
            color: #94a3b8;
        }
        .btn-resend-link {
            background: none;
            border: none;
            color: #ffffff;
            cursor: pointer;
            font-weight: 500;
            text-decoration: underline;
            padding: 0;
            font-family: inherit;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 18px;
            text-align: left;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #6ee7b7;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 18px;
            text-align: left;
        }
        .debug-otp-card {
            background: rgba(255,255,255,0.08);
            border: 1px dashed rgba(255,255,255,0.35);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.8rem;
            color: #ffffff;
            margin-top: 20px;
            text-align: center;
        }
    </style>
    <link rel="stylesheet" href="css/theme.css?v=1">
    <script>(function(){var t=localStorage.getItem('tcTheme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script></head>
<body>
    <canvas id="stars-canvas" class="stars-canvas"></canvas>
    <div class="grid-overlay"></div>

    <div class="login-container">
        <div class="verify-card">
            <div style="font-size: 40px; color: #ffffff; margin-bottom: 15px;">
                <i class="fas fa-envelope-open-text"></i>
            </div>

            <h2 class="login-title" style="font-size: 1.3rem;">Xác thực Email</h2>
            <p class="login-subtitle" style="font-size: 0.85rem; margin-bottom: 20px;">
                Mã xác thực 6 số đã được gửi đến:<br>
                <strong style="color: #fff;"><?php echo htmlspecialchars($userEmail); ?></strong>
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="verify-email.php">
                <input type="hidden" name="action" value="verify">
                <div style="margin-bottom: 10px;">
                    <input type="text" name="otp" class="otp-input-field" maxlength="6" placeholder="------" pattern="\d{6}" required autofocus autocomplete="one-time-code">
                </div>
                <button type="submit" class="btn-verify-submit">
                    <i class="fas fa-check"></i> Xác nhận & Hoàn tất
                </button>
            </form>

            <form method="POST" action="verify-email.php" class="resend-box">
                <input type="hidden" name="action" value="resend">
                Không nhận được mã? <button type="submit" class="btn-resend-link">Gửi lại mã OTP</button>
            </form>

            <?php if (!empty($cachedOtp)): ?>
                <div class="debug-otp-card">
                    <i class="fas fa-key"></i> <strong>Mã OTP của bạn:</strong> <code><?php echo htmlspecialchars($cachedOtp); ?></code>
                </div>
            <?php endif; ?>

            <div style="margin-top: 15px;">
                <a href="index.php" style="font-size: 0.8rem; color: #64748b; text-decoration: none;">&larr; Quay lại Đăng nhập</a>
            </div>
        </div>
    </div>

    <script src="js/script.js?v=<?php echo time(); ?>"></script>
    <script>
    (function() {
        const canvas = document.getElementById('stars-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        function resize() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
        resize();
        window.addEventListener('resize', resize);
        const stars = Array.from({ length: 70 }, () => ({
            x: Math.random() * window.innerWidth,
            y: window.innerHeight + Math.random() * 500,
            r: Math.random() * 1.6 + 0.4,
            alpha: Math.random() * 0.5 + 0.2,
            fadeSpeed: Math.random() * 0.004 + 0.002,
            fadeDir: Math.random() > 0.5 ? 1 : -1,
            dx: (Math.random() - 0.5) * 0.15,
            dy: -(Math.random() * 0.5 + 0.2)
        }));
        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            stars.forEach(s => {
                s.x += s.dx; s.y += s.dy;
                if (s.y < -2) { s.y = canvas.height + 2; s.x = Math.random() * canvas.width; }
                if (s.x < -2) s.x = canvas.width + 2;
                if (s.x > canvas.width + 2) s.x = -2;
                s.alpha += s.fadeSpeed * s.fadeDir;
                if (s.alpha > 0.85 || s.alpha < 0.1) s.fadeDir *= -1;
                ctx.beginPath();
                ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${s.alpha})`;
                ctx.fill();
            });
            requestAnimationFrame(draw);
        }
        draw();
    })();
    </script>
</body>
</html>


