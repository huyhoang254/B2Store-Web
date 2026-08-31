// Admin Panel JavaScript

// Show section
function showSection(sectionName) {
    // Update navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });

    // Safely apply active state to nav-item target
    const targetNav = document.querySelector(`.nav-item[onclick*="'${sectionName}'"]`) || document.querySelector(`.nav-item[href*="${sectionName}"]`);
    if (targetNav) {
        targetNav.classList.add('active');
    }

    // Update sections
    document.querySelectorAll('.admin-section').forEach(section => {
        section.classList.remove('active');
    });
    document.getElementById(`${sectionName}-section`).classList.add('active');

    // Update page title
    const titles = {
        'dashboard': 'Dashboard',
        'revenue': 'Hiệu suất & Doanh thu tháng',
        'deposits': 'Quản lý Giao dịch Nạp tiền',
        'scripts': 'Manage Scripts & Products',
        'users': 'Manage Users',
        'categories': 'Manage Categories',
        'reports': 'Manage Reports',
        'comments': 'Manage Comments',
        'settings': 'Site Settings'
    };
    document.getElementById('page-title').textContent = titles[sectionName] || sectionName;

    // Load content if needed
    if (sectionName === 'revenue') loadRevenueStats();
    if (sectionName === 'deposits') loadDeposits();
    if (sectionName === 'scripts') loadScripts();
    if (sectionName === 'users') loadUsers();
    if (sectionName === 'categories') loadCategories();
    if (sectionName === 'reports') loadReports();
    if (sectionName === 'notifications') loadNotifications();
    if (sectionName === 'bans') loadBans();
    if (sectionName === 'webhooks') loadWebhooks();
    if (sectionName === 'comments') loadComments();
}

// Load Scripts with Price & Search
async function loadScripts() {
    const content = document.getElementById('scripts-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading scripts...</p>';

    try {
        const response = await fetch('api/admin/get-scripts.php');
        const result = await response.json();

        if (result.success) {
            let html = `
                <div class="admin-card">
                    <div class="card-body">
                        <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap; margin-bottom: 1rem;">
                            <div style="flex: 1; min-width: 220px;">
                                <input
                                    id="scripts-search"
                                    type="search"
                                    placeholder="Search scripts (title, author, category, id)..."
                                    style="width: 100%; padding: 0.75rem 1rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;"
                                />
                            </div>
                            <div style="color: #a0a0c0; font-size: 0.9rem;">
                                <span id="scripts-count">${result.scripts.length}</span> scripts
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Price (Giá)</th>
                                        <th>Author</th>
                                        <th>Category</th>
                                        <th>Downloads</th>
                                        <th>Views</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="scripts-tbody">
            `;

            result.scripts.forEach(script => {
                const p = parseFloat(script.price || 0);
                const priceBadge = p > 0 ? `<span class="badge" style="background: rgba(255,255,255,0.2); color: #ffffff; border: 1px solid #ffffff;">${formatNumber(p)} đ</span>` : '<span class="badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">Miễn phí</span>';

                html += `
                    <tr>
                        <td>#${script.id}</td>
                        <td>
                            <a href="script.php?id=${script.id}" target="_blank" style="font-weight:600; color:#fff;">
                                ${escapeHtml(script.title)}
                            </a>
                            ${script.is_hot == 1 ? '<span style="color:#ef4444; margin-left:4px; font-size:0.75rem;">🔥 HOT</span>' : ''}
                        </td>
                        <td>${priceBadge}</td>
                        <td>${escapeHtml(script.username)}</td>
                        <td><span class="badge">${escapeHtml(script.category_name)}</span></td>
                        <td>${formatNumber(script.downloads)}</td>
                        <td>${formatNumber(script.views)}</td>
                        <td>${formatDate(script.created_at)}</td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <button class="btn-success" onclick="editScript(${script.id})" title="Edit Script">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-danger" onclick="deleteScript(${script.id})" title="Delete Script">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;

            const searchInput = document.getElementById('scripts-search');
            const tbody = document.getElementById('scripts-tbody');
            const countEl = document.getElementById('scripts-count');

            if (searchInput && tbody) {
                const filterRows = () => {
                    const q = (searchInput.value || '').trim().toLowerCase();
                    const rows = Array.from(tbody.querySelectorAll('tr'));
                    let visible = 0;

                    rows.forEach(row => {
                        const text = (row.textContent || '').toLowerCase();
                        const match = !q || text.includes(q);
                        row.style.display = match ? '' : 'none';
                        if (match) visible++;
                    });

                    if (countEl) countEl.textContent = String(visible);
                };

                searchInput.addEventListener('input', filterRows);
                filterRows();
            }
        } else {
            content.innerHTML = '<p class="loading">Failed to load scripts</p>';
        }
    } catch (error) {
        console.error('Error loading scripts:', error);
        content.innerHTML = '<p class="loading">Error loading scripts</p>';
    }
}

// Load Users with Balance and Tier Management
async function loadUsers() {
    const content = document.getElementById('users-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading users...</p>';

    try {
        const response = await fetch('api/admin/get-users.php');
        const result = await response.json();

        if (result.success) {
            let html = `
                <div class="admin-card">
                    <div class="card-body">
                        <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap; margin-bottom: 1rem;">
                            <div style="flex: 1; min-width: 220px;">
                                <input
                                    id="users-search"
                                    type="search"
                                    placeholder="Tìm kiếm user (tên, email, ID, hạng)..."
                                    style="width: 100%; padding: 0.75rem 1rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;"
                                />
                            </div>
                            <div style="color: #a0a0c0; font-size: 0.9rem;">
                                <span id="users-count">${result.users.length}</span> users
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Avatar</th>
                                        <th>Username / Email</th>
                                        <th>Họ tên</th>
                                        <th>Số dư (Balance)</th>
                                        <th>Tổng nạp</th>
                                        <th>Hạng</th>
                                        <th>Quyền</th>
                                        <th>Ngày tham gia</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody id="users-tbody">
            `;

            result.users.forEach(user => {
                const bal = parseFloat(user.balance || 0);
                const dep = parseFloat(user.total_deposited || 0);
                const tierMap = {
                    'dong': { name: 'Đồng', color: '#cd7f32' },
                    'bac': { name: 'Bạc', color: '#94a3b8' },
                    'vang': { name: 'Vàng', color: '#ffffff' },
                    'kim_cuong': { name: 'Kim Cương', color: '#38bdf8' }
                };
                const tInfo = tierMap[user.membership_tier] || { name: user.membership_tier || 'Đồng', color: '#cd7f32' };

                html += `
                    <tr>
                        <td>#${user.id}</td>
                        <td><img src="${user.avatar_url || 'gifpic.gif'}" alt="" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;"></td>
                        <td>
                            <strong>${escapeHtml(user.username)}</strong><br>
                            <small style="color:#94a3b8;">${escapeHtml(user.email || 'No email')}</small>
                        </td>
                        <td>${escapeHtml(user.full_name || '-')}</td>
                        <td>
                            <strong style="color:#10b981;">${formatNumber(bal)} đ</strong>
                            <button class="btn-success" onclick="editUserBalance(${user.id}, '${escapeHtml(user.username)}', ${bal})" title="Chỉnh sửa số dư" style="padding: 2px 6px; font-size: 0.72rem; margin-left: 4px;">
                                <i class="fas fa-coins"></i>
                            </button>
                        </td>
                        <td><span style="color:#ffffff; font-weight:600;">${formatNumber(dep)} đ</span></td>
                        <td>
                            <span class="badge" onclick="editUserTier(${user.id}, '${escapeHtml(user.username)}', '${user.membership_tier}')" style="background: ${tInfo.color}20; color: ${tInfo.color}; border: 1px solid ${tInfo.color}; cursor: pointer;" title="Bấm để đổi hạng">
                                ${tInfo.name} <i class="fas fa-pen" style="font-size:0.7rem;"></i>
                            </span>
                        </td>
                        <td>${user.is_admin ? '<span class="badge" style="background:#ef4444; color:#fff;">Admin</span>' : '<span class="badge">Member</span>'}</td>
                        <td><small style="color:#94a3b8;">${formatDate(user.created_at)}</small></td>
                        <td>
                            <div style="display: flex; gap: 0.4rem;">
                                <button class="btn-danger" onclick="banUser(${user.id})" title="Ban User">
                                    <i class="fas fa-ban"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;

            const searchInput = document.getElementById('users-search');
            const tbody = document.getElementById('users-tbody');
            const countEl = document.getElementById('users-count');

            if (searchInput && tbody) {
                const filterUsers = () => {
                    const q = (searchInput.value || '').trim().toLowerCase();
                    const rows = Array.from(tbody.querySelectorAll('tr'));
                    let visible = 0;

                    rows.forEach(row => {
                        const text = (row.textContent || '').toLowerCase();
                        const match = !q || text.includes(q);
                        row.style.display = match ? '' : 'none';
                        if (match) visible++;
                    });

                    if (countEl) countEl.textContent = String(visible);
                };

                searchInput.addEventListener('input', filterUsers);
                filterUsers();
            }
        } else {
            content.innerHTML = '<p class="loading">Failed to load users</p>';
        }
    } catch (error) {
        console.error('Error loading users:', error);
        content.innerHTML = '<p class="loading">Error loading users</p>';
    }
}

// Load Categories
async function loadCategories() {
    const content = document.getElementById('categories-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading categories...</p>';

    try {
        const response = await fetch('api/admin/get-categories.php');
        const result = await response.json();

        if (result.success) {
            let html = `
                <div class="admin-card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Slug</th>
                                        <th>Icon</th>
                                        <th>VIP Only</th>
                                        <th>Scripts</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            result.categories.forEach(cat => {
                html += `
                    <tr>
                        <td>#${cat.id}</td>
                        <td>${escapeHtml(cat.name)}</td>
                        <td><code>${cat.slug}</code></td>
                        <td><i class="fas ${cat.icon}"></i></td>
                        <td>${cat.is_vip ? '<span class="badge" style="background: gold; color: black;">VIP</span>' : '-'}</td>
                        <td>${cat.script_count || 0}</td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <button class="btn-success" onclick="editCategory(${cat.id}, '${escapeHtml(cat.name)}', '${cat.slug}', '${cat.icon}', ${cat.is_vip})" title="Edit Category">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-danger" onclick="deleteCategory(${cat.id}, '${escapeHtml(cat.name)}')" title="Delete Category">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;
        } else {
            content.innerHTML = '<p class="loading">Failed to load categories</p>';
        }
    } catch (error) {
        console.error('Error loading categories:', error);
        content.innerHTML = '<p class="loading">Error loading categories</p>';
    }
}

// Load Reports
async function loadReports() {
    const content = document.getElementById('reports-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading reports...</p>';

    try {
        const response = await fetch('api/admin/get-reports.php');
        const result = await response.json();

        if (result.success) {
            if (result.reports.length === 0) {
                content.innerHTML = `
                    <div class="admin-card">
                        <div class="card-body">
                            <p class="info-message">
                                <i class="fas fa-info-circle"></i>
                                No reports yet. Reports will appear here when users report scripts.
                            </p>
                        </div>
                    </div>
                `;
                return;
            }

            // Show status counts
            let html = `
                <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 20px;">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #cccccc 0%, #ffffff 100%);">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3>${result.counts.pending || 0}</h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-info">
                            <h3>${result.counts.reviewed || 0}</h3>
                            <p>Reviewed</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3>${result.counts.resolved || 0}</h3>
                            <p>Resolved</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                            <i class="fas fa-times"></i>
                        </div>
                        <div class="stat-info">
                            <h3>${result.counts.dismissed || 0}</h3>
                            <p>Dismissed</p>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Script</th>
                                        <th>Author</th>
                                        <th>Reported By</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            result.reports.forEach(report => {
                const statusColors = {
                    'pending': 'background: #cccccc; color: black;',
                    'reviewed': 'background: #3b82f6; color: white;',
                    'resolved': 'background: #10b981; color: white;',
                    'dismissed': 'background: #ef4444; color: white;'
                };

                html += `
                    <tr>
                        <td>#${report.id}</td>
                        <td>
                            <a href="script.php?id=${report.script_id}" target="_blank">
                                ${escapeHtml(report.script_title)}
                            </a>
                        </td>
                        <td>${escapeHtml(report.script_author)}</td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <img src="${report.reporter_avatar}" alt="" style="width: 30px; height: 30px; border-radius: 50%;">
                                ${escapeHtml(report.reporter_username)}
                            </div>
                        </td>
                        <td>
                            <strong>${escapeHtml(report.reason)}</strong>
                            ${report.details ? '<br><small>' + escapeHtml(report.details) + '</small>' : ''}
                        </td>
                        <td>
                            <span class="badge" style="${statusColors[report.status]}">
                                ${report.status.toUpperCase()}
                            </span>
                        </td>
                        <td>${new Date(report.created_at).toLocaleString()}</td>
                        <td>
                            <select onchange="updateReportStatus(${report.id}, this.value)" style="padding: 5px; border-radius: 4px;">
                                <option value="">Change Status</option>
                                <option value="pending" ${report.status === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="reviewed" ${report.status === 'reviewed' ? 'selected' : ''}>Reviewed</option>
                                <option value="resolved" ${report.status === 'resolved' ? 'selected' : ''}>Resolved</option>
                                <option value="dismissed" ${report.status === 'dismissed' ? 'selected' : ''}>Dismissed</option>
                            </select>
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;
        } else {
            content.innerHTML = `
                <div class="admin-card">
                    <div class="card-body">
                        <p class="info-message" style="color: #ef4444;">
                            <i class="fas fa-exclamation-circle"></i>
                            Failed to load reports: ${result.error || 'Unknown error'}
                        </p>
                        <p style="margin-top: 10px;">
                            <small>Make sure you've created the reports table. Run the SQL migration in <code>migrations/add_reports_table.sql</code></small>
                        </p>
                    </div>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading reports:', error);
        content.innerHTML = `
            <div class="admin-card">
                <div class="card-body">
                    <p class="info-message" style="color: #ef4444;">
                        <i class="fas fa-exclamation-circle"></i>
                        Error loading reports. Check console for details.
                    </p>
                </div>
            </div>
        `;
    }
}

// Update Report Status
async function updateReportStatus(reportId, status) {
    if (!status) return;

    try {
        const response = await fetch('api/admin/update-report.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                report_id: reportId,
                status: status
            })
        });

        const result = await response.json();

        if (result.success) {
            alert('Report status updated successfully!');
            loadReports(); // Reload reports
        } else {
            alert('Failed to update report: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error updating report:', error);
        alert('Error updating report');
    }
}

// Edit Script
async function editScript(scriptId) {
    try {
        // Fetch script details
        const response = await fetch(`api/admin/get-script-details.php?id=${scriptId}`);
        const result = await response.json();

        if (!result.success) {
            alert('Failed to load script details: ' + (result.error || 'Unknown error'));
            return;
        }

        const script = result.script;
        const categories = result.categories;

        // Create modal
        const modal = document.createElement('div');
        modal.className = 'modal';

        let categoriesOptions = '';
        categories.forEach(cat => {
            categoriesOptions += `<option value="${cat.id}" ${cat.id == script.category_id ? 'selected' : ''}>${escapeHtml(cat.name)}</option>`;
        });

        modal.innerHTML = `
            <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 700px; border: 1px solid rgba(255, 255, 255, 0.1); max-height: 90vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1.4rem; font-weight: 600; color: white; margin: 0;">Sửa sản phẩm #${scriptId}</h3>
                    <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
                </div>
                
                <form id="editScriptForm" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Tiêu đề sản phẩm</label>
                        <input type="text" id="scriptTitle" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label style="display: block; color: #ffffff; font-weight:600; margin-bottom: 0.4rem; font-size:0.85rem;">Giá bán (VNĐ) - Để trống nếu miễn phí</label>
                            <input type="number" id="scriptPrice" min="0" step="1000" placeholder="Để trống = Miễn phí (0 VNĐ)" style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.3); border-radius: 0.5rem; color: #ffffff; font-weight:700; font-family: inherit;">
                        </div>
                        <div>
                            <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Danh mục</label>
                            <select id="scriptCategory" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                                ${categoriesOptions}
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Mô tả chi tiết</label>
                        <textarea id="scriptDescription" rows="3" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit; resize: vertical;"></textarea>
                    </div>
                    
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Ảnh Thumbnail URL</label>
                        <input type="url" id="scriptThumbnail" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    </div>
                    
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Link tải file (hoặc đường dẫn file uploads/files/...)</label>
                        <input type="text" id="scriptDownloadUrl" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">YouTube URL</label>
                            <input type="url" id="scriptYoutubeUrl" placeholder="https://www.youtube.com/watch?v=..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        </div>
                        <div>
                            <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Tebex URL (Tùy chọn)</label>
                            <input type="url" id="scriptTebexUrl" placeholder="https://..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        </div>
                    </div>
                    
                    <div style="margin-top: 0.2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; color: white; cursor: pointer;">
                            <input type="checkbox" id="scriptIsHot" style="width: 18px; height: 18px; cursor: pointer;">
                            <span style="font-weight: 600; color: #ff4b2b;">🔥 Đánh dấu HOT (Ghim lên đầu)</span>
                        </label>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 0.8rem;">
                        <button type="button" onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                            Hủy
                        </button>
                        <button type="submit" style="flex: 1; padding: 0.75rem; background: #ffffff; color: #09090b; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 700;">
                            Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        `;

        document.body.appendChild(modal);

        // Safely set field values via DOM
        document.getElementById('scriptTitle').value = script.title || '';
        document.getElementById('scriptDescription').value = script.description || '';
        document.getElementById('scriptPrice').value = (parseFloat(script.price) > 0) ? script.price : '';
        document.getElementById('scriptThumbnail').value = script.thumbnail_url || '';
        document.getElementById('scriptDownloadUrl').value = script.download_url || '';
        document.getElementById('scriptYoutubeUrl').value = script.youtube_url || '';
        document.getElementById('scriptTebexUrl').value = script.tebex_url || '';
        document.getElementById('scriptIsHot').checked = (script.is_hot == 1 || script.is_hot === true || script.is_hot === '1');

        // Close modal when clicking outside
        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.remove();
        });

        // Handle form submission
        document.getElementById('editScriptForm').addEventListener('submit', async function (e) {
            e.preventDefault();

            const priceInput = document.getElementById('scriptPrice').value.trim();
            const data = {
                script_id: scriptId,
                title: document.getElementById('scriptTitle').value,
                description: document.getElementById('scriptDescription').value,
                price: priceInput === '' ? 0 : (parseFloat(priceInput) || 0),
                category_id: document.getElementById('scriptCategory').value,
                thumbnail_url: document.getElementById('scriptThumbnail').value,
                download_url: document.getElementById('scriptDownloadUrl').value,
                youtube_url: document.getElementById('scriptYoutubeUrl').value,
                tebex_url: document.getElementById('scriptTebexUrl').value,
                is_hot: document.getElementById('scriptIsHot').checked ? 1 : 0
            };

            await updateScript(data);
            modal.remove();
        });

    } catch (error) {
        console.error('Error loading script details:', error);
        alert('Error loading script details');
    }
}

// Update Script
async function updateScript(data) {
    try {
        const response = await fetch('api/admin/update-script.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            alert('Script updated successfully!');
            loadScripts();
        } else {
            alert('Failed to update script: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error updating script:', error);
        alert('Error updating script');
    }
}

// Delete Script
async function deleteScript(scriptId) {
    if (!confirm('Are you sure you want to delete this script? This action cannot be undone.')) {
        return;
    }

    try {
        const response = await fetch('api/admin/delete-script.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ script_id: scriptId })
        });

        const result = await response.json();

        if (result.success) {
            alert('Script deleted successfully!');
            loadScripts();
        } else {
            alert('Failed to delete script: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error deleting script:', error);
        alert('Error deleting script');
    }
}

// Ban User
async function banUser(userId) {
    if (!confirm('Are you sure you want to ban this user?')) {
        return;
    }

    alert('User ban functionality coming soon!');
}

// Show Add Category Modal
function showAddCategoryModal() {
    const modal = document.createElement('div');
    modal.className = 'modal'; // Styled by .modal in admin.css

    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 500px; border: 1px solid rgba(255, 255, 255, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin: 0;">Add New Category</h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            
            <form id="addCategoryForm" style="display: flex; flex-direction: column; gap: 1rem;">
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Category Name</label>
                    <input type="text" id="categoryName" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Slug (URL-friendly)</label>
                    <input type="text" id="categorySlug" required pattern="[a-z0-9-]+" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    <small style="color: #a0a0c0; display: block; margin-top: 0.25rem;">Lowercase letters, numbers, and hyphens only</small>
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Icon (FontAwesome class)</label>
                    <input type="text" id="categoryIcon" required placeholder="fa-folder" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    <small style="color: #a0a0c0; display: block; margin-top: 0.25rem;">Example: fa-folder, fa-code, fa-car</small>
                </div>
                
                <div>
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: white; cursor: pointer;">
                        <input type="checkbox" id="categoryIsVip" style="width: 18px; height: 18px; cursor: pointer;">
                        <span>VIP Only Category</span>
                    </label>
                </div>
                
                <div>
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: white; cursor: pointer;">
                        <input type="checkbox" id="categoryIsBooster" style="width: 18px; height: 18px; cursor: pointer;">
                        <span>Booster Only Category</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="button" onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        Cancel
                    </button>
                    <button type="submit" style="flex: 1; padding: 0.75rem; background: #ffffff; color: #09090b; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        Add Category
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);

    // Auto-generate slug from name
    document.getElementById('categoryName').addEventListener('input', function () {
        const slug = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        document.getElementById('categorySlug').value = slug;
    });

    // Handle form submission
    document.getElementById('addCategoryForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        const name = document.getElementById('categoryName').value;
        const slug = document.getElementById('categorySlug').value;
        const icon = document.getElementById('categoryIcon').value;
        const isVip = document.getElementById('categoryIsVip').checked;
        const isBooster = document.getElementById('categoryIsBooster').checked;

        await addCategory(name, slug, icon, isVip, isBooster);
        modal.remove();
    });
}


// Add Category
async function addCategory(name, slug, icon, isVip, isBooster) {
    try {
        const response = await fetch('api/admin/add-category.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name: name,
                slug: slug,
                icon: icon,
                is_vip: isVip ? 1 : 0,
                is_booster: isBooster ? 1 : 0
            })
        });

        const result = await response.json();

        if (result.success) {
            alert('Category added successfully!');
            loadCategories();
        } else {
            alert('Failed to add category: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error adding category:', error);
        alert('Error adding category');
    }
}

// Edit Category
function editCategory(categoryId, name, slug, icon, isVip) {
    const modal = document.createElement('div');
    modal.className = 'modal'; // Styled by .modal in admin.css

    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 500px; border: 1px solid rgba(255, 255, 255, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin: 0;">Edit Category</h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            
            <form id="editCategoryForm" style="display: flex; flex-direction: column; gap: 1rem;">
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Category Name</label>
                    <input type="text" id="editCategoryName" value="${name}" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Slug (URL-friendly)</label>
                    <input type="text" id="editCategorySlug" value="${slug}" required pattern="[a-z0-9-]+" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    <small style="color: #a0a0c0; display: block; margin-top: 0.25rem;">Lowercase letters, numbers, and hyphens only</small>
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Icon (FontAwesome class)</label>
                    <input type="text" id="editCategoryIcon" value="${icon}" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    <small style="color: #a0a0c0; display: block; margin-top: 0.25rem;">Example: fa-folder, fa-code, fa-car</small>
                </div>
                
                <div>
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: white; cursor: pointer;">
                        <input type="checkbox" id="editCategoryIsVip" ${isVip ? 'checked' : ''} style="width: 18px; height: 18px; cursor: pointer;">
                        <span>VIP Only Category</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="button" onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        Cancel
                    </button>
                    <button type="submit" style="flex: 1; padding: 0.75rem; background: #ffffff; color: #09090b; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);

    // Handle form submission
    document.getElementById('editCategoryForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        const data = {
            category_id: categoryId,
            name: document.getElementById('editCategoryName').value,
            slug: document.getElementById('editCategorySlug').value,
            icon: document.getElementById('editCategoryIcon').value,
            is_vip: document.getElementById('editCategoryIsVip').checked ? 1 : 0
        };

        await updateCategory(data);
        modal.remove();
    });
}

// Update Category
async function updateCategory(data) {
    try {
        const response = await fetch('api/admin/update-category.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            alert('Category updated successfully!');
            loadCategories();
        } else {
            alert('Failed to update category: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error updating category:', error);
        alert('Error updating category');
    }
}

// Delete Category
async function deleteCategory(categoryId, categoryName) {
    if (!confirm(`Are you sure you want to delete the category "${categoryName}"?\n\nWarning: Scripts in this category will need to be reassigned to another category.`)) {
        return;
    }

    try {
        const response = await fetch('api/admin/delete-category.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ category_id: categoryId })
        });

        const result = await response.json();

        if (result.success) {
            alert('Category deleted successfully!');
            loadCategories();
        } else {
            alert('Failed to delete category: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error deleting category:', error);
        alert('Error deleting category');
    }
}

// Helper Functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatNumber(num) {
    return new Intl.NumberFormat().format(num);
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// ==================== NOTIFICATIONS MANAGEMENT ====================
// Load Notifications (placeholder - shows info)
function loadNotifications() {
    // This function is called when notifications section is opened
    // The section already has the info message and create button
    console.log('Notifications section loaded');
}

// Show Create Notification Modal
function showCreateNotificationModal() {
    const modal = document.createElement('div');
    modal.className = 'modal'; // Styled by .modal in admin.css


    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 600px; border: 1px solid rgba(255, 255, 255, 0.1); max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin: 0;">Create Notification</h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            
            <form id="createNotificationForm" style="display: flex; flex-direction: column; gap: 1rem;">
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Notification Type</label>
                    <select id="notifType" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        <option value="info">ℹ️ Info (Blue)</option>
                        <option value="success">✅ Success (Green)</option>
                        <option value="warning">⚠️ Warning (Yellow)</option>
                        <option value="error">❌ Error (Red)</option>
                        <option value="upload">📤 Upload</option>
                        <option value="download">📥 Download</option>
                        <option value="comment">💬 Comment</option>
                        <option value="like">❤️ Like</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Send To</label>
                    <select id="notifRecipient" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        <option value="all">All Users</option>
                        <option value="vip">VIP Users Only</option>
                        <option value="specific">Specific User (enter ID below)</option>
                    </select>
                </div>
                
                <div id="specificUserDiv" style="display: none;">
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">User ID</label>
                    <input type="number" id="notifUserId" placeholder="Enter user ID" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Title</label>
                    <input type="text" id="notifTitle" required placeholder="e.g., New Feature Released!" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Message</label>
                    <textarea id="notifMessage" rows="4" required placeholder="Enter notification message..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit; resize: vertical;"></textarea>
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Link (Optional)</label>
                    <input type="text" id="notifLink" placeholder="e.g., script.php?id=123" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    <small style="color: #a0a0c0; display: block; margin-top: 0.25rem;">Users will be redirected here when clicking the notification</small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="button" onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        Cancel
                    </button>
                    <button type="submit" style="flex: 1; padding: 0.75rem; background: #ffffff; color: #09090b; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        <i class="fas fa-paper-plane"></i> Send Notification
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);

    // Show/hide specific user ID field
    document.getElementById('notifRecipient').addEventListener('change', function () {
        const specificDiv = document.getElementById('specificUserDiv');
        if (this.value === 'specific') {
            specificDiv.style.display = 'block';
            document.getElementById('notifUserId').required = true;
        } else {
            specificDiv.style.display = 'none';
            document.getElementById('notifUserId').required = false;
        }
    });

    // Handle form submission
    document.getElementById('createNotificationForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        const recipient = document.getElementById('notifRecipient').value;
        const data = {
            type: document.getElementById('notifType').value,
            recipient: recipient,
            user_id: recipient === 'specific' ? document.getElementById('notifUserId').value : null,
            title: document.getElementById('notifTitle').value,
            message: document.getElementById('notifMessage').value,
            link: document.getElementById('notifLink').value
        };

        const success = await sendNotification(data);
        if (success) modal.remove();
    });
}

// Send Notification
async function sendNotification(data) {
    try {
        const response = await fetch('api/admin/send-notification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            alert(`✅ Notification sent successfully to ${result.count} user(s)!`);
            return true;
        } else {
            alert('❌ Failed to send notification:\n\n' + (result.error || 'Unknown error'));
            return false;
        }
    } catch (error) {
        console.error('Error sending notification:', error);
        alert('❌ Error sending notification: ' + error.message + '\n\nCheck the browser console for details.');
        return false;
    }
}

// ==================== BAN MANAGEMENT ====================
// Load Bans
async function loadBans() {
    const content = document.getElementById('bans-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading bans...</p>';

    try {
        const response = await fetch('api/admin/get-bans.php');
        const result = await response.json();

        if (result.success) {
            if (result.bans.length === 0) {
                content.innerHTML = `
                    <div class="admin-card">
                        <div class="card-body">
                            <p class="info-message">
                                <i class="fas fa-info-circle"></i>
                                No banned users yet.
                            </p>
                        </div>
                    </div>
                `;
                return;
            }

            let html = `
                <div class="admin-card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Banned At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            result.bans.forEach(ban => {
                const banData = JSON.stringify({ id: ban.id, username: ban.username || 'Unknown', discord_id: ban.discord_id || 'N/A', ip_address: ban.ip_address || 'N/A', reason: ban.reason, banned_at: ban.banned_at }).replace(/"/g, '&quot;');
                html += `
                    <tr style="cursor: pointer;" onclick="showBanDetails(${banData})">
                        <td><strong>${escapeHtml(ban.username || 'Unknown User')}</strong></td>
                        <td>${formatDate(ban.banned_at)}</td>
                        <td onclick="event.stopPropagation();">
                            <button class="btn-success" onclick="unbanUser(${ban.id})" title="Unban User">
                                <i class="fas fa-unlock"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;
        } else {
            content.innerHTML = '<p class="loading">Failed to load bans</p>';
        }
    } catch (error) {
        console.error('Error loading bans:', error);
        content.innerHTML = '<p class="loading">Error loading bans</p>';
    }
}

// Show Ban User Modal
function showBanUserModal() {
    const modal = document.createElement('div');
    modal.className = 'modal'; // Styled by .modal in admin.css

    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 600px; border: 1px solid rgba(255, 255, 255, 0.1); max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin: 0;">Ban User</h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            
            <form id="banUserForm" style="display: flex; flex-direction: column; gap: 1rem;">
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Ban Type</label>
                    <select id="banType" size="1" required style="width: 100%; height: 45px; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        <option value="discord">Discord ID</option>
                        <option value="ip">IP Address</option>
                        <option value="user_id">User ID</option>
                    </select>
                </div>
                
                <div id="discordIdDiv">
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Discord ID</label>
                    <input type="text" id="banDiscordId" placeholder="Enter Discord ID" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div id="ipAddressDiv" style="display: none;">
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">IP Address</label>
                    <input type="text" id="banIpAddress" placeholder="Enter IP Address (e.g., 192.168.1.1)" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div id="userIdDiv" style="display: none;">
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">User ID</label>
                    <input type="number" id="banUserId" placeholder="Enter User ID" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Reason</label>
                    <textarea id="banReason" rows="3" required placeholder="Enter ban reason..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit; resize: vertical;"></textarea>
                </div>
                
                <div>
                    <label style="display: block; color: #a0a0c0; margin-bottom: 0.5rem;">Ban Duration</label>
                    <select id="banDuration" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        <optgroup label="Hourly Bans">
                            <option value="1h">1 Hour</option>
                            <option value="2h">2 Hours</option>
                            <option value="5h">5 Hours</option>
                            <option value="6h">6 Hours</option>
                            <option value="12h">12 Hours</option>
                        </optgroup>
                        <optgroup label="Daily/Weekly Bans">
                            <option value="1d">1 Day</option>
                            <option value="2d">2 Days</option>
                            <option value="3d">3 Days</option>
                            <option value="1w">1 Week</option>
                            <option value="2w">2 Weeks</option>
                        </optgroup>
                        <optgroup label="Monthly Bans">
                            <option value="1m">1 Month</option>
                            <option value="3m">3 Months</option>
                            <option value="6m">6 Months</option>
                        </optgroup>
                        <optgroup label="Permanent">
                            <option value="permanent">⛔ Permanent Ban</option>
                        </optgroup>
                    </select>
                </div>
                
                <div style="background: rgba(234, 57, 67, 0.1); padding: 1rem; border-radius: 0.5rem; border: 1px solid rgba(234, 57, 67, 0.3);">
                    <p style="margin: 0; color: #ea3943; font-size: 0.875rem; line-height: 1.5;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Note:</strong> Banned users will be unable to access the website and will be told to open a Discord ticket to appeal.
                    </p>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="button" onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        Cancel
                    </button>
                    <button type="submit" style="flex: 1; padding: 0.75rem; background: linear-gradient(135deg, #ea3943 0%, #c0392b 100%); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                        <i class="fas fa-ban"></i> Ban User
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);

    // Show/hide fields based on ban type
    document.getElementById('banType').addEventListener('change', function () {
        const discordDiv = document.getElementById('discordIdDiv');
        const ipDiv = document.getElementById('ipAddressDiv');
        const userDiv = document.getElementById('userIdDiv');

        discordDiv.style.display = 'none';
        ipDiv.style.display = 'none';
        userDiv.style.display = 'none';

        document.getElementById('banDiscordId').required = false;
        document.getElementById('banIpAddress').required = false;
        document.getElementById('banUserId').required = false;

        if (this.value === 'discord') {
            discordDiv.style.display = 'block';
            document.getElementById('banDiscordId').required = true;
        } else if (this.value === 'ip') {
            ipDiv.style.display = 'block';
            document.getElementById('banIpAddress').required = true;
        } else if (this.value === 'user_id') {
            userDiv.style.display = 'block';
            document.getElementById('banUserId').required = true;
        }
    });

    // Handle form submission
    document.getElementById('banUserForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        const banType = document.getElementById('banType').value;
        const duration = document.getElementById('banDuration').value;

        const data = {
            ban_type: banType,
            discord_id: banType === 'discord' ? document.getElementById('banDiscordId').value : null,
            ip_address: banType === 'ip' ? document.getElementById('banIpAddress').value : null,
            user_id: banType === 'user_id' ? document.getElementById('banUserId').value : null,
            reason: document.getElementById('banReason').value,
            duration: duration
        };

        await banUser(data);
        modal.remove();
    });
}

// Ban User
async function banUser(data) {
    try {
        const response = await fetch('api/admin/ban-user.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            alert('User banned successfully!');
            loadBans();
        } else {
            alert('Failed to ban user: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error banning user:', error);
        alert('Error banning user');
    }
}

// Unban User
async function unbanUser(banId) {
    if (!confirm('Are you sure you want to unban this user?')) {
        return;
    }

    try {
        const response = await fetch('api/admin/unban-user.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ban_id: banId })
        });

        const result = await response.json();

        if (result.success) {
            alert('User unbanned successfully!');
            loadBans();
        } else {
            alert('Failed to unban user: ' + (result.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error unbanning user:', error);
        alert('Error unbanning user');
    }
}

// Quick Ban by Discord ID
async function quickBanByDiscord(discordId, username) {
    const reason = prompt(`Ban ${username} by Discord ID?\n\nEnter reason:`);
    if (!reason) return;

    const data = {
        ban_type: 'discord',
        discord_id: discordId,
        ip_address: null,
        user_id: null,
        reason: reason,
        is_permanent: 1
    };

    await banUser(data);
}

// Quick Ban by IP
async function quickBanByIP(ipAddress, username) {
    const reason = prompt(`Ban ${username} by IP Address (${ipAddress})?\n\nEnter reason:`);
    if (!reason) return;

    const data = {
        ban_type: 'ip',
        discord_id: null,
        ip_address: ipAddress,
        user_id: null,
        reason: reason,
        is_permanent: 1
    };

    await banUser(data);
}

// Show Ban Details Modal
function showBanDetails(ban) {
    const modal = document.createElement('div');
    modal.className = 'modal'; // Styled by .modal in admin.css

    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 600px; border: 1px solid rgba(255, 255, 255, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin: 0;">
                    <i class="fas fa-ban" style="color: #ea3943;"></i> Ban Details
                </h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div style="background: rgba(255, 255, 255, 0.03); padding: 1.5rem; border-radius: 0.75rem; border: 1px solid rgba(255, 255, 255, 0.05);">
                    <h4 style="color: #a0a0c0; font-size: 0.875rem; font-weight: 600; margin: 0 0 1rem 0; text-transform: uppercase; letter-spacing: 0.05em;">User Information</h4>
                    
                    <div style="display: grid; gap: 0.75rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">Username:</span>
                            <span style="color: white; font-weight: 600;">${escapeHtml(ban.username || 'Unknown')}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">Discord ID:</span>
                            <span style="color: white; font-family: 'Courier New', monospace; font-size: 0.875rem;">${escapeHtml(ban.discord_id || 'N/A')}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">User ID:</span>
                            <span style="color: white;">${ban.user_id || 'N/A'}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">IP Address:</span>
                            <span style="color: white; font-family: 'Courier New', monospace; font-size: 0.875rem;">${escapeHtml(ban.ip_address || 'N/A')}</span>
                        </div>
                    </div>
                </div>

                <div style="background: rgba(234, 57, 67, 0.1); padding: 1.5rem; border-radius: 0.75rem; border: 1px solid rgba(234, 57, 67, 0.3);">
                    <h4 style="color: #ea3943; font-size: 0.875rem; font-weight: 600; margin: 0 0 1rem 0; text-transform: uppercase; letter-spacing: 0.05em;">Ban Information</h4>
                    
                    <div style="display: grid; gap: 0.75rem;">
                        <div>
                            <span style="color: #a0a0c0; display: block; margin-bottom: 0.5rem; font-size: 0.875rem;">Reason:</span>
                            <p style="color: white; margin: 0; padding: 0.75rem; background: rgba(0, 0, 0, 0.2); border-radius: 0.5rem; line-height: 1.5;">${escapeHtml(ban.reason)}</p>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">Banned At:</span>
                            <span style="color: white;">${formatDate(ban.banned_at)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">Type:</span>
                            <span style="color: white; background: ${ban.is_permanent ? 'rgba(234, 57, 67, 0.2)' : 'rgba(241, 196, 15, 0.2)'}; padding: 0.25rem 0.75rem; border-radius: 0.5rem; font-weight: 600;">
                                ${ban.is_permanent ? '⛔ Permanent' : '⏱️ Temporary'}
                            </span>
                        </div>
                        ${ban.expires_at ? `
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #a0a0c0;">Expires At:</span>
                            <span style="color: white;">${formatDate(ban.expires_at)}</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                    Close
                </button>
                <button onclick="unbanUser(${ban.id}); this.closest('.modal').remove();" style="flex: 1; padding: 0.75rem; background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                    <i class="fas fa-unlock"></i> Unban User
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
}

// ==================== LOGS CONSOLE ====================
let logsAutoRefreshInterval = null;
let currentLogFilter = 'all';

// Load Logs
async function loadLogs() {
    const content = document.getElementById('logs-content');

    try {
        const response = await fetch('api/admin/get-logs.php');
        const result = await response.json();

        if (result.success) {
            displayLogs(result.logs);
        } else {
            content.innerHTML = '<p style="color: #ea3943;">' + (result.error || 'Failed to load logs') + '</p>';
        }
    } catch (error) {
        console.error('Error loading logs:', error);
        content.innerHTML = '<p style="color: #ea3943;">Error loading logs</p>';
    }
}

// Display Logs
function displayLogs(logs) {
    const content = document.getElementById('logs-content');

    if (logs.length === 0) {
        content.innerHTML = '<p style="color: #666;">No logs found.</p>';
        return;
    }

    let html = '';

    logs.forEach(log => {
        // Skip if filter is active and doesn't match
        if (currentLogFilter !== 'all' && log.type !== currentLogFilter) {
            return;
        }

        // Color based on type
        let color = '#ccc';
        let icon = 'fa-info-circle';

        switch (log.type) {
            case 'error':
                color = '#ea3943';
                icon = 'fa-exclamation-circle';
                break;
            case 'warning':
                color = '#f39c12';
                icon = 'fa-exclamation-triangle';
                break;
            case 'info':
                color = '#3498db';
                icon = 'fa-info-circle';
                break;
        }

        const timestamp = new Date(log.timestamp).toLocaleString();

        html += `
            <div class="log-entry log-${log.type}" style="padding: 8px; border-left: 3px solid ${color}; margin-bottom: 5px; background: rgba(255,255,255,0.02);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div style="flex: 1;">
                        <span style="color: ${color};">
                            <i class="fas ${icon}" style="width: 20px;"></i>
                            <strong>${escapeHtml(log.message)}</strong>
                        </span>
                        ${log.ip ? `<span style="color: #666; margin-left: 10px;">IP: ${log.ip}</span>` : ''}
       </div>
                    <span style="color: #666; font-size: 11px;">${timestamp}</span>
                </div>
            </div>
        `;
    });

    if (html === '') {
        content.innerHTML = '<p style="color: #666;">No logs match the current filter.</p>';
    } else {
        content.innerHTML = html;

        // Auto-scroll to bottom
        const console = document.getElementById('logs-console');
        console.scrollTop = console.scrollHeight;
    }
}

// Filter Logs
function filterLogs(type) {
    currentLogFilter = type;

    // Update active button
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.filter === type) {
            btn.classList.add('active');
        }
    });

    // Reload logs with filter
    loadLogs();
}

// Clear Logs Display
function clearLogsDisplay() {
    const content = document.getElementById('logs-content');
    content.innerHTML = '<p style="color: #666;">Logs cleared. Click refresh to reload.</p>';
}

// Toggle Auto Refresh
function toggleAutoRefresh() {
    const checkbox = document.getElementById('autoRefreshLogs');

    if (checkbox.checked) {
        // Start auto-refresh
        logsAutoRefreshInterval = setInterval(loadLogs, 5000); // 5 seconds
        document.getElementById('log-status').innerHTML = '<i class="fas fa-circle" style="font-size: 8px;"></i> Live';
        document.getElementById('log-status').style.color = '#43e97b';
    } else {
        // Stop auto-refresh
        if (logsAutoRefreshInterval) {
            clearInterval(logsAutoRefreshInterval);
        }
        document.getElementById('log-status').innerHTML = '<i class="fas fa-pause" style="font-size: 8px;"></i> Paused';
        document.getElementById('log-status').style.color = '#f39c12';
    }
}

// ==================== NOTIFICATIONS ====================
async function loadNotifications() {
    const content = document.getElementById('notifications-content');

    // Add "Sent Notifications" section after the send form
    const sentNotificationsHTML = `
        <div class="admin-card" style="margin-top: 30px;">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Sent Notifications</h3>
            </div>
            <div class="card-body">
                <div id="sent-notifications-list">
                    <p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</p>
                </div>
            </div>
        </div>
    `;

    // Check if sent notifications section already exists
    if (!document.getElementById('sent-notifications-list')) {
        content.insertAdjacentHTML('beforeend', sentNotificationsHTML);
    }

    try {
        const response = await fetch('api/admin/get-sent-notifications.php');
        const result = await response.json();

        const listContainer = document.getElementById('sent-notifications-list');

        if (result.success && result.notifications.length > 0) {
            let html = '<div class="table-responsive"><table class="admin-table"><thead><tr>';
            html += '<th>Type</th><th>Title</th><th>Message</th><th>Created By</th><th>Date</th><th>Actions</th>';
            html += '</tr></thead><tbody>';

            result.notifications.forEach(notif => {
                const typeIcons = {
                    'success': '<i class="fas fa-check-circle" style="color: #10b981;"></i>',
                    'info': '<i class="fas fa-info-circle" style="color: #3b82f6;"></i>',
                    'warning': '<i class="fas fa-exclamation-triangle" style="color: #ffffff;"></i>',
                    'error': '<i class="fas fa-times-circle" style="color: #ef4444;"></i>'
                };

                const icon = typeIcons[notif.type] || '<i class="fas fa-bell"></i>';
                const date = new Date(notif.created_at).toLocaleString();

                html += `<tr>
                    <td>${icon} ${notif.type}</td>
                    <td><strong>${escapeHtml(notif.title)}</strong></td>
                    <td>${escapeHtml(notif.message.substring(0, 100))}${notif.message.length > 100 ? '...' : ''}</td>
                    <td>${escapeHtml(notif.created_by_name || 'Unknown')}</td>
                    <td>${date}</td>
                    <td>
                        <button class="btn btn-danger btn-sm" onclick="deleteSentNotification(${notif.id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </td>
                </tr>`;
            });

            html += '</tbody></table></div>';
            listContainer.innerHTML = html;
        } else {
            listContainer.innerHTML = '<p style="text-align: center; color: #6b7280;">No sent notifications yet.</p>';
        }
    } catch (error) {
        console.error('Error loading sent notifications:', error);
        document.getElementById('sent-notifications-list').innerHTML =
            '<p style="color: #ef4444;">Error loading notifications</p>';
    }
}

async function deleteSentNotification(id) {
    if (!confirm('Are you sure you want to delete this notification?')) {
        return;
    }

    try {
        const response = await fetch('api/admin/delete-sent-notification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });

        const result = await response.json();

        if (result.success) {
            showToast('Notification deleted successfully', 'success');
            loadNotifications(); // Reload the list
        } else {
            showToast(result.error || 'Failed to delete notification', 'error');
        }
    } catch (error) {
        console.error('Error deleting notification:', error);
        showToast('Error deleting notification', 'error');
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ==================== WEBHOOKS ====================
async function loadWebhooks() {
    const content = document.getElementById('webhooks-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Loading webhooks...</p>';

    try {
        const response = await fetch('api/admin/get-webhooks.php');
        const result = await response.json();

        if (result.success) {
            if (result.webhooks.length === 0) {
                content.innerHTML = `
                    <div class="admin-card">
                        <div class="card-body">
                            <p class="info-message">
                                <i class="fas fa-info-circle"></i>
                                No active webhook messages found.
                            </p>
                        </div>
                    </div>
                `;
                return;
            }

            let html = `
                <div class="admin-card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Local ID</th>
                                        <th>Message ID</th>
                                        <th>Created At</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            result.webhooks.forEach(webhook => {
                const isDeleted = webhook.deleted_at !== null;
                const statusHtml = isDeleted
                    ? '<span class="badge" style="background: #ef4444; color: white;">Deleted</span>'
                    : '<span class="badge" style="background: #10b981; color: white;">Active</span>';

                const deleteBtnHtml = isDeleted
                    ? ''
                    : `<button class="btn btn-danger btn-sm" onclick="deleteWebhookMessage(${webhook.id})"><i class="fas fa-trash"></i> Delete</button>`;

                html += `
                    <tr>
                        <td>#${webhook.id}</td>
                        <td><code>${escapeHtml(webhook.message_id)}</code></td>
                        <td>${new Date(webhook.created_at).toLocaleString()}</td>
                        <td>${statusHtml}</td>
                        <td>${deleteBtnHtml}</td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;
        } else {
            content.innerHTML = `
                <div class="admin-card">
                    <div class="card-body">
                        <p class="info-message" style="color: #ef4444;">
                            <i class="fas fa-exclamation-circle"></i>
                            Failed to load webhooks: ${result.error || 'Unknown error'}
                        </p>
                    </div>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading webhooks:', error);
        content.innerHTML = `
            <div class="admin-card">
                <div class="card-body">
                    <p class="info-message" style="color: #ef4444;">
                        <i class="fas fa-exclamation-circle"></i>
                        Error loading webhooks. Check console for details.
                    </p>
                </div>
            </div>
        `;
    }
}

async function deleteWebhookMessage(id) {
    if (!confirm('Are you sure you want to delete this webhook message from Discord?')) {
        return;
    }

    try {
        const response = await fetch('api/admin/delete-webhook.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });

        const result = await response.json();

        if (result.success) {
            alert('Webhook message deleted successfully!');
            loadWebhooks(); // Reload the list
        } else {
            alert(result.error || 'Failed to delete webhook message');
        }
    } catch (error) {
        console.error('Error deleting webhook message:', error);
        alert('Error deleting webhook message');
    }
}

// ==================== SIDEBAR TOGGLE ====================
function toggleSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');

    sidebar.classList.toggle('collapsed');

    // Save state to localStorage
    const isCollapsed = sidebar.classList.contains('collapsed');
    localStorage.setItem('sidebarCollapsed', isCollapsed);
}

// Initialize
document.addEventListener('DOMContentLoaded', function () {
    console.log('Admin panel loaded');

    // Restore sidebar state from localStorage
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (sidebarCollapsed) {
        document.querySelector('.admin-sidebar').classList.add('collapsed');
    }
});

// ==================== DOWNLOAD HISTORY ====================
async function viewDownloads(scriptId, scriptTitle) {
    try {
        const response = await fetch(`api/admin/get-download-history.php?script_id=${scriptId}`);
        const result = await response.json();

        if (result.success) {
            showDownloadHistoryModal(result, scriptTitle);
        } else {
            alert('Error: ' + result.error);
        }
    } catch (error) {
        console.error('Error fetching download history:', error);
        alert('Error loading download history');
    }
}

function showDownloadHistoryModal(data, scriptTitle) {
    const modal = document.createElement('div');
    modal.className = 'modal'; // Styled by .modal in admin.css

    let downloadsList = '';
    if (data.downloads && data.downloads.length > 0) {
        data.downloads.forEach(download => {
            const badges = [];
            if (download.has_vip_role) badges.push('<span style="background: linear-gradient(135deg, #f1c40f 0%, #f39c12 100%); color: #000; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: 700; margin-left: 8px;">VIP</span>');
            if (download.has_booster_role) badges.push('<span style="background: linear-gradient(135deg, #ff6ec7 0%, #ff1493 100%); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: 700; margin-left: 8px;">BOOSTER</span>');

            downloadsList += `
                <div style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                    <img src="${download.avatar_url || 'https://via.placeholder.com/40'}" alt="${download.username}" style="width: 40px; height: 40px; border-radius: 50%;">
                    <div style="flex: 1;">
                        <div style="display: flex; align-items: center;">
                            <strong style="color: white;">${download.username || 'Unknown User'}</strong>
                            ${badges.join('')}
                        </div>
                        <small style="color: #a0a0c0;">${new Date(download.downloaded_at).toLocaleString()}</small>
                        <small style="color: #666; display: block; font-size: 0.75rem;">IP: ${download.ip_address}</small>
                    </div>
                </div>
            `;
        });
    } else {
        downloadsList = '<p style="text-align: center; color: #a0a0c0; padding: 2rem;">No downloads yet</p>';
    }

    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 700px; max-height: 80vh; overflow-y: auto; border: 1px solid rgba(255, 255, 255, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.5rem; font-weight: 600; color: white; margin: 0;">
                    <i class="fas fa-download" style="color: #5865f2; margin-right: 0.5rem;"></i>
                    Download History
                </h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            <div style="background: rgba(88, 101, 242, 0.1); padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; border-left: 3px solid #5865f2;">
                <p style="margin: 0; color: white;"><strong>Script:</strong> ${scriptTitle}</p>
                <p style="margin: 0.5rem 0 0 0; color: #a0a0c0;"><strong>Total Downloads:</strong> ${data.script?.downloads || 0}</p>
            </div>
            <div style="max-height: 400px; overflow-y: auto;">
                ${downloadsList}
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Close on outside click
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// CSV Export Utility
function exportTableToCSV(tbodySelector, filename) {
    const tbody = document.querySelector(tbodySelector);
    if (!tbody) {
        alert("Table data not loaded yet.");
        return;
    }
    const table = tbody.closest('table');
    const rows = table.querySelectorAll('tr');

    let csvContent = [];
    rows.forEach(row => {
        if (row.style.display === 'none') return;

        let rowData = [];
        const cols = row.querySelectorAll('td, th');
        for (let i = 0; i < cols.length; i++) {
            if (cols[i].innerText === 'Actions' || cols[i].querySelector('.btn-danger, .btn-success, select, button')) {
                continue;
            }
            let data = cols[i].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/"/g, '""').trim();
            rowData.push('"' + data + '"');
        }
        csvContent.push(rowData.join(','));
    });

    downloadCSV(csvContent.join('\n'), filename);
}

function downloadCSV(csv, filename) {
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// ─── Comments Management ──────────────────────────────────────────────────────

async function loadComments() {
    const tbody = document.getElementById('comments-tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#a0a5ad;"><i class="fas fa-spinner fa-spin"></i> Loading comments...</td></tr>';

    try {
        const resp = await fetch('admin.php?action=get_comments');
        const data = await resp.json();

        if (!data.success || !data.comments.length) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#666;">No comments found.</td></tr>';
            return;
        }

        tbody.innerHTML = data.comments.map(c => `
            <tr id="comment-row-${c.id}">
                <td>#${c.id}</td>
                <td>User #${c.user_id}</td>
                <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${escapeHtml(c.script_title || '')}">
                    ${c.script_title ? escapeHtml(c.script_title) : '<span style="color:#666;">deleted</span>'}
                </td>
                <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${escapeHtml(c.comment)}">${escapeHtml(c.comment)}</td>
                <td style="color:#a0a5ad;font-size:0.85rem;">${new Date(c.created_at).toLocaleDateString()}</td>
                <td>
                    <div style="display:flex;gap:8px;">
                        <button class="btn-success" onclick="editComment(${c.id}, \`${escapeHtml(c.comment).replace(/`/g, '\\`')}\`)" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-danger" onclick="deleteComment(${c.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#ef4444;">Error loading comments.</td></tr>';
    }
}

function editComment(id, text) {
    document.getElementById('editCommentId').value = id;
    document.getElementById('editCommentText').value = text;
    document.getElementById('editCommentModal').style.display = 'flex';
}

async function saveCommentEdit() {
    const id = document.getElementById('editCommentId').value;
    const comment = document.getElementById('editCommentText').value.trim();

    if (!comment) { alert('Comment cannot be empty.'); return; }

    const form = new FormData();
    form.append('action', 'edit_comment');
    form.append('id', id);
    form.append('comment', comment);

    const res = await fetch('admin.php', { method: 'POST', body: form });
    const data = await res.json();

    if (data.success) {
        document.getElementById('editCommentModal').style.display = 'none';
        loadComments();
    } else {
        alert('Failed to save comment.');
    }
}

async function deleteComment(id) {
    if (!confirm('Delete this comment? This cannot be undone.')) return;

    const form = new FormData();
    form.append('action', 'delete_comment');
    form.append('id', id);

    const res = await fetch('admin.php', { method: 'POST', body: form });
    const data = await res.json();

    if (data.success) {
        loadComments();
    } else {
        alert('Failed to delete comment.');
    }
}

// Toggle Maintenance Mode
async function toggleMaintenance(isEnable) {
    const slider = document.getElementById('maintenanceSlider');
    const knob = slider.querySelector('span');

    try {
        const response = await fetch('api/admin/toggle-maintenance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ enable: isEnable })
        });
        const result = await response.json();

        if (result.success) {
            const quickBtn = document.getElementById('quickToggleMaintenanceBtn');
            const quickText = document.getElementById('quickToggleMaintenanceText');
            if (quickBtn && quickText) {
                if (isEnable) {
                    quickBtn.style.color = '#10b981';
                    quickText.textContent = 'Disable Maintenance';
                } else {
                    quickBtn.style.color = 'inherit';
                    quickText.textContent = 'Enable Maintenance';
                }
            }
            if (slider && knob) {
                if (isEnable) {
                    slider.style.backgroundColor = '#10b981';
                    knob.style.left = '28px';
                } else {
                    slider.style.backgroundColor = 'rgba(255,255,255,0.1)';
                    knob.style.left = '4px';
                }
            }
            // duplicate removed
            // duplicate removed
            // duplicate removed
            // duplicate removed
            // duplicate removed
            // duplicate removed
            // duplicate removed
            alert(isEnable ? 'Maintenance Mode ENABLED' : 'Maintenance Mode DISABLED');
        } else {
            document.getElementById('maintenanceToggle').checked = !isEnable;
            alert('Error toggling maintenance mode: ' + (result.error || 'Unknown error'));
        }
    } catch (e) {
        document.getElementById('maintenanceToggle').checked = !isEnable;
        console.error('Error toggling maintenance mode:', e);
        alert('Error toggling maintenance mode');
    }
}

// Save Ad Banner Settings
async function saveAdSettings() {
    try {
        const formData = new URLSearchParams();
        
        // Main Banner
        const mainToggle = document.getElementById('adActiveToggle');
        const mainImg = document.getElementById('adImageUrl');
        const mainLink = document.getElementById('adLinkUrl');
        
        const isActive = (mainToggle && mainToggle.checked) ? 1 : 0;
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

// ==========================================
// 1. ADD SCRIPT / PRODUCT MODAL
// ==========================================
async function showAddScriptModal() {
    try {
        const catRes = await fetch('api/admin/get-categories.php');
        const catData = await catRes.json();
        const categories = catData.categories || [];

        let catOptions = '';
        categories.forEach(c => {
            catOptions += `<option value="${c.id}">${escapeHtml(c.name)}</option>`;
        });

        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 700px; border: 1px solid rgba(255,255,255,0.3); max-height: 90vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1.4rem; font-weight: 700; color: #ffffff; margin: 0;">
                        <i class="fas fa-plus-circle"></i> Thêm Sản phẩm / Script Mới
                    </h3>
                    <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
                </div>
                
                <form id="addScriptForm" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Tiêu đề sản phẩm *</label>
                        <input type="text" id="newScriptTitle" required placeholder="Ví dụ: NoPixel Police MLO 2.0" style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label style="display: block; color: #ffffff; font-weight:600; margin-bottom: 0.4rem; font-size:0.85rem;">Giá bán (VNĐ) - Để trống nếu miễn phí</label>
                            <input type="number" id="newScriptPrice" min="0" step="1000" placeholder="Để trống = Miễn phí (0 VNĐ)" style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.3); border-radius: 0.5rem; color: #ffffff; font-weight:700; font-family: inherit;">
                        </div>
                        <div>
                            <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Danh mục *</label>
                            <select id="newScriptCategory" required style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                                ${catOptions}
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Mô tả sản phẩm *</label>
                        <textarea id="newScriptDescription" rows="3" required placeholder="Nhập mô tả sản phẩm..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit; resize: vertical;"></textarea>
                    </div>
                    
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Ảnh Thumbnail URL (Ví dụ: https://... hoặc img/...)</label>
                        <input type="url" id="newScriptThumbnail" placeholder="https://..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    </div>
                    
                    <div>
                        <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Link tải file (hoặc đường dẫn file uploads/files/...)</label>
                        <input type="text" id="newScriptDownloadUrl" placeholder="uploads/files/... hoặc https://..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">YouTube URL (Tùy chọn)</label>
                            <input type="url" id="newScriptYoutube" placeholder="https://www.youtube.com/watch?v=..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        </div>
                        <div>
                            <label style="display: block; color: #a0a0c0; margin-bottom: 0.4rem; font-size:0.85rem;">Tebex URL (Tùy chọn)</label>
                            <input type="url" id="newScriptTebex" placeholder="https://..." style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;">
                        </div>
                    </div>
                    
                    <div style="margin-top: 0.2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; color: white; cursor: pointer;">
                            <input type="checkbox" id="newScriptIsHot" style="width: 18px; height: 18px; cursor: pointer;">
                            <span style="font-weight: 600; color: #ff4b2b;">🔥 Đánh dấu HOT (Ghim lên đầu)</span>
                        </label>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 0.8rem;">
                        <button type="button" onclick="this.closest('.modal').remove()" style="flex: 1; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 600;">
                            Hủy
                        </button>
                        <button type="submit" style="flex: 1; padding: 0.75rem; background: #ffffff; color: #09090b; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 700;">
                            Thêm sản phẩm
                        </button>
                    </div>
                </form>
            </div>
        `;

        document.body.appendChild(modal);

        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.remove();
        });

        document.getElementById('addScriptForm').addEventListener('submit', async function (e) {
            e.preventDefault();

            const priceInput = document.getElementById('newScriptPrice').value.trim();
            const payload = {
                title: document.getElementById('newScriptTitle').value.trim(),
                description: document.getElementById('newScriptDescription').value.trim(),
                price: priceInput === '' ? 0 : (parseFloat(priceInput) || 0),
                category_id: document.getElementById('newScriptCategory').value,
                thumbnail_url: document.getElementById('newScriptThumbnail').value.trim(),
                download_url: document.getElementById('newScriptDownloadUrl').value.trim(),
                youtube_url: document.getElementById('newScriptYoutube').value.trim(),
                tebex_url: document.getElementById('newScriptTebex').value.trim(),
                is_hot: document.getElementById('newScriptIsHot').checked ? 1 : 0
            };

            try {
                const res = await fetch('api/admin/create-script.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const d = await res.json();
                if (d.success) {
                    alert(d.message || 'Thêm sản phẩm thành công!');
                    modal.remove();
                    loadScripts();
                } else {
                    alert(d.error || 'Thêm sản phẩm thất bại.');
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối máy chủ.');
            }
        });

    } catch (err) {
        console.error(err);
        alert('Không thể mở form thêm sản phẩm.');
    }
}

// ==========================================
// 2. USER BALANCE & TIER MODALS
// ==========================================
function editUserBalance(userId, username, currentBalance) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 460px; border: 1px solid rgba(16, 185, 129, 0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700; color: #10b981; margin: 0;">
                    <i class="fas fa-coins"></i> Chỉnh sửa số dư: ${escapeHtml(username)}
                </h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>

            <p style="color:#94a3b8; font-size:0.88rem; margin-bottom:1rem;">
                Số dư hiện tại: <strong style="color:#10b981;">${formatNumber(currentBalance)} VNĐ</strong>
            </p>

            <form id="editBalanceForm" style="display:flex; flex-direction:column; gap:1rem;">
                <div>
                    <label style="display:block; color:#a0a0c0; margin-bottom:0.4rem; font-size:0.85rem;">Hành động</label>
                    <select id="balanceActionType" style="width:100%; padding:0.75rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.5rem; color:white; font-family:inherit;">
                        <option value="set">Đặt lại số dư (Gán giá trị mới)</option>
                        <option value="add">Cộng thêm tiền (+)</option>
                        <option value="subtract">Trừ bớt tiền (-)</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; color:#a0a0c0; margin-bottom:0.4rem; font-size:0.85rem;">Số tiền (VNĐ)</label>
                    <input type="number" id="balanceAmount" required min="0" step="1000" placeholder="Nhập số tiền..." style="width:100%; padding:0.75rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.5rem; color:white; font-family:inherit;">
                </div>

                <div style="display:flex; gap:1rem; margin-top:0.8rem;">
                    <button type="button" onclick="this.closest('.modal').remove()" style="flex:1; padding:0.75rem; background:rgba(255,255,255,0.05); color:white; border:none; border-radius:0.5rem; cursor:pointer; font-weight:600;">
                        Hủy
                    </button>
                    <button type="submit" style="flex:1; padding:0.75rem; background:#10b981; color:#000; border:none; border-radius:0.5rem; cursor:pointer; font-weight:700;">
                        Xác nhận
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);
    modal.addEventListener('click', e => { if (e.target === modal) modal.remove(); });

    document.getElementById('editBalanceForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const type = document.getElementById('balanceActionType').value;
        const amount = parseFloat(document.getElementById('balanceAmount').value) || 0;

        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('type', type);
        formData.append('amount', amount);

        try {
            const res = await fetch('api/admin/update-user-balance.php', {
                method: 'POST',
                body: formData
            });
            const d = await res.json();
            if (d.success) {
                alert(d.message || 'Cập nhật số dư thành công!');
                modal.remove();
                loadUsers();
            } else {
                alert(d.error || 'Cập nhật số dư thất bại.');
            }
        } catch (err) {
            console.error(err);
            alert('Lỗi kết nối máy chủ.');
        }
    });
}

function editUserTier(userId, username, currentTier) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div style="background: #0d0d10; padding: 2rem; border-radius: 1rem; width: 90%; max-width: 440px; border: 1px solid rgba(255,255,255,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700; color: #ffffff; margin: 0;">
                    <i class="fas fa-crown"></i> Đổi hạng: ${escapeHtml(username)}
                </h3>
                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; color: #a0a0c0; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>

            <form id="editTierForm" style="display:flex; flex-direction:column; gap:1rem;">
                <div>
                    <label style="display:block; color:#a0a0c0; margin-bottom:0.4rem; font-size:0.85rem;">Chọn Hạng Thành Viên</label>
                    <select id="userSelectedTier" style="width:100%; padding:0.75rem; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:0.5rem; color:white; font-family:inherit;">
                        <option value="dong" ${currentTier === 'dong' ? 'selected' : ''}>🥉 Hạng Đồng (0 - 99.999 đ)</option>
                        <option value="bac" ${currentTier === 'bac' ? 'selected' : ''}>🥈 Hạng Bạc (100.000 - 499.999 đ)</option>
                        <option value="vang" ${currentTier === 'vang' ? 'selected' : ''}>🥇 Hạng Vàng (500.000 - 1.999.999 đ)</option>
                        <option value="kim_cuong" ${currentTier === 'kim_cuong' ? 'selected' : ''}>💎 Hạng Kim Cương (≥ 2.000.000 đ)</option>
                    </select>
                </div>

                <div style="display:flex; gap:1rem; margin-top:0.8rem;">
                    <button type="button" onclick="this.closest('.modal').remove()" style="flex:1; padding:0.75rem; background:rgba(255,255,255,0.05); color:white; border:none; border-radius:0.5rem; cursor:pointer; font-weight:600;">
                        Hủy
                    </button>
                    <button type="submit" style="flex:1; padding:0.75rem; background:#ffffff; color:#000; border:none; border-radius:0.5rem; cursor:pointer; font-weight:700;">
                        Lưu Hạng
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);
    modal.addEventListener('click', e => { if (e.target === modal) modal.remove(); });

    document.getElementById('editTierForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const tier = document.getElementById('userSelectedTier').value;

        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('tier', tier);

        try {
            const res = await fetch('api/admin/update-user-tier.php', {
                method: 'POST',
                body: formData
            });
            const d = await res.json();
            if (d.success) {
                alert(d.message || 'Đổi hạng thành công!');
                modal.remove();
                loadUsers();
            } else {
                alert(d.error || 'Đổi hạng thất bại.');
            }
        } catch (err) {
            console.error(err);
            alert('Lỗi kết nối máy chủ.');
        }
    });
}

// ==========================================
// 3. DEPOSITS MANAGEMENT
// ==========================================
async function loadDeposits() {
    const content = document.getElementById('deposits-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Đang tải danh sách nạp tiền...</p>';

    try {
        const response = await fetch('api/admin/get-deposits.php');
        const result = await response.json();

        if (result.success) {
            const stats = result.stats || {};
            let html = `
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 1.5rem;">
                    <div class="stat-card" style="border: 1px solid rgba(255,255,255,0.3);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#ffffff;">${formatNumber(stats.month_completed || 0)} đ</h3>
                            <p>Đã nạp tháng này</p>
                        </div>
                    </div>
                    <div class="stat-card" style="border: 1px solid rgba(16, 185, 129, 0.3);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#10b981;">${formatNumber(stats.total_completed || 0)} đ</h3>
                            <p>Tổng tiền đã nạp</p>
                        </div>
                    </div>
                    <div class="stat-card" style="border: 1px solid rgba(239, 68, 68, 0.3);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#ef4444;">${stats.pending_count || 0} lệnh</h3>
                            <p>Chờ duyệt (${formatNumber(stats.pending_amount || 0)} đ)</p>
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="card-body">
                        <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap; margin-bottom: 1rem;">
                            <div style="flex: 1; min-width: 220px;">
                                <input
                                    id="deposits-search"
                                    type="search"
                                    placeholder="Tìm theo mã GD, username, email, phương thức..."
                                    style="width: 100%; padding: 0.75rem 1rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.5rem; color: white; font-family: inherit;"
                                />
                            </div>
                            <div style="display:flex; gap:6px;">
                                <button class="btn-primary" onclick="filterDepositStatus('')" style="padding:6px 12px; font-size:0.8rem;">Tất cả</button>
                                <button class="btn-danger" onclick="filterDepositStatus('pending')" style="padding:6px 12px; font-size:0.8rem; background:#ef4444;">Chờ duyệt</button>
                                <button class="btn-success" onclick="filterDepositStatus('completed')" style="padding:6px 12px; font-size:0.8rem;">Đã xong</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Mã GD</th>
                                        <th>Người nạp</th>
                                        <th>Số tiền</th>
                                        <th>Phương thức</th>
                                        <th>Ghi chú</th>
                                        <th>Trạng thái</th>
                                        <th>Thời gian</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody id="deposits-tbody">
            `;

            result.deposits.forEach(d => {
                const amt = parseFloat(d.amount || 0);
                let statusBadge = '<span class="badge" style="background:#64748b;">Cancelled</span>';
                if (d.status === 'completed') {
                    statusBadge = '<span class="badge" style="background:#10b981; color:#000; font-weight:700;">✓ Thành công</span>';
                } else if (d.status === 'pending') {
                    statusBadge = '<span class="badge" style="background:#ef4444; color:#fff; font-weight:700;">⏳ Chờ duyệt</span>';
                }

                html += `
                    <tr data-status="${d.status}">
                        <td>#${d.id}</td>
                        <td><code>${escapeHtml(d.transaction_code)}</code></td>
                        <td>
                            <strong>${escapeHtml(d.username || 'User #' + d.user_id)}</strong><br>
                            <small style="color:#94a3b8;">${escapeHtml(d.email || '')}</small>
                        </td>
                        <td><strong style="color:#ffffff; font-size:0.95rem;">${formatNumber(amt)} đ</strong></td>
                        <td><span class="badge">${escapeHtml(d.method || 'Bank Transfer')}</span></td>
                        <td><small style="color:#cbd5e1;">${escapeHtml(d.notes || '-')}</small></td>
                        <td>${statusBadge}</td>
                        <td><small style="color:#94a3b8;">${formatDate(d.created_at)}</small></td>
                        <td>
                            ${d.status === 'pending' ? `
                                <div style="display:flex; gap:6px;">
                                    <button class="btn-success" onclick="approveDeposit(${d.id})" title="Duyệt giao dịch & cộng tiền">
                                        <i class="fas fa-check"></i> Duyệt
                                    </button>
                                    <button class="btn-danger" onclick="rejectDeposit(${d.id})" title="Hủy giao dịch">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            ` : '<span style="color:#64748b; font-size:0.8rem;">Đã xử lý</span>'}
                        </td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;

            const searchInput = document.getElementById('deposits-search');
            const tbody = document.getElementById('deposits-tbody');

            if (searchInput && tbody) {
                searchInput.addEventListener('input', () => {
                    const q = (searchInput.value || '').trim().toLowerCase();
                    Array.from(tbody.querySelectorAll('tr')).forEach(row => {
                        const text = (row.textContent || '').toLowerCase();
                        row.style.display = (!q || text.includes(q)) ? '' : 'none';
                    });
                });
            }
        } else {
            content.innerHTML = '<p class="loading">Không thể tải danh sách nạp tiền</p>';
        }
    } catch (err) {
        console.error(err);
        content.innerHTML = '<p class="loading">Lỗi kết nối máy chủ.</p>';
    }
}

function filterDepositStatus(status) {
    const tbody = document.getElementById('deposits-tbody');
    if (!tbody) return;
    Array.from(tbody.querySelectorAll('tr')).forEach(row => {
        if (!status || row.getAttribute('data-status') === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

async function approveDeposit(depositId) {
    if (!confirm('Xác nhận duyệt giao dịch nạp này? Số tiền sẽ được tự động cộng vào tài khoản người dùng.')) return;
    try {
        const formData = new FormData();
        formData.append('deposit_id', depositId);

        const res = await fetch('api/admin/approve-deposit.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            alert(data.message || 'Đã duyệt nạp tiền thành công!');
            loadDeposits();
        } else {
            alert(data.error || 'Không thể duyệt giao dịch.');
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi kết nối khi duyệt giao dịch.');
    }
}

async function rejectDeposit(depositId) {
    if (!confirm('Xác nhận từ chối / hủy giao dịch nạp này?')) return;
    try {
        const formData = new FormData();
        formData.append('deposit_id', depositId);

        const res = await fetch('api/admin/reject-deposit.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            alert(data.message || 'Đã hủy giao dịch.');
            loadDeposits();
        } else {
            alert(data.error || 'Không thể hủy giao dịch.');
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi kết nối khi hủy giao dịch.');
    }
}

// ==========================================
// 4. REVENUE & SITE PERFORMANCE STATS
// ==========================================
async function loadRevenueStats() {
    const content = document.getElementById('revenue-content');
    content.innerHTML = '<p class="loading"><i class="fas fa-spinner fa-spin"></i> Đang tính toán số liệu doanh thu...</p>';

    try {
        const response = await fetch('api/admin/get-revenue-stats.php');
        const result = await response.json();

        if (result.success) {
            const stats = result.stats || {};
            const daily = result.daily_stats || [];
            const orders = result.recent_orders || [];

            let html = `
                <!-- Performance KPI Cards -->
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom: 1.5rem;">
                    <div class="stat-card" style="border: 1px solid rgba(255,255,255,0.4);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#ffffff;">${stats.formatted_month_deposit}</h3>
                            <p>Doanh thu nạp Tháng ${new Date().getMonth() + 1}</p>
                        </div>
                    </div>

                    <div class="stat-card" style="border: 1px solid rgba(16, 185, 129, 0.4);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#10b981;">${stats.formatted_all_deposit}</h3>
                            <p>Tổng doanh thu nạp (All-time)</p>
                        </div>
                    </div>

                    <div class="stat-card" style="border: 1px solid rgba(139, 92, 246, 0.4);">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stat-info">
                            <h3 style="color:#c084fc;">${stats.formatted_month_orders}</h3>
                            <p>Doanh số bán hàng tháng này</p>
                            <span class="stat-change positive">${stats.total_orders_count} đơn hàng đã bán</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="stat-info">
                            <h3>+${stats.new_users_month}</h3>
                            <p>User mới tháng này</p>
                            <span class="stat-change positive">Tổng ${stats.total_users} users</span>
                        </div>
                    </div>
                </div>

                <!-- Daily Breakdown & Recent Orders -->
                <div class="dashboard-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <!-- Daily Breakdown -->
                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-calendar-day" style="color:#ffffff;"></i> Doanh thu theo ngày (Tháng này)</h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive" style="max-height:350px; overflow-y:auto;">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Ngày</th>
                                            <th>Số giao dịch</th>
                                            <th>Doanh thu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
            `;

            if (daily.length === 0) {
                html += `<tr><td colspan="3" style="text-align:center; color:#94a3b8;">Chưa có giao dịch nạp hoàn tất trong tháng này.</td></tr>`;
            } else {
                daily.forEach(d => {
                    html += `
                        <tr>
                            <td><strong>${formatDate(d.date_day)}</strong></td>
                            <td><span class="badge">${d.tx_count} lệnh</span></td>
                            <td><strong style="color:#10b981;">${formatNumber(d.day_revenue)} đ</strong></td>
                        </tr>
                    `;
                });
            }

            html += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Orders -->
                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-receipt" style="color:#8b5cf6;"></i> Đơn hàng đã bán gần đây</h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive" style="max-height:350px; overflow-y:auto;">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Mã Đơn</th>
                                            <th>Khách hàng</th>
                                            <th>Số món</th>
                                            <th>Tổng tiền</th>
                                        </tr>
                                    </thead>
                                    <tbody>
            `;

            if (orders.length === 0) {
                html += `<tr><td colspan="4" style="text-align:center; color:#94a3b8;">Chưa có đơn hàng nào được thanh toán.</td></tr>`;
            } else {
                orders.forEach(o => {
                    html += `
                        <tr>
                            <td><code>${escapeHtml(o.order_code)}</code></td>
                            <td>${escapeHtml(o.username || 'User #' + o.user_id)}</td>
                            <td>${o.items_count}</td>
                            <td><strong style="color:#ffffff;">${formatNumber(o.total_amount)} đ</strong></td>
                        </tr>
                    `;
                });
            }

            html += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            content.innerHTML = html;
        } else {
            content.innerHTML = '<p class="loading">Không thể tải số liệu doanh thu</p>';
        }
    } catch (err) {
        console.error(err);
        content.innerHTML = '<p class="loading">Lỗi kết nối máy chủ.</p>';
    }
}


