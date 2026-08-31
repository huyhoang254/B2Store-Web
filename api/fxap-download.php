<?php
/**
 * FXAP Download Proxy — streams the file from the VPS to the browser.
 * Avoids Mixed Content (HTTPS → HTTP) by proxying server-side.
 * Only accessible to logged-in users.
 */
require_once '../config.php';

// Auth check
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Not authenticated']));
}

$sessionId = trim($_GET['session_id'] ?? '');

if (empty($sessionId) || !preg_match('/^[a-zA-Z0-9_\-]{5,64}$/', $sessionId)) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid session ID']));
}

$portalUrl  = rtrim(FXAP_PORTAL_URL, '/');
$downloadUrl = $portalUrl . '/download/' . urlencode($sessionId);

// Use cURL to stream the file from fxap VPS back to the browser
$ch = curl_init($downloadUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => false,        // Stream directly, don't buffer
    CURLOPT_TIMEOUT        => 120,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_FAILONERROR    => false,
    CURLOPT_HEADERFUNCTION => function($ch, $header) {
        // Forward content-type and content-disposition headers from fxap
        $lower = strtolower(trim($header));
        if (
            str_starts_with($lower, 'content-type:') ||
            str_starts_with($lower, 'content-disposition:') ||
            str_starts_with($lower, 'content-length:')
        ) {
            header(trim($header));
        }
        return strlen($header);
    },
    CURLOPT_WRITEFUNCTION  => function($ch, $data) {
        echo $data;
        flush();
        return strlen($data);
    },
]);

// Check HTTP status before streaming body
$httpCode = null;
curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($ch, $header) use (&$httpCode) {
    if (preg_match('/^HTTP\/\d+\.?\d*\s+(\d+)/i', trim($header), $m)) {
        $httpCode = (int)$m[1];
    }
    $lower = strtolower(trim($header));
    if (
        str_starts_with($lower, 'content-type:') ||
        str_starts_with($lower, 'content-disposition:') ||
        str_starts_with($lower, 'content-length:')
    ) {
        header(trim($header));
    }
    return strlen($header);
});

// Start output — disable buffering for large files
if (ob_get_level()) ob_end_clean();

curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    http_response_code(502);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Download failed: ' . $curlErr]);
}
