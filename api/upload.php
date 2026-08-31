<?php
require_once '../config.php';

header('Content-Type: application/json');


// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

// Security: Check if IP is blocked
$ipBlock = isIPBlocked();
if ($ipBlock) {
    logIPActivity($_SESSION['user']['db_id'] ?? null, 'upload_blocked', '/api/upload.php', ['reason' => $ipBlock['reason']]);
    echo json_encode(['success' => false, 'error' => 'Your IP has been blocked. Reason: ' . $ipBlock['reason']]);
    exit;
}

// Security: Rate limiting - Max 30 uploads per hour
$rateLimit = checkRateLimit('upload', 30, 3600, $_SESSION['user']['db_id'] ?? null);
if (!$rateLimit['allowed']) {
    echo json_encode([
        'success' => false,
        'error' => 'Rate limit exceeded. You can upload ' . $rateLimit['limit'] . ' scripts per hour. Please try again in ' . ceil($rateLimit['retry_after'] / 60) . ' minutes.',
        'retry_after' => $rateLimit['retry_after']
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$user = $_SESSION['user'];
$db = getDB();

// Check if POST data is empty but content length is not
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
    echo json_encode(['success' => false, 'error' => 'File size exceeds server limits (post_max_size). Please contact your administrator.']);
    exit;
}

// Validate required fields
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$price = (isset($_POST['price']) && trim((string)$_POST['price']) !== '') ? max(0, (float)$_POST['price']) : 0.00;
$category_id = intval($_POST['category_id'] ?? 0);
$youtube_url = trim($_POST['youtube_url'] ?? '');
$tebex_url = trim($_POST['tebex_url'] ?? '');

// Security: Check for spam content
if (isSuspiciousContent($title) || isSuspiciousContent($description)) {
    logIPActivity($user['db_id'] ?? null, 'spam_detected', '/api/upload.php', [
        'title' => $title,
        'description' => substr($description, 0, 100)
    ]);
    echo json_encode(['success' => false, 'error' => 'Suspicious content detected. Please review your submission.']);
    exit;
}

$missing = [];
if (empty($title))
    $missing[] = 'Title';
if (empty($description))
    $missing[] = 'Description';
if ($category_id <= 0)
    $missing[] = 'Category';

if (!empty($missing)) {
    $received_keys = implode(', ', array_keys($_POST));
    echo json_encode([
        'success' => false,
        'error' => 'Missing required fields: ' . implode(', ', $missing) . '. Received fields: [' . $received_keys . ']'
    ]);
    exit;
}

// Check if user is owner or admin
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwnerOrAdmin = in_array($userDiscordId, OWNER_DISCORD_IDS) ||
    ($user['is_admin'] ?? false) ||
    in_array($userDiscordId, ADMIN_DISCORD_IDS);

// Get category information
$stmt = $db->prepare("SELECT slug, name FROM categories WHERE id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

if (!$category) {
    echo json_encode(['success' => false, 'error' => 'Invalid category']);
    exit;
}

// Restrict regular users to only upload to 'User Leaks'
if (!$isOwnerOrAdmin && $category['slug'] !== 'user-leaks') {
    echo json_encode([
        'success' => false,
        'error' => 'Regular users can only upload to "User Leaks" category. Contact an admin to upload to other categories.'
    ]);
    exit;
}

// Handle thumbnail (file upload or URL)
$thumbnail_url = null;

// Check if URL is provided
if (!empty($_POST['thumbnail_url'])) {
    $thumbnail_url = trim($_POST['thumbnail_url']);
    // Validate it's a valid URL
    if (!filter_var($thumbnail_url, FILTER_VALIDATE_URL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid image URL']);
        exit;
    }
}
elseif (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
    // File upload
    $file = $_FILES['thumbnail'];

    // Get file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // Validate file type by extension
    if (!in_array($extension, $allowedImageExtensions)) {
        echo json_encode(['success' => false, 'error' => 'Invalid image type. Only JPG, PNG, GIF, and WEBP are allowed.']);
        exit;
    }

    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        echo json_encode(['success' => false, 'error' => 'Image too large']);
        exit;
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('thumb_') . '.' . $extension;
    $upload_path = UPLOAD_DIR . 'images/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        $thumbnail_url = 'uploads/images/' . $filename;
    }
}

// Handle download file (file upload or URL)
$download_url = null;
$file_size = 0;

// Check if URL is provided (e.g., Gofile link)
if (!empty($_POST['download_url'])) {
    $download_url = trim($_POST['download_url']);
    // Validate it's a valid URL
    if (!filter_var($download_url, FILTER_VALIDATE_URL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid download URL']);
        exit;
    }
    // For external links, we don't have file size
    $file_size = 0;
}
elseif (isset($_FILES['download_file']) && $_FILES['download_file']['error'] === UPLOAD_ERR_OK) {
    // File upload
    $file = $_FILES['download_file'];

    // Get file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['zip', 'rar', '7z'];

    // Validate file type by extension (more reliable than MIME type)
    if (!in_array($extension, $allowedExtensions)) {
        echo json_encode(['success' => false, 'error' => 'Invalid file type. Only ZIP, RAR, and 7Z files are allowed.']);
        exit;
    }

    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        echo json_encode(['success' => false, 'error' => 'File too large']);
        exit;
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('file_') . '.' . $extension;
    $upload_path = UPLOAD_DIR . 'files/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        $download_url = 'uploads/files/' . $filename;
        $file_size = $file['size'];
    }
}

try {
    // Get user's IP address
    $ipAddress = getClientIP();

    // Insert script into database with IP tracking
    $stmt = $db->prepare("
        INSERT INTO scripts (user_id, category_id, title, description, price, thumbnail_url, download_url, youtube_url, tebex_url, file_size, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $user['db_id'],
        $category_id,
        $title,
        $description,
        $price,
        $thumbnail_url,
        $download_url,
        $youtube_url,
        $tebex_url,
        $file_size,
        $ipAddress
    ]);

    $script_id = $db->lastInsertId();

    // Log the upload activity
    logIPActivity($user['db_id'], 'upload', '/api/upload.php', [
        'script_id' => $script_id,
        'title' => $title,
        'category_id' => $category_id
    ]);

    // CREATE GLOBAL NOTIFICATION FOR ALL USERS
    try {
        $notificationTitle = "New Script: " . $title;
        $notificationMessage = "A new script has been uploaded in " . $category['name'] . " category. Check it out now!";
        $notificationLink = "/script.php?id=" . $script_id;
        $notificationType = ($categoryData && $categoryData['is_vip']) ? 'vip' : 'info';

        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, is_global, type, title, message, link, is_read)
            VALUES (NULL, 1, ?, ?, ?, ?, 0)
        ");
        $stmt->execute([
            $notificationType,
            $notificationTitle,
            $notificationMessage,
            $notificationLink
        ]);

        error_log("✅ Global notification created for script: $title");
    }
    catch (Exception $e) {
        error_log("⚠️ Failed to create notification: " . $e->getMessage());
        // Don't fail the upload if notification fails
    }

    // Send Discord webhook notification
    error_log("=== WEBHOOK DEBUG: Starting webhook process for script: $title ===");

    try {
        error_log("WEBHOOK DEBUG: About to require discord-webhook.php");
        require_once '../includes/discord-webhook.php';
        error_log("WEBHOOK DEBUG: discord-webhook.php loaded successfully");

        $scriptData = [
            'id' => $script_id,
            'title' => $title,
            'description' => $description,
            'category_name' => $category['name'],
            'author_name' => $user['username'] ?? 'Unknown',
            'thumbnail_url' => $thumbnail_url,
            'youtube_url' => $youtube_url,
            'tebex_url' => $tebex_url
        ];

        error_log("WEBHOOK DEBUG: Script data prepared, calling sendDiscordScriptNotification");
        $webhookResult = sendDiscordScriptNotification($scriptData, 'new');
        error_log("WEBHOOK DEBUG: sendDiscordScriptNotification returned: " . ($webhookResult ? 'true' : 'false'));

        if ($webhookResult) {
            error_log("✅ Discord webhook sent successfully for script: $title");
        }
        else {
            error_log("❌ Discord webhook FAILED for script: $title - Check webhook URL in config.php");
        }
    }
    catch (Exception $webhookError) {
        error_log("⚠️ Discord webhook ERROR: " . $webhookError->getMessage());
        error_log("⚠️ Stack trace: " . $webhookError->getTraceAsString());
    }

    error_log("=== WEBHOOK DEBUG: Finished webhook process ===");


    echo json_encode([
        'success' => true,
        'script_id' => $script_id,
        'message' => 'Script uploaded successfully'
    ]);



}
catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
