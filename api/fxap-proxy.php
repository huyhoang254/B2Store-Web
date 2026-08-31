<?php
/**
 * FXAP Proxy — calls the fxap download portal on behalf of the browser
 * to avoid CORS errors. Only accessible to logged-in users.
 */
require_once '../config.php'; // Fixed: only one level up from api/

header('Content-Type: application/json');

// Auth check
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

// Validate session_id param
$sessionId = trim($_GET['session_id'] ?? '');

if (empty($sessionId) || !preg_match('/^[a-zA-Z0-9_\-]{5,64}$/', $sessionId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid session ID']);
    exit;
}

// Build the target URL
$portalUrl = rtrim(FXAP_PORTAL_URL, '/');
$statusUrl = $portalUrl . '/status/' . urlencode($sessionId);

// Use cURL (more reliable than file_get_contents, works even if allow_url_fopen is off)
if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $statusUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $raw      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($raw === false || !empty($curlErr)) {
        http_response_code(502);
        echo json_encode(['error' => 'Could not reach the download portal. Make sure fxap is running. (' . $curlErr . ')']);
        exit;
    }
} else {
    // Fallback to file_get_contents
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'timeout'       => 8,
            'header'        => "Accept: application/json\r\n",
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);
    $raw = @file_get_contents($statusUrl, false, $ctx);

    if ($raw === false) {
        http_response_code(502);
        echo json_encode(['error' => 'Could not reach the download portal. Make sure fxap is running.']);
        exit;
    }
}

$data = json_decode($raw, true);

if ($data === null) {
    http_response_code(502);
    echo json_encode(['error' => 'Invalid response from portal. Raw: ' . substr($raw, 0, 200)]);
    exit;
}

echo json_encode($data);
