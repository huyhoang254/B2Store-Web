<?php
/**
 * api/decrypt-download.php
 * Streams the decrypted output ZIP from the Node service to the browser.
 * Any logged-in user with the session ID can download.
 */
require_once '../config.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Not authenticated.']));
}

$sessionId = trim($_GET['session_id'] ?? '');
if (empty($sessionId) || !preg_match('/^[0-9a-f\-]{36}$/i', $sessionId)) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid session ID.']));
}

$downloadUrl = rtrim(DECRYPT_SERVICE_URL, '/') . '/download/' . urlencode($sessionId);

// Disable output buffering
if (ob_get_level()) ob_end_clean();

$ch = curl_init($downloadUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 300,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_HTTPHEADER     => ['x-decrypt-secret: ' . DECRYPT_API_SECRET],
]);

$zipData  = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if (ob_get_level()) ob_end_clean();
curl_close($ch);

// Helper: update job status in DB by session_id
function updateJobStatus(string $sessionId, string $status): void {
    try {
        $db = getDB();
        $db->prepare("UPDATE decrypt_jobs SET status = ?, completed_at = NOW() WHERE session_id = ? AND status != 'done'")
           ->execute([$status, $sessionId]);
    } catch (Throwable $e) { /* ignore if table missing */ }
}

if ($httpCode >= 200 && $httpCode < 300 && !empty($zipData)) {

    // Save to logs/unlocked_files
    $downloadsDir = __DIR__ . '/../logs/unlocked_files';
    if (!is_dir($downloadsDir)) @mkdir($downloadsDir, 0777, true);
    $savePath = $downloadsDir . '/decrypted_' . $sessionId . '.zip';

    // Fallback to /tmp/unlocked_files
    if (@file_put_contents($savePath, $zipData) === false) {
        $tmpDir = sys_get_temp_dir() . '/unlocked_files';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0777, true);
        $savePath = $tmpDir . '/decrypted_' . $sessionId . '.zip';
        @file_put_contents($savePath, $zipData);
    }

    // ✅ Mark job as done so the slot is freed and quota is counted correctly
    updateJobStatus($sessionId, 'done');

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="decrypted_' . $sessionId . '.zip"');
    header('Content-Length: ' . strlen($zipData));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $zipData;
    exit;

} else {
    // ❌ Mark job as failed so the slot is freed
    updateJobStatus($sessionId, 'failed');

    $errorOutput = !empty($zipData) ? $zipData : json_encode(['error' => 'API connection failed']);
    header('Content-Type: application/json');
    http_response_code($httpCode >= 400 ? $httpCode : 502);
    echo $errorOutput;
    exit;
}
