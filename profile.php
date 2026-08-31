<?php
require_once 'config.php';

// Must be logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$userDbId = (int)($_SESSION['user']['db_id'] ?? 0);
$db = getDB();

// Ensure user session has latest data from DB
syncUserSession($userDbId);
$user = $_SESSION['user'];

$activeTab = $_GET['tab'] ?? 'profile';
$successMsg = $_SESSION['profile_flash_success'] ?? '';
$errorMsg = $_SESSION['profile_flash_error'] ?? '';
unset($_SESSION['profile_flash_success'], $_SESSION['profile_flash_error']);

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'discord_already_linked') {
        $errorMsg = 'Lỗi: Tài khoản Discord này đã được liên kết với một tài khoản khác trên hệ thống!';
    } elseif ($_GET['error'] === 'already_has_discord') {
        $errorMsg = 'Tài khoản của bạn đã được liên kết Discord từ trước (không thể liên kết lại).';
    }
}
if (isset($_GET['success']) && empty($successMsg)) {
    $successMsg = 'Thao tác thành công!';
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $birthDate = trim($_POST['birth_date'] ?? '');
        $gender = trim($_POST['gender'] ?? 'nam');

        if (!in_array($gender, ['nam', 'nu', 'khac'])) {
            $gender = 'nam';
        }

        $stmt = $db->prepare("UPDATE users SET full_name = ?, birth_date = ?, gender = ? WHERE id = ?");
        $stmt->execute([$fullName, $birthDate ?: null, $gender, $userDbId]);
        
        syncUserSession($userDbId);
        $user = $_SESSION['user'];
        $successMsg = 'Cập nhật thông tin cá nhân thành công!';
        $activeTab = 'profile';
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$userDbId]);
        $currHash = $stmt->fetchColumn();

        if (!empty($currHash) && !password_verify($currentPassword, $currHash)) {
            $errorMsg = 'Mật khẩu hiện tại không chính xác.';
        } elseif (strlen($newPassword) < 6) {
            $errorMsg = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMsg = 'Xác nhận mật khẩu mới không khớp.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$newHash, $userDbId]);
            $successMsg = 'Đổi mật khẩu thành công!';
        }
        $activeTab = 'profile';
    } elseif ($action === 'submit_deposit') {
        $amount = (float)($_POST['amount'] ?? 0);
        $txCode = trim($_POST['transaction_code'] ?? '');

        if ($amount < 10000) {
            $errorMsg = 'Số tiền nạp tối thiểu là 10.000 VNĐ.';
        } elseif (empty($txCode)) {
            $errorMsg = 'Vui lòng nhập mã giao dịch chuyển khoản.';
        } else {
            // Check if transaction code already exists
            $stmt = $db->prepare("SELECT id FROM deposits WHERE transaction_code = ?");
            $stmt->execute([$txCode]);
            if ($stmt->fetch()) {
                $errorMsg = 'Mã giao dịch này đã được ghi nhận trước đó.';
            } else {
                $stmt = $db->prepare("
                    INSERT INTO deposits (user_id, amount, method, transaction_code, status, notes)
                    VALUES (?, ?, 'bank_transfer', ?, 'pending', 'Yêu cầu nạp tiền chuyển khoản ngân hàng')
                ");
                $stmt->execute([$userDbId, $amount, $txCode]);
                $successMsg = 'Tạo yêu cầu nạp tiền thành công! Vui lòng chờ hệ thống kiểm tra và cộng tiền.';
                $activeTab = 'deposit';
            }
        }
    } elseif ($action === 'quick_mock_deposit') {
        // Quick deposit simulation for local dev/testing
        $amount = (float)($_POST['amount'] ?? 0);
        if ($amount > 0) {
            $txCode = 'MOCK_' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $db->prepare("
                INSERT INTO deposits (user_id, amount, method, transaction_code, status, notes)
                VALUES (?, ?, 'bank_transfer', ?, 'completed', 'Nạp tiền thử nghiệm nhanh')
            ");
            $stmt->execute([$userDbId, $amount, $txCode]);

            // Update user balance and total deposited
            $stmt = $db->prepare("
                UPDATE users SET 
                    balance = balance + ?, 
                    total_deposited = total_deposited + ? 
                WHERE id = ?
            ");
            $stmt->execute([$amount, $amount, $userDbId]);

            // Recalculate tier
            updateUserTier($userDbId);
            syncUserSession($userDbId);
            $user = $_SESSION['user'];

            $successMsg = "Đã nạp thành công " . number_format($amount) . " VNĐ vào tài khoản!";
            $activeTab = 'tier';
        }
    }
}

// Fetch Deposit History
$stmt = $db->prepare("SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$userDbId]);
$depositHistory = $stmt->fetchAll();

// Tier calculation data - Always calculate dynamically from total deposited amount
$totalDeposited = (float)($user['total_deposited'] ?? 0);
$currentTierKey = calculateMembershipTier($totalDeposited);
$tierDetails = getTierDetails($currentTierKey);

// Next tier calculation
$nextTierKey = null;
$nextTierDeposit = 0;
if ($totalDeposited < 100000) {
    $nextTierKey = 'bac';
    $nextTierDeposit = 100000;
} elseif ($totalDeposited < 500000) {
    $nextTierKey = 'vang';
    $nextTierDeposit = 500000;
} elseif ($totalDeposited < 2000000) {
    $nextTierKey = 'kim_cuong';
    $nextTierDeposit = 2000000;
}
$nextTierDetails = $nextTierKey ? getTierDetails($nextTierKey) : null;
$neededAmount = $nextTierKey ? max(0, $nextTierDeposit - $totalDeposited) : 0;
$progressPercent = $nextTierKey ? min(100, round(($totalDeposited / $nextTierDeposit) * 100)) : 100;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang cá nhân & Hạng thành viên - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { overflow: auto !important; height: auto !important; }
        .profile-container { max-width: 1050px; margin: 0 auto; padding: 2rem 1.5rem; }
        
        .profile-header-card {
            background: linear-gradient(135deg, rgba(20, 20, 28, 0.9) 0%, rgba(10, 10, 15, 0.9) 100%);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            margin-bottom: 25px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
            flex-wrap: wrap;
        }
        .user-main-info { display: flex; align-items: center; gap: 20px; }
        .profile-avatar-box {
            width: 85px; height: 85px; border-radius: 50%;
            border: 3px solid <?= $tierDetails['color'] ?>;
            box-shadow: 0 0 20px <?= $tierDetails['color'] ?>40;
            overflow: hidden; flex-shrink: 0;
        }
        .profile-avatar-box img { width: 100%; height: 100%; object-fit: cover; }
        .user-titles h1 { font-size: 1.5rem; font-weight: 700; margin: 0 0 5px; color: #fff; }
        .user-titles p { color: #94a3b8; font-size: 0.88rem; margin: 0; }
        
        .tier-badge-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 20px; font-size: 0.8rem;
            font-weight: 600; margin-top: 6px;
            background: <?= $tierDetails['badge_bg'] ?>;
            color: <?= $tierDetails['color'] ?>;
            border: 1px solid <?= $tierDetails['color'] ?>60;
        }

        .stats-boxes { display: flex; gap: 15px; flex-wrap: wrap; }
        .stat-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px; padding: 12px 20px; min-width: 140px;
        }
        .stat-card .label { font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px; }
        .stat-card .val { font-size: 1.2rem; font-weight: 700; color: #ffffff; }

        .profile-nav-tabs {
            display: flex; gap: 10px; margin-bottom: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 12px; flex-wrap: wrap;
        }
        .profile-tab-btn {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #94a3b8; padding: 10px 20px; border-radius: 10px;
            text-decoration: none; font-size: 0.9rem; font-weight: 500;
            display: inline-flex; align-items: center; gap: 8px;
            transition: all 0.2s;
        }
        .profile-tab-btn:hover, .profile-tab-btn.active {
            background: rgba(255,255,255,0.15);
            color: #ffffff; border-color: rgba(255,255,255,0.4);
        }

        .tab-pane { display: none; }
        .tab-pane.active { display: block; animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

        .content-card {
            background: rgba(15, 15, 22, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px; padding: 25px; margin-bottom: 20px;
        }
        .content-card h2 { font-size: 1.15rem; color: #fff; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
        .form-group { margin-bottom: 14px; text-align: left; }
        .form-group label { display: block; font-size: 0.82rem; color: #94a3b8; margin-bottom: 6px; font-weight: 500; }
        .form-input, .form-select {
            width: 100%; background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 8px;
            color: #fff; padding: 10px 14px; font-size: 0.9rem; outline: none;
            box-sizing: border-box; font-family: inherit;
        }
        .form-input:focus, .form-select:focus { border-color: #ffffff; }
        .form-select option { background: #161b22; color: #fff; }
        
        .btn-action {
            background: #ffffff; color: #000; border: none; border-radius: 8px;
            padding: 10px 20px; font-weight: 600; font-size: 0.9rem; cursor: pointer;
            display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s;
        }
        .btn-action:hover { background: #e0e0e0; color: #fff; }

        /* Tier Grid */
        .tier-progress-box {
            background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px; padding: 20px; margin-bottom: 25px;
        }
        .progress-bar-track {
            height: 12px; background: rgba(255, 255, 255, 0.08); border-radius: 6px;
            overflow: hidden; margin: 12px 0 8px;
        }
        .progress-bar-fill {
            height: 100%; background: linear-gradient(90deg, #ffffff, #10b981);
            border-radius: 6px; transition: width 0.4s ease;
        }

        .tiers-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-top: 20px; }
        .tier-showcase-card {
            background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px; padding: 20px; text-align: center; position: relative;
        }
        .tier-showcase-card.current {
            border-color: #ffffff; box-shadow: 0 0 20px rgba(255,255,255,0.2);
        }
        .tier-icon-circle {
            width: 50px; height: 50px; border-radius: 50%; margin: 0 auto 12px;
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
        }
        .tier-benefits-list { text-align: left; margin-top: 15px; font-size: 0.8rem; color: #94a3b8; padding-left: 18px; }
        .tier-benefits-list li { margin-bottom: 6px; }

        /* VietQR Box */
        .deposit-grid { display: grid; grid-template-columns: 1fr 1.2fr; gap: 25px; }
        @media (max-width: 768px) { .deposit-grid { grid-template-columns: 1fr; } }
        .qr-card { text-align: center; background: rgba(255,255,255,0.02); padding: 20px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.08); }
        .qr-image { max-width: 220px; border-radius: 10px; border: 2px solid rgba(255,255,255,0.1); }
        .copy-pill {
            background: rgba(255,255,255,0.05); padding: 8px 12px; border-radius: 6px;
            font-family: monospace; font-size: 0.9rem; color: #ffffff; display: flex;
            justify-content: space-between; align-items: center; cursor: pointer; margin-top: 4px;
        }
        .copy-pill:hover { background: rgba(255,255,255,0.08); }

        .table-responsive { width: 100%; overflow-x: auto; margin-top: 15px; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem; }
        .data-table th, .data-table td { padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .data-table th { color: #94a3b8; font-weight: 500; }
        .status-badge { padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
        .status-pending { background: rgba(255,255,255,0.15); color: #ffffff; }
        .status-completed { background: rgba(16, 185, 129, 0.15); color: #10b981; }

        .alert-success { background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); color: #6ee7b7; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-error { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #fca5a5; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; }
        
        .discord-locked-box {
            background: rgba(88, 101, 242, 0.08); border: 1px solid rgba(88, 101, 242, 0.3);
            border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 20px;
        }
    </style>
    <link rel="stylesheet" href="css/theme.css?v=1">
    <script>(function(){var t=localStorage.getItem('tcTheme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script></head>
<body>
    <div class="profile-container">
        <!-- Back link -->
        <div style="margin-bottom: 15px;">
            <a href="dashboard.php" style="color: #94a3b8; text-decoration: none; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fas fa-arrow-left"></i> Quay lại Dashboard
            </a>
        </div>

        <?php if (!empty($successMsg)): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMsg); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMsg)): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMsg); ?>
            </div>
        <?php endif; ?>

        <!-- Profile Header Banner -->
        <div class="profile-header-card">
            <div class="user-main-info">
                <div class="profile-avatar-box">
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar">
                </div>
                <div class="user-titles">
                    <h1><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h1>
                    <p><i class="fas fa-user-circle"></i> @<?php echo htmlspecialchars($user['username']); ?> &bull; <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email'] ?: 'Chưa cập nhật'); ?></p>
                    <div class="tier-badge-pill">
                        <i class="fas <?php echo htmlspecialchars($tierDetails['icon']); ?>"></i>
                        Hạng <?php echo htmlspecialchars($tierDetails['name']); ?>
                    </div>
                </div>
            </div>

            <div class="stats-boxes">
                <div class="stat-card">
                    <div class="label">Số dư khả dụng</div>
                    <div class="val"><?php echo number_format($user['balance'] ?? 0); ?> đ</div>
                </div>
                <div class="stat-card">
                    <div class="label">Tổng tiền đã nạp</div>
                    <div class="val" style="color: <?php echo $tierDetails['color']; ?>;"><?php echo number_format($totalDeposited); ?> đ</div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="profile-nav-tabs">
            <a href="?tab=profile" class="profile-tab-btn <?php echo $activeTab === 'profile' ? 'active' : ''; ?>">
                <i class="fas fa-user-edit"></i> Thông tin cá nhân
            </a>
            <a href="?tab=tier" class="profile-tab-btn <?php echo $activeTab === 'tier' ? 'active' : ''; ?>">
                <i class="fas fa-crown"></i> Hạng thành viên
            </a>
            <a href="?tab=deposit" class="profile-tab-btn <?php echo $activeTab === 'deposit' ? 'active' : ''; ?>">
                <i class="fas fa-wallet"></i> Nạp tiền (VietQR)
            </a>
            <a href="?tab=discord" class="profile-tab-btn <?php echo $activeTab === 'discord' ? 'active' : ''; ?>">
                <i class="fab fa-discord"></i> Liên kết Discord
            </a>
        </div>

        <!-- TAB 1: PROFILE INFO -->
        <div class="tab-pane <?php echo $activeTab === 'profile' ? 'active' : ''; ?>">
            <div class="content-card">
                <h2><i class="fas fa-id-badge" style="color: #ffffff;"></i> Chỉnh sửa thông tin cá nhân</h2>
                <form method="POST" action="profile.php">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Họ và tên</label>
                            <input type="text" name="full_name" class="form-input" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" placeholder="Nhập họ và tên" required>
                        </div>
                        <div class="form-group">
                            <label>Tên đăng nhập (Username)</label>
                            <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="opacity: 0.7;">
                        </div>
                        <div class="form-group">
                            <label>Ngày tháng năm sinh</label>
                            <input type="date" name="birth_date" class="form-input" value="<?php echo htmlspecialchars($user['birth_date'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Giới tính</label>
                            <select name="gender" class="form-select">
                                <option value="nam" <?php echo (($user['gender'] ?? '') === 'nam') ? 'selected' : ''; ?>>Nam</option>
                                <option value="nu" <?php echo (($user['gender'] ?? '') === 'nu') ? 'selected' : ''; ?>>Nữ</option>
                                <option value="khac" <?php echo (($user['gender'] ?? '') === 'khac') ? 'selected' : ''; ?>>Khác</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn-action" style="margin-top: 10px;">
                        <i class="fas fa-save"></i> Lưu thông tin
                    </button>
                </form>
            </div>

            <div class="content-card">
                <h2><i class="fas fa-key" style="color: #ffffff;"></i> Đổi mật khẩu</h2>
                <form method="POST" action="profile.php">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Mật khẩu hiện tại</label>
                            <input type="password" name="current_password" class="form-input" placeholder="Nhập mật khẩu cũ">
                        </div>
                        <div class="form-group">
                            <label>Mật khẩu mới</label>
                            <input type="password" name="new_password" class="form-input" placeholder="Ít nhất 6 ký tự" required>
                        </div>
                        <div class="form-group">
                            <label>Xác nhận mật khẩu mới</label>
                            <input type="password" name="confirm_password" class="form-input" placeholder="Nhập lại mật khẩu mới" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-action" style="margin-top: 10px;">
                        <i class="fas fa-lock"></i> Cập nhật mật khẩu
                    </button>
                </form>
            </div>
        </div>

        <!-- TAB 2: MEMBERSHIP TIER -->
        <div class="tab-pane <?php echo $activeTab === 'tier' ? 'active' : ''; ?>">
            <div class="content-card">
                <h2><i class="fas fa-award" style="color: <?php echo $tierDetails['color']; ?>;"></i> Tiến trình Hạng thành viên</h2>
                
                <div class="tier-progress-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                        <span>Hạng hiện tại: <strong style="color: <?php echo $tierDetails['color']; ?>;"><?php echo $tierDetails['name']; ?></strong></span>
                        <span>
                            <?php if ($nextTierDetails): ?>
                                Hạng kế tiếp: <strong style="color: <?php echo $nextTierDetails['color']; ?>;"><?php echo $nextTierDetails['name']; ?></strong> (<?php echo number_format($nextTierDeposit); ?> đ)
                            <?php else: ?>
                                <strong style="color: #00d2ff;">Hạng tối cao (Kim Cương)</strong>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="progress-bar-track">
                        <div class="progress-bar-fill" style="width: <?php echo $progressPercent; ?>%;"></div>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: #94a3b8;">
                        <span>Đã nạp: <strong><?php echo number_format($totalDeposited); ?> VNĐ</strong></span>
                        <?php if ($nextTierKey): ?>
                            <span>Cần nạp thêm: <strong style="color: #ffffff;"><?php echo number_format($neededAmount); ?> VNĐ</strong></span>
                        <?php else: ?>
                            <span style="color: #10b981;">Đã đạt mức tối đa!</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tiers-grid">
                    <?php foreach (MEMBERSHIP_TIERS as $tKey => $t): ?>
                        <div class="tier-showcase-card <?php echo $currentTierKey === $tKey ? 'current' : ''; ?>">
                            <?php if ($currentTierKey === $tKey): ?>
                                <div style="position: absolute; top: -10px; right: 10px; background: #ffffff; color: #000; font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 10px;">HẠNG CỦA BẠN</div>
                            <?php endif; ?>
                            <div class="tier-icon-circle" style="background: <?php echo $t['badge_bg']; ?>; color: <?php echo $t['color']; ?>;">
                                <i class="fas <?php echo $t['icon']; ?>"></i>
                            </div>
                            <h3 style="margin: 0 0 5px; font-size: 1.1rem; color: <?php echo $t['color']; ?>;"><?php echo $t['name']; ?></h3>
                            <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">
                                Từ <?php echo number_format($t['min_deposit']); ?> VNĐ
                            </div>
                            <ul class="tier-benefits-list">
                                <?php foreach ($t['benefits'] as $b): ?>
                                    <li><?php echo htmlspecialchars($b); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- TAB 3: DEPOSIT (VIETQR) -->
        <div class="tab-pane <?php echo $activeTab === 'deposit' ? 'active' : ''; ?>">
            <div class="content-card">
                <h2><i class="fas fa-qrcode" style="color: #ffffff;"></i> Nạp tiền vào tài khoản qua VietQR</h2>
                
                <div class="deposit-grid">
                    <!-- Left: QR Code -->
                    <div class="qr-card">
                        <div style="font-size: 0.85rem; color: #94a3b8; margin-bottom: 12px;">Quét mã VietQR trên ứng dụng ngân hàng:</div>
                        <?php
                        $defaultDepositAmount = 100000;
                        $transferMemo = BANK_TRANSFER_PREFIX . ' ' . $userDbId;
                        $vietQrUrl = "https://img.vietqr.io/image/" . BANK_ID . "-" . BANK_ACCOUNT_NO . "-compact2.png?amount=" . $defaultDepositAmount . "&addInfo=" . urlencode($transferMemo) . "&accountName=" . urlencode(BANK_ACCOUNT_NAME);
                        ?>
                        <img id="vietQrImg" src="<?php echo $vietQrUrl; ?>" alt="VietQR" class="qr-image">
                        
                        <div style="margin-top: 15px; text-align: left;">
                            <div style="font-size: 0.78rem; color: #94a3b8;">Nội dung chuyển khoản (bắt buộc):</div>
                            <div class="copy-pill" onclick="copyText('<?php echo $transferMemo; ?>')">
                                <span><?php echo $transferMemo; ?></span>
                                <i class="fas fa-copy"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Bank details & Submit -->
                    <div>
                        <div style="background: rgba(255,255,255,0.02); padding: 18px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.08); margin-bottom: 20px;">
                            <div style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 10px;"><i class="fas fa-university"></i> THÔNG TIN TÀI KHOẢN NGÂN HÀNG</div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 0.85rem;">
                                <div>
                                    <span style="color: #64748b;">Ngân hàng:</span><br>
                                    <strong><?php echo BANK_ID; ?></strong>
                                </div>
                                <div>
                                    <span style="color: #64748b;">Chủ tài khoản:</span><br>
                                    <strong><?php echo BANK_ACCOUNT_NAME; ?></strong>
                                </div>
                                <div style="grid-column: 1 / -1;">
                                    <span style="color: #64748b;">Số tài khoản:</span><br>
                                    <div class="copy-pill" onclick="copyText('<?php echo BANK_ACCOUNT_NO; ?>')">
                                        <span><?php echo BANK_ACCOUNT_NO; ?></span>
                                        <i class="fas fa-copy"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form xác nhận chuyển khoản -->
                        <form method="POST" action="profile.php">
                            <input type="hidden" name="action" value="submit_deposit">
                            <div class="form-group">
                                <label>Số tiền bạn đã chuyển (VNĐ)</label>
                                <input type="number" name="amount" id="depositAmountInput" class="form-input" value="100000" min="10000" step="10000" onchange="updateQrAmount(this.value)" required>
                            </div>
                            <div class="form-group">
                                <label>Mã giao dịch ngân hàng / Mã tham chiếu</label>
                                <input type="text" name="transaction_code" class="form-input" placeholder="Ví dụ: FT240830..." required>
                            </div>
                            <button type="submit" class="btn-action" style="width: 100%; justify-content: center;">
                                <i class="fas fa-paper-plane"></i> Gửi yêu cầu xác nhận nạp tiền
                            </button>
                        </form>

                        <!-- Quick test deposit simulation for local dev -->
                        <form method="POST" action="profile.php" style="margin-top: 15px; border-top: 1px dashed rgba(255,255,255,0.08); padding-top: 15px;">
                            <input type="hidden" name="action" value="quick_mock_deposit">
                            <input type="hidden" name="amount" value="500000">
                            <button type="submit" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); color: #10b981; padding: 8px 12px; border-radius: 6px; cursor: pointer; width: 100%; font-size: 0.8rem;">
                                ⚡ [Dev Test] Nạp nhanh +500.000đ (Tự động lên Vàng)
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Lịch sử nạp tiền -->
                <h3 style="font-size: 1rem; color: #fff; margin-top: 30px; margin-bottom: 12px;"><i class="fas fa-history"></i> Lịch sử giao dịch nạp tiền</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Mã giao dịch</th>
                                <th>Số tiền</th>
                                <th>Phương thức</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($depositHistory)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #64748b; padding: 20px;">Chưa có giao dịch nạp tiền nào.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($depositHistory as $dp): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($dp['created_at'])); ?></td>
                                        <td><code><?php echo htmlspecialchars($dp['transaction_code']); ?></code></td>
                                        <td style="color: #ffffff; font-weight: 600;">+<?php echo number_format($dp['amount']); ?> đ</td>
                                        <td><?php echo htmlspecialchars($dp['method']); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $dp['status'] === 'completed' ? 'status-completed' : 'status-pending'; ?>">
                                                <?php echo $dp['status'] === 'completed' ? 'Thành công' : 'Đang xử lý'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: DISCORD LINKING (PERMANENT 1:1) -->
        <div class="tab-pane <?php echo $activeTab === 'discord' ? 'active' : ''; ?>">
            <div class="content-card">
                <h2><i class="fab fa-discord" style="color: #5865F2;"></i> Liên kết tài khoản Discord</h2>

                <?php if (!empty($user['discord_id'])): ?>
                    <div class="discord-locked-box">
                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Discord Avatar" style="width: 60px; height: 60px; border-radius: 50%; border: 2px solid #5865F2;">
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <strong style="font-size: 1.1rem; color: #fff;">Đã liên kết Discord</strong>
                                <span style="background: rgba(16, 185, 129, 0.2); color: #10b981; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 600;">
                                    <i class="fas fa-lock"></i> Khóa cố định 1:1
                                </span>
                            </div>
                            <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">
                                Discord ID: <code><?php echo htmlspecialchars($user['discord_id']); ?></code>
                            </p>
                        </div>
                    </div>
                    <div style="margin-top: 15px; font-size: 0.82rem; color: #64748b;">
                        <i class="fas fa-info-circle"></i> Tài khoản web này đã được liên kết vĩnh viễn với tài khoản Discord trên. Để đảm bảo tính bảo mật và quyền lợi thành viên, mỗi tài khoản Discord không thể gỡ bỏ hoặc chuyển sang tài khoản khác.
                    </div>
                <?php else: ?>
                    <div style="background: rgba(255,255,255,0.02); padding: 25px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.08); text-align: center;">
                        <div style="font-size: 45px; color: #5865F2; margin-bottom: 15px;">
                            <i class="fab fa-discord"></i>
                        </div>
                        <h3 style="color: #fff; margin: 0 0 10px; font-size: 1.2rem;">Bạn chưa liên kết tài khoản Discord</h3>
                        <p style="color: #94a3b8; font-size: 0.88rem; max-width: 500px; margin: 0 auto 20px; line-height: 1.5;">
                            Liên kết Discord giúp bạn đồng bộ huy hiệu Server Booster, quyền VIP Role và tải các tài nguyên bảo vệ trên hệ thống TC Hub.
                        </p>
                        <div style="background: rgba(255,255,255,0.08); border: 1px dashed rgba(255,255,255,0.3); border-radius: 8px; padding: 10px 14px; max-width: 460px; margin: 0 auto 20px; font-size: 0.8rem; color: #ffffff; text-align: left;">
                            ⚠️ <strong>Quy tắc liên kết vĩnh viễn:</strong> Mỗi tài khoản Discord chỉ được liên kết với duy nhất <strong>1</strong> tài khoản web. Sau khi liên kết thành công sẽ được lưu trữ cố định.
                        </div>
                        <a href="link-discord.php" class="btn-action" style="background: #5865F2; color: #fff; padding: 12px 24px; font-size: 0.95rem;">
                            <i class="fab fa-discord"></i> Tiến hành liên kết Discord ngay
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    function copyText(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Đã sao chép: ' + text);
        });
    }

    function updateQrAmount(amount) {
        amount = parseInt(amount) || 10000;
        const bankId = "<?php echo BANK_ID; ?>";
        const bankAcc = "<?php echo BANK_ACCOUNT_NO; ?>";
        const memo = encodeURIComponent("<?php echo $transferMemo; ?>");
        const name = encodeURIComponent("<?php echo BANK_ACCOUNT_NAME; ?>");
        const newUrl = `https://img.vietqr.io/image/${bankId}-${bankAcc}-compact2.png?amount=${amount}&addInfo=${memo}&accountName=${name}`;
        document.getElementById('vietQrImg').src = newUrl;
    }
    </script>
</body>
</html>


