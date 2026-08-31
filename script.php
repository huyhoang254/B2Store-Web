<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$scriptId = $_GET['id'] ?? 0;

if (!$scriptId) {
    header('Location: dashboard.php');
    exit;
}

$db = getDB();

// Get script details
$stmt = $db->prepare("
    SELECT s.*, c.name as category_name, c.slug as category_slug, c.is_vip as category_is_vip, c.is_booster as category_is_booster,
           u.username, u.avatar_url, u.discord_id,
           (SELECT COUNT(*) FROM saved_scripts WHERE script_id = s.id AND user_id = ?) as is_saved,
           (SELECT COUNT(*) FROM user_purchases WHERE script_id = s.id AND user_id = ?) as is_purchased
    FROM scripts s
    JOIN categories c ON s.category_id = c.id
    JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$user['db_id'], $user['db_id'], $scriptId]);
$script = $stmt->fetch();

if (!$script) {
    header('Location: dashboard.php');
    exit;
}

// Check VIP and Booster access
$user = $_SESSION['user'] ?? null;
$isVipScript = $script['category_is_vip'] ?? false;
$isBoosterScript = $script['category_is_booster'] ?? false;
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
$isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
$hasVipRole = isset($_SESSION['user']['has_vip_role']) && $_SESSION['user']['has_vip_role'];
$hasBoosterRole = isset($_SESSION['user']['has_booster_role']) && $_SESSION['user']['has_booster_role'];

// Check VIP access
if ($isVipScript) {
    $hasAccess = $isOwner || $isAdmin || $hasVipRole;
    if (!$hasAccess) {
        // Redirect to dashboard with a message to show VIP modal
        header('Location: dashboard.php?showVip=1');
        exit;
    }
}

// Check Booster access
if ($isBoosterScript) {
    $hasAccess = $isOwner || $isAdmin || $hasBoosterRole;
    if (!$hasAccess) {
        // Redirect to dashboard with a message
        header('Location: dashboard.php?showBooster=1');
        exit;
    }
}

// Increment view count (only once per user per script per session)
$viewKey = 'viewed_script_' . $scriptId;
if (!isset($_SESSION[$viewKey])) {
    $db->exec("UPDATE scripts SET views = views + 1 WHERE id = $scriptId");
    $_SESSION[$viewKey] = true;
}

// Get comments
$comments = $db->prepare("
    SELECT c.*, u.username, u.avatar_url
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.script_id = ?
    ORDER BY c.created_at DESC
");
$comments->execute([$scriptId]);
$comments = $comments->fetchAll();

// Get reactions
$reactions = $db->prepare("
    SELECT emoji, COUNT(*) as count
    FROM reactions
    WHERE script_id = ?
    GROUP BY emoji
    ORDER BY count DESC
");
$reactions->execute([$scriptId]);
$reactions = $reactions->fetchAll();

// Extract YouTube video ID if URL exists
$youtubeId = null;
if ($script['youtube_url']) {
    preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\?\/]+)/', $script['youtube_url'], $matches);
    $youtubeId = $matches[1] ?? null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($script['title']) ?> - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/script-detail.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/theme.css?v=<?php echo time(); ?>">
    <script>
        (function() {
            var t = localStorage.getItem('tcTheme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>
<body>
    <!-- Stellar Comets Background -->
    <div class="stellar-comets">
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
        <div class="comet"></div>
    </div>

    <!-- Grid Overlay -->
    <div class="grid-overlay"></div>

    <div class="script-detail-page">
        <!-- Header -->
        <header class="detail-header">
            <button class="back-btn" onclick="window.history.back()">
                <i class="fas fa-arrow-left"></i>
            </button>
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                <h1 style="margin:0;"><?= htmlspecialchars($script['title']) ?></h1>
                <?php
                $scriptPrice = (float)($script['price'] ?? 0);
                $isPurchased = !empty($script['is_purchased']);
                $currentUserDiscordId = $_SESSION['user']['discord_id'] ?? $_SESSION['user']['id'] ?? '';
                $isStaffUser = in_array($currentUserDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []) ||
                    ($_SESSION['user']['is_admin'] ?? false) ||
                    in_array($currentUserDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
                ?>
                <?php if ($scriptPrice > 0): ?>
                    <span style="background:#ffffff; color:#000; font-weight:700; padding:4px 12px; border-radius:20px; font-size:0.85rem;">
                        <i class="fas fa-tag"></i> <?= number_format($scriptPrice, 0, ',', '.') ?> VNĐ
                    </span>
                <?php else: ?>
                    <span style="background:rgba(16,185,129,0.85); color:#fff; font-weight:600; padding:4px 12px; border-radius:20px; font-size:0.85rem;">
                        <i class="fas fa-check-circle"></i> Miễn phí
                    </span>
                <?php endif; ?>

                <?php if ($isPurchased): ?>
                    <span style="background:rgba(16,185,129,0.18); border:1px solid #10b981; color:#10b981; font-weight:600; padding:4px 12px; border-radius:20px; font-size:0.85rem;">
                        <i class="fas fa-crown"></i> Đã trong bộ sưu tập
                    </span>
                <?php endif; ?>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <button type="button" class="back-btn" onclick="openCartModal()" title="Giỏ hàng" style="position:relative;">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" style="<?= empty($_SESSION['cart']) ? 'display:none;' : '' ?>"><?= count($_SESSION['cart'] ?? []) ?></span>
                </button>
                <button class="close-btn" onclick="window.location.href='dashboard.php'">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </header>

        <div class="detail-content">
            <!-- Video Preview Section -->
            <div class="video-section">
                <?php if ($youtubeId): ?>
                <div class="video-container">
                    <h3><i class="fab fa-youtube"></i> Video Preview</h3>
                    <div class="video-embed">
                        <iframe 
                            src="https://www.youtube.com/embed/<?= htmlspecialchars($youtubeId) ?>" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen>
                        </iframe>
                    </div>
                </div>
                <?php else: ?>
                <div class="image-preview">
                    <img src="<?= htmlspecialchars($script['thumbnail_url'] ?: 'https://via.placeholder.com/800x450/1a1a2e/ffffff?text=No+Preview') ?>" 
                         alt="<?= htmlspecialchars($script['title']) ?>">
                </div>
                <?php endif; ?>

                <!-- Official Product Preview -->
                <?php if ($script['tebex_url']): ?>
                <div class="tebex-section">
                    <h3><i class="fas fa-shopping-cart"></i> Official Product Preview</h3>
                    <a href="<?= htmlspecialchars($script['tebex_url']) ?>" target="_blank" class="tebex-link">
                        <i class="fas fa-external-link-alt"></i>
                        View on Tebex Store
                    </a>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="action-buttons" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <button class="btn-save <?= !empty($script['is_saved']) ? 'active' : '' ?>" onclick="toggleSave(<?= $scriptId ?>)">
                        <i class="fas fa-bookmark"></i>
                        <?= !empty($script['is_saved']) ? 'BỘ SƯU TẬP' : 'LƯU' ?>
                    </button>
                    <?php if ($script['tebex_url']): ?>
                    <a href="<?= htmlspecialchars($script['tebex_url']) ?>" target="_blank" class="btn-tebex">
                        <i class="fas fa-shopping-cart"></i>
                        TEBEX
                    </a>
                    <?php endif; ?>

                    <?php if ($scriptPrice > 0 && !$isPurchased): ?>
                        <button type="button" class="btn-download-main" onclick="addToCart(<?= $scriptId ?>, event)" style="background:rgba(255,255,255,0.15); border:1px solid #ffffff; color:#ffffff; font-weight:600; padding:12px 20px; font-size:0.95rem; cursor:pointer;">
                            <i class="fas fa-cart-plus"></i> THÊM VÀO GIỎ
                        </button>
                        <button type="button" class="btn-download-main" onclick="buyNow(<?= $scriptId ?>, event)" style="background:#ffffff; color:#000; font-weight:700; padding:12px 24px; font-size:0.95rem; border:none; box-shadow:0 4px 15px rgba(255,255,255,0.35); cursor:pointer;">
                            <i class="fas fa-bolt"></i> MUA NGAY (<?= number_format($scriptPrice, 0, ',', '.') ?> VNĐ)
                        </button>
                    <?php else: ?>
                        <button class="btn-download-main" onclick="downloadScript(<?= $scriptId ?>, <?= $isVipScript ? 'true' : 'false' ?>)" style="<?= $isPurchased ? 'background:rgba(16,185,129,0.2); border:1px solid #10b981; color:#10b981;' : '' ?>">
                            <i class="fas <?= $isPurchased ? 'fa-check-circle' : 'fa-download' ?>"></i>
                            <?= $isPurchased ? 'ĐÃ SỞ HỮU &bull; TẢI VỀ' : 'TẢI VỀ' ?>
                        </button>
                    <?php endif; ?>

                    <button class="btn-report" onclick="openReportModal(<?= $scriptId ?>)">
                        <i class="fas fa-flag"></i>
                        REPORT
                    </button>
                </div>

                <!-- Script Info -->
                <div class="script-info">
                    <h3>Description</h3>
                    <p><?= nl2br(htmlspecialchars($script['description'])) ?></p>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <i class="far fa-calendar"></i>
                            <div>
                                <strong>Uploaded</strong>
                                <span><?= timeAgo($script['created_at']) ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="far fa-eye"></i>
                            <div>
                                <strong>Views</strong>
                                <span><?= number_format($script['views']) ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-download"></i>
                            <div>
                                <strong>Downloads</strong>
                                <span><?= number_format($script['downloads']) ?></span>
                            </div>
                        </div>
                        <?php if ($script['file_size']): ?>
                        <div class="info-item">
                            <i class="fas fa-file"></i>
                            <div>
                                <strong>File Size</strong>
                                <span><?= formatFileSize($script['file_size']) ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Reactions -->
                <div class="reactions-section">
                    <div class="reactions-list">
                        <?php 
                        $defaultReactions = ['🔥', '❤️', '👍', '😍', '🎉', '😂', '😮', '😢', '😡', '👎'];
                        
                        // Map reactions for easier lookup
                        $reactionCounts = [];
                        foreach ($reactions as $r) {
                            $reactionCounts[$r['emoji']] = $r['count'];
                        }

                        foreach ($defaultReactions as $emoji):
                            $count = $reactionCounts[$emoji] ?? 0;
                        ?>
                        <button class="reaction-btn" onclick="toggleReaction(<?= $scriptId ?>, '<?= $emoji ?>')">
                            <span class="emoji"><?= $emoji ?></span>
                            <?php if ($count > 0): ?>
                            <span class="count"><?= $count ?></span>
                            <?php endif; ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Comments Section -->
                <div class="comments-section">
                    <h3><i class="far fa-comments"></i> Comments (<?= count($comments) ?>)</h3>
                    
                    <form class="comment-form" onsubmit="submitComment(event, <?= $scriptId ?>)">
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="" class="comment-avatar">
                        <input type="text" placeholder="Share your thoughts..." required>
                        <button type="submit">
                            <i class="fas fa-paper-plane"></i>
                            Post
                        </button>
                    </form>

                    <div class="comments-list">
                        <?php if (empty($comments)): ?>
                        <div class="no-comments">
                            <i class="far fa-comment-slash"></i>
                            <p>No comments yet. Be the first to comment!</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                            <div class="comment-item">
                                <img src="<?= htmlspecialchars($comment['avatar_url']) ?>" alt="" class="comment-avatar">
                                <div class="comment-content">
                                    <div class="comment-header">
                                        <strong><?= htmlspecialchars($comment['username']) ?></strong>
                                        <span class="comment-time"><?= timeAgo($comment['created_at']) ?></span>
                                    </div>
                                    <p><?= htmlspecialchars($comment['comment']) ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <!-- Report Modal -->
    <div id="reportModal" class="report-modal">
        <div class="report-modal-content">
            <div class="report-header">
                <h3>Report Release</h3>
                <button class="close-btn" onclick="closeReportModal()">&times;</button>
            </div>
            
            <div class="report-body">
                <p class="report-subtitle">Please select the reason for reporting this release.</p>
                
                <div class="report-options">
                    <label class="report-option">
                        <input type="radio" name="report_reason" value="Not working">
                        <span class="radio-custom"></span>
                        <span class="option-text">Not working</span>
                    </label>
                    
                    <label class="report-option">
                        <input type="radio" name="report_reason" value="Crashing">
                        <span class="radio-custom"></span>
                        <span class="option-text">Crashing</span>
                    </label>
                    
                    <label class="report-option">
                        <input type="radio" name="report_reason" value="Bugged">
                        <span class="radio-custom"></span>
                        <span class="option-text">Bugged</span>
                    </label>
                    
                    <label class="report-option">
                        <input type="radio" name="report_reason" value="Other">
                        <span class="radio-custom"></span>
                        <span class="option-text">Other</span>
                    </label>
                </div>
                
                <textarea id="reportDetails" placeholder="Provide additional details..." rows="4"></textarea>
                
                <div class="report-actions">
                    <button class="btn-cancel" onclick="closeReportModal()">Cancel</button>
                    <button class="btn-submit-report" onclick="submitReport()">Submit Report</button>
                </div>
            </div>
        </div>
    </div>

    </div>

    <script src="js/dashboard.js?v=<?php echo time(); ?>"></script>
    <script src="js/script-detail.js?v=<?php echo time(); ?>"></script>
    <?php include_once 'includes/cart-modal.php'; ?>
</body>
</html>

