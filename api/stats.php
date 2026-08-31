<?php
/**
 * Stats API Endpoint
 * Returns site-wide statistics for the Five-Vault stats banner
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once '../config.php';

// Must be logged in
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $db = getDB();

    // Total registered users
    $total_users = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();

    // Online users (active in last 5 minutes)
    $online_users = (int) $db->query("SELECT COUNT(*) FROM users WHERE TIMESTAMPDIFF(MINUTE, last_login, NOW()) <= 5")->fetchColumn();

    // Total downloads across all scripts
    $total_downloads = (int) $db->query("SELECT COALESCE(SUM(downloads), 0) FROM scripts")->fetchColumn();

    // Total scripts
    $total_scripts = (int) $db->query("SELECT COUNT(*) FROM scripts")->fetchColumn();

    echo json_encode([
        'success'         => true,
        'total_users'     => $total_users,
        'online_users'    => $online_users,
        'total_downloads' => $total_downloads,
        'total_scripts'   => $total_scripts,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
