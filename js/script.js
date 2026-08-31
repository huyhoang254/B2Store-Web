// ==================== INITIALIZATION ====================
document.addEventListener('DOMContentLoaded', function () {
    initCardAnimations();
    initSearchFunctionality();
    initSidebarToggle();
});


// ==================== SMOOTH SCROLL ====================
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// ==================== CARD ANIMATIONS ====================
function initCardAnimations() {
    const cards = document.querySelectorAll('.script-card');

    // Intersection Observer for scroll animations
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    cards.forEach(card => {
        observer.observe(card);

        // Add hover sound effect (optional)
        card.addEventListener('mouseenter', function () {
            this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });
    });
}

// ==================== SEARCH FUNCTIONALITY ====================
function initSearchFunctionality() {
    const searchInput = document.querySelector('.search-bar input');
    if (!searchInput) return;

    let searchTimeout;

    searchInput.addEventListener('input', function (e) {
        clearTimeout(searchTimeout);
        const searchTerm = e.target.value.toLowerCase().trim();

        searchTimeout = setTimeout(() => {
            filterScripts(searchTerm);
        }, 300); // Debounce for 300ms
    });
}

function filterScripts(searchTerm) {
    const cards = document.querySelectorAll('.script-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const title = card.querySelector('.card-title').textContent.toLowerCase();
        const description = card.querySelector('.card-description').textContent.toLowerCase();

        if (searchTerm === '' || title.includes(searchTerm) || description.includes(searchTerm)) {
            card.style.display = 'block';
            card.style.animation = 'cardSlideUp 0.4s ease forwards';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    // Show "no results" message if needed
    updateNoResultsMessage(visibleCount);
}

function updateNoResultsMessage(count) {
    const grid = document.querySelector('.scripts-grid');
    if (!grid) return;

    let noResultsMsg = document.querySelector('.no-results-message');

    if (count === 0) {
        if (!noResultsMsg) {
            noResultsMsg = document.createElement('div');
            noResultsMsg.className = 'no-results-message';
            noResultsMsg.innerHTML = `
                <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                    <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No scripts found</h3>
                    <p>Try adjusting your search terms</p>
                </div>
            `;
            grid.parentElement.appendChild(noResultsMsg);
        }
        noResultsMsg.style.display = 'block';
    } else if (noResultsMsg) {
        noResultsMsg.style.display = 'none';
    }
}

// ==================== SIDEBAR TOGGLE (Mobile) ====================
function initSidebarToggle() {
    // Create mobile menu button
    const mainContent = document.querySelector('.main-content');
    if (!mainContent) return;

    const menuBtn = document.createElement('button');
    menuBtn.className = 'mobile-menu-btn';
    menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
    menuBtn.style.cssText = `
        display: none;
        position: fixed;
        top: 1rem;
        left: 1rem;
        z-index: 1000;
        padding: 0.75rem;
        background: var(--glass-bg);
        backdrop-filter: blur(20px);
        border: 1px solid var(--glass-border);
        border-radius: var(--radius-md);
        color: var(--text-primary);
        font-size: 1.2rem;
        cursor: pointer;
        transition: all 0.3s ease;
    `;

    // Show on mobile
    if (window.innerWidth <= 1024) {
        menuBtn.style.display = 'block';
    }

    document.body.appendChild(menuBtn);

    // Toggle sidebar
    menuBtn.addEventListener('click', function () {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            sidebar.classList.toggle('active');
            this.innerHTML = sidebar.classList.contains('active')
                ? '<i class="fas fa-times"></i>'
                : '<i class="fas fa-bars"></i>';
        }
    });

    // Close sidebar when clicking outside
    document.addEventListener('click', function (e) {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar && sidebar.classList.contains('active') &&
            !sidebar.contains(e.target) && !menuBtn.contains(e.target)) {
            sidebar.classList.remove('active');
            menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        }
    });

    // Handle window resize
    window.addEventListener('resize', function () {
        if (window.innerWidth <= 1024) {
            menuBtn.style.display = 'block';
        } else {
            menuBtn.style.display = 'none';
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.classList.remove('active');
            }
        }
    });
}

// ==================== DOWNLOAD BUTTON FUNCTIONALITY ====================
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('download-btn') || e.target.closest('.download-btn')) {
        const btn = e.target.classList.contains('download-btn') ? e.target : e.target.closest('.download-btn');

        // Add loading state
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Downloading...';
        btn.disabled = true;

        // Simulate download (replace with actual download logic)
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-check"></i> Downloaded!';
            btn.style.background = 'linear-gradient(135deg, #16c784 0%, #0f9960 100%)';

            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
                btn.style.background = '';
            }, 2000);
        }, 1500);
    }
});


// ==================== NAVIGATION ACTIVE STATE ====================
const navItems = document.querySelectorAll('.nav-item');
navItems.forEach(item => {
    item.addEventListener('click', function (e) {
        // Don't prevent default for logout link
        if (!this.getAttribute('href').includes('logout')) {
            e.preventDefault();
        }

        navItems.forEach(nav => nav.classList.remove('active'));
        this.classList.add('active');
    });
});

// ==================== PERFORMANCE OPTIMIZATION ====================
// Lazy load images
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    observer.unobserve(img);
                }
            }
        });
    });

    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
}

// ==================== CONSOLE EASTER EGG ====================
console.log('%cTC Hub - Premium Scripts Platform', 'color: #e94560; font-size: 14px;');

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

    // 2. 3D Glassmorphism Card Tilt Effect for Login and Error Cards
    const loginCards = document.querySelectorAll('.login-card, .error-card');
    -
        loginCards.forEach(card => {
            let baseRect;

            card.addEventListener('mouseenter', () => {
                baseRect = card.getBoundingClientRect();
                card.style.transition = 'transform 0.1s ease-out, box-shadow 0.1s ease-out';
            });

            card.addEventListener('mousemove', e => {
                if (!baseRect) baseRect = card.getBoundingClientRect();
                const rect = baseRect;

                const x = e.clientX - rect.left; // x position within the element.
                const y = e.clientY - rect.top;  // y position within the element.

                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -10; // Max rotation 10deg
                const rotateY = ((x - centerX) / centerX) * 10;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
                card.style.transition = 'transform 0.1s ease-out, box-shadow 0.1s ease-out';

                // Keep default shadow, remove physical glow that follows mouse
                card.style.boxShadow = `0 24px 70px rgba(0, 0, 0, 0.5)`;
            });

            card.addEventListener('mouseleave', () => {
                baseRect = null; // Reset for next interaction
                // Reset to original state smoothly
                card.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)`;
                card.style.transition = 'transform 0.5s ease-out, box-shadow 0.5s ease-out';
                card.style.boxShadow = '';
            });
        });

    // 3. Radial Background Glow (Removed per request)

    // 4. Magnetic Buttons (Discord login button)
    const magneticButtons = document.querySelectorAll('.discord-btn');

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

    // 5. Parallax Depth (Tied to Mouse Movement on Login)
    const starsCanvas = document.querySelector('#stars-canvas');
    const gridOverlay = document.querySelector('.grid-overlay');

    document.addEventListener('mousemove', (e) => {
        const mouseX = (e.clientX / window.innerWidth - 0.5) * 20;
        const mouseY = (e.clientY / window.innerHeight - 0.5) * 20;

        if (starsCanvas) {
            starsCanvas.style.transform = `translate(${mouseX * 1.5}px, ${mouseY * 1.5}px)`;
        }
        if (gridOverlay) {
            gridOverlay.style.transform = `translate(${mouseX * 0.5}px, ${mouseY * 0.5}px)`;
        }
    });
});
