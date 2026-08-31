<?php
require_once 'config.php';

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$userDbId = (int)($_SESSION['user']['db_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);

if ($amount < 10000) {
    $_SESSION['profile_flash_error'] = 'Số tiền nạp tối thiểu là 10.000 VNĐ.';
    header('Location: profile.php?tab=deposit');
    exit;
}

$orderCode = (int)(time() . rand(100, 999));
$description = 'Nap tien user ' . $userDbId;

$data = [
    'orderCode' => $orderCode,
    'amount' => (int)$amount,
    'description' => substr($description, 0, 25),
    'returnUrl' => PAYOS_RETURN_URL,
    'cancelUrl' => PAYOS_CANCEL_URL,
];

$data['signature'] = hash_hmac(
    'sha256',
    sprintf(
        'amount=%s&cancelUrl=%s&description=%s&orderCode=%s&returnUrl=%s',
        (string)$data['amount'],
        (string)$data['cancelUrl'],
        (string)$data['description'],
        (string)$data['orderCode'],
        (string)$data['returnUrl']
    ),
    PAYOS_CHECKSUM_KEY
);

try {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO deposits (user_id, amount, method, transaction_code, status, notes)
        VALUES (?, ?, 'payos', ?, 'pending', 'Khởi tạo nạp tiền PayOS')
    ");
    $stmt->execute([$userDbId, $amount, (string)$orderCode]);

    $checkoutUrl = null;

    $ch = curl_init('https://api-merchant.payos.vn/v2/payment-requests');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-client-id: ' . PAYOS_CLIENT_ID,
            'x-api-key: ' . PAYOS_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);

    $responseBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErr !== '') {
        throw new RuntimeException('PayOS API error: ' . $curlErr);
    }

    $response = json_decode($responseBody, true);
    if ($httpCode >= 400 || empty($response['data']['checkoutUrl'])) {
        $message = $response['desc'] ?? $response['message'] ?? 'Không thể tạo link thanh toán PayOS.';
        throw new RuntimeException($message);
    }

    $checkoutUrl = $response['data']['checkoutUrl'];

    if (!empty($checkoutUrl)) {
        header('Location: ' . $checkoutUrl);
        exit;
    }

    $_SESSION['profile_flash_error'] = 'Không thể tạo link thanh toán PayOS.';
    header('Location: profile.php?tab=deposit');
    exit;
} catch (Throwable $e) {
    $_SESSION['profile_flash_error'] = 'Lỗi PayOS: ' . $e->getMessage();
    header('Location: profile.php?tab=deposit');
    exit;
}