/**
 * TC Hub - Mobile Optimization JavaScript
 * Handles mobile menu, touch interactions, and responsive features
 */

(function() {
    'use strict';
    
    // ==================== MOBILE MENU ====================
    
    function initMobileMenu() {
        const existingDashboardBtn = document.querySelector('.mobile-menu-btn');

        // Create mobile menu toggle button if it doesn't exist
        if (!existingDashboardBtn && !document.querySelector('.mobile-menu-toggle')) {
            const toggleBtn = document.createElement('button');
            toggleBtn.className = 'mobile-menu-toggle';
            toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
            toggleBtn.setAttribute('aria-label', 'Toggle mobile menu');
            document.body.appendChild(toggleBtn);
        }
        
        const toggleBtn = existingDashboardBtn || document.querySelector('.mobile-menu-toggle');
        const sidebar = document.querySelector('.sidebar');
        
        if (!toggleBtn || !sidebar) return;

        const isDashboardBtn = toggleBtn.classList.contains('mobile-menu-btn');
        
        function applyMenuState(isOpen) {
            sidebar.classList.toggle('active', isOpen);

            const icon = toggleBtn.querySelector('i');
            if (icon && !isDashboardBtn) {
                icon.className = isOpen ? 'fas fa-times' : 'fas fa-bars';
            }

            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function openMenu() {
            applyMenuState(true);
        }

        function closeMenu() {
            applyMenuState(false);
        }

        function toggleMenu() {
            const isOpen = sidebar.classList.contains('active');
            applyMenuState(!isOpen);
        }
        
        // If this is the button created by dashboard.js, remove its onclick handler to avoid double toggles
        if (isDashboardBtn) {
            toggleBtn.onclick = null;
        }
        
        // Event listeners
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
            toggleMenu();
        }, true);

        // Start from a consistent closed state
        closeMenu();
        
        // Close menu when clicking nav items
        const navItems = sidebar.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', () => {
                if (window.innerWidth <= 1024) {
                    closeMenu();
                }
            });
        });

        // If the dashboard script created its own button, remove the duplicate one we might have created
        const duplicateToggle = document.querySelector('.mobile-menu-toggle');
        if (existingDashboardBtn && duplicateToggle) {
            duplicateToggle.remove();
        }
        
        // Close menu on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                closeMenu();
            }
        });
        
        // Close menu on window resize to desktop
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (window.innerWidth > 1024) {
                    closeMenu();
                }
            }, 250);
        });
    }
    
    // ==================== TOUCH INTERACTIONS ====================
    
    function initTouchInteractions() {
        // Add touch feedback to cards
        const cards = document.querySelectorAll('.script-card');
        
        cards.forEach(card => {
            card.addEventListener('touchstart', function() {
                this.style.transform = 'scale(0.98)';
            }, { passive: true });
            
            card.addEventListener('touchend', function() {
                this.style.transform = '';
            }, { passive: true });
        });
    }
    
    // ==================== VIEWPORT HEIGHT FIX (Mobile browsers) ====================
    
    function setVH() {
        // Fix for mobile browsers where 100vh includes address bar
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', `${vh}px`);
    }
    
    function initViewportFix() {
        setVH();
        
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(setVH, 250);
        });
        
        // Also update on orientation change
        window.addEventListener('orientationchange', () => {
            setTimeout(setVH, 100);
        });
    }
    
    // ==================== LAZY LOADING IMAGES ====================
    
    function initLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        const src = img.getAttribute('data-src');
                        
                        if (src) {
                            img.src = src;
                            img.removeAttribute('data-src');
                            img.classList.add('loaded');
                        }
                        
                        observer.unobserve(img);
                    }
                });
            }, {
                rootMargin: '50px'
            });
            
            const lazyImages = document.querySelectorAll('img[data-src]');
            lazyImages.forEach(img => imageObserver.observe(img));
        } else {
            // Fallback for browsers without IntersectionObserver
            const lazyImages = document.querySelectorAll('img[data-src]');
            lazyImages.forEach(img => {
                img.src = img.getAttribute('data-src');
                img.removeAttribute('data-src');
            });
        }
    }
    
    // ==================== SMOOTH SCROLL ====================
    
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href === '#') return;
                
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }
    
    // ==================== PULL TO REFRESH (Disable) ====================
    
    function disablePullToRefresh() {}
    
    // ==================== PERFORMANCE MONITORING ====================
    
    function initPerformanceMonitoring() {
        // Reduce animations on low-end devices
        if (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) {
            document.documentElement.classList.add('reduced-motion');
        }
        
        // Detect slow network
        if ('connection' in navigator) {
            const connection = navigator.connection;
            if (connection.effectiveType === 'slow-2g' || connection.effectiveType === '2g') {
                document.documentElement.classList.add('slow-network');
                // Disable snowflakes on slow network
                const snowflakes = document.querySelector('.snowflakes');
                if (snowflakes) snowflakes.style.display = 'none';
            }
        }
    }
    
    // ==================== ORIENTATION CHANGE HANDLER ====================
    
    function initOrientationHandler() {
        function handleOrientationChange() {
            const orientation = window.innerHeight > window.innerWidth ? 'portrait' : 'landscape';
            document.body.setAttribute('data-orientation', orientation);
            
            // Close mobile menu on orientation change
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.mobile-overlay');
            if (sidebar && overlay) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        }
        
        handleOrientationChange();
        window.addEventListener('orientationchange', handleOrientationChange);
        window.addEventListener('resize', handleOrientationChange);
    }
    
    // ==================== SWIPE GESTURES ====================
    
    function initSwipeGestures() {
        let touchStartX = 0;
        let touchEndX = 0;
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-overlay');
        
        if (!sidebar || !overlay) return;
        
        function handleSwipe() {
            const swipeThreshold = 50;
            const swipeDistance = touchEndX - touchStartX;
            
            // Swipe right to open menu (from left edge)
            if (swipeDistance > swipeThreshold && touchStartX < 50) {
                sidebar.classList.add('active');
                overlay.classList.add('active');
            }
            
            // Swipe left to close menu
            if (swipeDistance < -swipeThreshold && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        }
        
        document.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        
        document.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });
    }
    
    // ==================== MOBILE SEARCH ====================
    
    function initMobileSearch() {
        const searchBar = document.querySelector('.search-bar input');
        
        if (!searchBar) return;
        
        // Prevent zoom on focus (iOS)
        searchBar.addEventListener('focus', function() {
            this.setAttribute('data-original-size', this.style.fontSize);
            this.style.fontSize = '16px';
        });
        
        searchBar.addEventListener('blur', function() {
            const originalSize = this.getAttribute('data-original-size');
            if (originalSize) {
                this.style.fontSize = originalSize;
            }
        });
    }
    
    // ==================== INITIALIZE ALL ====================
    
    function init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
            return;
        }
        
        // Initialize features
        initMobileMenu();
        initTouchInteractions();
        initViewportFix();
        initLazyLoading();
        initSmoothScroll();
        disablePullToRefresh();
        initPerformanceMonitoring();
        initOrientationHandler();
        initSwipeGestures();
        initMobileSearch();
        
        console.log('✅ Mobile optimizations loaded');
    }
    
    // Start initialization
    init();
    
})();
