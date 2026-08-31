<!-- Cart Modal Component -->
<div id="cartModal" class="cart-modal-backdrop" style="display:none;">
    <div class="cart-modal-dialog">
        <div class="cart-modal-header">
            <div style="display:flex; align-items:center; gap:10px;">
                <div class="cart-header-icon"><i class="fas fa-shopping-cart"></i></div>
                <div>
                    <h3 style="margin:0; font-size:1.15rem; color:#fff; font-weight:700;">Giỏ hàng của bạn</h3>
                    <span id="cartItemCountSubtitle" style="font-size:0.8rem; color:#94a3b8;">0 sản phẩm</span>
                </div>
            </div>
            <button type="button" class="cart-modal-close" onclick="closeCartModal()">&times;</button>
        </div>

        <div class="cart-modal-body">
            <!-- Loading State -->
            <div id="cartLoading" style="display:none; text-align:center; padding:35px 20px; color:#94a3b8;">
                <i class="fas fa-circle-notch fa-spin" style="font-size:2rem; color:#ffffff;"></i>
                <p style="margin-top:12px; font-size:0.9rem; font-weight:500;">Đang cập nhật giỏ hàng...</p>
            </div>

            <!-- Empty State -->
            <div id="cartEmptyState" style="display:none; text-align:center; padding:45px 20px;">
                <div style="width:68px; height:68px; border-radius:50%; background:rgba(255,255,255,0.1); display:inline-flex; align-items:center; justify-content:center; margin-bottom:15px; border:1px dashed rgba(255,255,255,0.3);">
                    <i class="fas fa-shopping-bag" style="font-size:2rem; color:#ffffff;"></i>
                </div>
                <h4 style="margin:0 0 8px 0; color:#fff; font-size:1.05rem; font-weight:600;">Giỏ hàng đang trống</h4>
                <p style="margin:0; font-size:0.85rem; color:#94a3b8; line-height:1.5;">Hãy dạo một vòng và thêm các script ưng ý vào giỏ nhé!</p>
            </div>

            <!-- Multi-item Selection Toolbar (only shown when >= 2 items) -->
            <div id="cartMultiToolbar" class="cart-multi-toolbar" style="display:none;">
                <label class="cart-checkbox-label" title="Chọn tất cả sản phẩm">
                    <input type="checkbox" id="cartSelectAllCheckbox" onchange="toggleSelectAllCart(this.checked)">
                    <span class="cart-custom-checkbox"></span>
                    <span style="font-size:0.84rem; font-weight:600; color:#e2e8f0;">Chọn tất cả (<span id="cartTotalItemsCount">0</span>)</span>
                </label>
                <div style="display:flex; align-items:center; gap:8px;">
                    <button type="button" class="btn-cart-action-sub" onclick="deselectAllCart()" title="Bỏ chọn tất cả">
                        <i class="fas fa-times"></i> Bỏ chọn
                    </button>
                    <button type="button" class="btn-cart-action-sub btn-danger-sub" id="btnRemoveSelectedCart" onclick="removeSelectedCartItems()" title="Xóa các sản phẩm đã tích">
                        <i class="fas fa-trash-alt"></i> Xóa đã chọn (<span id="cartSelectedCountLabel">0</span>)
                    </button>
                </div>
            </div>

            <!-- Items List -->
            <div id="cartItemsList" class="cart-items-container"></div>
        </div>

        <!-- Footer / Checkout Area -->
        <div class="cart-modal-footer" id="cartModalFooter" style="display:none;">
            <div class="cart-balance-box">
                <div class="cart-balance-row">
                    <span style="color:#94a3b8; font-size:0.85rem;">
                        <i class="fas fa-wallet" style="color:#10b981; margin-right:6px;"></i> Số dư khả dụng:
                    </span>
                    <strong id="cartUserBalance" style="color:#10b981; font-size:0.98rem; font-weight:700;">0 VNĐ</strong>
                </div>
                <div class="cart-balance-row" style="margin-top:8px; padding-top:8px; border-top:1px dashed rgba(255,255,255,0.08);">
                    <span style="color:#94a3b8; font-size:0.85rem;">
                        <i class="fas fa-receipt" style="color:#ffffff; margin-right:6px;"></i> Tổng tiền thanh toán:
                    </span>
                    <strong id="cartTotalAmount" style="color:#ffffff; font-size:1.15rem; font-weight:800;">0 VNĐ</strong>
                </div>
            </div>

            <!-- Balance Warning if not enough -->
            <div id="cartBalanceWarning" style="display:none; background:rgba(239, 68, 68, 0.12); border:1px solid rgba(239, 68, 68, 0.35); border-radius:10px; padding:10px 14px; margin-top:12px; font-size:0.83rem; color:#fca5a5;">
                <i class="fas fa-exclamation-triangle" style="margin-right:6px; color:#ef4444;"></i>
                Số dư hiện tại không đủ. Còn thiếu <strong id="cartMissingAmount" style="color:#fff; font-weight:700;">0 VNĐ</strong>.
                <a href="profile.php" style="color:#ffffff; text-decoration:underline; font-weight:700; margin-left:6px;">Nạp tiền ngay &rarr;</a>
            </div>

            <div style="display:flex; gap:10px; margin-top:14px;">
                <button type="button" class="btn-clear-cart" onclick="clearCart()" title="Xóa toàn bộ giỏ hàng">
                    <i class="fas fa-trash-alt"></i> Xóa hết
                </button>
                <button type="button" class="btn-checkout-balance" id="btnCheckoutBalance" onclick="checkoutWithBalance()">
                    <i class="fas fa-credit-card"></i> <span id="btnCheckoutText">Thanh toán ngay</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Floating Toast Notification Container -->
<div id="cartToastContainer" class="cart-toast-container"></div>

<style>
.cart-modal-backdrop {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.78);
    backdrop-filter: blur(8px);
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    animation: cartFadeIn 0.22s ease-out;
}
@keyframes cartFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
.cart-modal-dialog {
    background: #10141d;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 18px;
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 24px 50px rgba(0, 0, 0, 0.7), 0 0 30px rgba(255,255,255,0.12);
    overflow: hidden;
    animation: cartSlideUp 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes cartSlideUp {
    from { transform: translateY(24px) scale(0.96); opacity: 0; }
    to { transform: translateY(0) scale(1); opacity: 1; }
}
.cart-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: linear-gradient(180deg, rgba(255,255,255,0.05), transparent);
}
.cart-header-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.3);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
}
.cart-modal-close {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #94a3b8;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    line-height: 1;
    cursor: pointer;
    transition: all 0.2s;
}
.cart-modal-close:hover {
    color: #fff;
    background: rgba(239, 68, 68, 0.2);
    border-color: rgba(239, 68, 68, 0.4);
    transform: rotate(90deg);
}
.cart-modal-body {
    padding: 16px 22px;
    overflow-y: auto;
    flex: 1;
    max-height: 380px;
}
.cart-modal-body::-webkit-scrollbar { width: 6px; }
.cart-modal-body::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 4px; }

/* Selection Toolbar */
.cart-multi-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 10px;
    padding: 10px 14px;
    margin-bottom: 12px;
}
.cart-checkbox-label {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    cursor: pointer;
    user-select: none;
}
.cart-checkbox-label input[type="checkbox"] {
    display: none;
}
.cart-custom-checkbox {
    width: 18px;
    height: 18px;
    border-radius: 5px;
    border: 2px solid #64748b;
    background: rgba(0, 0, 0, 0.3);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}
.cart-checkbox-label input[type="checkbox"]:checked + .cart-custom-checkbox {
    background: #ffffff;
    border-color: #ffffff;
    box-shadow: 0 0 10px rgba(255,255,255,0.4);
}
.cart-checkbox-label input[type="checkbox"]:checked + .cart-custom-checkbox::after {
    content: '\f00c';
    font-family: 'Font Awesome 5 Free', 'Font Awesome 6 Free';
    font-weight: 900;
    color: #000;
    font-size: 11px;
}
.btn-cart-action-sub {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #94a3b8;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.76rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-cart-action-sub:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}
.btn-cart-action-sub.btn-danger-sub:hover {
    background: rgba(239, 68, 68, 0.2);
    border-color: rgba(239, 68, 68, 0.4);
    color: #f87171;
}

/* Items List */
.cart-items-container {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cart-item-row {
    display: flex;
    align-items: center;
    gap: 12px;
    background: rgba(255, 255, 255, 0.025);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 12px;
    padding: 10px 14px;
    transition: all 0.2s ease;
}
.cart-item-row.selected {
    background: rgba(255,255,255,0.04);
    border-color: rgba(255,255,255,0.35);
}
.cart-item-img {
    width: 62px;
    height: 44px;
    border-radius: 8px;
    object-fit: cover;
    background: #000;
    flex-shrink: 0;
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.cart-item-info {
    flex: 1;
    min-width: 0;
}
.cart-item-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin: 0 0 3px 0;
}
.cart-item-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.78rem;
    color: #94a3b8;
}
.cart-item-price {
    font-weight: 700;
    color: #ffffff;
}
.cart-item-remove-btn {
    background: none;
    border: none;
    color: #ef4444;
    padding: 8px 10px;
    border-radius: 8px;
    cursor: pointer;
    opacity: 0.7;
    transition: all 0.2s;
    font-size: 0.9rem;
}
.cart-item-remove-btn:hover {
    opacity: 1;
    background: rgba(239, 68, 68, 0.15);
    transform: scale(1.05);
}

/* Footer / Actions */
.cart-modal-footer {
    padding: 18px 22px;
    background: rgba(0, 0, 0, 0.35);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.cart-balance-box {
    background: rgba(255, 255, 255, 0.02);
    border: 1px dashed rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 12px 16px;
}
.cart-balance-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.btn-clear-cart {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #94a3b8;
    padding: 11px 16px;
    border-radius: 10px;
    font-size: 0.86rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
}
.btn-clear-cart:hover {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    border-color: rgba(239, 68, 68, 0.35);
}
.btn-checkout-balance {
    flex: 1;
    background: linear-gradient(135deg, #ffffff, #e0e0e0);
    border: none;
    color: #000;
    padding: 11px 20px;
    border-radius: 10px;
    font-size: 0.94rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s;
    box-shadow: 0 4px 15px rgba(255,255,255,0.35);
}
.btn-checkout-balance:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(255,255,255,0.45);
}
.btn-checkout-balance:disabled {
    background: rgba(255, 255, 255, 0.08);
    color: #64748b;
    box-shadow: none;
    cursor: not-allowed;
}

/* Badge & Icon Animations */
.cart-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ef4444;
    color: #fff;
    font-size: 0.68rem;
    font-weight: 800;
    min-width: 18px;
    height: 18px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    border: 2px solid #0f141d;
    box-shadow: 0 0 10px rgba(239, 68, 68, 0.5);
    transition: transform 0.2s ease;
}
.badge-pop {
    animation: badgePulse 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
@keyframes badgePulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.45); }
    100% { transform: scale(1); }
}
.cart-icon-wobble {
    animation: cartWobble 0.5s ease-in-out;
}
@keyframes cartWobble {
    0% { transform: rotate(0deg); }
    20% { transform: rotate(-15deg) scale(1.15); }
    40% { transform: rotate(15deg) scale(1.15); }
    60% { transform: rotate(-8deg) scale(1.08); }
    80% { transform: rotate(8deg) scale(1.04); }
    100% { transform: rotate(0deg) scale(1); }
}

/* Floating Toast Notifications */
.cart-toast-container {
    position: fixed;
    bottom: 25px;
    right: 25px;
    z-index: 999999;
    display: flex;
    flex-direction: column;
    gap: 10px;
    pointer-events: none;
}
.cart-toast {
    background: #151b27;
    border: 1px solid rgba(255,255,255,0.4);
    border-radius: 12px;
    padding: 12px 18px;
    color: #fff;
    font-size: 0.88rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5), 0 0 20px rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    gap: 12px;
    pointer-events: auto;
    animation: toastSlideIn 0.3s cubic-bezier(0.16, 1, 0.3, 1), toastFadeOut 0.4s ease 2.6s forwards;
}
@keyframes toastSlideIn {
    from { transform: translateX(50px) scale(0.9); opacity: 0; }
    to { transform: translateX(0) scale(1); opacity: 1; }
}
@keyframes toastFadeOut {
    to { transform: translateY(-10px); opacity: 0; }
}
</style>

<script>
let currentCartData = null;
let selectedCartItemIds = new Set();

function openCartModal() {
    document.getElementById('cartModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    loadCartData();
}

function closeCartModal() {
    document.getElementById('cartModal').style.display = 'none';
    document.body.style.overflow = '';
}

// Close when clicking outside dialog
document.addEventListener('click', function(e) {
    const modal = document.getElementById('cartModal');
    if (modal && e.target === modal) {
        closeCartModal();
    }
});

async function loadCartData() {
    const loading = document.getElementById('cartLoading');
    const emptyState = document.getElementById('cartEmptyState');
    const listContainer = document.getElementById('cartItemsList');
    const multiToolbar = document.getElementById('cartMultiToolbar');
    const footer = document.getElementById('cartModalFooter');

    loading.style.display = 'block';
    emptyState.style.display = 'none';
    listContainer.innerHTML = '';
    multiToolbar.style.display = 'none';
    footer.style.display = 'none';

    try {
        const res = await fetch('api/cart.php?action=get');
        const data = await res.json();
        loading.style.display = 'none';

        if (data.success) {
            currentCartData = data;
            updateCartHeaderBadge(data.count);

            document.getElementById('cartItemCountSubtitle').innerText = `${data.count} sản phẩm trong giỏ`;
            document.getElementById('cartUserBalance').innerText = data.formatted_balance;

            if (data.count === 0) {
                emptyState.style.display = 'block';
                selectedCartItemIds.clear();
                return;
            }

            footer.style.display = 'block';

            // By default, select all items in cart
            selectedCartItemIds = new Set(data.items.map(item => item.id));

            // Show multi-item toolbar only if >= 2 items
            if (data.count >= 2) {
                multiToolbar.style.display = 'flex';
                document.getElementById('cartTotalItemsCount').innerText = data.count;
                document.getElementById('cartSelectAllCheckbox').checked = true;
            }

            // Render list
            renderCartItemsHtml(data);
            recalculateCartSelection();

        } else {
            alert(data.error || 'Không thể tải giỏ hàng.');
        }
    } catch (err) {
        loading.style.display = 'none';
        console.error('Cart load error:', err);
    }
}

function renderCartItemsHtml(data) {
    const listContainer = document.getElementById('cartItemsList');
    const hasMultiple = data.count >= 2;
    let html = '';

    data.items.forEach(item => {
        const isSelected = selectedCartItemIds.has(item.id);
        html += `
            <div class="cart-item-row ${isSelected ? 'selected' : ''}" id="cart-row-${item.id}">
                ${hasMultiple ? `
                    <label class="cart-checkbox-label" style="margin:0;">
                        <input type="checkbox" class="cart-item-checkbox" value="${item.id}" ${isSelected ? 'checked' : ''} onchange="toggleCartItemSelection(${item.id}, this.checked)">
                        <span class="cart-custom-checkbox"></span>
                    </label>
                ` : ''}
                <img src="${item.thumbnail_url}" alt="${item.title}" class="cart-item-img">
                <div class="cart-item-info">
                    <h5 class="cart-item-title">${item.title}</h5>
                    <div class="cart-item-meta">
                        <span>${item.category_name}</span> &bull;
                        <span class="cart-item-price">${item.formatted_price}</span>
                    </div>
                </div>
                <button type="button" class="cart-item-remove-btn" onclick="removeFromCart(${item.id})" title="Xóa khỏi giỏ">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        `;
    });
    listContainer.innerHTML = html;
}

function toggleCartItemSelection(scriptId, isChecked) {
    if (isChecked) {
        selectedCartItemIds.add(scriptId);
    } else {
        selectedCartItemIds.delete(scriptId);
    }
    const row = document.getElementById(`cart-row-${scriptId}`);
    if (row) {
        row.classList.toggle('selected', isChecked);
    }
    recalculateCartSelection();
}

function toggleSelectAllCart(checked) {
    if (!currentCartData || !currentCartData.items) return;
    if (checked) {
        currentCartData.items.forEach(item => selectedCartItemIds.add(item.id));
    } else {
        selectedCartItemIds.clear();
    }
    // Update checkboxes
    document.querySelectorAll('.cart-item-checkbox').forEach(cb => {
        cb.checked = checked;
        const row = document.getElementById(`cart-row-${cb.value}`);
        if (row) row.classList.toggle('selected', checked);
    });
    recalculateCartSelection();
}

function deselectAllCart() {
    toggleSelectAllCart(false);
    const selectAllCb = document.getElementById('cartSelectAllCheckbox');
    if (selectAllCb) selectAllCb.checked = false;
}

function recalculateCartSelection() {
    if (!currentCartData || !currentCartData.items) return;

    let selectedTotal = 0;
    let selectedCount = 0;

    currentCartData.items.forEach(item => {
        if (selectedCartItemIds.has(item.id)) {
            selectedTotal += item.price;
            selectedCount++;
        }
    });

    // Update selected count label on action buttons
    const countLabel = document.getElementById('cartSelectedCountLabel');
    if (countLabel) countLabel.innerText = selectedCount;

    const selectAllCb = document.getElementById('cartSelectAllCheckbox');
    if (selectAllCb) {
        selectAllCb.checked = selectedCount === currentCartData.items.length && selectedCount > 0;
    }

    // Update total amount display
    const formattedTotal = formatVND(selectedTotal);
    document.getElementById('cartTotalAmount').innerText = formattedTotal;

    const userBalance = currentCartData.user_balance || 0;
    const checkoutBtn = document.getElementById('btnCheckoutBalance');
    const checkoutText = document.getElementById('btnCheckoutText');
    const warningBox = document.getElementById('cartBalanceWarning');

    if (selectedCount === 0) {
        checkoutBtn.disabled = true;
        warningBox.style.display = 'none';
        checkoutText.innerText = 'Vui lòng chọn sản phẩm';
        return;
    }

    // Set button label
    if (currentCartData.count === 1) {
        checkoutText.innerText = `Thanh toán ngay (${formattedTotal})`;
    } else {
        checkoutText.innerText = `Thanh toán (${selectedCount} sản phẩm • ${formattedTotal})`;
    }

    if (userBalance >= selectedTotal) {
        checkoutBtn.disabled = false;
        warningBox.style.display = 'none';
    } else {
        checkoutBtn.disabled = true;
        warningBox.style.display = 'block';
        const missing = selectedTotal - userBalance;
        document.getElementById('cartMissingAmount').innerText = formatVND(missing);
    }
}

function formatVND(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + ' VNĐ';
}

function showCartToast(title) {
    const container = document.getElementById('cartToastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'cart-toast';
    toast.innerHTML = `
        <div style="width:30px; height:30px; border-radius:50%; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; color:#ffffff;">
            <i class="fas fa-check"></i>
        </div>
        <div>
            <div style="font-weight:700; color:#ffffff; font-size:0.85rem;">Đã thêm vào giỏ hàng</div>
            <div style="font-size:0.8rem; color:#cbd5e1; max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${title}</div>
        </div>
    `;
    container.appendChild(toast);
    setTimeout(() => {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 3000);
}

function triggerCartBounceEffect() {
    const cartBtns = document.querySelectorAll('.back-btn[title="Giỏ hàng"], .icon-btn[title*="Giỏ"], .icon-btn i.fa-shopping-cart');
    cartBtns.forEach(el => {
        el.classList.remove('cart-icon-wobble');
        void el.offsetWidth;
        el.classList.add('cart-icon-wobble');
    });

    const badges = document.querySelectorAll('.cart-badge');
    badges.forEach(b => {
        b.classList.remove('badge-pop');
        void b.offsetWidth;
        b.classList.add('badge-pop');
    });
}

function updateCartHeaderBadge(count) {
    const badges = document.querySelectorAll('.cart-badge');
    badges.forEach(b => {
        b.innerText = count;
        b.style.display = count > 0 ? 'flex' : 'none';
    });
    triggerCartBounceEffect();
}

async function addToCart(scriptId, event) {
    if (event) event.stopPropagation();
    
    // Animate button if clicked
    const clickedBtn = event ? (event.currentTarget || event.target.closest('button')) : null;
    const originalContent = clickedBtn ? clickedBtn.innerHTML : '';

    try {
        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('script_id', scriptId);

        const res = await fetch('api/cart.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            updateCartHeaderBadge(data.cart_count);
            showCartToast(data.message || 'Sản phẩm đã được thêm vào giỏ');

            if (clickedBtn) {
                clickedBtn.innerHTML = '<i class="fas fa-check"></i> Đã thêm!';
                clickedBtn.style.borderColor = '#10b981';
                clickedBtn.style.color = '#10b981';
                setTimeout(() => {
                    clickedBtn.innerHTML = originalContent;
                    clickedBtn.style.borderColor = '';
                    clickedBtn.style.color = '';
                }, 1400);
            }
        } else {
            alert(data.error || 'Không thể thêm vào giỏ hàng.');
        }
    } catch (err) {
        console.error('Add to cart error:', err);
        alert('Có lỗi xảy ra khi thêm vào giỏ hàng.');
    }
}

async function buyNow(scriptId, event) {
    if (event) event.stopPropagation();
    try {
        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('script_id', scriptId);

        const res = await fetch('api/cart.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            updateCartHeaderBadge(data.cart_count);
            openCartModal();
        } else {
            // If already purchased or error, still open or show error
            if (data.error && data.error.includes('đã sở hữu')) {
                alert(data.error);
            } else {
                openCartModal();
            }
        }
    } catch (e) {
        openCartModal();
    }
}

async function removeFromCart(scriptId) {
    try {
        const formData = new FormData();
        formData.append('action', 'remove');
        formData.append('script_id', scriptId);

        const res = await fetch('api/cart.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            selectedCartItemIds.delete(scriptId);
            updateCartHeaderBadge(data.cart_count);
            loadCartData();
        }
    } catch (err) {
        console.error('Remove cart item error:', err);
    }
}

async function removeSelectedCartItems() {
    if (selectedCartItemIds.size === 0) {
        alert('Vui lòng tích chọn ít nhất 1 sản phẩm để xóa.');
        return;
    }
    if (!confirm(`Bạn có chắc muốn xóa ${selectedCartItemIds.size} sản phẩm đã chọn khỏi giỏ hàng?`)) return;

    try {
        const formData = new FormData();
        formData.append('action', 'remove_selected');
        formData.append('script_ids', JSON.stringify(Array.from(selectedCartItemIds)));

        const res = await fetch('api/cart.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            updateCartHeaderBadge(data.cart_count);
            loadCartData();
        }
    } catch (err) {
        console.error('Remove selected items error:', err);
    }
}

async function clearCart() {
    if (!confirm('Bạn có chắc muốn làm trống toàn bộ giỏ hàng?')) return;
    try {
        const formData = new FormData();
        formData.append('action', 'clear');

        const res = await fetch('api/cart.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            selectedCartItemIds.clear();
            updateCartHeaderBadge(0);
            loadCartData();
        }
    } catch (err) {
        console.error('Clear cart error:', err);
    }
}

async function checkoutWithBalance() {
    const btn = document.getElementById('btnCheckoutBalance');
    if (!btn || btn.disabled) return;

    if (selectedCartItemIds.size === 0) {
        alert('Vui lòng chọn ít nhất 1 sản phẩm để thanh toán.');
        return;
    }

    const count = selectedCartItemIds.size;
    if (!confirm(`Xác nhận thanh toán ${count} sản phẩm đã chọn bằng số dư tài khoản?`)) return;

    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';

    try {
        const formData = new FormData();
        formData.append('selected_ids', JSON.stringify(Array.from(selectedCartItemIds)));

        const res = await fetch('api/checkout.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            alert(data.message || 'Thanh toán thành công!');
            closeCartModal();
            // Reload page to update collection, balance and button states
            window.location.reload();
        } else {
            alert(data.error || 'Thanh toán thất bại.');
            btn.disabled = false;
            btn.innerHTML = originalText;
            loadCartData();
        }
    } catch (err) {
        console.error('Checkout error:', err);
        alert('Lỗi kết nối máy chủ khi thanh toán.');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}
</script>

