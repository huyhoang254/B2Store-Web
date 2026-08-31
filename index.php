<?php
require_once 'config.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user']);

$loginError = '';
$registerError = '';
$activeTab = $_GET['tab'] ?? 'login';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $loginIdentifier = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $activeTab = 'login';
        
        if (empty($loginIdentifier) || empty($password)) {
            $loginError = 'Vui lòng nhập đầy đủ tài khoản/email và mật khẩu.';
        } else {
            // Standard database login
            $result = loginWithCredentials($loginIdentifier, $password);
            if ($result['success']) {
                header('Location: dashboard.php');
                exit;
            } elseif (!empty($result['require_verification'])) {
                header('Location: verify-email.php');
                exit;
            } else {
                // Fallback basic preset accounts
                $basicResult = loginBasicUser($loginIdentifier, $password);
                if ($basicResult['success']) {
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $loginError = $result['error'] ?? 'Tài khoản hoặc mật khẩu không chính xác.';
                }
            }
        }
    } elseif ($action === 'register') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $birthDate = trim($_POST['birth_date'] ?? '');
        $gender = trim($_POST['gender'] ?? 'nam');
        $email = trim($_POST['email'] ?? '');
        $otp = trim($_POST['otp'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $activeTab = 'register';

        if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
            $registerError = 'Vui lòng điền đầy đủ các thông tin bắt buộc.';
        } elseif (empty($otp)) {
            $registerError = 'Vui lòng nhấn "Nhận mã" và nhập mã OTP xác thực.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $registerError = 'Địa chỉ email không hợp lệ.';
        } elseif (strlen($password) < 6) {
            $registerError = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $registerError = 'Xác nhận mật khẩu không khớp.';
        } elseif (!in_array($gender, ['nam', 'nu', 'khac'])) {
            $registerError = 'Giới tính không hợp lệ.';
        } else {
            $res = registerDirectWithOtp($fullName, $username, $birthDate, $gender, $email, $password, $otp);
            if ($res['success']) {
                header('Location: dashboard.php');
                exit;
            } else {
                $registerError = $res['error'] ?? 'Đăng ký không thành công.';
            }
        }
    }
}

// Redirect to dashboard if already logged in
if ($isLoggedIn) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TC Hub - Đăng nhập & Đăng ký</title>
    <meta name="description" content="Tc Hub is your trusted source for high-quality, premium FiveM resources designed to elevate your server.">
    <meta name="dmca-site-verification" content="VHRIWFRvdWFpL3dSaXVVN015VEtvQT090" />

    <!-- Open Graph / Discord Embed -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://tchub.shop/">
    <meta property="og:title" content="TC Hub - Premium Scripts &amp; Leaks">
    <meta property="og:description" content="Tc Hub is your trusted source for high-quality, premium FiveM resources designed to elevate your server.">
    <meta property="og:image" content="https://tchub.shop/thumbnail.png">
    <meta property="og:site_name" content="TC Hub">

    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/theme.css?v=<?php echo time(); ?>">
    <script>
        (function() {
            var t = localStorage.getItem('tcTheme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <style>
        .auth-card-wide {
            max-width: 480px;
            width: 100%;
            padding: 30px 28px;
            border-radius: 20px;
            background: rgba(10, 10, 15, 0.88);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
            z-index: 10;
        }

        .auth-switch-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 22px;
            gap: 4px;
        }

        .auth-tab-btn {
            flex: 1;
            padding: 9px 12px;
            border: none;
            background: transparent;
            color: #94a3b8;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.25s ease;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .auth-tab-btn.active {
            background: #ffffff;
            color: #000;
            box-shadow: 0 4px 12px rgba(255,255,255,0.3);
        }

        .auth-tab-pane {
            display: none;
            animation: fadeInTab 0.3s ease forwards;
        }

        .auth-tab-pane.active {
            display: block;
        }

        @keyframes fadeInTab {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .form-group {
            margin-bottom: 13px;
            text-align: left;
        }

        .form-group label {
            display: block;
            font-size: 0.78rem;
            color: #94a3b8;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-control-input, .form-control-select {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 8px;
            color: #fff;
            padding: 10px 12px;
            font-size: 0.88rem;
            outline: none;
            transition: border-color 0.2s;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-control-input:focus, .form-control-select:focus {
            border-color: #ffffff;
        }

        .form-control-select option {
            background: #161b22;
            color: #fff;
        }

        .btn-send-otp {
            background: #ffffff;
            color: #000;
            border: none;
            border-radius: 8px;
            padding: 0 14px;
            font-weight: 600;
            font-size: 0.82rem;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            font-family: inherit;
            flex-shrink: 0;
        }

        .btn-send-otp:hover:not(:disabled) {
            background: #e0e0e0;
            color: #fff;
        }

        .btn-send-otp:disabled {
            background: rgba(255, 255, 255, 0.1);
            color: #64748b;
            cursor: not-allowed;
        }

        .btn-auth-submit {
            width: 100%;
            background: #ffffff;
            color: #000;
            border: none;
            border-radius: 8px;
            padding: 11px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s, transform 0.1s;
            margin-top: 6px;
        }

        .btn-auth-submit:hover {
            background: #e0e0e0;
            color: #fff;
        }

        .login-divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 16px 0 12px;
            color: #64748b;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .login-divider::before, .login-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .login-divider:not(:empty)::before { margin-right: .75em; }
        .login-divider:not(:empty)::after { margin-left: .75em; }

        .auth-alert {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            padding: 9px 12px;
            border-radius: 6px;
            font-size: 0.82rem;
            margin-bottom: 14px;
            text-align: left;
        }

        .credentials-hint {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 12px;
            text-align: center;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 6px;
            padding: 6px 10px;
            border: 1px dashed rgba(255, 255, 255, 0.07);
        }
    </style>
</head>
<body>
    <?php if (!$isLoggedIn): ?>
    <canvas id="stars-canvas" class="stars-canvas"></canvas>
    <div class="grid-overlay"></div>

    <div class="login-container">
        <div class="login-card auth-card-wide">
            <div class="logo-container" style="margin-bottom: 16px;">
                <div class="logo-icon-box" style="width: 46px; height: 46px; margin: 0 auto 8px;">
                    <img src="gifpic.gif" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
                </div>
                <h1 class="logo" style="font-size: 1.4rem;">TC HUB</h1>
                <div class="logo-underline"></div>
            </div>

            <!-- Tab Switchers -->
            <div class="auth-switch-tabs">
                <button type="button" class="auth-tab-btn <?php echo $activeTab === 'login' ? 'active' : ''; ?>" onclick="switchAuthTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </button>
                <button type="button" class="auth-tab-btn <?php echo $activeTab === 'register' ? 'active' : ''; ?>" onclick="switchAuthTab('register')">
                    <i class="fas fa-user-plus"></i> Đăng ký
                </button>
            </div>

            <!-- TAB 1: LOGIN -->
            <div id="tab-login" class="auth-tab-pane <?php echo $activeTab === 'login' ? 'active' : ''; ?>">
                <?php if (!empty($loginError)): ?>
                    <div class="auth-alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($loginError); ?>
                    </div>
                <?php endif; ?>

                <?php if (defined('ENABLE_DISCORD_LOGIN') && ENABLE_DISCORD_LOGIN): ?>
                    <a href="auth.php" class="discord-btn" style="margin-bottom: 12px;">
                        <i class="fab fa-discord"></i> Đăng nhập bằng Discord
                    </a>
                <?php endif; ?>

                <?php if (defined('ENABLE_BASIC_LOGIN') && ENABLE_BASIC_LOGIN): ?>
                    <?php if (defined('ENABLE_DISCORD_LOGIN') && ENABLE_DISCORD_LOGIN): ?>
                        <div class="login-divider">Hoặc tài khoản TC Hub</div>
                    <?php endif; ?>

                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="login">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Tài khoản hoặc Email</label>
                            <input type="text" name="username" class="form-control-input" placeholder="Tên đăng nhập hoặc email" required autofocus>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Mật khẩu</label>
                            <input type="password" name="password" class="form-control-input" placeholder="Nhập mật khẩu" required>
                        </div>
                        <button type="submit" class="btn-auth-submit">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập ngay
                        </button>
                    </form>

                    <!-- <div class="credentials-hint">
                        🔑 <strong>Tài khoản mẫu:</strong> Admin: <code>admin</code> / <code>admin123</code> &bull; Member: <code>member</code> / <code>member123</code>
                    </div> -->
                <?php endif; ?>
            </div>

            <!-- TAB 2: REGISTER -->
            <div id="tab-register" class="auth-tab-pane <?php echo $activeTab === 'register' ? 'active' : ''; ?>">
                <?php if (!empty($registerError)): ?>
                    <div class="auth-alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($registerError); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Họ và tên</label>
                        <input type="text" name="full_name" id="regFullName" class="form-control-input" placeholder="Nguyễn Văn A" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Tên tài khoản</label>
                            <input type="text" name="username" class="form-control-input" placeholder="nguyenvana" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-venus-mars"></i> Giới tính</label>
                            <select name="gender" class="form-control-select">
                                <option value="nam" <?php echo (($_POST['gender'] ?? '') === 'nam') ? 'selected' : ''; ?>>Nam</option>
                                <option value="nu" <?php echo (($_POST['gender'] ?? '') === 'nu') ? 'selected' : ''; ?>>Nữ</option>
                                <option value="khac" <?php echo (($_POST['gender'] ?? '') === 'khac') ? 'selected' : ''; ?>>Khác</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Ngày tháng năm sinh</label>
                        <input type="date" name="birth_date" class="form-control-input" value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>" required>
                    </div>

                    <!-- Email with Nhận Mã button -->
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email & Nhận mã OTP</label>
                        <div style="display: flex; gap: 8px;">
                            <input type="email" name="email" id="regEmail" class="form-control-input" placeholder="email@gmail.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            <button type="button" id="btnSendOtp" class="btn-send-otp" onclick="sendRegisterOtp()">
                                <i class="fas fa-paper-plane"></i> <span id="btnSendOtpText">Nhận mã</span>
                            </button>
                        </div>
                        <div id="otpNotice" style="display: none; font-size: 0.78rem; margin-top: 5px; color: #10b981;"></div>
                    </div>

                    <!-- OTP Input Field -->
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Mã xác thực OTP (6 số)</label>
                        <input type="text" name="otp" id="regOtp" class="form-control-input" placeholder="Nhập mã 6 số gửi về email" maxlength="6" pattern="\d{6}" required autocomplete="off">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Mật khẩu</label>
                            <input type="password" name="password" class="form-control-input" placeholder="Ít nhất 6 ký tự" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-check-double"></i> Nhập lại</label>
                            <input type="password" name="confirm_password" class="form-control-input" placeholder="Xác nhận mật khẩu" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-auth-submit">
                        <i class="fas fa-user-plus"></i> Xác nhận & Hoàn tất Đăng ký
                    </button>
                </form>
            </div>

            <div class="features" style="margin-top: 20px;">
                <div class="feature">
                    <i class="fas fa-shield-alt"></i>
                    <span>Secure</span>
                </div>
                <div class="feature">
                    <i class="fas fa-bolt"></i>
                    <span>Fast</span>
                </div>
                <div class="feature">
                    <i class="fas fa-star"></i>
                    <span>Premium</span>
                </div>
            </div>

            <div class="login-legal" style="margin-top: 15px;">
                <a href="mentions-legales.php">Legal Notice</a>
            </div>
        </div>
    </div>

    <script>
    function switchAuthTab(tabName) {
        document.querySelectorAll('.auth-tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.auth-tab-pane').forEach(pane => pane.classList.remove('active'));

        if (tabName === 'login') {
            document.querySelectorAll('.auth-tab-btn')[0].classList.add('active');
            document.getElementById('tab-login').classList.add('active');
        } else {
            document.querySelectorAll('.auth-tab-btn')[1].classList.add('active');
            document.getElementById('tab-register').classList.add('active');
        }
    }

    let otpCountdownInterval = null;

    function sendRegisterOtp() {
        const emailInput = document.getElementById('regEmail');
        const fullNameInput = document.getElementById('regFullName');
        const btn = document.getElementById('btnSendOtp');
        const btnText = document.getElementById('btnSendOtpText');
        const notice = document.getElementById('otpNotice');

        const email = emailInput ? emailInput.value.trim() : '';
        const fullName = fullNameInput ? fullNameInput.value.trim() : '';

        if (!email) {
            alert('Vui lòng nhập địa chỉ email của bạn trước khi nhận mã OTP.');
            if (emailInput) emailInput.focus();
            return;
        }

        btn.disabled = true;
        btnText.innerText = 'Đang gửi...';

        const formData = new FormData();
        formData.append('email', email);
        formData.append('full_name', fullName);

        fetch('api/send-registration-otp.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                notice.style.display = 'block';
                notice.style.color = '#10b981';
                let msg = data.message || 'Mã OTP đã được gửi đến email của bạn!';
                if (data.debug_otp) {
                    msg += ` (Mã OTP: ${data.debug_otp})`;
                }
                notice.innerText = msg;

                // Focus OTP input
                const otpInput = document.getElementById('regOtp');
                if (otpInput) otpInput.focus();

                // Start 60s countdown
                startOtpCountdown(60);
            } else {
                notice.style.display = 'block';
                notice.style.color = '#f87171';
                notice.innerText = data.error || 'Không thể gửi mã OTP.';
                
                if (data.cooldown_remaining) {
                    startOtpCountdown(data.cooldown_remaining);
                } else {
                    btn.disabled = false;
                    btnText.innerText = 'Nhận mã';
                }
            }
        })
        .catch(err => {
            console.error(err);
            btn.disabled = false;
            btnText.innerText = 'Nhận mã';
            alert('Có lỗi xảy ra khi kết nối máy chủ. Vui lòng thử lại.');
        });
    }

    function startOtpCountdown(seconds) {
        const btn = document.getElementById('btnSendOtp');
        const btnText = document.getElementById('btnSendOtpText');
        btn.disabled = true;

        if (otpCountdownInterval) clearInterval(otpCountdownInterval);

        let remaining = seconds;
        btnText.innerText = `Gửi lại (${remaining}s)`;

        otpCountdownInterval = setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                clearInterval(otpCountdownInterval);
                btn.disabled = false;
                btnText.innerText = 'Nhận mã';
            } else {
                btnText.innerText = `Gửi lại (${remaining}s)`;
            }
        }, 1000);
    }
    </script>
    <?php endif; ?>

    <?php include 'includes/dmca-badge.php'; ?>
    <?php include 'includes/dmca-footer.php'; ?>

    <script src="js/script.js?v=<?php echo time(); ?>"></script>
    <?php if (!$isLoggedIn): ?>
    <script>
    // Star particle animation for login page
    (function() {
        const canvas = document.getElementById('stars-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');

        function resize() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        resize();
        window.addEventListener('resize', resize);

        const stars = Array.from({ length: 100 }, () => ({
            x: Math.random() * window.innerWidth,
            y: window.innerHeight + Math.random() * 500, // start below the screen
            r: Math.random() * 1.8 + 0.4,
            alpha: Math.random() * 0.5 + 0.2,
            fadeSpeed: Math.random() * 0.004 + 0.002,
            fadeDir: Math.random() > 0.5 ? 1 : -1,
            dx: (Math.random() - 0.5) * 0.15,         // tiny horizontal wobble
            dy: -(Math.random() * 0.5 + 0.2)          // always upward
        }));

        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            stars.forEach(s => {
                // Move
                s.x += s.dx;
                s.y += s.dy;

                // Wrap: off the top → reappear at bottom
                if (s.y < -2) {
                    s.y = canvas.height + 2;
                    s.x = Math.random() * canvas.width;
                }
                // Minor horizontal wrap
                if (s.x < -2) s.x = canvas.width + 2;
                if (s.x > canvas.width + 2) s.x = -2;

                // Twinkle
                s.alpha += s.fadeSpeed * s.fadeDir;
                if (s.alpha > 0.85 || s.alpha < 0.1) s.fadeDir *= -1;

                ctx.beginPath();
                ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                // Alternate between amber tones for a natural starfield look
                const colors = ['245, 158, 11', '251, 191, 36', '255, 255, 255', '254, 243, 199'];
                const colorIdx = Math.floor((s.x * s.y) % colors.length);
                ctx.fillStyle = `rgba(${colors[Math.abs(colorIdx)]}, ${s.alpha})`;
                ctx.fill();
            });
            requestAnimationFrame(draw);
        }
        draw();
    })();
    </script>
    <?php endif; ?>
</body>
</html>


