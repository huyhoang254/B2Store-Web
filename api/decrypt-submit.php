<?php
/**
 * api/decrypt-submit.php
 * Accepts a resources ZIP + CFX key. Open to all logged-in users.
 * — 1 decryption per week for regular users
 * — Unlimited for VIP / Booster / Owner / Admin
 * — Max 5 concurrent decryptions site-wide; extras are queued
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

// ── Auth: any logged-in user ──────────────────────────────────────────────────
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated.']);
    exit;
}

$user      = $_SESSION['user'];
$discordId = $user['discord_id'] ?? $user['id'] ?? '';
$username  = $user['username'] ?? 'Unknown';
$userDbId  = (int)($user['db_id'] ?? 0);

// ── Fetch DB user properties (checking subscription and credits) ───────────────
$userCredits = 0;
$userWeeklyQuota = 1;
$subscriptionActive = false;

if ($discordId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, credits, weekly_quota, subscription_ends_at FROM users WHERE discord_id = ?");
        $stmt->execute([$discordId]);
        $userRow = $stmt->fetch();
        if ($userRow) {
            $userDbId = (int)$userRow['id'];
            $_SESSION['user']['db_id'] = $userDbId;
            $userCredits = (int)($userRow['credits'] ?? 0);
            $userWeeklyQuota = (int)($userRow['weekly_quota'] ?? 1);
            
            if (!empty($userRow['subscription_ends_at'])) {
                if (new DateTime() < new DateTime($userRow['subscription_ends_at'])) {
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

// Active subscription grants unlimited unlocks
$hasUnlimited = $isStaff || $subscriptionActive;

if ($isVip) {
    $userWeeklyQuota = max($userWeeklyQuota, 5);
} elseif ($isBooster) {
    $userWeeklyQuota = max($userWeeklyQuota, 2);
}

// ── Input validation ──────────────────────────────────────────────────────────
if (empty($_FILES['resources']) || $_FILES['resources']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No ZIP file uploaded or upload error.']);
    exit;
}

$cfxKey      = trim($_POST['cfx_key'] ?? '');
$grantsToken = trim($_POST['grants_token'] ?? '');

// At least one of cfx_key or grants_token is required
if (empty($cfxKey) && empty($grantsToken)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide either a Decryption Key or a Grants Token JWT (at least one is required).']);
    exit;
}


// ── Log CFX Key to file ───────────────────────────────────────────────────────
$logEntry = "[" . date('Y-m-d H:i:s') . "] User: {$username} (ID: {$discordId}) - Key: {$cfxKey} | Grants: " . ($grantsToken ?: 'None') . PHP_EOL;
$logsDir  = __DIR__ . '/../logs';
if (!is_dir($logsDir)) @mkdir($logsDir, 0777, true);
if (@file_put_contents($logsDir . '/cfx_keys_log.txt', $logEntry, FILE_APPEND | LOCK_EX) === false) {
    @file_put_contents(sys_get_temp_dir() . '/cfx_keys_log.txt', $logEntry, FILE_APPEND | LOCK_EX);
}

// ── Log to decryption_logs database table ────────────────────────────────────
$origFileName = basename($_FILES['resources']['name'] ?? 'unknown.zip');
$clientIp     = $_SERVER['HTTP_CF_CONNECTING_IP']
             ?? $_SERVER['HTTP_X_REAL_IP']
             ?? $_SERVER['HTTP_X_FORWARDED_FOR']
             ?? $_SERVER['REMOTE_ADDR']
             ?? '0.0.0.0';
// If comma-separated (X-Forwarded-For), take first
if (strpos($clientIp, ',') !== false) {
    $clientIp = trim(explode(',', $clientIp)[0]);
}

try {
    $db = getDB();
    $db->prepare("
        INSERT INTO decryption_logs (user_id, discord_id, cfx_key, grants_token, username, ip_address, filename, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ")->execute([
        $userDbId ?: null,
        $discordId,
        $cfxKey,
        $grantsToken ?: null,
        $username,
        $clientIp,
        $origFileName,
    ]);
} catch (Throwable $e) {
    // Table might not have new columns yet — fail silently
    error_log('decryption_logs insert failed: ' . $e->getMessage());
}

// ── Quota check (skip for unlimited users) ────────────────────────────────────
const MAX_CONCURRENT = 5;

if (!$hasUnlimited && $userDbId) {
    try {
        $db   = getDB();
        $stmt = $db->prepare("
            SELECT 
                (SELECT COUNT(*) FROM decrypt_jobs WHERE user_id = ? AND created_at >= NOW() - INTERVAL 7 DAY AND status IN ('done','processing','queued')) +
                (SELECT COUNT(*) FROM fixer_jobs WHERE user_id = ? AND created_at >= NOW() - INTERVAL 7 DAY AND status IN ('done','processing','queued'))
            AS total_used
        ");
        $stmt->execute([$userDbId, $userDbId]);
        $used = (int) $stmt->fetchColumn();

        if ($used >= $userWeeklyQuota) {
            // Fallback: Check if they can spend a credit instead
            if ($userCredits > 0) {
                // Deduct 1 credit
                $db->prepare("UPDATE users SET credits = credits - 1 WHERE id = ?")->execute([$userDbId]);
                // They can proceed
            } else {
                http_response_code(429);
                echo json_encode([
                    'error'       => 'Weekly limit reached. You have 0 credits remaining for extra unlocks.',
                    'quota_hit'   => true,
                    'upgrade_msg' => 'Purchase a subscription or credits for unlimited unlocks!'
                ]);
                exit;
            }
        }
    } catch (Throwable $e) { /* allow on DB error */ }
}

// ── Global concurrency check ──────────────────────────────────────────────────
$activeCount = 0;
$jobId       = null;
try {
    $db = getDB();

    // Auto-expire any jobs stuck in processing/queued for more than 30 minutes
    $db->exec("
        UPDATE decrypt_jobs
        SET status = 'failed', completed_at = NOW()
        WHERE status IN ('processing','queued')
          AND started_at < NOW() - INTERVAL 30 MINUTE
    ");

    $activeCount = (int) $db->query("SELECT COUNT(*) FROM decrypt_jobs WHERE status = 'processing'")->fetchColumn();

    // Insert the job record (queued or processing depending on slots)
    $initialStatus = ($activeCount < MAX_CONCURRENT) ? 'processing' : 'queued';
    $ins = $db->prepare("INSERT INTO decrypt_jobs (user_id, session_id, status, queue_pos, started_at) VALUES (?, '', ?, ?, ?)");
    $ins->execute([$userDbId, $initialStatus, $activeCount, $initialStatus === 'processing' ? date('Y-m-d H:i:s') : null]);
    $jobId = $db->lastInsertId();
} catch (Throwable $e) { /* allow if table missing */ }

// ── If queued (all slots busy), return queue position ─────────────────────────
if ($activeCount >= MAX_CONCURRENT) {
    $position = $activeCount - MAX_CONCURRENT + 1;
    echo json_encode([
        'queued'   => true,
        'position' => $position,
        'job_id'   => $jobId,
        'message'  => "You are #$position in the queue. Your decryption will start automatically."
    ]);
    exit;
}

// ── Forward to Node service ───────────────────────────────────────────────────
$serviceUrl = rtrim(DECRYPT_SERVICE_URL, '/') . '/decrypt';
$tmpFile    = $_FILES['resources']['tmp_name'];
$origName   = basename($_FILES['resources']['name']);

$postFields = [
    'resources' => new CURLFile($tmpFile, 'application/zip', $origName),
];
if (!empty($cfxKey))      $postFields['cfx_key']      = $cfxKey;
if (!empty($grantsToken)) $postFields['grants_token']  = $grantsToken;

$ch = curl_init($serviceUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_HTTPHEADER     => ['x-decrypt-secret: ' . DECRYPT_API_SECRET],
    CURLOPT_POSTFIELDS     => $postFields,
]);

$raw      = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

// Helper to mark a job failed in DB
function markJobFailed($db, $jobId) {
    if (!$jobId) return;
    try {
        $db->prepare("UPDATE decrypt_jobs SET status = 'failed', completed_at = NOW() WHERE id = ?")
           ->execute([$jobId]);
    } catch (Throwable $e) {}
}

// ── cURL error ────────────────────────────────────────────────────────────────
if ($raw === false || !empty($curlErr)) {
    markJobFailed($db, $jobId);
    http_response_code(502);
    echo json_encode(['error' => 'Could not reach the decrypt service. Is it running? (' . $curlErr . ')']);
    exit;
}

// ── Parse JSON ────────────────────────────────────────────────────────────────
$data = json_decode($raw, true);
if ($data === null) {
    markJobFailed($db, $jobId);
    http_response_code(502);
    $safeRaw = mb_convert_encoding(substr($raw, 0, 200), 'UTF-8', 'UTF-8');
    echo json_encode(['error' => 'Invalid response from decrypt service. Raw: ' . $safeRaw]);
    exit;
}

// ── Node returned an error ────────────────────────────────────────────────────
if ($httpCode >= 400 || !empty($data['error'])) {
    markJobFailed($db, $jobId);
    http_response_code($httpCode >= 400 ? $httpCode : 500);
    echo json_encode($data);
    exit;
}

// ── Success: store session_id ─────────────────────────────────────────────────
if (!empty($data['session_id']) && $jobId) {
    try {
        $db->prepare("UPDATE decrypt_jobs SET session_id = ? WHERE id = ?")
           ->execute([$data['session_id'], $jobId]);
    } catch (Throwable $e) {}
} elseif (empty($data['session_id'])) {
    // Node responded OK but no session_id — treat as failure
    markJobFailed($db, $jobId);
    http_response_code(502);
    echo json_encode(['error' => 'Decrypt service did not return a session ID.']);
    exit;
}

http_response_code(200);
echo json_encode($data);

