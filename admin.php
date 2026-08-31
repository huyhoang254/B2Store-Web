<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$userDiscordId = $user['discord_id'] ?? $user['id'] ?? '';
// Check against array of owners
$isOwner = in_array($userDiscordId, OWNER_DISCORD_IDS);
$isAdmin = ($user['is_admin'] ?? false) || in_array($userDiscordId, ADMIN_DISCORD_IDS);

// Check if user has admin access
if (!$isOwner && !$isAdmin) {
    header('Location: dashboard.php');
    exit;
}

$db = getDB();

// Handle Comments AJAX (GET fetch + POST edit/delete) — all in admin.php
if (isset($_GET['action']) && $_GET['action'] === 'get_comments') {
    header('Content-Type: application/json');
    $comments = $db->query("
        SELECT c.id, c.user_id, c.script_id, c.comment, c.created_at, s.title as script_title
        FROM comments c
        LEFT JOIN scripts s ON c.script_id = s.id
        ORDER BY c.created_at DESC
    ")->fetchAll();
    echo json_encode(['success' => true, 'comments' => $comments]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['edit_comment', 'delete_comment'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'edit_comment') {
        $id = (int)$_POST['id'];
        $comment = trim($_POST['comment'] ?? '');
        $stmt = $db->prepare("UPDATE comments SET comment = ? WHERE id = ?");
        $stmt->execute([$comment, $id]);
        echo json_encode(['success' => true]);
    } elseif ($_POST['action'] === 'delete_comment') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    }
    exit;
}

// Get statistics
$stats = [
    'total_scripts' => (int)$db->query("SELECT COUNT(*) FROM scripts")->fetchColumn(),
    'total_users' => (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_downloads' => (int)$db->query("SELECT SUM(downloads) FROM scripts")->fetchColumn(),
    'total_views' => (int)$db->query("SELECT SUM(views) FROM scripts")->fetchColumn(),
    'pending_reports' => 0, // Reports are sent to Discord webhook
    'scripts_today' => (int)$db->query("SELECT COUNT(*) FROM scripts WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'month_revenue' => (float)$db->query("SELECT SUM(amount) FROM deposits WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn(),
    'all_revenue' => (float)$db->query("SELECT SUM(amount) FROM deposits WHERE status = 'completed'")->fetchColumn(),
    'pending_deposits' => (int)$db->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn(),
    'total_orders' => (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn(),
    'month_orders_revenue' => (float)$db->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn(),
];

// Get site settings
$siteSettings = [];
try {
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    if ($stmt) {
        while ($row = $stmt->fetch()) {
            $siteSettings[$row['setting_key']] = $row['setting_value'];
        }
    }
} catch (PDOException $e) {
    // Table might not exist yet
}

$adActive = $siteSettings['ad_active'] ?? '0';
$adImageUrl = $siteSettings['ad_image_url'] ?? '';
$adLinkUrl = $siteSettings['ad_link_url'] ?? '';

$adSmall1Active = $siteSettings['ad_small_1_active'] ?? '0';
$adSmall1Image = $siteSettings['ad_small_1_image_url'] ?? '';
$adSmall1Link = $siteSettings['ad_small_1_link_url'] ?? '';

$adSmall2Active = $siteSettings['ad_small_2_active'] ?? '0';
$adSmall2Image = $siteSettings['ad_small_2_image_url'] ?? '';
$adSmall2Link = $siteSettings['ad_small_2_link_url'] ?? '';

$adSmall3Active = $siteSettings['ad_small_3_active'] ?? '0';
$adSmall3Image = $siteSettings['ad_small_3_image_url'] ?? '';
$adSmall3Link = $siteSettings['ad_small_3_link_url'] ?? '';

$adSmall4Active = $siteSettings['ad_small_4_active'] ?? '0';
$adSmall4Image = $siteSettings['ad_small_4_image_url'] ?? '';
$adSmall4Link = $siteSettings['ad_small_4_link_url'] ?? '';

// Get recent scripts
$recentScripts = $db->query("
    SELECT s.*, u.username, c.name as category_name
    FROM scripts s
    JOIN users u ON s.user_id = u.id
    JOIN categories c ON s.category_id = c.id
    ORDER BY s.created_at DESC
    LIMIT 10
")->fetchAll();

// Get recent users
$recentUsers = $db->query("
    SELECT * FROM users
    ORDER BY created_at DESC
    LIMIT 10
")->fetchAll();

// Get top scripts
$topScripts = $db->query("
    SELECT s.*, u.username
    FROM scripts s
    JOIN users u ON s.user_id = u.id
    ORDER BY s.downloads DESC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - TC Hub</title>
    <link rel="icon" type="image/x-icon" href="logo.ico">
    <link rel="stylesheet" href="css/dashboard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/admin.css?v=<?php echo time(); ?>">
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
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <i class="fas fa-shield-alt"></i>
                <h2>Admin Panel</h2>
            </div>
            
            <nav class="admin-nav">
                <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#revenue" class="nav-item" onclick="showSection('revenue')">
                    <i class="fas fa-chart-pie"></i>
                    <span>Doanh thu & Stats</span>
                </a>
                <a href="#deposits" class="nav-item" onclick="showSection('deposits')">
                    <i class="fas fa-wallet"></i>
                    <span>Giao dịch Nạp</span>
                    <?php if ($stats['pending_deposits'] > 0): ?>
                    <span class="badge badge-danger" style="background:#ef4444;"><?= $stats['pending_deposits'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="#scripts" class="nav-item" onclick="showSection('scripts')">
                    <i class="fas fa-code"></i>
                    <span>Scripts</span>
                    <span class="badge"><?= $stats['total_scripts'] ?></span>
                </a>
                <a href="#users" class="nav-item" onclick="showSection('users')">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                    <span class="badge"><?= $stats['total_users'] ?></span>
                </a>
                <a href="#categories" class="nav-item" onclick="showSection('categories')">
                    <i class="fas fa-folder"></i>
                    <span>Categories</span>
                </a>
                <a href="#reports" class="nav-item" onclick="showSection('reports')">
                    <i class="fas fa-flag"></i>
                    <span>Reports</span>
                    <?php if ($stats['pending_reports'] > 0): ?>
                    <span class="badge badge-danger"><?= $stats['pending_reports'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="#notifications" class="nav-item" onclick="showSection('notifications')">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="#bans" class="nav-item" onclick="showSection('bans')">
                    <i class="fas fa-ban"></i>
                    <span>Bans</span>
                </a>
                <a href="#webhooks" class="nav-item" onclick="showSection('webhooks')">
                    <i class="fas fa-satellite-dish"></i>
                    <span>Webhooks</span>
                </a>
                <a href="#logs" class="nav-item" onclick="showSection('logs')">
                    <i class="fas fa-terminal"></i>
                    <span>Logs</span>
                </a>
                <a href="ddos-dashboard.php" class="nav-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>DDoS Protection</span>
                </a>
                <a href="#comments" class="nav-item" onclick="showSection('comments')">
                    <i class="fas fa-comments"></i>
                    <span>Comments</span>
                </a>
                <a href="#settings" class="nav-item" onclick="showSection('settings')">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                
                <div class="nav-divider"></div>
                
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    <span>Back to Site</span>
                </a>
                <a href="logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Sidebar Collapse Button (outside sidebar so it's always visible) -->
        <button class="sidebar-collapse-btn" onclick="toggleSidebar()" title="Toggle sidebar">
            <i class="fas fa-chevron-left"></i>
        </button>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Header -->
            <header class="admin-header">
                <div class="header-left">
                    <h1 id="page-title">Dashboard</h1>
                    <div class="status-indicator" style="margin-left: 15px;">
                        <div class="status-dot"></div>
                        Systems Online
                    </div>
                </div>
                <div class="header-right">
                    <div class="admin-user">
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="">
                        <div>
                            <strong><?= htmlspecialchars($user['username']) ?></strong>
                            <span><?= $isOwner ? 'Owner' : 'Admin' ?></span>
                        </div>
            </header>

            <!-- Dashboard Section -->
            <section id="dashboard-section" class="admin-section active">
                <!-- Stats Cards -->
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                    <div class="stat-card" style="border: 1px solid rgba(255,255,255,0.3);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#ffffff;"><?= number_format($stats['month_revenue'], 0, ',', '.') ?> đ</h3>
                            <p>Doanh thu nạp tháng này</p>
                            <span class="stat-change positive">Tháng <?= date('m/Y') ?></span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= number_format($stats['all_revenue'], 0, ',', '.') ?> đ</h3>
                            <p>Tổng doanh thu nạp</p>
                            <span class="stat-change positive"><?= $stats['pending_deposits'] ?> lệnh nạp chờ duyệt</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= number_format($stats['total_orders']) ?></h3>
                            <p>Đơn hàng đã bán</p>
                            <span class="stat-change positive"><?= number_format($stats['month_orders_revenue'], 0, ',', '.') ?> đ tháng này</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= number_format($stats['total_users']) ?></h3>
                            <p>Tổng Thành viên</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <i class="fas fa-code"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= number_format($stats['total_scripts']) ?></h3>
                            <p>Tổng Sản phẩm / Script</p>
                            <span class="stat-change positive">+<?= $stats['scripts_today'] ?> hôm nay</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <i class="fas fa-download"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= number_format($stats['total_downloads']) ?></h3>
                            <p>Lượt tải xuống</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= number_format($stats['total_views']) ?></h3>
                            <p>Lượt xem trang</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions-bar">
                    <button class="action-btn" onclick="showSection('categories'); showAddCategoryModal()">
                        <i class="fas fa-plus-circle"></i> New Category
                    </button>
                    <button class="action-btn" onclick="showSection('notifications'); showCreateNotificationModal()">
                        <i class="fas fa-bell"></i> Send Notification
                    </button>
                    <button class="action-btn" onclick="showSection('bans'); showBanUserModal()">
                        <i class="fas fa-ban"></i> Ban User
                    </button>
                    <button class="action-btn" onclick="showSection('settings')">
                        <i class="fas fa-cog"></i> Settings
                    </button>
                    <button class="action-btn" id="quickToggleMaintenanceBtn" style="color: <?= $isMaintenance ? '#10b981' : 'inherit' ?>" onclick="toggleMaintenance(!document.getElementById('maintenanceToggle').checked)">
                        <i class="fas fa-tools"></i> <span id="quickToggleMaintenanceText"><?= $isMaintenance ? 'Disable Maintenance' : 'Enable Maintenance' ?></span>
                    </button>
                </div>

                <!-- Recent Activity -->
                <div class="admin-grid">
                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-clock"></i> Recent Scripts</h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Author</th>
                                            <th>Category</th>
                                            <th>Downloads</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentScripts as $script): ?>
                                        <tr>
                                            <td>
                                                <a href="script.php?id=<?= $script['id'] ?>" target="_blank">
                                                    <?= htmlspecialchars($script['title']) ?>
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars($script['username']) ?></td>
                                            <td><span class="badge"><?= htmlspecialchars($script['category_name']) ?></span></td>
                                            <td><?= number_format($script['downloads']) ?></td>
                                            <td><?= timeAgo($script['created_at']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-fire"></i> Top Scripts</h3>
                        </div>
                        <div class="card-body">
                            <?php foreach ($topScripts as $index => $script): ?>
                            <div class="top-item">
                                <div class="top-rank">#<?= $index + 1 ?></div>
                                <div class="top-info">
                                    <strong><?= htmlspecialchars($script['title']) ?></strong>
                                    <span>by <?= htmlspecialchars($script['username']) ?></span>
                                </div>
                                <div class="top-stat">
                                    <i class="fas fa-download"></i>
                                    <?= number_format($script['downloads']) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Revenue & Performance Section -->
            <section id="revenue-section" class="admin-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-pie" style="color:#ffffff;"></i> Hiệu suất & Doanh thu tháng</h2>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn-primary" onclick="loadRevenueStats()">
                            <i class="fas fa-sync"></i> Làm mới
                        </button>
                    </div>
                </div>
                <div id="revenue-content">
                    <p class="loading"><i class="fas fa-spinner fa-spin"></i> Đang tải dữ liệu doanh thu...</p>
                </div>
            </section>

            <!-- Deposits Management Section -->
            <section id="deposits-section" class="admin-section">
                <div class="section-header">
                    <h2><i class="fas fa-wallet" style="color:#10b981;"></i> Quản lý Giao dịch Nạp tiền</h2>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn-success" onclick="exportTableToCSV('#deposits-tbody', 'deposits_export.csv')">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                        <button class="btn-primary" onclick="loadDeposits()">
                            <i class="fas fa-sync"></i> Làm mới
                        </button>
                    </div>
                </div>
                <div id="deposits-content">
                    <p class="loading"><i class="fas fa-spinner fa-spin"></i> Đang tải danh sách giao dịch nạp...</p>
                </div>
            </section>

            <!-- Scripts Section -->
            <section id="scripts-section" class="admin-section">
                <div class="section-header">
                    <h2>Manage Scripts & Products</h2>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn-success" onclick="showAddScriptModal()" style="background:#ffffff; border-color:#e0e0e0; color:#000; font-weight:700;">
                            <i class="fas fa-plus-circle"></i> Thêm sản phẩm mới
                        </button>
                        <button class="btn-success" onclick="exportTableToCSV('#scripts-tbody', 'scripts_export.csv')">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                        <button class="btn-primary" onclick="loadScripts()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                    </div>
                </div>
                <div id="scripts-content">
                    <p class="loading">Loading scripts...</p>
                </div>
            </section>

            <!-- Users Section -->
            <section id="users-section" class="admin-section">
                <div class="section-header">
                    <h2>Manage Users</h2>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn-success" onclick="exportTableToCSV('#users-tbody', 'users_export.csv')">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                        <button class="btn-primary" onclick="loadUsers()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                    </div>
                </div>
                <div id="users-content">
                    <p class="loading">Loading users...</p>
                </div>
            </section>

            <!-- Categories Section -->
            <section id="categories-section" class="admin-section">
                <div class="section-header">
                    <h2>Manage Categories</h2>
                    <button class="btn-primary" onclick="showAddCategoryModal()">
                        <i class="fas fa-plus"></i> Add Category
                    </button>
                </div>
                <div id="categories-content">
                    <p class="loading">Loading categories...</p>
                </div>
            </section>

            <!-- Reports Section -->
            <section id="reports-section" class="admin-section">
                <div class="section-header">
                    <h2>Manage Reports</h2>
                    <button class="btn-primary" onclick="loadReports()">
                        <i class="fas fa-sync"></i> Refresh
                    </button>
                </div>
                <div id="reports-content">
                    <p class="loading">Loading reports...</p>
                </div>
            </section>

            <!-- Notifications Section -->
            <section id="notifications-section" class="admin-section">
                <div class="section-header">
                    <h2>Send Notifications</h2>
                    <button class="btn-primary" onclick="showCreateNotificationModal()">
                        <i class="fas fa-plus"></i> Create Notification
                    </button>
                </div>
                <div class="admin-card">
                    <div class="card-body">
                        <p class="info-message">
                            <i class="fas fa-info-circle"></i>
                            Send notifications to all users or specific users. Notifications will appear in their notification panel.
                        </p>
                    </div>
                </div>
                
                <!-- Sent Notifications will be loaded here by JavaScript -->
                <div id="notifications-content"></div>
            </section>

            <!-- Bans Section -->
            <section id="bans-section" class="admin-section">
                <div class="section-header">
                    <h2>Manage Bans</h2>
                    <button class="btn-primary" onclick="showBanUserModal()">
                        <i class="fas fa-ban"></i> Ban User
                    </button>
                </div>
                <div id="bans-content">
                    <p class="loading">Loading bans...</p>
                </div>
            </section>

            <!-- Webhooks Section -->
            <section id="webhooks-section" class="admin-section">
                <div class="section-header">
                    <h2>Sent Webhooks</h2>
                    <button class="btn-primary" onclick="loadWebhooks()">
                        <i class="fas fa-sync"></i> Refresh
                    </button>
                </div>
                <div class="admin-card">
                    <div class="card-body">
                        <p class="info-message">
                            <i class="fas fa-info-circle"></i>
                            Manage Discord webhook messages sent by the system. You can manually delete them here.
                        </p>
                    </div>
                </div>
                <div id="webhooks-content">
                    <p class="loading">Loading webhooks...</p>
                </div>
            </section>

            <!-- Logs Section -->
            <section id="logs-section" class="admin-section">
                <div class="section-header">
                    <h2>System Logs</h2>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn-secondary" onclick="clearLogsDisplay()">
                            <i class="fas fa-eraser"></i> Clear Display
                        </button>
                        <button class="btn-primary" onclick="loadLogs()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                    </div>
                </div>
                
                <div class="admin-card">
                    <div class="card-body">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding: 15px; background: rgba(255, 255, 255, 0.03); border-radius: 8px;">
                            <div style="display: flex; gap: 15px; align-items: center;">
                                <label style="display: flex; align-items: center; gap: 8px; color: #ccc;">
                                    <input type="checkbox" id="autoRefreshLogs" checked onchange="toggleAutoRefresh()">
                                    <span>Auto-refresh (5s)</span>
                                </label>
                                <div style="display: flex; gap: 8px;">
                                    <button class="filter-btn active" data-filter="all" onclick="filterLogs('all')">
                                        All
                                    </button>
                                    <button class="filter-btn" data-filter="error" onclick="filterLogs('error')">
                                        <i class="fas fa-exclamation-circle"></i> Errors
                                    </button>
                                    <button class="filter-btn" data-filter="warning" onclick="filterLogs('warning')">
                                        <i class="fas fa-exclamation-triangle"></i> Warnings
                                    </button>
                                    <button class="filter-btn" data-filter="info" onclick="filterLogs('info')">
                                        <i class="fas fa-info-circle"></i> Info
                                    </button>
                                </div>
                            </div>
                            <div id="log-status" style="color: #43e97b;">
                                <i class="fas fa-circle" style="font-size: 8px;"></i> Live
                            </div>
                        </div>
                        
                        <div id="logs-console" style="background: #0a0a14; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; padding: 15px; max-height: 600px; overflow-y: auto; font-family: 'Courier New', monospace; font-size: 13px; line-height: 1.6;">
                            <div style="color: #43e97b; margin-bottom: 10px;">
                                <i class="fas fa-terminal"></i> System Log Console
                            </div>
                            <div id="logs-content">
                                <p style="color: #666;">Loading recent logs...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Comments Section -->
            <section id="comments-section" class="admin-section">
                <div class="section-header">
                    <h2>Manage Comments</h2>
                    <button class="btn-primary" onclick="loadComments()">
                        <i class="fas fa-sync"></i> Refresh
                    </button>
                </div>
                <div class="admin-card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table" id="comments-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>User ID</th>
                                        <th>Script</th>
                                        <th>Comment</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="comments-tbody">
                                    <tr><td colspan="6" style="text-align:center;color:#666;">Click Refresh to load comments.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Edit Comment Modal -->
            <div id="editCommentModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:9999; align-items:center; justify-content:center; overflow-y:auto;">
                <div style="background:#0d0d10; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:30px; width:500px; max-width:95vw; max-height:90vh; overflow-y:auto;">
                    <h3 style="color:#fff; margin-bottom:20px;"><i class="fas fa-edit"></i> Edit Comment</h3>
                    <input type="hidden" id="editCommentId">
                    <div style="margin-bottom:20px;">
                        <label style="color:#a0a5ad; font-size:0.9rem; display:block; margin-bottom:6px;">Comment</label>
                        <textarea id="editCommentText" rows="5" style="width:100%; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#fff; border-radius:8px; padding:10px 14px; font-family:inherit; resize:vertical;"></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:12px;">
                        <button onclick="document.getElementById('editCommentModal').style.display='none'" style="padding:10px 20px; background:rgba(255,255,255,0.05); color:white; border:1px solid rgba(255,255,255,0.1); border-radius:6px; cursor:pointer;">Cancel</button>
                        <button onclick="saveCommentEdit()" style="padding:10px 24px; background:#ffffff; color:#09090b; border:none; border-radius:6px; cursor:pointer; font-weight:700;"><i class="fas fa-save"></i> Save</button>
                    </div>
                </div>
            </div>

            <!-- Settings Section -->
            <section id="settings-section" class="admin-section">
                <div class="section-header">
                    <h2>Site Settings</h2>
                </div>
                
                <div class="admin-card" style="margin-bottom: 20px;">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px;">
                            <div>
                                <h3 style="margin: 0 0 5px 0; color: white; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-tools" style="color: #cccccc;"></i> Maintenance Mode
                                </h3>
                                <p style="margin: 0; color: #a0a0c0; font-size: 0.9em;">
                                    When enabled, regular users will see the maintenance page. Admins can still log in and browse normally.
                                </p>
                            </div>
                            <div>
                                <label style="position: relative; display: inline-block; width: 50px; height: 26px;">
                                    <input type="checkbox" id="maintenanceToggle" style="opacity: 0; width: 0; height: 0;" <?= $isMaintenance ? 'checked' : '' ?> onchange="toggleMaintenance(this.checked)">
                                    <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: <?= $isMaintenance ? '#10b981' : 'rgba(255,255,255,0.1)' ?>; transition: .4s; border-radius: 34px; box-shadow: inset 0 0 5px rgba(0,0,0,0.2);" id="maintenanceSlider">
                                        <span style="position: absolute; content: ''; height: 18px; width: 18px; left: <?= $isMaintenance ? '28px' : '4px' ?>; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%;"></span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="admin-card" style="margin-bottom: 20px;">
                    <div class="card-body">
                        <div style="padding: 15px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px;">
                                <div>
                                    <h3 style="margin: 0 0 5px 0; color: white; display: flex; align-items: center; gap: 8px;">
                                        <i class="fas fa-external-link-alt" style="color: #ffffff;"></i> Dashboard Popup Ad
                                    </h3>
                                    <p style="margin: 0; color: #a0a0c0; font-size: 0.9em;">
                                        Configure the popup advertisement displayed when users visit the dashboard.
                                    </p>
                                </div>
                                <label style="position: relative; display: inline-block; width: 40px; height: 20px;">
                                    <input type="checkbox" id="adActiveToggle" style="opacity: 0; width: 0; height: 0;" <?= $adActive == '1' ? 'checked' : '' ?> onchange="this.nextElementSibling.style.backgroundColor = this.checked ? '#10b981' : 'rgba(255,255,255,0.1)'; this.nextElementSibling.firstElementChild.style.left = this.checked ? '22px' : '3px';">
                                    <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: <?= $adActive == '1' ? '#10b981' : 'rgba(255,255,255,0.1)' ?>; transition: .4s; border-radius: 34px;">
                                        <span style="position: absolute; content: ''; height: 14px; width: 14px; left: <?= $adActive == '1' ? '22px' : '3px' ?>; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%;"></span>
                                    </span>
                                </label>
                            </div>
                            <div style="display: flex; gap: 15px; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                    <input type="url" id="adImageUrl" value="<?= htmlspecialchars($adImageUrl) ?>" placeholder="Popup Image URL" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                </div>
                                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                    <input type="url" id="adLinkUrl" value="<?= htmlspecialchars($adLinkUrl) ?>" placeholder="Redirect Link" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                </div>
                            </div>

                            <!-- Small Banners Group -->
                            <div style="margin-bottom: 15px;">
                                <h3 style="margin: 0 0 15px 0; color: white; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-layer-group" style="color: #ffffff;"></i> Grid Side-Banners (Up to 4)
                                </h3>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                                    
                                    <?php for($i=1; $i<=4; $i++): 
                                        $act = ${"adSmall{$i}Active"};
                                        $img = ${"adSmall{$i}Image"};
                                        $lnk = ${"adSmall{$i}Link"};
                                    ?>
                                    <div style="background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 15px;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                            <strong style="color: white;">Small Banner <?= $i ?></strong>
                                            <label style="position: relative; display: inline-block; width: 40px; height: 20px;">
                                                <input type="checkbox" id="adSmall<?= $i ?>ActiveToggle" style="opacity: 0; width: 0; height: 0;" <?= $act == '1' ? 'checked' : '' ?> onchange="this.nextElementSibling.style.backgroundColor = this.checked ? '#10b981' : 'rgba(255,255,255,0.1)'; this.nextElementSibling.firstElementChild.style.left = this.checked ? '22px' : '3px';">
                                                <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: <?= $act == '1' ? '#10b981' : 'rgba(255,255,255,0.1)' ?>; transition: .4s; border-radius: 34px;" id="adSmall<?= $i ?>ActiveSlider">
                                                    <span style="position: absolute; content: ''; height: 14px; width: 14px; left: <?= $act == '1' ? '22px' : '3px' ?>; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%;"></span>
                                                </span>
                                            </label>
                                        </div>
                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <input type="url" id="adSmall<?= $i ?>ImageUrl" value="<?= htmlspecialchars($img) ?>" placeholder="Image URL" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 8px; outline: none; font-size: 0.85em;">
                                        </div>
                                        <div class="form-group" style="margin-bottom: 0;">
                                            <input type="url" id="adSmall<?= $i ?>LinkUrl" value="<?= htmlspecialchars($lnk) ?>" placeholder="Redirect Link" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 8px; outline: none; font-size: 0.85em;">
                                        </div>
                                    </div>
                                    <?php endfor; ?>

                                </div>
                
                if (toggleEl && imgEl && lnkEl) {
                            <div style="display: flex; justify-content: flex-end; margin-top: 15px;">
                                <button onclick="saveAdSettings()" style="background: #ffffff; color: #09090b; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; display: flex; align-items: center; gap: 8px; font-weight: 700;">
                                    <i class="fas fa-save"></i> Save Ad Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="admin-card" style="margin-bottom: 20px;">
                    <div class="card-body">
                        <div style="padding: 15px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px;">
                            <h3 style="margin: 0 0 15px 0; color: white; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-gift" style="color: #ffffff;"></i> Manage User Perks
                            </h3>
                            <p style="margin: 0 0 15px 0; color: #a0a0c0; font-size: 0.9em;">
                                Grant or remove credits and subscriptions for a specific user using their Discord ID.
                            </p>
                            
                            <form id="grantPerksForm" onsubmit="event.preventDefault(); grantUserPerks();" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                                    <label style="color:#a0a5ad; font-size:0.85rem; display:block; margin-bottom:6px;">Target Tool</label>
                                    <select id="perksTargetTool" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                        <option value="decryptor">FXAP Decryptor</option>
                                        <option value="fixer">3D Vertex Fixer</option>
                                    </select>
                                </div>
                                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                                    <label style="color:#a0a5ad; font-size:0.85rem; display:block; margin-bottom:6px;">User Discord ID</label>
                                    <input type="text" id="perksDiscordId" required placeholder="Ex: 123456789012345678" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                </div>
                                <div class="form-group" style="flex: 1; min-width: 150px; margin-bottom: 0;">
                                    <label style="color:#a0a5ad; font-size:0.85rem; display:block; margin-bottom:6px;">Credits (+ / -)</label>
                                    <input type="number" id="perksCredits" value="0" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                </div>
                                <div class="form-group" style="flex: 1; min-width: 150px; margin-bottom: 0;">
                                    <label style="color:#a0a5ad; font-size:0.85rem; display:block; margin-bottom:6px;">Quota (+ / -)</label>
                                    <input type="number" id="perksQuota" value="0" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                </div>
                                <div class="form-group" style="flex: 1; min-width: 150px; margin-bottom: 0;">
                                    <label style="color:#a0a5ad; font-size:0.85rem; display:block; margin-bottom:6px;">Set Subscription</label>
                                    <select id="perksSubscription" style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: white; padding: 10px; outline: none; font-size: 0.9em;">
                                        <option value="none">-- Select Option --</option>
                                        <option value="1_day">1 Day</option>
                                        <option value="1_week">1 Week</option>
                                        <option value="1_month">1 Month</option>
                                        <option value="lifetime">Lifetime</option>
                                        <option value="remove" style="color:#f87171;">Remove Sub</option>
                                    </select>
                                </div>
                                <div style="margin-bottom: 0;">
                                    <button type="submit" style="background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; display: flex; align-items: center; gap: 8px; font-weight: 600; font-size: 0.9em; height: 40px;">
                                        <i class="fas fa-check"></i> Apply Perks
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="card-body">
                        <p class="info-message">
                            <i class="fas fa-info-circle"></i>
                            Other settings are configured in <code>config.php</code>
                        </p>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="js/admin.js?v=<?php echo time(); ?>"></script>
    <script src="js/auto-logout.js?v=<?php echo time(); ?>"></script>
    <script>
    // Inline script to bypass aggressive JS caching
    async function saveAdSettings() {
        try {
            const formData = new URLSearchParams();
            
            // Main Banner (hidden, but structure kept)
            const mainToggle = document.getElementById('adActiveToggle');
            const mainImg = document.getElementById('adImageUrl');
            const mainLink = document.getElementById('adLinkUrl');
            
            const isActive = (mainToggle && mainToggle.type !== 'hidden' && mainToggle.checked) ? 1 : 0;
            formData.append('ad_active', isActive);
            formData.append('ad_image_url', mainImg ? mainImg.value.trim() : '');
            formData.append('ad_link_url', mainLink ? mainLink.value.trim() : '');

            // Small Banners
            for(let i=1; i<=4; i++) {
                const toggleEl = document.getElementById('adSmall' + i + 'ActiveToggle');
                const imgEl = document.getElementById('adSmall' + i + 'ImageUrl');
                const lnkEl = document.getElementById('adSmall' + i + 'LinkUrl');
                
                if (toggleEl && imgEl && lnkEl) {
                    formData.append('ad_small_' + i + '_active', toggleEl.checked ? 1 : 0);
                    formData.append('ad_small_' + i + '_image_url', imgEl.value.trim());
                    formData.append('ad_small_' + i + '_link_url', lnkEl.value.trim());
                }
            }

            const response = await fetch('/api/admin/save_settings.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                alert('Ad settings saved successfully!');
                
                // Update Small Sliders visually
                for(let i=1; i<=4; i++) {
                    const sToggle = document.getElementById('adSmall' + i + 'ActiveToggle');
                    const sSlider = document.getElementById('adSmall' + i + 'ActiveSlider');
                    if (sToggle && sSlider) {
                        const knob = sSlider.querySelector('span');
                        if (sToggle.checked) {
                            sSlider.style.backgroundColor = '#10b981';
                            knob.style.left = '22px';
                        } else {
                            sSlider.style.backgroundColor = 'rgba(255,255,255,0.1)';
                            knob.style.left = '3px';
                        }
                    }
                }
            } else {
                alert('Failed to save settings: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            console.error('Error saving ad settings:', e);
            alert('Error saving ad settings: ' + e.message);
        }
    }

    async function grantUserPerks() {
        const discordId = document.getElementById('perksDiscordId').value.trim();
        const credits = document.getElementById('perksCredits').value;
        const quota = document.getElementById('perksQuota').value;
        const subscription = document.getElementById('perksSubscription').value;
        const targetTool = document.getElementById('perksTargetTool').value;

        if (!discordId) {
            alert('Please enter a Discord ID.');
            return;
        }

        try {
            const formData = new URLSearchParams();
            formData.append('discord_id', discordId);
            formData.append('credits', credits);
            formData.append('quota', quota);
            formData.append('subscription', subscription);
            formData.append('target_tool', targetTool);

            const response = await fetch('/api/admin/grant-perks.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                alert('Success: ' + data.message);
                document.getElementById('perksDiscordId').value = '';
                document.getElementById('perksCredits').value = '0';
                document.getElementById('perksQuota').value = '0';
                document.getElementById('perksSubscription').value = 'none';
            } else {
                alert('Error: ' + data.error);
            }
        } catch (error) {
            alert('Failed to process perks request.');
            console.error(error);
        }
    }
    </script>
</body>
</html>

