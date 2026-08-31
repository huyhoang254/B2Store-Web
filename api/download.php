<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$script_id = intval($_GET['id'] ?? 0);

if ($script_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid script ID']);
    exit;
}

$db = getDB();

try {
    // Get script details including category VIP, Booster status, and Price
    $stmt = $db->prepare("
        SELECT s.download_url, s.title, s.price, c.is_vip as category_is_vip, c.is_booster as category_is_booster, c.name as category_name
        FROM scripts s
        JOIN categories c ON s.category_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$script_id]);
    $script = $stmt->fetch();
    
    if (!$script) {
        echo json_encode(['success' => false, 'error' => 'Script not found']);
        exit;
    }
    
    // Check permissions
    $user = $_SESSION['user'];
    $userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
    $isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
    $isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);
    $hasVipRole = isset($_SESSION['user']['has_vip_role']) && $_SESSION['user']['has_vip_role'];
    $hasBoosterRole = isset($_SESSION['user']['has_booster_role']) && $_SESSION['user']['has_booster_role'];
    $userDbId = $user['db_id'] ?? 0;
    
    // If script is in VIP category, check VIP permissions
    if ($script['category_is_vip']) {
        $hasAccess = $isOwner || $isAdmin || $hasVipRole;
        
        if (!$hasAccess) {
            // Log unauthorized download attempt
            logIPActivity($user['db_id'] ?? null, 'download_blocked', '/api/download.php', [
                'script_id' => $script_id,
                'script_title' => $script['title'],
                'category' => $script['category_name'],
                'reason' => 'no_vip_access'
            ]);
            
            echo json_encode([
                'success' => false, 
                'error' => 'VIP access required',
                'message' => 'This script is VIP-only. You need the VIP role to download it.'
            ]);
            exit;
        }
    }
    
    // If script is in Booster category, check Booster permissions
    if ($script['category_is_booster']) {
        $hasAccess = $isOwner || $isAdmin || $hasBoosterRole;
        
        if (!$hasAccess) {
            // Log unauthorized download attempt
            logIPActivity($user['db_id'] ?? null, 'download_blocked', '/api/download.php', [
                'script_id' => $script_id,
                'script_title' => $script['title'],
                'category' => $script['category_name'],
                'reason' => 'no_booster_access'
            ]);
            
            echo json_encode([
                'success' => false, 
                'error' => 'Server Booster access required',
                'message' => 'This script is Booster-only. You need to boost the Discord server to download it.'
            ]);
            exit;
        }
    }

    // Check if script is Paid (price > 0)
    $scriptPrice = (float)($script['price'] ?? 0);
    if ($scriptPrice > 0 && !$isOwner && !$isAdmin) {
        $purchStmt = $db->prepare("SELECT id FROM user_purchases WHERE user_id = ? AND script_id = ?");
        $purchStmt->execute([$userDbId, $script_id]);
        $hasPurchased = (bool)$purchStmt->fetch();

        if (!$hasPurchased) {
            echo json_encode([
                'success' => false,
                'error' => 'Sản phẩm này có phí (' . number_format($scriptPrice, 0, ',', '.') . ' VNĐ). Vui lòng mua vào giỏ hàng trước khi tải.',
                'require_purchase' => true,
                'price' => $scriptPrice
            ]);
            exit;
        }
    }
    
    if (empty($script['download_url'])) {
        echo json_encode(['success' => false, 'error' => 'No download file available']);
        exit;
    }
    
    // Increment download count
    $db->exec("UPDATE scripts SET downloads = downloads + 1 WHERE id = $script_id");
    
    // Track who downloaded (insert into script_downloads table)
    $stmt = $db->prepare("
        INSERT INTO script_downloads (script_id, user_id, ip_address)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([
        $script_id,
        $user['db_id'] ?? null,
        getClientIP()
    ]);
    
    // Format filename as: <product_name>_<ddmmyyyy>.<extension>
    $originalUrl = $script['download_url'];
    $path = parse_url($originalUrl, PHP_URL_PATH);
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    if (empty($ext)) {
        $ext = 'zip';
    }

    // Helper: Remove Vietnamese/Latin accents
    $titleNoAccents = $script['title'];
    $accentsMap = [
        'a' => '/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/iu',
        'e' => '/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/iu',
        'i' => '/(ì|í|ị|ỉ|ĩ)/iu',
        'o' => '/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/iu',
        'u' => '/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/iu',
        'y' => '/(ỳ|ý|ỵ|ỷ|ỹ)/iu',
        'd' => '/(đ)/iu',
        'A' => '/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/iu',
        'E' => '/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/iu',
        'I' => '/(Ì|Í|Ị|Ỉ|Ĩ)/iu',
        'O' => '/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/iu',
        'U' => '/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/iu',
        'Y' => '/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/iu',
        'D' => '/(Đ)/iu'
    ];
    foreach ($accentsMap as $replacement => $pattern) {
        $titleNoAccents = preg_replace($pattern, $replacement, $titleNoAccents);
    }

    // Clean title for filename (alphanumeric, underscores, hyphens)
    $cleanTitle = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $titleNoAccents);
    $cleanTitle = trim($cleanTitle, '_');
    if (empty($cleanTitle)) {
        $cleanTitle = 'product';
    }

    // Date formatted as ddmmyyyy (e.g. 30082026 for 30/08/2026)
    $dateStr = date('dmY');
    $formattedFilename = "{$cleanTitle}_{$dateStr}.{$ext}";

    // Handle Direct File Stream request (stream=1)
    $isStream = isset($_GET['stream']) && $_GET['stream'] == '1';
    $localFilePath = __DIR__ . '/../' . ltrim($originalUrl, '/');

    if ($isStream && file_exists($localFilePath) && is_file($localFilePath)) {
        if (ob_get_level()) ob_end_clean();
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $formattedFilename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Content-Length: ' . filesize($localFilePath));
        readfile($localFilePath);
        exit;
    }

    // Is it a local file?
    $isLocal = !filter_var($originalUrl, FILTER_VALIDATE_URL) && file_exists($localFilePath);
    $finalDownloadUrl = $isLocal ? 'api/download.php?id=' . $script_id . '&stream=1' : $originalUrl;

    // Return download URL & formatted filename as JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'download_url' => $finalDownloadUrl,
        'raw_url' => $originalUrl,
        'filename' => $formattedFilename
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
