<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$userDbId = (int)($_SESSION['user']['db_id'] ?? 0);
if ($userDbId > 0) {
    syncUserSession($userDbId);
}
$user = $_SESSION['user'];
$userTier = getTierDetails($user['membership_tier'] ?? 'dong');
$db = getDB();

// Get Ad settings
$adSettings = [
    'ad_active' => '0',
    'ad_image_url' => '',
    'ad_link_url' => '',
    'ad_small_1_active' => '0',
    'ad_small_1_image_url' => '',
    'ad_small_1_link_url' => '',
    'ad_small_2_active' => '0',
    'ad_small_2_image_url' => '',
    'ad_small_2_link_url' => '',
    'ad_small_3_active' => '0',
    'ad_small_3_image_url' => '',
    'ad_small_3_link_url' => '',
    'ad_small_4_active' => '0',
    'ad_small_4_image_url' => '',
    'ad_small_4_link_url' => ''
];
try {
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ad_%'");
    if ($stmt) {
        while ($row = $stmt->fetch()) {
            $adSettings[$row['setting_key']] = $row['setting_value'];
        }
    }
} catch (PDOException $e) {
    // Table might not exist yet
}

// Ensure db_id is set in the session (for backward compatibility with active old sessions)
if (!isset($user['db_id'])) {
    $discordId = $user['discord_id'] ?? $user['id'] ?? null;
    if ($discordId) {
        $dbUser = $db->query("SELECT id FROM users WHERE discord_id = '" . $db->quote($discordId) . "'")->fetch();
        if ($dbUser) {
            $user['db_id'] = $dbUser['id'];
            $_SESSION['user']['db_id'] = $dbUser['id'];
        } else {
            // User not found in DB, force logout
            session_destroy();
            header('Location: index.php');
            exit;
        }
    } else {
        session_destroy();
        header('Location: index.php');
        exit;
    }
}
$userDbId = (int) $user['db_id'];

// Helper function to get user role badge
function getUserRoleBadge($discordId, $hasVipRole, $isAdmin)
{
    if (in_array($discordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : [])) {
        return ['label' => 'OWNER', 'class' => 'role-owner'];
    } elseif ($isAdmin || in_array($discordId, ADMIN_DISCORD_IDS)) {
        return ['label' => 'ADMIN', 'class' => 'role-admin'];
    } elseif ($hasVipRole) {
        return ['label' => 'VIP', 'class' => 'role-vip'];
    } else {
        return ['label' => 'USER', 'class' => 'role-user'];
    }
}

// Pagination setup
$itemsPerPage = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $itemsPerPage;

// Get category from URL or default to 'all-scripts'
$categorySlug = $_GET['category'] ?? 'all-scripts';

// Search, Sort, Filter parameters
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$isSearching = $searchTerm !== '';
$sort = $_GET['sort'] ?? 'latest';
$filter = $_GET['filter'] ?? 'all';

// Determine ORDER BY
$orderBy = "s.is_hot DESC, s.created_at DESC";
if ($sort === 'popular') {
    $orderBy = "s.views DESC, s.id DESC";
} elseif ($sort === 'downloads') {
    $orderBy = "s.downloads DESC, s.id DESC";
} elseif ($sort === 'free') {
    $orderBy = "s.price ASC, s.id DESC";
} elseif ($sort === 'paid') {
    $orderBy = "s.price DESC, s.id DESC";
}

// Build WHERE conditions
$whereConditions = [];
$queryParams = [];

if ($categorySlug !== 'all-scripts') {
    $whereConditions[] = "c.slug = ?";
    $queryParams[] = $categorySlug;
}

if ($isSearching) {
    $whereConditions[] = "(s.title LIKE ? OR s.description LIKE ?)";
    $likeTerm = '%' . $searchTerm . '%';
    $queryParams[] = $likeTerm;
    $queryParams[] = $likeTerm;
}

if ($filter === 'free') {
    $whereConditions[] = "(s.price IS NULL OR s.price = 0)";
} elseif ($filter === 'paid') {
    $whereConditions[] = "(s.price > 0)";
} elseif ($filter === 'vip') {
    $whereConditions[] = "(c.is_vip = 1)";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Count total matching scripts
$countStmt = $db->prepare("
    SELECT COUNT(*) 
    FROM scripts s 
    JOIN categories c ON s.category_id = c.id 
    $whereClause
");
$countStmt->execute($queryParams);
$totalScripts = (int)$countStmt->fetchColumn();

// Fetch scripts
$selectStmt = $db->prepare("
    SELECT s.*, c.name as category_name, c.is_vip as category_is_vip, c.is_booster as category_is_booster, u.username, u.avatar_url,
           (SELECT COUNT(*) FROM saved_scripts WHERE script_id = s.id AND user_id = $userDbId) as is_saved,
           (SELECT COUNT(*) FROM user_purchases WHERE script_id = s.id AND user_id = $userDbId) as is_purchased
    FROM scripts s
    JOIN categories c ON s.category_id = c.id
    JOIN users u ON s.user_id = u.id
    $whereClause
    ORDER BY $orderBy
    LIMIT $itemsPerPage OFFSET $offset
");
$selectStmt->execute($queryParams);
$scripts = $selectStmt->fetchAll();

$totalPages = ceil($totalScripts / $itemsPerPage);
if ($totalPages < 1)
    $totalPages = 1;

// Get all categories
$categories = $db->query("SELECT * FROM categories ORDER BY id")->fetchAll();

// Get saved scripts count
$savedCount = $db->query("SELECT COUNT(*) FROM saved_scripts WHERE user_id = $userDbId")->fetchColumn();

// Get stats for banner
$totalUsersCount = 0;
$onlineUsersCount = 0;
$totalDownloadsCount = 0;
try {
    $totalUsersCount = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $onlineUsersCount = (int) $db->query("SELECT COUNT(*) FROM users WHERE TIMESTAMPDIFF(MINUTE, last_login, NOW()) <= 5")->fetchColumn();
    $totalDownloadsCount = (int) $db->query("SELECT COALESCE(SUM(downloads), 0) FROM scripts")->fetchColumn();
} catch (Exception $e) {}

// Get all users - Online users first, then offline users
$recentUsers = $db->query("
    SELECT 
        username, 
        avatar_url, 
        last_login,
        has_vip_role,
        is_admin,
        discord_id,
        TIMESTAMPDIFF(MINUTE, last_login, NOW()) as minutes_since_login,
        CASE 
            WHEN TIMESTAMPDIFF(MINUTE, last_login, NOW()) <= 5 THEN 1
            ELSE 0
        END as is_online
    FROM users
    ORDER BY is_online DESC, last_login DESC
")->fetchAll();

// Get current category name
$currentCategory = array_filter($categories, fn($c) => $c['slug'] === $categorySlug);
$currentCategory = reset($currentCategory);
$categoryName = $currentCategory ? $currentCategory['name'] : 'All Scripts';

// Check if it's an AJAX request to return JSON instead of full HTML
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
if ($isAjax) {
    header('Content-Type: application/json');
    $userDiscordId = $_SESSION['user']['discord_id'] ?? $_SESSION['user']['id'] ?? '';

    // Check permissions
    $isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
    $isAdmin = ($_SESSION['user']['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
    $hasVipRole = isset($_SESSION['user']['has_vip_role']) && $_SESSION['user']['has_vip_role'];
    $hasBoosterRole = isset($_SESSION['user']['has_booster_role']) && $_SESSION['user']['has_booster_role'];

    $scriptsData = [];
    foreach ($scripts as $script) {
        $isVipScript = $script['category_is_vip'] ?? false;
        $isBoosterScript = $script['category_is_booster'] ?? false;

        $hasVipAccess = $isOwner || $isAdmin || $hasVipRole;
        $isVipLocked = $isVipScript && !$hasVipAccess;

        $hasBoosterAccess = $isOwner || $isAdmin || $hasBoosterRole;
        $isBoosterLocked = $isBoosterScript && !$hasBoosterAccess;

        $isLocked = $isVipLocked || $isBoosterLocked;

        $catDisplay = htmlspecialchars(strtoupper($script['category_name']));
        $scriptPrice = (float)($script['price'] ?? 0);
        $isPurchased = !empty($script['is_purchased']);

        $badgeHtml = '<div class="card-badges">';
        if ($scriptPrice > 0) {
            $badgeHtml .= '<div class="card-badge price"><i class="fas fa-tag"></i> ' . number_format($scriptPrice, 0, ',', '.') . ' đ</div>';
        } else {
            $badgeHtml .= '<div class="card-badge free">Miễn phí</div>';
        }

        if ($isVipScript) {
            $badgeHtml .= '<div class="card-badge vip"><i class="fas fa-crown"></i> VIP</div>';
        } elseif ($isBoosterScript) {
            $badgeHtml .= '<div class="card-badge booster"><i class="fas fa-rocket"></i> BOOSTER</div>';
        } elseif (isset($script['is_hot']) && $script['is_hot']) {
            $badgeHtml .= '<div class="card-badge hot"><i class="fas fa-fire"></i> HOT</div>';
        } elseif (strtotime($script['created_at']) >= strtotime('-1 week')) {
            $badgeHtml .= '<div class="card-badge new">NEW</div>';
        }
        $badgeHtml .= '<div class="card-badge category">' . $catDisplay . '</div>';
        $badgeHtml .= '</div>';

        $scriptsData[] = [
            'id' => $script['id'],
            'title' => $script['title'],
            'description' => $script['description'],
            'thumbnail_url' => $script['thumbnail_url'] ?: 'https://via.placeholder.com/300x200/1a1a2e/ffffff?text=No+Image',
            'views' => number_format($script['views']),
            'downloads' => number_format($script['downloads']),
            'time_ago' => timeAgo($script['created_at']),
            'price' => $scriptPrice,
            'is_purchased' => $isPurchased,
            'is_vip' => $isVipScript,
            'is_booster' => $isBoosterScript,
            'is_locked' => $isLocked,
            'is_vip_locked' => $isVipLocked,
            'is_booster_locked' => $isBoosterLocked,
            'badge_html' => $badgeHtml
        ];
    }

    echo json_encode([
        'success' => true,
        'categoryName' => $categoryName,
        'scripts' => $scriptsData,
        'searchTerm' => $searchTerm,
        'sort' => $sort,
        'filter' => $filter,
        'pagination' => [
            'page' => $page,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalScripts' => $totalScripts,
            'categorySlug' => $categorySlug,
            'hasPrev' => $page > 1,
            'hasNext' => $page < $totalPages
        ]
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($categoryName) ?> - TC Hub</title>
    <meta name="dmca-site-verification" content="VHRIWFRvdWFpL3dSaXVVN015VEtvQT090" />
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/mobile.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/script-modal.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/theme.css?v=<?php echo time(); ?>">
    <script>
        // Apply saved theme immediately to prevent flash of wrong theme
        (function() {
            var t = localStorage.getItem('tcTheme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
        // Failsafe queue to capture any clicks that happen before Cloudflare or the browser finishes loading the main JS files
        window._scriptQueue = { open: [], vip: [], booster: [] };
        window.openScript = function (id) { window._scriptQueue.open.push(id); };
        window.showVipModal = function () { window._scriptQueue.vip.push(true); };
        window.showBoosterModal = function () { window._scriptQueue.booster.push(true); };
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

    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1 class="sidebar-logo">
                    <i class="fas fa-vault" style="font-size:1.2rem; margin-right:0.4rem;"></i>B2 Store
                </h1>
            </div>

            <!-- Sidebar Search & Filters -->
            <div class="sidebar-filters">
                <!-- <div>
                    <label class="filter-group-label" for="sidebarSearch">Tìm kiếm</label>
                    <input type="text" id="sidebarSearch" class="sidebar-search-input" placeholder="Tìm script, tác giả..." value="<?= htmlspecialchars($searchTerm) ?>">
                </div> -->
                <div>
                    <label class="filter-group-label" for="sidebarSort">Sắp xếp theo</label>
                    <select id="sidebarSort" class="sidebar-select">
                        <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Xem nhiều nhất</option>
                        <option value="downloads" <?= $sort === 'downloads' ? 'selected' : '' ?>>Tải nhiều nhất</option>
                        <option value="free" <?= $sort === 'free' ? 'selected' : '' ?>>Miễn phí</option>
                        <option value="paid" <?= $sort === 'paid' ? 'selected' : '' ?>>Có phí</option>
                    </select>
                </div>
                <div>
                    <label class="filter-group-label">Bộ lọc</label>
                    <div class="pricing-filter">
                        <button type="button" class="pricing-btn <?= $filter === 'all' ? 'active' : '' ?>" data-filter="all">Tất cả</button>
                        <button type="button" class="pricing-btn <?= $filter === 'free' ? 'active' : '' ?>" data-filter="free">Free</button>
                        <button type="button" class="pricing-btn <?= $filter === 'paid' ? 'active' : '' ?>" data-filter="paid">Có phí</button>
                        <button type="button" class="pricing-btn <?= $filter === 'vip' ? 'active' : '' ?>" data-filter="vip">VIP</button>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?= urlencode($cat['slug']) ?>"
                        class="nav-item <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                        <i class="fas <?= htmlspecialchars($cat['icon']) ?>"></i>
                        <span><?= htmlspecialchars($cat['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer">
                <?php
                $currentUserDiscordId = $_SESSION['user']['discord_id'] ?? $_SESSION['user']['id'] ?? '';
                $isStaffUser = in_array($currentUserDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []) ||
                    ($_SESSION['user']['is_admin'] ?? false) ||
                    in_array($currentUserDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
                ?>
                <?php if ($isStaffUser): ?>
                <a href="admin.php" class="btn-info"
                    style="background: rgba(239, 68, 68, 0.15); border-color: rgba(239, 68, 68, 0.4); color: #ef4444; font-weight: 600;">
                    <i class="fas fa-shield-alt"></i>
                    Admin Dashboard
                </a>
                <?php endif; ?>
                <a href="<?= DISCORD_INVITE_URL ?>" target="_blank" class="btn-discord">
                    <i class="fab fa-discord"></i>
                    Discord
                </a>
                <!-- <button class="btn-legend" onclick="showVipModal()">
                    <i class="fas fa-crown"></i>
                    VIP Space
                </button> -->
                <!-- <a href="profile.php" class="btn-info"
                    style="background: rgba(255, 255, 255, 0.06); border-color: rgba(255, 255, 255, 0.18); color: #d0d0d0;">
                    <i class="fas fa-id-card"></i>
                    Trang cá nhân & Hạng
                </a> -->
                <!-- <a href="download-portal.php" target="_blank" rel="noopener noreferrer" class="btn-info"
                    style="background: rgba(59,130,246,0.12); border-color: rgba(59,130,246,0.3); color: #3b82f6;">
                    <i class="fas fa-download"></i>
                    Download Portal
                </a> -->
                <a href="information.php" class="btn-info">
                    <i class="fas fa-info-circle"></i>
                    Information
                </a>
                <!-- <button class="theme-toggle-btn" id="themeToggleBtn" onclick="toggleTheme()">
                    <span class="toggle-icon" id="themeIcon">☀️</span>
                    <span id="themeLabel">Chế độ sáng</span>
                </button> -->
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="content-header">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search for Scripts, Tags, Authors...">
                </div>
                <!-- Removed FXAP Decrypt link -->
                <?php
                $currentUserDiscordId = $_SESSION['user']['discord_id'] ?? $_SESSION['user']['id'] ?? '';
                $isStaffUser = in_array($currentUserDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []) ||
                    ($_SESSION['user']['is_admin'] ?? false) ||
                    in_array($currentUserDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
                ?>
                <!-- <a href="decrypt-tool.php" class="decrypt-btn">
                    <i class="fas fa-unlock-keyhole"></i>
                    FXAP Decrypt
                </a>
                <a href="fixer-tool.php" class="fixer-btn">
                    <i class="fas fa-cube"></i>
                    3D Fixer
                </a> -->
                <?php if ($isStaffUser): ?>
                    <button class="upload-btn" onclick="openUploadModal()">
                        <i class="fas fa-upload"></i>
                        Upload
                    </button>
                <?php endif; ?>
                <div class="user-menu">
                    <?php
                    // Get unread notification count for badge
                    $unreadNotifCount = 0;
                    try {
                        $unreadNotifCount = $db->query("SELECT COUNT(*) FROM notifications n WHERE (n.user_id = $userDbId AND n.is_read = 0) OR (n.is_global = 1 AND n.id NOT IN (SELECT notification_id FROM user_notification_reads WHERE user_id = $userDbId))")->fetchColumn();
                    } catch (PDOException $e) {
                        // Table might not exist yet
                    }
                    ?>
                    <button class="icon-btn" onclick="openCartModal()" title="Giỏ hàng" style="position: relative;">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-badge" style="<?= empty($_SESSION['cart']) ? 'display:none;' : '' ?>"><?= count($_SESSION['cart'] ?? []) ?></span>
                    </button>
                    <button class="icon-btn" onclick="togglePanel('notifications')">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="notif-count"><?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?></span>
                        <?php endif; ?>
                    </button>
                    <button class="icon-btn" onclick="togglePanel('saved')">
                        <i class="fas fa-bookmark"></i>
                    </button>
                    <button class="icon-btn" onclick="togglePanel('users')">
                        <i class="fas fa-users"></i>
                    </button>
                    <a href="profile.php" style="text-decoration: none; display: flex; align-items: center; gap: 8px;">
                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; background: <?= $userTier['badge_bg'] ?>; color: <?= $userTier['color'] ?>; border: 1px solid <?= $userTier['color'] ?>60;">
                            <i class="fas <?= $userTier['icon'] ?>"></i>
                            <?= htmlspecialchars($userTier['name']) ?>
                        </span>
                    </a>
                    <a href="profile.php" class="user-avatar" title="Trang cá nhân & Cài đặt">
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar">
                    </a>
                </div>
            </header>

            <div class="content-body">


                <?php
                $hasSmallAds = false;
                for ($i = 1; $i <= 4; $i++) {
                    if ($adSettings["ad_small_{$i}_active"] == '1' && !empty($adSettings["ad_small_{$i}_image_url"])) {
                        $hasSmallAds = true;
                        break;
                    }
                }
                if ($hasSmallAds):
                    ?>
                    <style>
                        .small-ads-grid {
                            display: grid;
                            grid-template-columns: repeat(2, 1fr);
                            gap: 20px;
                            margin-bottom: 2rem;
                            width: 100%;
                        }

                        @media (max-width: 768px) {
                            .small-ads-grid {
                                grid-template-columns: 1fr;
                            }
                        }

                        .dashboard-small-ad {
                            border-radius: 12px;
                            overflow: hidden;
                            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.25);
                            transition: transform 0.3s ease, box-shadow 0.3s ease;
                            background: rgba(0, 0, 0, 0.2);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                        }

                        .dashboard-small-ad:hover {
                            transform: translateY(-4px);
                            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.4);
                        }

                        .dashboard-small-ad a {
                            display: block;
                            width: 100%;
                            height: 100%;
                        }

                        .dashboard-small-ad img {
                            width: 100%;
                            height: 90px;
                            display: block;
                            object-fit: cover;
                            border-radius: 12px;
                        }
                    </style>

                    <div class="small-ads-grid">
                        <?php for ($i = 1; $i <= 4; $i++):
                            if ($adSettings["ad_small_{$i}_active"] == '1' && !empty($adSettings["ad_small_{$i}_image_url"])):
                                ?>
                                <div class="dashboard-small-ad">
                                    <a href="<?= htmlspecialchars($adSettings["ad_small_{$i}_link_url"]) ?>" target="_blank"
                                        rel="noopener noreferrer">
                                        <img src="<?= htmlspecialchars($adSettings["ad_small_{$i}_image_url"]) ?>"
                                            alt="Advertisement">
                                    </a>
                                </div>
                                <?php
                            endif;
                        endfor;
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Banner -->
                <div class="stats-banner">
                    <div class="stat-card">
                        <span class="stat-label"><i class="fas fa-users" style="color: #3b82f6; margin-right: 4px;"></i> Total Users</span>
                        <span class="stat-value" id="statTotalUsers"><?= number_format($totalUsersCount) ?></span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label"><i class="fas fa-signal" style="color: #10B981; margin-right: 4px;"></i> Online Now</span>
                        <span class="stat-value" id="statOnlineNow" style="color: #10B981;"><?= number_format($onlineUsersCount) ?></span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label"><i class="fas fa-cloud-download-alt" style="color: #ffffff; margin-right: 4px;"></i> Total Downloads</span>
                        <span class="stat-value" id="statTotalDownloads"><?= number_format($totalDownloadsCount) ?></span>
                    </div>
                    <div class="stat-card premium-card">
                        <span class="stat-label"><i class="fas fa-crown"></i> VIP Space</span>
                        <span class="stat-value" style="font-size:1.1rem; color:#ffffff;">Nâng cấp VIP</span>
                        <button type="button" class="btn-upgrade" onclick="showVipModal()">Khám phá ngay <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <h2 class="section-title"><?= htmlspecialchars($categoryName) ?></h2>

                <div class="scripts-grid" id="scriptsGrid">
                    <?php if (empty($scripts)): ?>
                        <div class="no-scripts">
                            <i class="fas fa-inbox"></i>
                            <h3>No scripts found</h3>
                            <p>Be the first to upload a script in this category!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($scripts as $script):
                            $isVipScript = $script['category_is_vip'] ?? false;
                            $isBoosterScript = $script['category_is_booster'] ?? false;
                            $userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
                            // Check permissions
                            $isOwner = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []);
                            $isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);
                            $hasVipRole = isset($_SESSION['user']['has_vip_role']) && $_SESSION['user']['has_vip_role'];
                            $hasBoosterRole = isset($_SESSION['user']['has_booster_role']) && $_SESSION['user']['has_booster_role'];

                            // Check VIP access
                            $hasVipAccess = $isOwner || $isAdmin || $hasVipRole;
                            $isVipLocked = $isVipScript && !$hasVipAccess;

                            // Check Booster access
                            $hasBoosterAccess = $isOwner || $isAdmin || $hasBoosterRole;
                            $isBoosterLocked = $isBoosterScript && !$hasBoosterAccess;

                            $isLocked = $isVipLocked || $isBoosterLocked;
                            ?>
                            <div class="script-card <?= $isVipScript ? 'vip-script' : '' ?> <?= $isBoosterScript ? 'booster-script' : '' ?> <?= $isLocked ? 'locked' : '' ?>"
                                data-script-id="<?= $script['id'] ?>" data-is-vip="<?= $isVipScript ? 'true' : 'false' ?>">
                                <div class="card-badges">
                                    <?php
                                    $catDisplay = htmlspecialchars(strtoupper($script['category_name']));
                                    $scriptPrice = (float)($script['price'] ?? 0);
                                    $isPurchased = !empty($script['is_purchased']);
                                    ?>
                                    <?php if ($scriptPrice > 0): ?>
                                        <div class="card-badge price"><i class="fas fa-tag"></i> <?= number_format($scriptPrice, 0, ',', '.') ?> đ</div>
                                    <?php else: ?>
                                        <div class="card-badge free">Miễn phí</div>
                                    <?php endif; ?>

                                    <?php if ($isVipScript): ?>
                                        <div class="card-badge vip"><i class="fas fa-crown"></i> VIP</div>
                                    <?php elseif ($isBoosterScript): ?>
                                        <div class="card-badge booster"><i class="fas fa-rocket"></i> BOOSTER</div>
                                    <?php elseif (isset($script['is_hot']) && $script['is_hot']): ?>
                                        <div class="card-badge hot"><i class="fas fa-fire"></i> HOT</div>
                                    <?php elseif (strtotime($script['created_at']) >= strtotime('-1 week')): ?>
                                        <div class="card-badge new">NEW</div>
                                    <?php endif; ?>
                                    <div class="card-badge category"><?= $catDisplay ?></div>
                                </div>

                                <div class="card-image" onclick="<?php
                                if ($isVipLocked) {
                                    echo 'showVipModal()';
                                } elseif ($isBoosterLocked) {
                                    echo 'showBoosterModal()';
                                } else {
                                    echo 'openScript(' . $script['id'] . ')';
                                }
                                ?>">
                                    <img src="<?= htmlspecialchars($script['thumbnail_url'] ?: 'https://via.placeholder.com/300x200/1a1a2e/ffffff?text=No+Image') ?>"
                                        alt="<?= htmlspecialchars($script['title']) ?>">
                                    <div class="card-overlay">
                                        <?php if ($isLocked): ?>
                                            <i class="fas fa-lock"></i>
                                        <?php else: ?>
                                            <i class="fab fa-youtube"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="card-content">
                                    <h3 class="card-title"
                                        onclick="<?= $isLocked ? 'showVipModal()' : 'openScript(' . $script['id'] . ')' ?>">
                                        <?= htmlspecialchars($script['title']) ?>
                                    </h3>
                                    <p class="card-description">
                                        <?= htmlspecialchars($script['description']) ?>
                                    </p>
                                    <div class="card-meta">
                                        <span class="card-date">
                                             <i class="far fa-calendar"></i>
                                            <?= timeAgo($script['created_at']) ?>
                                        </span>
                                        <span class="card-views">
                                            <i class="far fa-eye"></i>
                                            <?= number_format($script['views']) ?>
                                        </span>
                                        <span class="card-downloads">
                                            <i class="fas fa-download"></i>
                                            <?= number_format($script['downloads']) ?>
                                        </span>
                                    </div>

                                    <?php if ($scriptPrice > 0 && !$isPurchased): ?>
                                        <div style="display:flex; gap:6px; margin-top:10px;">
                                            <button type="button" class="download-btn btn-add-cart-card" onclick="addToCart(<?= $script['id'] ?>, event)"
                                                style="flex:1; background:rgba(255,255,255,0.15); border:1px solid #ffffff; color:#ffffff; padding:8px 10px; font-size:0.82rem;">
                                                <i class="fas fa-cart-plus"></i> Thêm giỏ
                                            </button>
                                            <button type="button" class="download-btn btn-buy-now-card" onclick="buyNow(<?= $script['id'] ?>, event)"
                                                style="flex:1.2; background:#ffffff; color:#000; font-weight:700; padding:8px 10px; font-size:0.84rem;">
                                                <i class="fas fa-bolt"></i> Mua ngay
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <button class="download-btn <?= $isPurchased ? 'btn-purchased' : '' ?>"
                                            onclick="downloadScript(<?= $script['id'] ?>, <?= $isVipScript ? 'true' : 'false' ?>)"
                                            <?= $isPurchased ? 'style="background:rgba(16,185,129,0.18); border-color:#10b981; color:#10b981;"' : '' ?>>
                                            <i class="fas <?= $isPurchased ? 'fa-check-circle' : 'fa-download' ?>"></i>
                                            <?= $isPurchased ? 'Đã sở hữu &bull; Tải' : 'Download' ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?category=<?= urlencode($categorySlug) ?>&page=<?= $page - 1 ?>" class="page-link"><i
                                    class="fas fa-arrow-left"></i></a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="fas fa-arrow-left"></i></span>
                        <?php endif; ?>

                        <span class="page-info"><?= $page ?>/<?= $totalPages ?></span>

                        <?php if ($page < $totalPages): ?>
                            <a href="?category=<?= urlencode($categorySlug) ?>&page=<?= $page + 1 ?>" class="page-link"><i
                                    class="fas fa-arrow-right"></i></a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="fas fa-arrow-right"></i></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php include 'includes/dmca-footer.php'; ?>
            </div>
        </main>

    <!-- Right Sidebar Panels -->
    <!-- Notifications Panel -->
    <aside class="right-panel" id="notificationsPanel">
        <div class="panel-header">
            <?php
            // Get notifications count
            $notifCount = 0;
            $notifications = [];
            try {
                // Count unread notifications
                $notifCount = $db->query("
                        SELECT COUNT(*) FROM notifications n
                        WHERE (n.user_id = $userDbId AND n.is_read = 0)
                           OR (n.is_global = 1 AND n.id NOT IN (
                               SELECT notification_id FROM user_notification_reads WHERE user_id = $userDbId
                           ))
                    ")->fetchColumn();

                // Fetch notifications
                $notifications = $db->query("
                        SELECT n.id, n.type, n.title, n.message, n.link, n.created_at, n.is_global,
                            CASE 
                                WHEN n.is_global = 1 THEN 
                                    CASE WHEN unr.user_id IS NOT NULL THEN 1 ELSE 0 END
                                ELSE n.is_read
                            END as is_read
                        FROM notifications n
                        LEFT JOIN user_notification_reads unr ON n.id = unr.notification_id AND unr.user_id = $userDbId
                        WHERE n.user_id = $userDbId OR n.is_global = 1
                        ORDER BY n.created_at DESC 
                        LIMIT 20
                    ")->fetchAll();
            } catch (PDOException $e) {
                // Table might not exist yet
            }
            ?>
            <h3><i class="fas fa-bell"></i> Notifications <?php if ($notifCount > 0): ?><span
                        class="notif-badge"><?= $notifCount ?></span><?php endif; ?></h3>
            <button class="close-panel" onclick="closePanel('notifications')">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <?php if ($notifCount > 0): ?>
            <div style="padding: 1rem; border-bottom: 1px solid var(--glass-border);">
                <button onclick="markAllNotificationsRead()"
                    style="width: 100%; padding: 0.75rem; background: rgba(88, 101, 242, 0.1); color: var(--accent-primary); border: 1px solid var(--accent-primary); border-radius: var(--radius-sm); cursor: pointer; font-weight: 600; transition: all 0.2s ease;">
                    <i class="fas fa-check-double"></i> Mark All as Read
                </button>
            </div>
        <?php endif; ?>

        <div class="panel-content">
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                    <p>No notifications yet</p>
                    <small>You'll be notified about important updates</small>
                </div>
            <?php else: ?>
                <div class="notifications-list">
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notification-item <?= $notif['is_read'] ? 'read' : 'unread' ?>"
                            onclick="markNotificationRead(<?= $notif['id'] ?>, '<?= $notif['link'] ?>')">
                            <div class="notif-icon <?= $notif['type'] ?>">
                                <?php
                                $icons = [
                                    'success' => 'fa-check-circle',
                                    'info' => 'fa-info-circle',
                                    'warning' => 'fa-exclamation-triangle',
                                    'error' => 'fa-times-circle',
                                    'upload' => 'fa-upload',
                                    'download' => 'fa-download',
                                    'comment' => 'fa-comment',
                                    'like' => 'fa-heart'
                                ];
                                $icon = $icons[$notif['type']] ?? 'fa-bell';
                                ?>
                                <i class="fas <?= $icon ?>"></i>
                            </div>
                            <div class="notif-content">
                                <strong><?= htmlspecialchars($notif['title']) ?></strong>
                                <p><?= htmlspecialchars($notif['message']) ?></p>
                                <span class="notif-time"><?= timeAgo($notif['created_at']) ?></span>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                                <div class="unread-dot"></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <aside class="right-panel" id="savedPanel">
        <div class="panel-header">
            <h3><i class="fas fa-bookmark" style="color: #ffffff;"></i> Bộ sưu tập của tôi (<?= $savedCount ?>)</h3>
            <button class="close-panel" onclick="closePanel('saved')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="panel-content">
            <?php if ($savedCount === 0): ?>
                <div class="empty-state">
                    <p>Chưa có sản phẩm nào trong bộ sưu tập</p>
                    <small>Sản phẩm đã mua hoặc đã lưu sẽ xuất hiện ở đây để tải nhanh</small>
                </div>
            <?php else: ?>
                <?php
                $savedScripts = $db->query("
                        SELECT s.id, s.title, s.thumbnail_url, s.price,
                               (SELECT COUNT(*) FROM user_purchases WHERE script_id = s.id AND user_id = $userDbId) as is_purchased
                        FROM saved_scripts ss
                        JOIN scripts s ON ss.script_id = s.id
                        WHERE ss.user_id = $userDbId
                        ORDER BY ss.created_at DESC
                    ")->fetchAll();
                foreach ($savedScripts as $saved):
                    $isPurchasedItem = !empty($saved['is_purchased']) || ((float)($saved['price'] ?? 0) == 0);
                    ?>
                    <div class="saved-item" onclick="openScript(<?= $saved['id'] ?>)" style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <div style="display:flex; align-items:center; gap:10px; min-width:0; flex:1;">
                            <img src="<?= htmlspecialchars($saved['thumbnail_url'] ?: 'https://via.placeholder.com/50') ?>" alt="" style="width:40px; height:32px; border-radius:6px; object-fit:cover;">
                            <span style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:0.85rem;"><?= htmlspecialchars($saved['title']) ?></span>
                        </div>
                        <span style="font-size:0.7rem; font-weight:600; padding:2px 6px; border-radius:4px; white-space:nowrap; background:<?= $isPurchasedItem ? 'rgba(16,185,129,0.18); color:#10b981;' : 'rgba(255,255,255,0.18); color:#ffffff;' ?>">
                            <?= $isPurchasedItem ? 'Đã sở hữu' : 'Đã lưu' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <aside class="right-panel" id="usersPanel">
        <div class="panel-header">
            <h3><i class="fas fa-users"></i> All Users (<?= count($recentUsers) ?>)</h3>
            <button class="close-panel" onclick="closePanel('users')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="panel-content">
            <?php
            $lastOnlineStatus = null;
            foreach ($recentUsers as $recentUser):
                $isOnline = $recentUser['minutes_since_login'] <= 5; // Online if active in last 5 minutes
                $role = getUserRoleBadge($recentUser['discord_id'], $recentUser['has_vip_role'], $recentUser['is_admin']);

                // Add separator when switching from online to offline users
                if ($lastOnlineStatus === true && $isOnline === false) {
                    echo '<div style="border-top: 2px solid var(--glass-border); margin: 1rem 0; padding-top: 0.5rem; position: relative;">';
                    echo '<span style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: var(--bg-secondary); padding: 0 1rem; color: var(--text-muted); font-size: 0.75rem; font-weight: 600;">OFFLINE USERS</span>';
                    echo '</div>';
                }
                $lastOnlineStatus = $isOnline;
                ?>
                <div class="user-item">
                    <div class="user-avatar-wrapper">
                        <img src="<?= htmlspecialchars($recentUser['avatar_url']) ?>" alt="" class="user-item-avatar">
                        <span class="user-status-indicator <?= $isOnline ? 'online' : 'offline' ?>"></span>
                    </div>
                    <div class="user-item-info">
                        <div class="user-item-header">
                            <span class="user-item-name"><?= htmlspecialchars($recentUser['username']) ?></span>
                            <span class="user-role-badge <?= $role['class'] ?>"><?= $role['label'] ?></span>
                        </div>
                        <div class="user-item-status-row">
                            <span class="status-badge <?= $isOnline ? 'status-online' : 'status-offline' ?>">
                                <?= $isOnline ? 'ONLINE' : 'OFFLINE' ?>
                            </span>
                            <span class="user-item-time">
                                <?= $isOnline ? 'Online for ' . timeAgo($recentUser['last_login']) : 'Offline for ' . timeAgo($recentUser['last_login']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </aside>
    </div>

    <!-- Upload Modal -->
    <div class="modal" id="uploadModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Upload Script</h2>
                <button class="close-modal" onclick="closeUploadModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="uploadForm" action="api/upload.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" required>
                        <option value="">Select category</option>
                        <?php
                        $userDiscordId = $_SESSION['user']['discord_id'] ?? $_SESSION['user']['id'] ?? '';
                        $isOwnerOrAdmin = in_array($userDiscordId, defined('OWNER_DISCORD_IDS') ? OWNER_DISCORD_IDS : []) ||
                            ($_SESSION['user']['is_admin'] ?? false) ||
                            in_array($userDiscordId, defined('ADMIN_DISCORD_IDS') ? ADMIN_DISCORD_IDS : []);

                        foreach ($categories as $cat):
                            if ($cat['slug'] === 'all-scripts')
                                continue;
                            if ($isOwnerOrAdmin || $cat['slug'] === 'user-leaks'):
                                ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" placeholder="Give your script a clear title..." required>
                </div>

                <div class="form-group">
                    <label>Giá bán (VNĐ) <span style="font-weight: normal; color: var(--text-muted); font-size: 0.85em;">(Để trống nếu miễn phí)</span></label>
                    <textarea type="number" name="price" min="0" step="1000" placeholder="Để trống = Miễn phí (0 VNĐ)"></textarea>
                    <small style="color: var(--text-muted); display: block; margin-top: 0.25rem;">
                        <i class="fas fa-tag"></i> Nhập giá tiền nếu là sản phẩm bán phí, hoặc để trống / nhập 0 nếu miễn phí.
                    </small>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Explain what the script does, how to install it, etc..."
                        rows="5" required></textarea>
                </div>
                <?php if (!$isOwnerOrAdmin): ?>
                    <div class="form-group" style="margin-top: -1rem; margin-bottom: 2rem;">
                        <small style="color: var(--text-muted); display: block;">
                            <i class="fas fa-info-circle"></i> Regular users can only upload to "User Leaks". Contact an
                            admin to upload to other categories.
                        </small>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Image</label>
                    <div class="upload-toggle-buttons">
                        <button type="button" class="toggle-btn active" onclick="toggleImageMode('file')">
                            <i class="fas fa-upload"></i> Upload File
                        </button>
                        <button type="button" class="toggle-btn" onclick="toggleImageMode('link')">
                            <i class="fas fa-link"></i> Discord Link
                        </button>
                    </div>

                    <div id="imageFileUpload" class="upload-mode">
                        <div class="file-upload">
                            <input type="file" name="thumbnail" id="thumbnailInput" accept="image/*">
                            <label for="thumbnailInput" class="file-upload-label">
                                <i class="fas fa-image"></i>
                                <span>Click to upload an image or GIF</span>
                            </label>
                        </div>
                        <small>Supported formats: PNG, JPG, GIF (animated or not), WEBP</small>
                    </div>

                    <div id="imageLinkUpload" class="upload-mode" style="display: none;">
                        <input type="url" name="thumbnail_url" id="thumbnailUrlInput"
                            placeholder="https://media.discordapp.net/attachments/...">
                        <small>Paste a Discord image or GIF link (cdn.discordapp.com, media.discordapp.net or
                            discord.com/attachments)</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Download File</label>
                    <div class="upload-toggle-buttons">
                        <button type="button" class="toggle-btn active" onclick="toggleFileMode('file')">
                            <i class="fas fa-upload"></i> Upload File
                        </button>
                        <button type="button" class="toggle-btn" onclick="toggleFileMode('link')">
                            <i class="fas fa-link"></i> Gofile Link
                        </button>
                    </div>

                    <div id="fileFileUpload" class="upload-mode">
                        <div class="file-upload">
                            <input type="file" name="download_file" id="fileInput" accept=".zip,.rar,.7z">
                            <label for="fileInput" class="file-upload-label">
                                <i class="fas fa-file-archive"></i>
                                <span>Click to upload file (max 10GB)</span>
                            </label>
                        </div>
                        <small>Maximum file size: 1GB. All file types are encrypted.</small>
                    </div>

                    <div id="fileLinkUpload" class="upload-mode" style="display: none;">
                        <input type="url" name="download_url" id="downloadUrlInput"
                            placeholder="https://gofile.io/d/...">
                        <small>Paste a Gofile link. Upload your file to <a href="https://gofile.io"
                                target="_blank">gofile.io</a> and paste the link here.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>YouTube Preview Link (Optional)</label>
                    <input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=...">
                    <small>Add a YouTube video link for preview (optional)</small>
                </div>


                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeUploadModal()">Cancel</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-upload"></i>
                        Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- VIP Access Modal -->
    <div class="modal" id="vipModal">
        <div class="modal-content vip-modal-content">
            <div class="vip-modal-header">
                <div class="crown-icon-wrapper">
                    <i class="fas fa-crown"></i>
                </div>
                <h2>VIP Space</h2>
                <p>Access the elite of FiveM resources.</p>
            </div>

            <div class="vip-modal-body">
                <p class="vip-description">
                    Join our community and connect to unlock access to exclusive scripts, rare vehicles, and premium
                    tools.
                </p>

                <div class="vip-actions">
                    <a href="auth.php" class="btn-vip-connect">
                        <i class="fas fa-crown"></i> VIP Login via Discord
                    </a>
                    <button class="btn-vip-recover" onclick="showVipRecoveryModal()">
                        <i class="fas fa-sync-alt"></i> Recover My VIP
                    </button>
                </div>

                <div class="vip-requirements">
                    <h3>ACCESS REQUIREMENTS</h3>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Be a member of TC Hub Discord</li>
                        <li><i class="fas fa-check-circle"></i> Have the active VIP role</li>
                        <li><i class="fas fa-check-circle"></i> Authorize profile access</li>
                    </ul>
                </div>
            </div>

            <div class="vip-modal-footer">
                <button class="btn-back" onclick="closeVipModal()">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </button>
            </div>
        </div>
    </div>

    <!-- VIP Recovery Modal -->
    <div class="modal" id="vipRecoveryModal">
        <div class="modal-content vip-modal-content">
            <div class="vip-modal-header">
                <div class="crown-icon-wrapper" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <h2>VIP Recovery</h2>
                <p>Lost your VIP role on Discord?</p>
            </div>

            <div class="vip-modal-body">
                <p class="vip-description">
                    Reconnect to automatically restore your VIP access if you still have the role.
                </p>

                <div class="vip-actions">
                    <a href="auth.php" class="btn-vip-connect"
                        style="background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);">
                        <i class="fab fa-discord"></i> Reconnect to Recover
                    </a>
                </div>

                <div class="vip-requirements">
                    <h3>REQUIRED CONDITIONS</h3>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Previously purchased VIP on TC-HUB</li>
                        <li><i class="fas fa-check-circle"></i> Member of the Discord server</li>
                        <li><i class="fas fa-check-circle"></i> Use the same Discord account</li>
                    </ul>
                </div>
            </div>

            <div class="vip-modal-footer">
                <button class="btn-back" onclick="closeVipRecoveryModal()">
                    <i class="fas fa-arrow-left"></i> Back to VIP Space
                </button>
            </div>
        </div>
    </div>

    <!-- Booster Access Modal -->
    <div class="modal" id="boosterModal">
        <div class="modal-content vip-modal-content booster-modal-content">
            <div class="vip-modal-header booster-modal-header">
                <div class="crown-icon-wrapper booster-icon-wrapper">
                    <i class="fas fa-rocket"></i>
                </div>
                <h2>Booster Space</h2>
                <p>Exclusive perks for our server boosters!</p>
            </div>

            <div class="vip-modal-body">
                <p class="vip-description">
                    Boost our Discord server to unlock access to exclusive booster-only scripts, premium resources, and
                    special tools.
                </p>

                <div class="vip-actions">
                    <a href="auth.php" class="btn-vip-connect btn-booster-connect">
                        <i class="fas fa-rocket"></i> Booster Login via Discord
                    </a>
                </div>

                <div class="vip-requirements">
                    <h3>ACCESS REQUIREMENTS</h3>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Be a member of TC Hub Discord</li>
                        <li><i class="fas fa-check-circle"></i> Boost the Discord server</li>
                        <li><i class="fas fa-check-circle"></i> Authorize profile access</li>
                    </ul>
                </div>
            </div>

            <div class="vip-modal-footer">
                <button class="btn-back" onclick="closeBoosterModal()">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </button>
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

    <!-- Script Details Modal -->
    <div class="script-modal" id="scriptDetailsModal">
        <div class="script-modal-content">
            <button class="script-modal-close" onclick="closeScriptModal()">
                <i class="fas fa-times"></i>
            </button>

            <!-- Modern Loading Overlay -->
            <div class="modal-loading-overlay" id="smLoadingOverlay"
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: #0d0d12; z-index: 100; display: flex; align-items: center; justify-content: center; color: white; opacity: 1; transition: opacity 0.4s ease, visibility 0.4s; pointer-events: none;">
                <div style="display: flex; flex-direction: column; align-items: center; gap: 15px;">
                    <i class="fas fa-circle-notch fa-spin fa-3x" style="color: #5865f2;"></i>
                    <span
                        style="font-family: 'Poppins', sans-serif; font-size: 14px; font-weight: 500; letter-spacing: 2px; color: rgba(255,255,255,0.7);">LOADING...</span>
                </div>
            </div>

            <div class="script-modal-media" id="smMediaContainer">
                <!-- Media injected here -->
            </div>
            <div class="script-modal-details">
                <div class="sm-header">
                    <div class="sm-badges" id="smBadges"></div>
                    <h2 class="sm-title" id="smTitle">Loading...</h2>
                    <div class="sm-description" id="smDescription"></div>
                    <div class="sm-uploader-row">
                        <div class="sm-uploader-info">
                            <img src="" alt="" class="sm-uploader-avatar" id="smUploaderAvatar">
                            <div>
                                <div class="sm-uploader-name" id="smUploaderName"></div>
                                <span class="sm-uploaded-date" id="smUploadedDate"></span>
                            </div>
                        </div>
                        <div class="sm-stats" id="smStats">
                            <!-- Views/Downloads -->
                        </div>
                    </div>
                </div>


                <div class="sm-actions">
                    <div id="smPrimaryAction" style="width: 100%;">
                        <button class="sm-btn-download" id="smBtnDownload" onclick="">
                            <i class="fas fa-download"></i>
                            Download Resource
                        </button>
                    </div>
                    <div class="sm-secondary-actions">
                        <button class="sm-btn-secondary" id="smBtnSave" onclick="">
                            <i class="fas fa-bookmark"></i> Save
                        </button>
                        <button class="sm-btn-secondary" id="smBtnReport" onclick="">
                            <i class="fas fa-flag"></i> Report
                        </button>
                    </div>
                </div>

                <div class="sm-reactions-container">
                    <h4 class="sm-section-title">Reactions <span class="sm-reactions-total"></span></h4>
                    <div class="sm-reactions" id="smReactionsList">
                        <!-- Reactions injected here -->
                    </div>
                </div>

                <div class="sm-comments-container">
                    <h4 class="sm-section-title">Comments (<span id="smCommentsCount">0</span>)</h4>
                    <div class="sm-comments-list" id="smCommentsList">
                        <!-- Comments injected here -->
                    </div>

                    <div class="sm-comment-input-area">
                        <form id="smCommentForm" onsubmit="submitModalComment(event)">
                            <div class="sm-comment-input-row">
                                <input type="text" class="sm-comment-input" id="smCommentInput"
                                    placeholder="Write a comment..." required>
                                <button type="submit" class="sm-comment-submit"><i
                                        class="fas fa-paper-plane"></i></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($adSettings['ad_active'] == '1' && !empty($adSettings['ad_image_url'])): ?>
        <!-- Popup Ad Modal -->
        <div class="ad-popup-overlay" id="adPopupOverlay" style="display: none;">
            <div class="ad-popup-container">
                <div class="ad-popup-header">
                    <div class="ad-popup-title">
                        <span class="ad-popup-dot"></span>
                        <span class="ad-popup-title-text">Piad Advertisement</span>
                    </div>
                    <button class="ad-popup-close" onclick="closeAdPopup()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <a href="<?= htmlspecialchars($adSettings['ad_link_url']) ?>" target="_blank" class="ad-popup-body"
                    onclick="closeAdPopup()">
                    <img src="<?= htmlspecialchars($adSettings['ad_image_url']) ?>" alt="Advertisement">
                </a>
                <div class="ad-popup-footer">
                    <label class="ad-checkbox-container">
                        <input type="checkbox" id="adDontShowAgain">
                        <span class="ad-checkmark"></span>
                        <span class="ad-checkbox-text">Don't show this again</span>
                    </label>
                    <a href="<?= htmlspecialchars($adSettings['ad_link_url']) ?>" target="_blank" class="ad-website-btn"
                        onclick="closeAdPopup()">
                        Go to the website <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php include 'includes/dmca-badge.php'; ?>

    <script data-cfasync="false" src="js/dashboard.js?v=<?php echo time(); ?>"></script>
    <script data-cfasync="false" src="js/auto-logout.js?v=<?php echo time(); ?>"></script>
    <script data-cfasync="false" src="js/mobile.js?v=<?php echo time(); ?>"></script>
    <script data-cfasync="false" src="js/script-modal.js?v=<?php echo time(); ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const adOverlay = document.getElementById('adPopupOverlay');
            if (adOverlay) {
                // Check local storage (forever)
                const hideForever = localStorage.getItem('hideAdPopup') === 'true';

                // Track by PHP session ID to show only once per actual login session
                const currentSessionId = "<?= session_id() ?>";
                const lastShownSessionId = localStorage.getItem('adPopupLastSessionId');

                if (!hideForever && lastShownSessionId !== currentSessionId) {
                    // Remove display none, but add active class for transitions
                    adOverlay.style.display = 'flex';
                    // Small delay to allow display to apply before opacity transition
                    setTimeout(() => {
                        adOverlay.classList.add('active');
                    }, 10);
                    localStorage.setItem('adPopupLastSessionId', currentSessionId);
                }

                // Allow closing by clicking the overlay backdrop
                adOverlay.addEventListener('click', (e) => {
                    if (e.target === adOverlay) {
                        closeAdPopup();
                    }
                });
            }
        });

        function closeAdPopup() {
            const adOverlay = document.getElementById('adPopupOverlay');
            const dontShowCheckbox = document.getElementById('adDontShowAgain');

            if (adOverlay) {
                adOverlay.classList.remove('active');
                setTimeout(() => {
                    adOverlay.style.display = 'none';
                }, 300); // Wait for transition
            }

            if (dontShowCheckbox && dontShowCheckbox.checked) {
                localStorage.setItem('hideAdPopup', 'true');
            }
        }
    </script>
    <?php include_once 'includes/cart-modal.php'; ?>
    <script>
        /* ===== THEME TOGGLE ===== */
        function toggleTheme() {
            var current = document.documentElement.getAttribute('data-theme') || 'dark';
            var next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('tcTheme', next);
            updateThemeButton(next);
        }

        function updateThemeButton(theme) {
            var icon = document.getElementById('themeIcon');
            var label = document.getElementById('themeLabel');
            if (!icon || !label) return;
            if (theme === 'light') {
                icon.textContent = '🌙';
                label.textContent = 'Chế độ tối';
            } else {
                icon.textContent = '☀️';
                label.textContent = 'Chế độ sáng';
            }
        }

        // Init button state on load
        document.addEventListener('DOMContentLoaded', function() {
            var saved = localStorage.getItem('tcTheme') || 'dark';
            updateThemeButton(saved);
        });
    </script>
</body>

</html>
