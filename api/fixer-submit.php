<?php
/**
 * api/fixer-submit.php
 */
require_once '../config.php';

header('Content-Type: application/json');

// Catch fatal errors
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR])) {
        http_response_code(500);
        echo json_encode(['error' => 'Fatal PHP Error: ' . $err['message']]);
        exit;
    }
});

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated.']);
    exit;
}

$user      = $_SESSION['user'];
$discordId = $user['discord_id'] ?? $user['id'] ?? '';
$username  = $user['username'] ?? 'Unknown';
$userDbId  = (int)($user['db_id'] ?? 0);

$userCredits = 0;
$userWeeklyQuota = 1;
$subscriptionActive = false;

if ($discordId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, fixer_credits, weekly_quota, fixer_subscription_ends_at FROM users WHERE discord_id = ?");
        $stmt->execute([$discordId]);
        $userRow = $stmt->fetch();
        if ($userRow) {
            $userDbId = (int)$userRow['id'];
            $_SESSION['user']['db_id'] = $userDbId;
            $userCredits = (int)($userRow['fixer_credits'] ?? 0);
            $userWeeklyQuota = (int)($userRow['weekly_quota'] ?? 1);
            
            if (!empty($userRow['fixer_subscription_ends_at'])) {
                if (new DateTime() < new DateTime($userRow['fixer_subscription_ends_at'])) {
                    $subscriptionActive = true;
                }
            }
        }
    } catch (Throwable $e) { /* ignore */ }
}

$isOwner   = defined('OWNER_DISCORD_IDS') && in_array($discordId, OWNER_DISCORD_IDS);
$isAdmin   = ($user['is_admin'] ?? false) || (defined('ADMIN_DISCORD_IDS') && in_array($discordId, ADMIN_DISCORD_IDS));
$isVip     = !empty($user['has_vip_role']);
$isBooster = !empty($user['has_booster_role']);
$isStaff   = $isOwner || $isAdmin;

$hasUnlimited = $isStaff || $subscriptionActive;

if ($isVip) {
    $userWeeklyQuota = max($userWeeklyQuota, 5);
} elseif ($isBooster) {
    $userWeeklyQuota = max($userWeeklyQuota, 2);
}

if (empty($_FILES['resources']) || $_FILES['resources']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No ZIP file uploaded or upload error.']);
    exit;
}

const MAX_CONCURRENT = 5;

if (!$hasUnlimited && $userDbId) {
    try {
        $db   = getDB();
        $stmt = $db->prepare("
            SELECT 
                (SELECT COUNT(*) FROM fixer_jobs WHERE user_id = ? AND created_at >= NOW() - INTERVAL 7 DAY AND status IN ('done','processing','queued')) +
                (SELECT COUNT(*) FROM decrypt_jobs WHERE user_id = ? AND created_at >= NOW() - INTERVAL 7 DAY AND status IN ('done','processing','queued'))
            AS total_used
        ");
        $stmt->execute([$userDbId, $userDbId]);
        $used = (int) $stmt->fetchColumn();

        if ($used >= $userWeeklyQuota) {
            if ($userCredits > 0) {
                $db->prepare("UPDATE users SET fixer_credits = fixer_credits - 1 WHERE id = ?")->execute([$userDbId]);
            } else {
                echo json_encode([
                    'error'       => 'Weekly limit reached. You have 0 credits remaining for extra jobs.',
                    'quota_hit'   => true,
                    'upgrade_msg' => 'Purchase a subscription or credits for unlimited unlocks!'
                ]);
                exit;
            }
        }
    } catch (Throwable $e) {}
}

try {
    $db = getDB();
    if ($userDbId) {
        $db->exec("DELETE FROM fixer_jobs WHERE user_id = $userDbId AND status IN ('error','failed') AND created_at < NOW() - INTERVAL 1 DAY");
    }
} catch (Throwable $e) {}

$tmpFile = $_FILES['resources']['tmp_name'];

$cFile = new CURLFile($tmpFile, 'application/zip', 'resources.zip');
$postData = [
    'resources' => $cFile,
];

$ch = curl_init(rtrim(FIXER_SERVICE_URL, '/') . '/api/fix');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $postData,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30, // Just to push zip, background job is async anyway!
    CURLOPT_CONNECTTIMEOUT => 5,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false || $httpCode !== 200) {
    http_response_code(400);
    echo json_encode(['error' => 'Fixer service is currently unavailable. (' . $curlErr . ')', 'code' => $httpCode]);
    exit;
}

$data = json_decode($response, true);
$sessionId = $data['session_id'] ?? '';

if (empty($sessionId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid response from Fixer service.', 'raw' => substr($response, 0, 200)]);
    exit;
}

if ($userDbId) {
    try {
        $db->prepare("
            INSERT INTO fixer_jobs (user_id, discord_id, session_id, status, error_msg, created_at)
            VALUES (?, ?, ?, 'queued', '', NOW())
        ")->execute([$userDbId, $discordId, $sessionId]);
    } catch (Throwable $e) {}
}

echo json_encode([
    'success'    => true,
    'session_id' => $sessionId,
    'message'    => 'File uploaded successfully. Processing started.',
]);
