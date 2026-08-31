<?php
/**
 * api/decrypt-status.php
 * Polls the internal Decrypt Service for job status and logs.
 * Any logged-in user who knows the session_id can poll,
 * but IDs are UUIDs so they're unguessable.
 */
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated.']);
    exit;
}

$sessionId = trim($_GET['session_id'] ?? '');
// UUID v4 format validation
if (empty($sessionId) || !preg_match('/^[0-9a-f\-]{36}$/i', $sessionId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid session ID.']);
    exit;
}

$serviceUrl = rtrim(DECRYPT_SERVICE_URL, '/') . '/status/' . urlencode($sessionId);

$ch = curl_init($serviceUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 8,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_HTTPHEADER     => [
        'Accept: application/json',
        'x-decrypt-secret: ' . DECRYPT_API_SECRET,
    ],
]);

$raw      = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($raw === false || !empty($curlErr)) {
    http_response_code(502);
    echo json_encode(['error' => 'Could not reach decrypt service. (' . $curlErr . ')']);
    exit;
}

$data = json_decode($raw, true);
if ($data === null) {
    http_response_code(502);
    echo json_encode(['error' => 'Invalid response from service.']);
    exit;
}

// ── Free the queue slot as soon as Node reports done or error ─────────────────
// This means the slot is freed even if the user never clicks "Download"
$nodeStatus = $data['status'] ?? '';
if (in_array($nodeStatus, ['done', 'error', 'failed'])) {
    try {
        $db     = getDB();
        $dbStatus = ($nodeStatus === 'done') ? 'done' : 'failed';
        $db->prepare("
            UPDATE decrypt_jobs
            SET status = ?, completed_at = NOW()
            WHERE session_id = ? AND status NOT IN ('done','failed')
        ")->execute([$dbStatus, $sessionId]);
    } catch (Throwable $e) { /* ignore if table missing */ }
}

http_response_code($httpCode >= 400 ? $httpCode : 200);
echo json_encode($data);

