<?php
require_once '../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Permission denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$targetDiscordId = trim($_POST['discord_id'] ?? '');
$creditsToAdd = (int)($_POST['credits'] ?? 0);
$quotaToAdd = (int)($_POST['quota'] ?? 0);
$subscriptionType = trim($_POST['subscription'] ?? '');
$targetTool = trim($_POST['target_tool'] ?? 'decryptor');

if (empty($targetDiscordId)) {
    echo json_encode(['success' => false, 'error' => 'Target Discord ID is required']);
    exit;
}

try {
    $db = getDB();

    // Check if user exists
    $stmt = $db->prepare("SELECT id, credits, weekly_quota, subscription_ends_at FROM users WHERE discord_id = ?");
    $stmt->execute([$targetDiscordId]);
    $targetUser = $stmt->fetch();

    if (!$targetUser) {
        echo json_encode(['success' => false, 'error' => 'User not found in database']);
        exit;
    }

    $updates = [];
    $params = [];
    $messageParts = [];

    // Column Names based on Tool
    $colCredits = $targetTool === 'fixer' ? 'fixer_credits' : 'credits';
    $colQuota   = $targetTool === 'fixer' ? 'fixer_weekly_quota' : 'weekly_quota';
    $colSub     = $targetTool === 'fixer' ? 'fixer_subscription_ends_at' : 'subscription_ends_at';

    // Process Credits
    if ($creditsToAdd !== 0) {
        $updates[] = "$colCredits = GREATEST(0, $colCredits + ?)";
        $params[] = $creditsToAdd;
        $sign = $creditsToAdd > 0 ? '+' : '';
        $messageParts[] = "{$sign}{$creditsToAdd} credits";
    }

    // Process Quota
    if ($quotaToAdd !== 0) {
        $updates[] = "$colQuota = GREATEST(0, $colQuota + ?)";
        $params[] = $quotaToAdd;
        $sign = $quotaToAdd > 0 ? '+' : '';
        $messageParts[] = "{$sign}{$quotaToAdd} to weekly quota";
    }

    // Process Subscription
    if (!empty($subscriptionType) && $subscriptionType !== 'none') {
        $validTypes = ['1_day', '1_week', '1_month', 'lifetime', 'remove'];
        if (!in_array($subscriptionType, $validTypes)) {
            echo json_encode(['success' => false, 'error' => 'Invalid subscription type']);
            exit;
        }

        if ($subscriptionType === 'remove') {
            $updates[] = "$colSub = NULL";
            $messageParts[] = "removed subscription";
        } else {
            $now = new DateTime();
            
            if ($subscriptionType === '1_day') {
                $now->modify('+1 day');
            } elseif ($subscriptionType === '1_week') {
                $now->modify('+1 week');
            } elseif ($subscriptionType === '1_month') {
                $now->modify('+1 month');
            } elseif ($subscriptionType === 'lifetime') {
                $now->setDate(2099, 12, 31);
            }

            $newEndsAt = $now->format('Y-m-d H:i:s');
            $updates[] = "$colSub = ?";
            $params[] = $newEndsAt;

            $friendlyType = str_replace('_', ' ', $subscriptionType);
            $messageParts[] = "{$friendlyType} subscription";
        }
    }

    if (empty($updates)) {
        echo json_encode(['success' => false, 'error' => 'No actions specified']);
        exit;
    }

    $params[] = $targetDiscordId; // For WHERE clause
    
    $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE discord_id = ?";
    $updateStmt = $db->prepare($sql);
    $updateStmt->execute($params);

    $finalMessage = "Successfully granted " . implode(" and ", $messageParts) . " to user " . htmlspecialchars($targetDiscordId);
    
    echo json_encode([
        'success' => true,
        'message' => $finalMessage
    ]);

} catch (PDOException $e) {
    error_log("Grant perks error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
