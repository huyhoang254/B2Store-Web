<?php
/**
 * VIP System Diagnostic
 * Check if VIP system is working correctly
 */

require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$db = getDB();
$scriptId = $_GET['id'] ?? 0;

if (!$scriptId) {
    die("Please provide a script ID in the URL: ?id=YOUR_SCRIPT_ID");
}

// Get script details
$stmt = $db->prepare("
    SELECT s.*, c.name as category_name, c.is_vip as category_is_vip
    FROM scripts s
    JOIN categories c ON s.category_id = c.id
    WHERE s.id = ?
");
$stmt->execute([$scriptId]);
$script = $stmt->fetch();

if (!$script) {
    die("Script not found with ID: $scriptId");
}

// Get all VIP categories
$vipCats = $db->query("SELECT * FROM categories WHERE is_vip = 1")->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <title>VIP System Diagnostic</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #1a1a2e;
            color: white;
        }
        .box {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            margin: 15px 0;
            border-radius: 8px;
            border-left: 4px solid #5865f2;
        }
        .success { border-left-color: #16c784; }
        .error { border-left-color: #ef4444; }
        .warning { border-left-color: #fbbf24; }
        h1 { color: #5865f2; }
        h3 { margin-top: 0; }
        code {
            background: rgba(0,0,0,0.3);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-vip { background: #ffd700; color: black; }
        .badge-normal { background: #5865f2; color: white; }
    </style>
</head>
<body>
    <h1>🔍 VIP System Diagnostic</h1>
    
    <div class="box">
        <h3>Script Information</h3>
        <p><strong>Script ID:</strong> <?= $script['id'] ?></p>
        <p><strong>Title:</strong> <?= htmlspecialchars($script['title']) ?></p>
        <p><strong>Category:</strong> <?= htmlspecialchars($script['category_name']) ?></p>
        <p><strong>Category is VIP:</strong> 
            <?php if ($script['category_is_vip']): ?>
                <span class="badge badge-vip">✓ YES - VIP Category</span>
            <?php else: ?>
                <span class="badge badge-normal">✗ NO - Regular Category</span>
            <?php endif; ?>
        </p>
    </div>
    
    <div class="box <?= $script['category_is_vip'] ? 'success' : 'warning' ?>">
        <h3>VIP Status Check</h3>
        <?php if ($script['category_is_vip']): ?>
            <p style="color: #16c784;">✅ <strong>This script IS in a VIP category!</strong></p>
            <p>When you click download, you SHOULD see the IP address modal.</p>
            <p>If you don't see it, try:</p>
            <ul>
                <li>Clear your browser cache (Ctrl+Shift+Delete)</li>
                <li>Hard refresh the page (Ctrl+F5)</li>
                <li>Check browser console for errors (F12)</li>
            </ul>
        <?php else: ?>
            <p style="color: #fbbf24;">⚠️ <strong>This script is NOT in a VIP category!</strong></p>
            <p>This is why the IP modal doesn't appear. To fix this:</p>
            <ol>
                <li>Go to Admin Panel → Categories</li>
                <li>Either:
                    <ul>
                        <li>Create a new VIP category (check "VIP Only Category")</li>
                        <li>Or edit the "<?= htmlspecialchars($script['category_name']) ?>" category and check the VIP checkbox</li>
                    </ul>
                </li>
                <li>If you created a new category, move this script to it</li>
            </ol>
        <?php endif; ?>
    </div>
    
    <div class="box">
        <h3>VIP Categories in Database</h3>
        <?php if (empty($vipCats)): ?>
            <p style="color: #ef4444;">❌ <strong>No VIP categories found!</strong></p>
            <p>You need to create at least one VIP category:</p>
            <ol>
                <li>Go to <a href="admin.php" style="color: #5865f2;">Admin Panel</a></li>
                <li>Click "Categories" in the sidebar</li>
                <li>Click "Add Category"</li>
                <li>Check "VIP Only Category"</li>
                <li>Save</li>
            </ol>
        <?php else: ?>
            <p style="color: #16c784;">✅ Found <?= count($vipCats) ?> VIP categor<?= count($vipCats) == 1 ? 'y' : 'ies' ?>:</p>
            <ul>
                <?php foreach ($vipCats as $cat): ?>
                    <li>
                        <strong><?= htmlspecialchars($cat['name']) ?></strong> 
                        (<code><?= $cat['slug'] ?></code>)
                        <?php if ($cat['id'] == $script['category_id']): ?>
                            <span style="color: #16c784;">← Current script is in this category</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    
    <div class="box">
        <h3>Test Download Button</h3>
        <p>Click this button to test the VIP download flow:</p>
        <button 
            onclick="downloadScript(<?= $script['id'] ?>, <?= $script['category_is_vip'] ? 'true' : 'false' ?>)"
            style="padding: 12px 24px; background: linear-gradient(135deg, #5865f2 0%, #4752c4 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: 600;">
            <i class="fas fa-download"></i> Test Download
        </button>
        <p style="margin-top: 15px; font-size: 14px; color: #888;">
            <?php if ($script['category_is_vip']): ?>
                ✅ Should show IP address modal
            <?php else: ?>
                ⚠️ Will download directly (not VIP)
            <?php endif; ?>
        </p>
    </div>
    
    <div class="box">
        <h3>Quick Actions</h3>
        <p>
            <a href="admin.php" style="color: #5865f2; text-decoration: none;">
                <i class="fas fa-cog"></i> Go to Admin Panel
            </a>
        </p>
        <p>
            <a href="script.php?id=<?= $script['id'] ?>" style="color: #5865f2; text-decoration: none;">
                <i class="fas fa-eye"></i> View Script Page
            </a>
        </p>
    </div>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="js/script-detail.js"></script>
</body>
</html>
