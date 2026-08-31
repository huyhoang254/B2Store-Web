<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $birthDate = trim($_POST['birth_date'] ?? '');
    $gender = trim($_POST['gender'] ?? 'nam');
    $email = trim($_POST['email'] ?? '');
    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ các thông tin bắt buộc.';
    } elseif (empty($otp)) {
        $error = 'Vui lòng nhấn "Nhận mã" và nhập mã OTP xác thực.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Địa chỉ email không hợp lệ.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Xác nhận mật khẩu không khớp.';
    } elseif (!in_array($gender, ['nam', 'nu', 'khac'])) {
        $error = 'Giới tính không hợp lệ.';
    } else {
        $res = registerDirectWithOtp($fullName, $username, $birthDate, $gender, $email, $password, $otp);
        if ($res['success']) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error = $res['error'] ?? 'Đăng ký không thành công.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .register-card {
            background: rgba(10, 10, 15, 0.88);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 35px 30px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
            z-index: 10;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .form-group {
            margin-bottom: 14px;
            text-align: left;
        }
        .form-group label {
            display: block;
            font-size: 0.8rem;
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
            padding: 10px 14px;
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
        .btn-register-submit {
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
            margin-top: 10px;
        }
        .btn-register-submit:hover {
            background: #e0e0e0;
            color: #fff;
        }
        .alert-box {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 18px;
            text-align: left;
        }
        .login-link-box {
            margin-top: 20px;
            font-size: 0.85rem;
            color: #94a3b8;
        }
        .login-link-box a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
        }
        .login-link-box a:hover {
            text-decoration: underline;
        }
    </style>
    <link rel="stylesheet" href="css/theme.css?v=1">
    <script>(function(){var t=localStorage.getItem('tcTheme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script></head>
<body>
    <canvas id="stars-canvas" class="stars-canvas"></canvas>
    <div class="grid-overlay"></div>

    <div class="login-container">
        <div class="register-card">
            <div class="logo-container" style="margin-bottom: 20px;">
                <div class="logo-icon-box" style="width: 48px; height: 48px; margin: 0 auto 10px;">
                    <img src="gifpic.gif" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
                </div>
                <h1 class="logo" style="font-size: 1.5rem;">TC HUB</h1>
            </div>

            <h2 class="login-title" style="font-size: 1.3rem;">Đăng ký tài khoản</h2>
            <p class="login-subtitle" style="font-size: 0.85rem; margin-bottom: 20px;">Tạo tài khoản để tham gia và trải nghiệm các script độc quyền</p>

            <?php if (!empty($error)): ?>
                <div class="alert-box">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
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

                <button type="submit" class="btn-register-submit">
                    <i class="fas fa-user-plus"></i> Xác nhận & Hoàn tất Đăng ký
                </button>
            </form>

            <div class="login-link-box">
                Đã có tài khoản? <a href="index.php">Đăng nhập ngay</a>
            </div>
        </div>
    </div>

    <script src="js/script.js?v=<?php echo time(); ?>"></script>
    <script>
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
</body>
</html>



