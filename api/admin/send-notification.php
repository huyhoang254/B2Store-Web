<?php
require_once '../../config.php';

header('Content-Type: application/json');

// Auth check
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user          = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner       = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin       = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

if (!$isOwner && !$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Parse body
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request body']);
    exit;
}

$type      = $data['type']      ?? 'info';
$recipient = $data['recipient'] ?? 'all';
$userId    = $data['user_id']   ?? null;
$title     = trim($data['title']   ?? '');
$message   = trim($data['message'] ?? '');
$link      = trim($data['link']    ?? '');

if (empty($title) || empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Title and message are required']);
    exit;
}

try {
    $db = getDB();

    // ── Auto-create tables if they don't exist yet ──────────────────────────
    $db->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
          `id`         int(11)      NOT NULL AUTO_INCREMENT,
          `user_id`    int(11)      DEFAULT NULL,
          `is_global`  tinyint(1)   DEFAULT 0,
          `type`       varchar(50)  NOT NULL DEFAULT 'info',
          `title`      varchar(255) NOT NULL,
          `message`    text         NOT NULL,
          `link`       varchar(512) DEFAULT NULL,
          `is_read`    tinyint(1)   DEFAULT 0,
          `created_at` timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `user_id`  (`user_id`),
          KEY `is_read`  (`is_read`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $db->exec("
        CREATE TABLE IF NOT EXISTS `admin_notifications` (
          `id`         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `title`      VARCHAR(255) NOT NULL,
          `message`    TEXT         NOT NULL,
          `type`       VARCHAR(50)  DEFAULT 'info',
          `icon`       VARCHAR(50)  DEFAULT 'fa-bell',
          `created_by` INT          NULL,
          `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `is_active`  TINYINT(1)   DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // ── Auto-purge notifications older than 24 hours ─────────────────────────
    $db->exec("DELETE FROM notifications      WHERE created_at < NOW() - INTERVAL 24 HOUR");
    $db->exec("DELETE FROM admin_notifications WHERE created_at < NOW() - INTERVAL 24 HOUR");

    // ── Resolve recipient list ───────────────────────────────────────────────
    $userIds = [];

    if ($recipient === 'all') {
        $stmt    = $db->query("SELECT id FROM users");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($recipient === 'vip') {
        $stmt    = $db->query("SELECT id FROM users WHERE has_vip_role = 1");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($recipient === 'specific' && $userId) {
        $userIds = [$userId];
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid recipient']);
        exit;
    }

    if (empty($userIds)) {
        echo json_encode(['success' => false, 'error' => 'No users found for this recipient group']);
        exit;
    }

    // ── Insert notifications ────────────────────────────────────────
    if ($recipient === 'all') {
        $stmt = $db->prepare("INSERT INTO notifications (user_id, is_global, type, title, message, link) VALUES (NULL, 1, ?, ?, ?, ?)");
        $stmt->execute([$type, $title, $message, $link ?: null]);
        $count = count($userIds);
    } else {
        $stmt  = $db->prepare("INSERT INTO notifications (user_id, is_global, type, title, message, link) VALUES (?, 0, ?, ?, ?, ?)");
        $count = 0;
        foreach ($userIds as $uid) {
            $stmt->execute([$uid, $type, $title, $message, $link ?: null]);
            $count++;
        }
    }

    // ── Log to admin_notifications ───────────────────────────────────────────
    $iconMap = [
        'success' => 'fa-check-circle',
        'info'    => 'fa-info-circle',
        'warning' => 'fa-exclamation-triangle',
        'error'   => 'fa-times-circle',
    ];
    $icon      = $iconMap[$type] ?? 'fa-bell';
    $createdBy = $user['db_id'] ?? null;

    $adminStmt = $db->prepare("
        INSERT INTO admin_notifications (title, message, type, icon, created_by, created_at, is_active)
        VALUES (?, ?, ?, ?, ?, NOW(), 1)
    ");
    $adminStmt->execute([$title, $message, $type, $icon, $createdBy]);
    $notificationId = $db->lastInsertId();

    echo json_encode([
        'success'         => true,
        'count'           => $count,
        'notification_id' => $notificationId,
    ]);

} catch (PDOException $e) {
    error_log("send-notification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
