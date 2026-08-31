<?php
require_once '../config.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    die('Not authenticated.');
}

$sessionId = trim($_GET['session_id'] ?? '');
if (empty($sessionId) || !preg_match('/^[0-9a-f\-]{32}$/i', $sessionId)) {
    http_response_code(400);
    die('Invalid session ID.');
}

try {
    $db = getDB();
    $stmt = $db->prepare("SELECT user_id FROM fixer_jobs WHERE session_id = ? AND status = 'done'");
    $stmt->execute([$sessionId]);
    $job = $stmt->fetch();

    if (!$job) {
        http_response_code(404);
        die('Job not found or not finished.');
    }
} catch (Throwable $e) { }

$serviceUrl = rtrim(FIXER_SERVICE_URL, '/') . '/api/download/' . urlencode($sessionId);

$ch = curl_init($serviceUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => false, 
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_HEADER         => false,
]);

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="TC-Hub-Fixed-Models.zip"');

$success = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if (!$success || $httpCode !== 200) {
    http_response_code(500);
    echo "Failed to stream the file from the fixer service.";
}
