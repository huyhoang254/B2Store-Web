<?php
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user = $_SESSION['user'];
$scriptId = intval($_GET['id'] ?? 0);

if (!$scriptId) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => 'Invalid script ID']);
    exit;
}

$db = getDB();

$userDbId = (int)($user['db_id'] ?? 0);

if (!$userDbId) {
    $discordId = $user['discord_id'] ?? $user['id'] ?? null;
    if ($discordId) {
        $dbUser = $db->query("SELECT id FROM users WHERE discord_id = '" . $db->quote($discordId) . "'")->fetch();
        if ($dbUser) {
            $userDbId = $dbUser['id'];
        }
    }
}

if (!$userDbId) {
    echo json_encode(['success' => false, 'error' => 'User DB ID not found']);
    exit;
}

// Get script details
$stmt = $db->prepare("
    SELECT s.*, c.name as category_name, c.slug as category_slug, c.is_vip as category_is_vip, c.is_booster as category_is_booster,
           u.username, u.avatar_url, u.discord_id, u.id as uploader_id,
           (SELECT COUNT(*) FROM saved_scripts WHERE script_id = s.id AND user_id = ?) as is_saved,
           (SELECT COUNT(*) FROM user_purchases WHERE script_id = s.id AND user_id = ?) as is_purchased
    FROM scripts s
    JOIN categories c ON s.category_id = c.id
    JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$userDbId, $userDbId, $scriptId]);
$script = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$script) {
    echo json_encode(['success' => false, 'error' => 'Script not found']);
    exit;
}

// Check VIP and Booster access
$isVipScript = $script['category_is_vip'] ?? false;
$isBoosterScript = $script['category_is_booster'] ?? false;
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
$hasVipRole = isset($_SESSION['user']['has_vip_role']) && $_SESSION['user']['has_vip_role'];
$hasBoosterRole = isset($_SESSION['user']['has_booster_role']) && $_SESSION['user']['has_booster_role'];

// Check VIP access
if ($isVipScript && !($isOwner || $isAdmin || $hasVipRole)) {
    echo json_encode(['success' => false, 'error' => 'VIP access required', 'requires_vip' => true]);
    exit;
}

// Check Booster access
if ($isBoosterScript && !($isOwner || $isAdmin || $hasBoosterRole)) {
    echo json_encode(['success' => false, 'error' => 'Booster access required', 'requires_booster' => true]);
    exit;
}

// Increment view count
$viewKey = 'viewed_script_' . $scriptId;
if (!isset($_SESSION[$viewKey])) {
    $db->exec("UPDATE scripts SET views = views + 1 WHERE id = " . (int)$scriptId);
    $_SESSION[$viewKey] = true;
    $script['views']++; // Update current response too
}

// Get comments
$commentsStmt = $db->prepare("
    SELECT c.*, u.username, u.avatar_url
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.script_id = ?
    ORDER BY c.created_at DESC
");
$commentsStmt->execute([$scriptId]);
$comments = $commentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Format comment times
foreach ($comments as &$comment) {
    $comment['time_ago'] = timeAgo($comment['created_at']);
}

// Get reactions
$reactionsStmt = $db->prepare("
    SELECT emoji, COUNT(*) as count
    FROM reactions
    WHERE script_id = ?
    GROUP BY emoji
    ORDER BY count DESC
");
$reactionsStmt->execute([$scriptId]);
$reactions = $reactionsStmt->fetchAll(PDO::FETCH_ASSOC);

// Format script times and views/downloads
$script['time_ago'] = timeAgo($script['created_at']);
$script['views_formatted'] = number_format($script['views'] ?? 0);
$script['downloads_formatted'] = number_format($script['downloads'] ?? 0);
$script['file_size_formatted'] = !empty($script['file_size']) ? formatFileSize($script['file_size']) : null;
$script['is_saved'] = !empty($script['is_saved']);
$scriptPrice = (float)($script['price'] ?? 0);
$isPurchased = !empty($script['is_purchased']);
$script['price'] = $scriptPrice;
$script['formatted_price'] = $scriptPrice > 0 ? number_format($scriptPrice, 0, ',', '.') . ' VNĐ' : 'Miễn phí';
$script['is_purchased'] = $isPurchased;
$isStaffUser = $isOwner || $isAdmin;

// Extract YouTube ID
$youtubeId = null;
if (!empty($script['youtube_url'])) {
    preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\?\/]+)/', $script['youtube_url'], $matches);
    $youtubeId = $matches[1] ?? null;
}
$script['youtube_id'] = $youtubeId;

// Sanitize output strings
$script['title'] = htmlspecialchars($script['title'] ?? '');
$script['description'] = htmlspecialchars($script['description'] ?? '');
$script['username'] = htmlspecialchars($script['username'] ?? '');
$script['avatar_url'] = htmlspecialchars($script['avatar_url'] ?? '');
if (!empty($script['thumbnail_url'])) $script['thumbnail_url'] = htmlspecialchars($script['thumbnail_url']);
if (!empty($script['tebex_url'])) $script['tebex_url'] = htmlspecialchars($script['tebex_url']);

foreach ($comments as &$comment) {
    if (!empty($comment['comment'])) $comment['comment'] = htmlspecialchars($comment['comment']);
    if (!empty($comment['username'])) $comment['username'] = htmlspecialchars($comment['username']);
    if (!empty($comment['avatar_url'])) $comment['avatar_url'] = htmlspecialchars($comment['avatar_url']);
}

// Silence errors before outputting JSON to ensure clean response
ob_clean();

echo json_encode([
    'success' => true,
    'script' => $script,
    'comments' => $comments,
    'reactions' => $reactions,
    'isVip' => $isVipScript,
    'isStaffUser' => $isStaffUser
]);
