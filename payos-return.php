<?php
require_once 'config.php';

$status = $_GET['status'] ?? '';

if ($status === 'success') {
    $_SESSION['profile_flash_success'] = 'Giao dịch thanh toán PayOS thành công! Vui lòng chờ vài giây để hệ thống cập nhật số dư.';
} else {
    $_SESSION['profile_flash_error'] = 'Giao dịch bị hủy hoặc không thành công.';
}

header('Location: profile.php?tab=deposit');
exit;