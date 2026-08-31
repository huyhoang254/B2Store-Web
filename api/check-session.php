<?php
/**
 * Check Session Validity
 * Returns whether the current session is still valid
 */

require_once '../config.php';

header('Content-Type: application/json');

// Check if session exists and is valid
$valid = isset($_SESSION['user']) && !empty($_SESSION['user']);

// Check if session has expired (30 minutes of inactivity)
if ($valid && isset($_SESSION['last_activity'])) {
    $inactivityTimeout = 30 * 60; // 30 minutes in seconds
    $timeSinceActivity = time() - $_SESSION['last_activity'];
    
    if ($timeSinceActivity > $inactivityTimeout) {
        // Session expired due to inactivity
        session_unset();
        session_destroy();
        $valid = false;
    } else {
        // Update last activity time
        $_SESSION['last_activity'] = time();
    }
} else if ($valid) {
    // Set initial last activity time
    $_SESSION['last_activity'] = time();
}

echo json_encode([
    'valid' => $valid,
    'timestamp' => time()
]);
