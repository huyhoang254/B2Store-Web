// ==================== DASHBOARD FUNCTIONALITY ====================

// Disable browser scroll restoration so the page always starts at the top
if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function () {
    // Always scroll content body to top on load/refresh
    const contentBody = document.querySelector('.content-body');
    if (contentBody) contentBody.scrollTop = 0;

    initSearch();
    initPanels();
    initUploadModal();
    initPagination();
    initSidebarFilters();
    loadStats();

    // Check if we should show VIP modal
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('showVip')) {
        showVipModal();
    }
});

// ==================== SEARCH FUNCTIONALITY ====================
function initSearch() {
    const searchInput = document.getElementById('searchInput');
    const sidebarSearch = document.getElementById('sidebarSearch');

    function setupSearchListener(input) {
        if (!input) return;
        let searchTimeout;
        input.addEventListener('input', function (e) {
            clearTimeout(searchTimeout);
            const searchTerm = e.target.value.trim();
            // Sync to the other search bar
            if (searchInput && input !== searchInput) searchInput.value = searchTerm;
            if (sidebarSearch && input !== sidebarSearch) sidebarSearch.value = searchTerm;
            searchTimeout = setTimeout(() => {
                const urlParams = new URLSearchParams(window.location.search);
                const category = urlParams.get('category') || 'all-scripts';
                performSearch(searchTerm, category);
            }, 400);
        });
    }

    setupSearchListener(searchInput);
    setupSearchListener(sidebarSearch);
}

async function performSearch(searchTerm, category) {
    const grid = document.getElementById('scriptsGrid');
    if (!grid) return;

    // If search is empty, reset to page 1 without search
    if (searchTerm === '') {
        loadPage(category, 1, '');
        return;
    }

    grid.style.opacity = '0.5';

    try {
        const response = await fetch(
            `dashboard.php?category=${encodeURIComponent(category)}&page=1&search=${encodeURIComponent(searchTerm)}`,
            { headers: { 'X-Requested-With': 'XMLHttpRequest' } }
        );
        const data = await response.json();

        if (data.success) {
            // Update URL to reflect search (page resets to 1)
            const newUrl = new URL(window.location.href);
            newUrl.searchParams.set('category', category);
            newUrl.searchParams.set('page', '1');
            newUrl.searchParams.set('search', searchTerm);
            window.history.pushState({ path: newUrl.href }, '', newUrl.href);

            renderScripts(data.scripts, data.pagination);

            // Show result count
            const sectionTitle = document.querySelector('.section-title');
            if (sectionTitle) {
                sectionTitle.textContent = data.scripts.length === 0
                    ? `No results for "${searchTerm}"`
                    : `${data.scripts.length} result${data.scripts.length !== 1 ? 's' : ''} for "${searchTerm}"`;
            }
        }
    } catch (error) {
        console.error('Search error:', error);
    } finally {
        grid.style.opacity = '1';
    }
}

// ==================== PAGINATION ====================
function initPagination() {
    document.addEventListener('click', function (e) {
        const link = e.target.closest('.page-link');
        if (!link || link.classList.contains('disabled')) return;

        e.preventDefault();

        const url = new URL(link.href, window.location.origin);
        const category = url.searchParams.get('category') || 'all-scripts';
        const page = url.searchParams.get('page') || 1;
        const search = url.searchParams.get('search') || '';
        const sort = url.searchParams.get('sort') || '';
        const filter = url.searchParams.get('filter') || '';

        loadPage(category, page, search, sort, filter);
    });
}

async function loadPage(category, page, searchTerm, sort, filter) {
    const grid = document.getElementById('scriptsGrid');
    if (!grid) return;

    const urlParams = new URLSearchParams(window.location.search);
    if (searchTerm === undefined) {
        searchTerm = urlParams.get('search') || '';
    }
    if (sort === undefined) {
        const sortSelect = document.getElementById('sidebarSort');
        sort = sortSelect ? sortSelect.value : (urlParams.get('sort') || 'latest');
    }
    if (filter === undefined) {
        const activeFilterBtn = document.querySelector('.pricing-btn.active');
        filter = activeFilterBtn ? activeFilterBtn.getAttribute('data-filter') : (urlParams.get('filter') || 'all');
    }

    // Show loading state
    grid.style.opacity = '0.5';

    try {
        let url = `dashboard.php?category=${encodeURIComponent(category)}&page=${page}`;
        if (searchTerm) url += `&search=${encodeURIComponent(searchTerm)}`;
        if (sort && sort !== 'latest') url += `&sort=${encodeURIComponent(sort)}`;
        if (filter && filter !== 'all') url += `&filter=${encodeURIComponent(filter)}`;

        const response = await fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        if (data.success) {
            // Update URL without reloading
            const newUrl = new URL(window.location.href);
            newUrl.searchParams.set('category', category);
            newUrl.searchParams.set('page', page);
            if (searchTerm) {
                newUrl.searchParams.set('search', searchTerm);
            } else {
                newUrl.searchParams.delete('search');
            }
            if (sort && sort !== 'latest') {
                newUrl.searchParams.set('sort', sort);
            } else {
                newUrl.searchParams.delete('sort');
            }
            if (filter && filter !== 'all') {
                newUrl.searchParams.set('filter', filter);
            } else {
                newUrl.searchParams.delete('filter');
            }
            window.history.pushState({ path: newUrl.href }, '', newUrl.href);

            // Update grid content
            renderScripts(data.scripts, data.pagination);

            // Restore section title when not searching
            if (!searchTerm) {
                const sectionTitle = document.querySelector('.section-title');
                if (sectionTitle) sectionTitle.textContent = data.categoryName || 'All Scripts';
            }

            // Scroll to top of grid
            const contentBody = document.querySelector('.content-body');
            if (contentBody) {
                contentBody.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }
    } catch (error) {
        console.error('Error loading page:', error);
    } finally {
        grid.style.opacity = '1';
    }
}

function renderScripts(scripts, pagination) {
    const grid = document.getElementById('scriptsGrid');
    if (!grid) return;

    if (!scripts || scripts.length === 0) {
        grid.innerHTML = `
            <div class="no-scripts">
                <i class="fas fa-inbox"></i>
                <h3>No scripts found</h3>
                <p>Be the first to upload a script in this category!</p>
            </div>
        `;
        // Clear pagination if no scripts
        const paginationContainer = document.querySelector('.pagination');
        if (paginationContainer) paginationContainer.remove();
        return;
    }

    let html = '';
    scripts.forEach(script => {
        const lockedClass = script.is_locked ? 'locked' : '';
        const vipClass = script.is_vip ? 'vip-script' : '';
        const boosterClass = script.is_booster ? 'booster-script' : '';

        let onClickAction = '';
        if (script.is_vip_locked) {
            onClickAction = 'showVipModal()';
        } else if (script.is_booster_locked) {
            onClickAction = 'showBoosterModal()';
        } else {
            onClickAction = `openScript(${script.id})`;
        }

        const overlayIcon = script.is_locked ? 'fa-lock' : 'fa-youtube';
        const isVipParam = script.is_vip ? 'true' : 'false';
        const scriptPrice = parseFloat(script.price) || 0;
        const isPurchased = !!script.is_purchased;

        let actionButtonHtml = '';
        if (scriptPrice > 0 && !isPurchased) {
            actionButtonHtml = `
                <div style="display:flex; gap:6px; margin-top:10px;">
                    <button type="button" class="download-btn" onclick="addToCart(${script.id}, event)"
                        style="flex:1; background:rgba(255,255,255,0.15); border:1px solid #ffffff; color:#ffffff; padding:8px 10px; font-size:0.82rem;">
                        <i class="fas fa-cart-plus"></i> Thêm giỏ
                    </button>
                    <button type="button" class="download-btn" onclick="buyNow(${script.id}, event)"
                        style="flex:1.2; background:linear-gradient(135deg, #ffffff, #e0e0e0); color:#000; font-weight:700; padding:8px 10px; font-size:0.84rem;">
                        <i class="fas fa-bolt"></i> Mua ngay
                    </button>
                </div>
            `;
        } else {
            const purchasedStyle = isPurchased ? 'style="background:rgba(16,185,129,0.18); border-color:#10b981; color:#10b981;"' : '';
            const purchasedClass = isPurchased ? 'btn-purchased' : '';
            const iconClass = isPurchased ? 'fa-check-circle' : 'fa-download';
            const btnText = isPurchased ? 'Đã sở hữu &bull; Tải' : 'Download';
            
            actionButtonHtml = `
                <button class="download-btn ${purchasedClass}" onclick="downloadScript(${script.id}, ${isVipParam})" ${purchasedStyle}>
                    <i class="fas ${iconClass}"></i>
                    ${btnText}
                </button>
            `;
        }

        html += `
        <div class="script-card ${vipClass} ${boosterClass} ${lockedClass}" data-script-id="${script.id}" data-is-vip="${isVipParam}">
            ${script.badge_html}
            <div class="card-image" onclick="${onClickAction}">
                <img src="${script.thumbnail_url}" alt="${script.title}">
                <div class="card-overlay">
                    <i class="fa${script.is_locked ? 's' : 'b'} ${overlayIcon}"></i>
                </div>
            </div>
            
            <div class="card-content">
                <h3 class="card-title" onclick="${onClickAction}">
                    ${script.title}
                </h3>
                <p class="card-description">
                    ${script.description}
                </p>
                <div class="card-meta">
                    <span class="card-date">
                        <i class="far fa-calendar"></i>
                        ${script.time_ago}
                    </span>
                    <span class="card-views">
                        <i class="far fa-eye"></i>
                        ${script.views}
                    </span>
                    <span class="card-downloads">
                        <i class="fas fa-download"></i>
                        ${script.downloads}
                    </span>
                </div>
                ${actionButtonHtml}
            </div>
        </div>
        `;
    });

    grid.innerHTML = html;

    // Update or re-bind card 3D tilt effects
    rebindCardEffects();

    // Update Pagination UI
    updatePaginationUI(pagination);
}

function updatePaginationUI(pagination) {
    if (!pagination) return;
    const page = pagination.currentPage || pagination.page || 1;
    const totalPages = pagination.totalPages || 1;
    const categorySlug = pagination.categorySlug || 'all-scripts';
    const body = document.querySelector('.content-body');
    if (!body) return;

    let paginationContainer = document.querySelector('.pagination');

    if (totalPages <= 1) {
        if (paginationContainer) paginationContainer.remove();
        return;
    }

    const urlParams = new URLSearchParams(window.location.search);
    const search = urlParams.get('search') || '';
    const sort = urlParams.get('sort') || '';
    const filter = urlParams.get('filter') || '';

    function buildPageUrl(p) {
        const params = new URLSearchParams();
        params.set('category', categorySlug);
        params.set('page', p);
        if (search) params.set('search', search);
        if (sort && sort !== 'latest') params.set('sort', sort);
        if (filter && filter !== 'all') params.set('filter', filter);
        return '?' + params.toString();
    }

    const prevDisabled = page <= 1 ? 'disabled' : '';
    const nextDisabled = page >= totalPages ? 'disabled' : '';

    const prevLink = page > 1
        ? `<a href="${buildPageUrl(page - 1)}" class="page-link"><i class="fas fa-arrow-left"></i></a>`
        : `<span class="page-link disabled"><i class="fas fa-arrow-left"></i></span>`;

    const nextLink = page < totalPages
        ? `<a href="${buildPageUrl(page + 1)}" class="page-link"><i class="fas fa-arrow-right"></i></a>`
        : `<span class="page-link disabled"><i class="fas fa-arrow-right"></i></span>`;

    const paginationHtml = `
        ${prevLink}
        <span class="page-info">${page}/${totalPages}</span>
        ${nextLink}
    `;

    if (!paginationContainer) {
        paginationContainer = document.createElement('div');
        paginationContainer.className = 'pagination';
        const footer = body.querySelector('.site-footer');
        if (footer) {
            body.insertBefore(paginationContainer, footer);
        } else {
            body.appendChild(paginationContainer);
        }
    }

    paginationContainer.innerHTML = paginationHtml;
}

function rebindCardEffects() {
    const cards = document.querySelectorAll('.script-card');

    cards.forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = ((y - centerY) / centerY) * -10;
            const rotateY = ((x - centerX) / centerX) * 10;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
            card.style.transition = 'transform 0.1s ease-out, box-shadow 0.1s ease-out';

            card.style.boxShadow = `
                ${(centerX - x) / 5}px ${(centerY - y) / 5}px 20px rgba(255,255,255,0.15), 
                0 10px 30px rgba(0, 0, 0, 0.5)
            `;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)`;
            card.style.transition = 'transform 0.5s ease-out, box-shadow 0.5s ease-out';
            card.style.boxShadow = '';
        });

        card.addEventListener('mouseenter', () => {
            card.style.transition = 'transform 0.1s ease-out, box-shadow 0.1s ease-out';
        });
    });
}

// ==================== PANEL MANAGEMENT ====================
function initPanels() {
    // Create backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'right-panel-backdrop';
    backdrop.id = 'rightPanelBackdrop';

    const dashboard = document.querySelector('.dashboard');
    if (dashboard) {
        dashboard.appendChild(backdrop);
    } else {
        document.body.appendChild(backdrop);
    }

    // Close panels when clicking outside (on the backdrop)
    backdrop.addEventListener('click', function () {
        document.querySelectorAll('.right-panel.active').forEach(panel => {
            panel.classList.remove('active');
        });
        backdrop.classList.remove('active');
    });

    // Handle ESC key to close panels
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.right-panel.active').forEach(panel => {
                panel.classList.remove('active');
            });
            backdrop.classList.remove('active');
        }
    });

    // Close panels when clicking outside (legacy fallback)
    document.addEventListener('click', function (e) {
        const panels = document.querySelectorAll('.right-panel.active');
        panels.forEach(panel => {
            if (!panel.contains(e.target) && !e.target.closest('.icon-btn') && e.target !== backdrop) {
                panel.classList.remove('active');
                backdrop.classList.remove('active');
            }
        });
    });
}

function togglePanel(panelName) {
    const panel = document.getElementById(panelName + 'Panel');
    const backdrop = document.getElementById('rightPanelBackdrop');
    if (!panel) return;

    // Close other panels
    document.querySelectorAll('.right-panel').forEach(p => {
        if (p !== panel) {
            p.classList.remove('active');
        }
    });

    // Toggle current panel
    const isActive = panel.classList.toggle('active');

    // Toggle backdrop
    if (backdrop) {
        if (isActive) {
            backdrop.classList.add('active');
        } else {
            backdrop.classList.remove('active');
        }
    }
}

function closePanel(panelName) {
    const panel = document.getElementById(panelName + 'Panel');
    const backdrop = document.getElementById('rightPanelBackdrop');
    if (panel) {
        panel.classList.remove('active');
    }
    if (backdrop) {
        backdrop.classList.remove('active');
    }
}

// ==================== UPLOAD MODAL ====================
function initUploadModal() {
    const form = document.getElementById('uploadForm');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const formData = new FormData(form);

        // Debug: Check if fields are present in FormData
        if (!formData.get('title') || !formData.get('description') || !formData.get('category_id')) {
            console.error('FormData is missing required fields!', {
                title: formData.get('title'),
                description: formData.get('description'),
                category_id: formData.get('category_id')
            });
            // If they are missing in FormData but present in the DOM, fetch them manually
            if (!formData.get('title')) formData.set('title', form.querySelector('[name="title"]').value);
            if (!formData.get('description')) formData.set('description', form.querySelector('[name="description"]').value);
            if (!formData.get('category_id')) formData.set('category_id', form.querySelector('[name="category_id"]').value);
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

        try {
            const response = await fetch('api/upload.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                alert('Script uploaded successfully!');
                closeUploadModal();
                form.reset();
                location.reload(); // Reload to show new script
            } else {
                alert('Error: ' + (result.error || 'Upload failed'));
            }
        } catch (error) {
            alert('Error uploading script: ' + error.message);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });

    // File input preview
    const thumbnailInput = document.getElementById('thumbnailInput');
    const fileInput = document.getElementById('fileInput');

    if (thumbnailInput) {
        thumbnailInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const label = this.nextElementSibling;
                label.querySelector('span').textContent = file.name;
            }
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const label = this.nextElementSibling;
                const size = (file.size / (1024 * 1024)).toFixed(2);
                label.querySelector('span').textContent = `${file.name} (${size} MB)`;
            }
        });
    }
}

function openUploadModal() {
    const modal = document.getElementById('uploadModal');
    if (modal) {
        modal.classList.add('active');
    }
}

function closeUploadModal() {
    const modal = document.getElementById('uploadModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// ==================== VIP MODAL ====================
function showVipModal() {
    const modal = document.getElementById('vipModal');
    if (modal) {
        modal.classList.add('active');
    }
}

function closeVipModal() {
    const modal = document.getElementById('vipModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function showVipRecoveryModal() {
    // Close main VIP modal
    closeVipModal();

    // Show recovery modal
    const modal = document.getElementById('vipRecoveryModal');
    if (modal) {
        modal.classList.add('active');
    }
}

function closeVipRecoveryModal() {
    const modal = document.getElementById('vipRecoveryModal');
    if (modal) {
        modal.classList.remove('active');
    }

    // Show main VIP modal again
    showVipModal();
}

// ==================== BOOSTER MODAL ====================
function showBoosterModal() {
    const modal = document.getElementById('boosterModal');
    if (modal) {
        modal.classList.add('active');
    }
}

function closeBoosterModal() {
    const modal = document.getElementById('boosterModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// ==================== UPLOAD MODE TOGGLE ====================
function toggleImageMode(mode) {
    const fileUpload = document.getElementById('imageFileUpload');
    const linkUpload = document.getElementById('imageLinkUpload');
    const buttons = document.querySelectorAll('.form-group:has(#imageFileUpload) .toggle-btn');

    if (mode === 'file') {
        fileUpload.style.display = 'block';
        linkUpload.style.display = 'none';
        buttons[0].classList.add('active');
        buttons[1].classList.remove('active');
        // Clear link input
        document.getElementById('thumbnailUrlInput').value = '';
    } else {
        fileUpload.style.display = 'none';
        linkUpload.style.display = 'block';
        buttons[0].classList.remove('active');
        buttons[1].classList.add('active');
        // Clear file input
        document.getElementById('thumbnailInput').value = '';
    }
}

function toggleFileMode(mode) {
    const fileUpload = document.getElementById('fileFileUpload');
    const linkUpload = document.getElementById('fileLinkUpload');
    const buttons = document.querySelectorAll('.form-group:has(#fileFileUpload) .toggle-btn');

    if (mode === 'file') {
        fileUpload.style.display = 'block';
        linkUpload.style.display = 'none';
        buttons[0].classList.add('active');
        buttons[1].classList.remove('active');
        // Clear link input
        document.getElementById('downloadUrlInput').value = '';
    } else {
        fileUpload.style.display = 'none';
        linkUpload.style.display = 'block';
        buttons[0].classList.remove('active');
        buttons[1].classList.add('active');
        // Clear file input
        document.getElementById('fileInput').value = '';
    }
}

// Close modal when clicking outside
document.addEventListener('click', function (e) {
    const modal = document.getElementById('uploadModal');
    if (modal && e.target === modal) {
        closeUploadModal();
    }
});

// ==================== SCRIPT NAVIGATION ====================
// openScript is now defined as a failsafe queue inline in dashboard.php and overridden in script-modal.js

// ==================== DOWNLOAD HANDLING ====================
async function downloadScript(scriptId, isVipScript = false) {
    const btn = event?.target?.closest('.download-btn, .btn-download-main');

    // VIP IP Modal check has been removed, redirecting all scripts to regular flow

    // Regular download flow for all scripts
    let originalHTML = '<i class="fas fa-download"></i> Download';
    if (btn) {
        originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing...';
        btn.disabled = true;
    }

    try {
        const response = await fetch(`api/download.php?id=${scriptId}`);
        const result = await response.json();

        if (result.success && result.download_url) {
            // Trigger download with formatted filename
            const link = document.createElement('a');
            link.href = result.download_url;
            if (result.filename) {
                link.download = result.filename;
            }
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            if (btn) {
                btn.innerHTML = '<i class="fas fa-check"></i> Downloaded!';
                btn.style.background = '#16c784';

                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                    btn.style.background = '';
                }, 3000);
            }
        } else {
            throw new Error(result.error || 'Download failed');
        }
    } catch (error) {
        alert('Error downloading: ' + error.message);
        if (btn) {
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    }
}

// VIP IP Locking Logic Removed

// ==================== SAVE/BOOKMARK SCRIPT ====================
async function toggleSave(scriptId) {
    try {
        const response = await fetch('api/save.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ script_id: scriptId })
        });

        const result = await response.json();

        if (result.success) {
            // Update UI
            const card = document.querySelector(`[data-script-id="${scriptId}"]`);
            if (card) {
                const saveBtn = card.querySelector('.save-btn');
                if (saveBtn) {
                    saveBtn.classList.toggle('active');
                }
            }

            // Refresh saved panel if open
            const savedPanel = document.getElementById('savedPanel');
            if (savedPanel && savedPanel.classList.contains('active')) {
                location.reload();
            }
        }
    } catch (error) {
        console.error('Error toggling save:', error);
    }
}

// ==================== USER MENU ====================
function toggleUserMenu() {
    // Implement user menu dropdown if needed
    console.log('User menu clicked');
}

// ==================== MOBILE SIDEBAR ====================
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}

// Create mobile menu button
if (window.innerWidth <= 1024) {
    const menuBtn = document.createElement('button');
    menuBtn.className = 'mobile-menu-btn';
    menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
    menuBtn.onclick = toggleSidebar;
    menuBtn.style.cssText = `
        position: fixed;
        top: 1rem;
        left: 1rem;
        z - index: 1000;
        width: 40px;
        height: 40px;
        display: flex;
        align - items: center;
        justify - content: center;
        background: var(--bg - secondary);
        border: 1px solid var(--glass - border);
        border - radius: var(--radius - sm);
        color: var(--text - primary);
        cursor: pointer;
        `;
    document.body.appendChild(menuBtn);
}

// ==================== NOTIFICATIONS ====================
async function markNotificationRead(notifId, link) {
    try {
        const response = await fetch('api/notifications/mark-read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ notification_id: notifId })
        });

        const result = await response.json();

        if (result.success) {
            // Redirect if there's a link
            if (link && link !== 'null' && link !== '') {
                window.location.href = link;
            } else {
                // Just reload to update the UI
                location.reload();
            }
        }
    } catch (error) {
        console.error('Error marking notification as read:', error);
    }
}

async function markAllNotificationsRead() {
    try {
        const response = await fetch('api/notifications/mark-all-read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });

        const result = await response.json();

        if (result.success) {
            location.reload();
        }
    } catch (error) {
        console.error('Error marking all notifications as read:', error);
    }
}

// ==================== CONSOLE EASTER EGG ====================
console.log('%c⚡ TC Hub Dashboard', 'color: #ffffff; font-size: 20px; font-weight: bold;');
console.log('%cBuilt with ❤️ for the community', 'color: #10B981; font-size: 12px;');

// ==================== STATS LOADING ====================
async function loadStats() {
    try {
        const response = await fetch('api/stats.php', { method: 'GET' });
        if (!response.ok) return;
        const data = await response.json();
        if (data.total_users !== undefined) {
            const el = document.getElementById('statTotalUsers');
            if (el) animateCount(el, data.total_users);
        }
        if (data.online_users !== undefined) {
            const el = document.getElementById('statOnlineNow');
            if (el) animateCount(el, data.online_users);
        }
        if (data.total_downloads !== undefined) {
            const el = document.getElementById('statTotalDownloads');
            if (el) animateCount(el, data.total_downloads);
        }
    } catch (e) {
        // Stats endpoint may not exist — fail silently
    }
}

function animateCount(el, target) {
    const duration = 1200;
    const start = 0;
    const startTime = performance.now();
    function step(now) {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(start + (target - start) * eased);
        el.textContent = current.toLocaleString();
        if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}

// ==================== SIDEBAR FILTERS ====================
function initSidebarFilters() {
    // Pricing buttons
    const pricingBtns = document.querySelectorAll('.pricing-btn');
    pricingBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            pricingBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const filterVal = this.getAttribute('data-filter') || 'all';
            const urlParams = new URLSearchParams(window.location.search);
            const category = urlParams.get('category') || 'all-scripts';
            loadPage(category, 1, undefined, undefined, filterVal);
        });
    });

    // Sort By dropdown — reflect current sort
    const sortSelect = document.getElementById('sidebarSort');
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            const sortVal = this.value;
            const urlParams = new URLSearchParams(window.location.search);
            const category = urlParams.get('category') || 'all-scripts';
            loadPage(category, 1, undefined, sortVal, undefined);
        });
    }
}

// ==================== CUSTOM CURSOR & CLICK EFFECTS ====================
document.addEventListener('DOMContentLoaded', () => {
    // 1. Click Ripple Effect
    document.addEventListener('mousedown', (e) => {
        // Create ripple element exactly at mouse coordinates
        const ripple = document.createElement('div');
        ripple.className = 'click-ripple';
        ripple.style.left = e.clientX + 'px';
        ripple.style.top = e.clientY + 'px';
        document.body.appendChild(ripple);

        // Remove ripple after CSS animation completes (600ms)
        setTimeout(() => {
            ripple.remove();
        }, 600);
    });

    // 2. 3D Glassmorphism Card Tilt Effect
    const cards = document.querySelectorAll('.script-card');

    cards.forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left; // x position within the element.
            const y = e.clientY - rect.top;  // y position within the element.

            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = ((y - centerY) / centerY) * -10; // Max rotation 10deg
            const rotateY = ((x - centerX) / centerX) * 10;

            // Add a dynamic glare reflection
            const glareX = (x / rect.width) * 100;
            const glareY = (y / rect.height) * 100;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
            card.style.transition = 'transform 0.1s ease-out, box-shadow 0.1s ease-out';

            // Add gold physical glow that follows mouse
            card.style.boxShadow = `
                ${(centerX - x) / 5}px ${(centerY - y) / 5}px 20px rgba(255,255,255,0.2),
            0 10px 30px rgba(0, 0, 0, 0.5)
            `;
        });

        card.addEventListener('mouseleave', () => {
            // Reset to original state smoothly
            card.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)`;
            card.style.transition = 'transform 0.5s ease-out, box-shadow 0.5s ease-out';
            card.style.boxShadow = '';
        });

        card.addEventListener('mouseenter', () => {
            card.style.transition = 'transform 0.1s ease-out, box-shadow 0.1s ease-out';
        });
    });

    // 3. Radial Background Glow
    const bgGlow = document.createElement('div');
    bgGlow.className = 'bg-radial-glow';
    document.body.appendChild(bgGlow);

    document.addEventListener('mousemove', (e) => {
        bgGlow.style.left = e.clientX + 'px';
        bgGlow.style.top = e.clientY + 'px';
    });

    document.addEventListener('mouseenter', () => bgGlow.classList.add('visible'));
    document.addEventListener('mouseleave', () => bgGlow.classList.remove('visible'));
    bgGlow.classList.add('visible');

    // 4. Magnetic Buttons
    const magneticButtons = document.querySelectorAll('.btn-discord, .btn-legend, .btn-info, .btn-logout, .download-btn');

    magneticButtons.forEach(btn => {
        btn.classList.add('magnetic-btn');

        btn.addEventListener('mousemove', function (e) {
            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left - rect.width / 2;
            const y = e.clientY - rect.top - rect.height / 2;

            // Move button slightly towards cursor (magnetic pull)
            this.style.transform = `translate(${x * 0.2}px, ${y * 0.2}px)`;
        });

        btn.addEventListener('mouseleave', function () {
            // Reset position
            this.style.transform = `translate(0px, 0px)`;
        });
    });

    // 5. Parallax Depth Scrolling
    const stellarComets = document.querySelector('.stellar-comets');

    window.addEventListener('scroll', () => {
        const scrolled = window.pageYOffset;
        if (stellarComets) {
            // Move comets container slightly based on scroll to create depth
            stellarComets.style.transform = `translateY(${scrolled * 0.3}px)`;
        }
    });
});

