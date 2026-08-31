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
                $loginError = $result['error'] ?? 'Tài khoản hoặc mật khẩu không chính xác.';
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
    <meta name="description" content="TC Hub is your trusted source for high-quality, premium FiveM resources designed to elevate your server.">
    <meta name="dmca-site-verification" content="VHRIWFRvdWFpL3dSaXVVN015VEtvQT090" />

    <!-- Open Graph / Discord Embed -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://tchub.shop/">
    <meta property="og:title" content="TC Hub - Premium Scripts &amp; Leaks">
    <meta property="og:description" content="TC Hub is your trusted source for high-quality, premium FiveM resources designed to elevate your server.">
    <meta property="og:image" content="https://tchub.shop/thumbnail.png">
    <meta property="og:site_name" content="TC Hub">

    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/theme.css?v=<?php echo time(); ?>">
    <script>
        (function() {
            var t = localStorage.getItem('tcTheme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <style>
        :root {
            --auth-primary: #3b82f6;
            --auth-primary-hover: #2563eb;
            --auth-accent-glow: rgba(59, 130, 246, 0.25);
            --auth-bg-card: rgba(13, 17, 23, 0.88);
            --auth-border: rgba(255, 255, 255, 0.1);
            --auth-input-bg: rgba(255, 255, 255, 0.04);
            --auth-input-focus-border: #60a5fa;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #090c10;
            color: #f0f6fc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            position: relative;
            overflow-x: hidden;
        }

        /* Central Login Wrapper: centers auth card vertically & horizontally */
        .login-main-wrapper {
            flex: 1 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 50px 16px 60px;
            width: 100%;
            box-sizing: border-box;
            position: relative;
            z-index: 10;
        }

        .auth-container {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }

        .site-footer {
            flex-shrink: 0;
            width: 100%;
            position: relative;
            z-index: 10;
            margin-top: auto;
        }

        .auth-card {
            background: var(--auth-bg-card);
            border: 1px solid var(--auth-border);
            border-radius: 20px;
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            padding: 34px 30px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65), 0 0 40px rgba(59, 130, 246, 0.08);
            transition: all 0.3s ease;
        }

        /* Header / Logo */
        .auth-brand {
            text-align: center;
            margin-bottom: 24px;
        }

        .auth-brand-logo {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            margin: 0 auto 12px;
            padding: 3px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.02));
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 13px;
        }

        .auth-brand-title {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            margin: 0 0 4px;
            background: linear-gradient(135deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .auth-brand-subtitle {
            font-size: 0.85rem;
            color: #8b949e;
            margin: 0;
        }

        /* Tabs */
        .auth-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 22px;
            gap: 4px;
        }

        .auth-tab-item {
            flex: 1;
            padding: 10px 14px;
            border: none;
            background: transparent;
            color: #8b949e;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.25s ease;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .auth-tab-item:hover {
            color: #f0f6fc;
        }

        .auth-tab-item.active {
            background: #ffffff;
            color: #0d1117;
            box-shadow: 0 4px 14px rgba(255, 255, 255, 0.2);
        }

        /* Tab Content */
        .auth-pane {
            display: none;
            animation: paneFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .auth-pane.active {
            display: block;
        }

        @keyframes paneFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 16px;
            text-align: left;
        }

        .form-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: #c9d1d9;
            margin-bottom: 7px;
        }

        .form-label .required {
            color: #f87171;
            margin-left: 2px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 14px;
            color: #8b949e;
            font-size: 0.9rem;
            pointer-events: none;
            transition: color 0.2s;
        }

        .input-control {
            width: 100%;
            background: var(--auth-input-bg);
            border: 1px solid var(--auth-border);
            border-radius: 10px;
            color: #f0f6fc;
            padding: 12px 14px 12px 40px;
            font-size: 0.9rem;
            outline: none;
            transition: all 0.2s ease;
            box-sizing: border-box;
            font-family: inherit;
        }

        .input-control.has-toggle {
            padding-right: 42px;
        }

        .input-control:focus {
            background: rgba(255, 255, 255, 0.07);
            border-color: var(--auth-input-focus-border);
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.18);
        }

        .input-control:focus + .input-icon-left,
        .input-wrapper:focus-within .input-icon-left {
            color: var(--auth-input-focus-border);
        }

        .btn-toggle-password {
            position: absolute;
            right: 12px;
            background: transparent;
            border: none;
            color: #8b949e;
            cursor: pointer;
            padding: 6px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: color 0.2s;
        }

        .btn-toggle-password:hover {
            color: #f0f6fc;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        select.input-control {
            appearance: none;
            -webkit-appearance: none;
            padding-left: 40px;
            cursor: pointer;
        }

        select.input-control option {
            background: #161b22;
            color: #f0f6fc;
        }

        /* Flex OTP Row */
        .otp-input-row {
            display: flex;
            gap: 10px;
        }

        .otp-input-row .input-wrapper {
            flex: 1;
        }

        .btn-get-otp {
            background: #ffffff;
            color: #0d1117;
            border: none;
            border-radius: 10px;
            padding: 0 16px;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            font-family: inherit;
            flex-shrink: 0;
        }

        .btn-get-otp:hover:not(:disabled) {
            background: #e2e8f0;
            transform: translateY(-1px);
        }

        .btn-get-otp:disabled {
            background: rgba(255, 255, 255, 0.1);
            color: #64748b;
            cursor: not-allowed;
            transform: none;
        }

        /* Remember & Forgot row */
        .form-extra-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 6px 0 18px;
            font-size: 0.82rem;
        }

        .remember-checkbox {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #8b949e;
            cursor: pointer;
            user-select: none;
        }

        .remember-checkbox input[type="checkbox"] {
            accent-color: #3b82f6;
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .forgot-link {
            color: #60a5fa;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: #93c5fd;
            text-decoration: underline;
        }

        /* Submit Button */
        .btn-submit-main {
            width: 100%;
            background: linear-gradient(135deg, #ffffff 0%, #e2e8f0 100%);
            color: #0d1117;
            border: none;
            border-radius: 10px;
            padding: 13px 18px;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            transition: all 0.25s ease;
            box-shadow: 0 6px 20px rgba(255, 255, 255, 0.12);
            font-family: inherit;
        }

        .btn-submit-main:hover {
            background: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 255, 255, 0.22);
        }

        .btn-submit-main:active {
            transform: translateY(0);
        }

        /* Discord Button */
        .btn-discord-login {
            width: 100%;
            background: #5865F2;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 12px 18px;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-sizing: border-box;
            margin-bottom: 16px;
            box-shadow: 0 4px 14px rgba(88, 101, 242, 0.3);
        }

        .btn-discord-login:hover {
            background: #4752C4;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(88, 101, 242, 0.45);
        }

        /* Dividers */
        .auth-divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 18px 0;
            color: #6e7681;
            font-size: 0.76rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .auth-divider::before, .auth-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .auth-divider:not(:empty)::before { margin-right: 12px; }
        .auth-divider:not(:empty)::after { margin-left: 12px; }

        /* Alert Messages */
        .auth-alert-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.84rem;
            margin-bottom: 16px;
            text-align: left;
            line-height: 1.45;
        }

        .auth-alert-box.error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }

        .auth-alert-box.success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #6ee7b7;
        }

        .auth-alert-box i {
            font-size: 1rem;
            margin-top: 1px;
            flex-shrink: 0;
        }

        /* Switch prompt footer inside form */
        .auth-switch-prompt {
            margin-top: 18px;
            text-align: center;
            font-size: 0.84rem;
            color: #8b949e;
        }

        .auth-switch-prompt a {
            color: #60a5fa;
            font-weight: 600;
            text-decoration: none;
            margin-left: 4px;
            cursor: pointer;
        }

        .auth-switch-prompt a:hover {
            text-decoration: underline;
        }

        /* Trust Badges Footer */
        .auth-trust-badges {
            display: flex;
            justify-content: center;
            gap: 16px;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
        }

        .trust-badge-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #8b949e;
            font-size: 0.78rem;
            font-weight: 500;
        }

        .trust-badge-item i {
            color: #60a5fa;
        }

        .auth-legal-links {
            margin-top: 16px;
            text-align: center;
            font-size: 0.75rem;
        }

        .auth-legal-links a {
            color: #6e7681;
            text-decoration: none;
            margin: 0 8px;
            transition: color 0.2s;
        }

        .auth-legal-links a:hover {
            color: #c9d1d9;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 26px 20px;
            }
            .form-grid-2 {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <canvas id="stars-canvas" class="stars-canvas"></canvas>
    <main class="login-main-wrapper">
        <div class="auth-container">
            <div class="auth-card">
            <!-- Brand Logo & Header -->
            <div class="auth-brand">
                <div class="auth-brand-logo">
                    <img src="gifpic.gif" alt="TC Hub Logo">
                </div>
                <h1 class="auth-brand-title">TC HUB</h1>
                <p class="auth-brand-subtitle">Cổng đăng nhập tài nguyên FiveM cao cấp</p>
            </div>

            <!-- Tab Switchers -->
            <div class="auth-tabs">
                <button type="button" class="auth-tab-item <?php echo $activeTab === 'login' ? 'active' : ''; ?>" onclick="switchAuthTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </button>
                <button type="button" class="auth-tab-item <?php echo $activeTab === 'register' ? 'active' : ''; ?>" onclick="switchAuthTab('register')">
                    <i class="fas fa-user-plus"></i> Đăng ký
                </button>
            </div>

            <!-- ==============================
                 TAB 1: LOGIN FORM
                 ============================== -->
            <div id="tab-login" class="auth-pane <?php echo $activeTab === 'login' ? 'active' : ''; ?>">
                <?php if (!empty($loginError)): ?>
                    <div class="auth-alert-box error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo htmlspecialchars($loginError); ?></div>
                    </div>
                <?php endif; ?>

                <?php if (defined('ENABLE_DISCORD_LOGIN') && ENABLE_DISCORD_LOGIN): ?>
                    <a href="auth.php" class="btn-discord-login">
                        <i class="fab fa-discord"></i> Tiếp tục với Discord
                    </a>
                    <div class="auth-divider">Hoặc tài khoản TC Hub</div>
                <?php endif; ?>

                <form method="POST" action="index.php" id="loginForm">
                    <input type="hidden" name="action" value="login">

                    <div class="form-group">
                        <label class="form-label" for="loginUsername">
                            Tên đăng nhập hoặc Email <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-user input-icon-left"></i>
                            <input 
                                type="text" 
                                name="username" 
                                id="loginUsername" 
                                class="input-control" 
                                placeholder="Nhập tài khoản hoặc email" 
                                value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                required 
                                autofocus
                                autocomplete="username"
                                spellcheck="false"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="loginPassword">
                            Mật khẩu <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon-left"></i>
                            <input 
                                type="password" 
                                name="password" 
                                id="loginPassword" 
                                class="input-control has-toggle" 
                                placeholder="Nhập mật khẩu của bạn" 
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" class="btn-toggle-password" onclick="togglePassword('loginPassword', this)" title="Ẩn/Hiện mật khẩu">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-extra-row">
                        <label class="remember-checkbox">
                            <input type="checkbox" name="remember_me" value="1" checked>
                            <span>Ghi nhớ đăng nhập</span>
                        </label>
                        <a href="javascript:void(0);" onclick="alert('Vui lòng liên hệ Admin hoặc Discord hỗ trợ để được cấp lại mật khẩu.');" class="forgot-link">
                            Quên mật khẩu?
                        </a>
                    </div>

                    <button type="submit" class="btn-submit-main" id="btnLoginSubmit">
                        <i class="fas fa-sign-in-alt"></i> Đăng nhập ngay
                    </button>
                </form>

                <div class="auth-switch-prompt">
                    Chưa có tài khoản? 
                    <a href="javascript:void(0);" onclick="switchAuthTab('register')">Đăng ký thành viên mới</a>
                </div>
            </div>

            <!-- ==============================
                 TAB 2: REGISTER FORM
                 ============================== -->
            <div id="tab-register" class="auth-pane <?php echo $activeTab === 'register' ? 'active' : ''; ?>">
                <?php if (!empty($registerError)): ?>
                    <div class="auth-alert-box error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo htmlspecialchars($registerError); ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php" id="registerForm">
                    <input type="hidden" name="action" value="register">

                    <!-- Full Name -->
                    <div class="form-group">
                        <label class="form-label" for="regFullName">
                            Họ và tên <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-id-card input-icon-left"></i>
                            <input 
                                type="text" 
                                name="full_name" 
                                id="regFullName" 
                                class="input-control" 
                                placeholder="Ví dụ: Nguyễn Văn A" 
                                value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" 
                                required
                                autocomplete="name"
                            >
                        </div>
                    </div>

                    <!-- Username & Gender -->
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="regUsername">
                                Tên tài khoản <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon-left"></i>
                                <input 
                                    type="text" 
                                    name="username" 
                                    id="regUsername" 
                                    class="input-control" 
                                    placeholder="nguyenvana" 
                                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                                    required
                                    autocomplete="username"
                                    spellcheck="false"
                                >
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="regGender">
                                Giới tính
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-venus-mars input-icon-left"></i>
                                <select name="gender" id="regGender" class="input-control">
                                    <option value="nam" <?php echo (($_POST['gender'] ?? '') === 'nam') ? 'selected' : ''; ?>>Nam</option>
                                    <option value="nu" <?php echo (($_POST['gender'] ?? '') === 'nu') ? 'selected' : ''; ?>>Nữ</option>
                                    <option value="khac" <?php echo (($_POST['gender'] ?? '') === 'khac') ? 'selected' : ''; ?>>Khác</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Birthday -->
                    <div class="form-group">
                        <label class="form-label" for="regBirthDate">
                            Ngày sinh <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-calendar-alt input-icon-left"></i>
                            <input 
                                type="date" 
                                name="birth_date" 
                                id="regBirthDate" 
                                class="input-control" 
                                value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>" 
                                required
                            >
                        </div>
                    </div>

                    <!-- Email & Send OTP Button -->
                    <div class="form-group">
                        <label class="form-label" for="regEmail">
                            Email nhận OTP <span class="required">*</span>
                        </label>
                        <div class="otp-input-row">
                            <div class="input-wrapper">
                                <i class="fas fa-envelope input-icon-left"></i>
                                <input 
                                    type="email" 
                                    name="email" 
                                    id="regEmail" 
                                    class="input-control" 
                                    placeholder="name@example.com" 
                                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                    required
                                    autocomplete="email"
                                >
                            </div>
                            <button type="button" id="btnSendOtp" class="btn-get-otp" onclick="sendRegisterOtp()">
                                <i class="fas fa-paper-plane"></i> <span id="btnSendOtpText">Nhận mã</span>
                            </button>
                        </div>
                        <div id="otpNotice" style="display: none; font-size: 0.8rem; margin-top: 6px;"></div>
                    </div>

                    <!-- OTP Code -->
                    <div class="form-group">
                        <label class="form-label" for="regOtp">
                            Mã xác thực OTP (6 số) <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-shield-alt input-icon-left"></i>
                            <input 
                                type="text" 
                                name="otp" 
                                id="regOtp" 
                                class="input-control" 
                                placeholder="Nhập 6 chữ số gửi về email" 
                                maxlength="6" 
                                pattern="\d{6}" 
                                required 
                                autocomplete="off"
                                style="letter-spacing: 2px;"
                            >
                        </div>
                    </div>

                    <!-- Password & Confirm Password -->
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="regPassword">
                                Mật khẩu <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock input-icon-left"></i>
                                <input 
                                    type="password" 
                                    name="password" 
                                    id="regPassword" 
                                    class="input-control has-toggle" 
                                    placeholder="Tối thiểu 6 ký tự" 
                                    required
                                    autocomplete="new-password"
                                >
                                <button type="button" class="btn-toggle-password" onclick="togglePassword('regPassword', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="regConfirmPassword">
                                Nhập lại mật khẩu <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-check-double input-icon-left"></i>
                                <input 
                                    type="password" 
                                    name="confirm_password" 
                                    id="regConfirmPassword" 
                                    class="input-control has-toggle" 
                                    placeholder="Xác nhận lại" 
                                    required
                                    autocomplete="new-password"
                                >
                                <button type="button" class="btn-toggle-password" onclick="togglePassword('regConfirmPassword', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit-main" id="btnRegisterSubmit">
                        <i class="fas fa-user-plus"></i> Hoàn tất Đăng ký
                    </button>
                </form>

                <div class="auth-switch-prompt">
                    Đã có tài khoản? 
                    <a href="javascript:void(0);" onclick="switchAuthTab('login')">Đăng nhập ngay</a>
                </div>
            </div>

            <!-- Trust Badges -->
            <div class="auth-trust-badges">
                <div class="trust-badge-item">
                    <i class="fas fa-shield-halved"></i> Bảo mật SSL
                </div>
                <div class="trust-badge-item">
                    <i class="fas fa-bolt"></i> Xử lý tự động
                </div>
                <div class="trust-badge-item">
                    <i class="fas fa-headset"></i> Hỗ trợ 24/7
                </div>
            </div>

            <div class="auth-legal-links">
                <a href="mentions-legales.php">Điều khoản sử dụng</a> &bull;
                <a href="mentions-legales.php#privacy">Chính sách bảo mật</a>
            </div>
        </div>
    </div>
    </main>

    <?php include 'includes/dmca-badge.php'; ?>
    <?php include 'includes/dmca-footer.php'; ?>

    <script src="js/script.js?v=<?php echo time(); ?>"></script>
    <script>
    // Tab Switching Function
    function switchAuthTab(tabName) {
        document.querySelectorAll('.auth-tab-item').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.auth-pane').forEach(pane => pane.classList.remove('active'));

        if (tabName === 'login') {
            document.querySelectorAll('.auth-tab-item')[0].classList.add('active');
            document.getElementById('tab-login').classList.add('active');
            const userInp = document.getElementById('loginUsername');
            if (userInp) userInp.focus();
        } else {
            document.querySelectorAll('.auth-tab-item')[1].classList.add('active');
            document.getElementById('tab-register').classList.add('active');
            const fullInp = document.getElementById('regFullName');
            if (fullInp) fullInp.focus();
        }

        // Update URL query parameter without page reload
        if (history.pushState) {
            const newurl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?tab=' + tabName;
            window.history.pushState({path:newurl}, '', newurl);
        }
    }

    // Toggle Password Visibility
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        } else {
            input.type = 'password';
            if (icon) {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    }

    // OTP Sending Logic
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
                notice.style.color = '#34d399';
                let msg = data.message || 'Mã OTP đã được gửi đến email của bạn!';
                if (data.debug_otp) {
                    msg += ` (Mã OTP: ${data.debug_otp})`;
                }
                notice.innerText = msg;

                const otpInput = document.getElementById('regOtp');
                if (otpInput) otpInput.focus();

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
        if (!btn || !btnText) return;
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

    // Client-side confirm password validation
    document.getElementById('registerForm')?.addEventListener('submit', function(e) {
        const p1 = document.getElementById('regPassword')?.value;
        const p2 = document.getElementById('regConfirmPassword')?.value;
        if (p1 && p2 && p1 !== p2) {
            e.preventDefault();
            alert('Mật khẩu và xác nhận mật khẩu không trùng khớp. Vui lòng kiểm tra lại!');
            document.getElementById('regConfirmPassword')?.focus();
        }
    });

    // Star particle background animation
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

        const stars = Array.from({ length: 80 }, () => ({
            x: Math.random() * window.innerWidth,
            y: window.innerHeight + Math.random() * 500,
            r: Math.random() * 1.6 + 0.4,
            alpha: Math.random() * 0.5 + 0.2,
            fadeSpeed: Math.random() * 0.004 + 0.002,
            fadeDir: Math.random() > 0.5 ? 1 : -1,
            dx: (Math.random() - 0.5) * 0.15,
            dy: -(Math.random() * 0.4 + 0.2)
        }));

        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            stars.forEach(s => {
                s.x += s.dx;
                s.y += s.dy;

                if (s.y < -2) {
                    s.y = canvas.height + 2;
                    s.x = Math.random() * canvas.width;
                }
                if (s.x < -2) s.x = canvas.width + 2;
                if (s.x > canvas.width + 2) s.x = -2;

                s.alpha += s.fadeSpeed * s.fadeDir;
                if (s.alpha > 0.85 || s.alpha < 0.1) s.fadeDir *= -1;

                ctx.beginPath();
                ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                const colors = ['245, 158, 11', '251, 191, 36', '255, 255, 255', '96, 165, 250'];
                const colorIdx = Math.floor((s.x * s.y) % colors.length);
                ctx.fillStyle = `rgba(${colors[Math.abs(colorIdx)]}, ${s.alpha})`;
                ctx.fill();
            });
            requestAnimationFrame(draw);
        }
        draw();
    })();
    </script>
</body>
</html>


