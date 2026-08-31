<?php
require_once 'config.php';

function payosWebhookNormalizeValue($value) {
    if ($value === null) {
        return '';
    }

    if (is_bool($value)) {
        return $value ? 'true' : 'false';
    }

    if (is_array($value) || is_object($value)) {
        $normalized = [];
        foreach ((array)$value as $key => $item) {
            $normalized[$key] = $item;
        }
        ksort($normalized);
        return json_encode($normalized, JSON_UNESCAPED_UNICODE);
    }

    return (string)$value;
}

function payosWebhookBuildSignatureString($data) {
    if (!is_array($data)) {
        return '';
    }

    $values = [];
    $keys = array_keys($data);
    sort($keys, SORT_STRING);

    foreach ($keys as $key) {
        $values[] = $key . '=' . payosWebhookNormalizeValue($data[$key]);
    }

    return implode('&', $values);
}

$rawInput = file_get_contents('php://input');
$body = json_decode($rawInput, true);

if (!$body || !isset($body['data']) || !isset($body['signature'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Payload']);
    exit;
}

$code = $body['code'] ?? '';
$data = $body['data'];
$webhookSignature = $body['signature'];

$dataQueryStr = payosWebhookBuildSignatureString($data);
$calculatedSignature = hash_hmac('sha256', $dataQueryStr, PAYOS_CHECKSUM_KEY);

if (!hash_equals($calculatedSignature, $webhookSignature)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Signature']);
    exit;
}

if ($code === '00') {
    $orderCode = (string)($data['orderCode'] ?? '');
    $amount = (float)($data['amount'] ?? 0);

    if (!empty($orderCode) && $amount > 0) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM deposits WHERE transaction_code = ? AND status = 'pending'");
        $stmt->execute([$orderCode]);
        $deposit = $stmt->fetch();

        if ($deposit) {
            $userDbId = (int)$deposit['user_id'];

            $stmt = $db->prepare("UPDATE deposits SET status = 'completed', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$deposit['id']]);

            $stmt = $db->prepare("
                UPDATE users SET
                    balance = balance + ?,
                    total_deposited = total_deposited + ?
                WHERE id = ?
            ");
            $stmt->execute([$amount, $amount, $userDbId]);

            if (function_exists('updateUserTier')) {
                updateUserTier($userDbId);
            }
        }
    }
}

http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => 'Webhook processed successfully',
]);