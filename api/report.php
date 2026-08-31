<?php
// Suppress HTML error output to prevent breaking JSON
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config.php';

header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user'])) {
        throw new Exception('Please log in to report');
    }

    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || !isset($data['script_id']) || !isset($data['reason'])) {
        throw new Exception('Missing required fields');
    }

    $scriptId = (int)$data['script_id'];
    $reason = trim($data['reason']);
    $details = trim($data['details'] ?? '');

    // Get script info
    $db = getDB();
    $stmt = $db->prepare("
        SELECT s.title, u.username as author 
        FROM scripts s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$scriptId]);
    $script = $stmt->fetch();

    if (!$script) {
        throw new Exception('Script not found');
    }

    // Get reporter info
    $user = $_SESSION['user'];
    $reporterName = $user['username'] ?? 'Unknown';
    $reporterId = $user['discord_id'] ?? $user['id'] ?? 'Unknown';
    $userDbId = $user['db_id'] ?? null;

    // Save report to database
    try {
        $stmt = $db->prepare("
            INSERT INTO reports (script_id, user_id, reason, details, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$scriptId, $userDbId, $reason, $details]);
        $reportId = $db->lastInsertId();
    } catch (Exception $e) {
        // If reports table doesn't exist, continue without saving to DB
        // The webhook will still work
        $reportId = null;
    }

    // Create Discord embed
    $embed = [
        'title' => '🚨 Script Report',
        'color' => 15158332, // Red color
        'fields' => [
            [
                'name' => '📝 Script',
                'value' => $script['title'],
                'inline' => true
            ],
            [
                'name' => '👤 Author',
                'value' => $script['author'],
                'inline' => true
            ],
            [
                'name' => '⚠️ Reason',
                'value' => $reason,
                'inline' => false
            ],
            [
                'name' => '📋 Details',
                'value' => $details ?: 'No additional details provided',
                'inline' => false
            ],
            [
                'name' => '👮 Reported By',
                'value' => $reporterName . ' (ID: ' . $reporterId . ')',
                'inline' => false
            ],
            [
                'name' => '🔗 Script Link',
                'value' => 'https://tchub.shop/script.php?id=' . $scriptId,
                'inline' => false
            ]
        ],
        'timestamp' => date('c'),
        'footer' => [
            'text' => 'TC Hub Report System' . ($reportId ? ' | Report #' . $reportId : '')
        ]
    ];

    // Send to Discord webhook
    $webhookData = [
        'embeds' => [$embed]
    ];

    $ch = curl_init(DISCORD_WEBHOOK_URL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($webhookData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Disable SSL verification for local testing if needed
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($response === false) {
        throw new Exception('Curl error: ' . curl_error($ch));
    }
    
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        echo json_encode([
            'success' => true, 
            'message' => 'Report submitted successfully',
            'report_id' => $reportId
        ]);
    } else {
        throw new Exception('Failed to send report to Discord (HTTP ' . $httpCode . ')');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
