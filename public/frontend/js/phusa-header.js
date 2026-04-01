/**
 * Phusa Header JavaScript
 * Handles header interactions, mobile menu, and language toggle
 * Hero section interactions moved to phusa-hero.js
 */

(function() {
    'use strict';

    // ===== HEADER ZOOM RESISTANCE =====
    function initHeaderZoomResistance() {
        const headerWrapper = document.querySelector('.phusa-header-wrapper');
        const headerTop = document.querySelector('.phusa-header-top');
        
        if (!headerWrapper || !headerTop) return;
        
        function isLaptopScreen() {
            // Detect laptop screen sizes - Expanded to cover more common laptop resolutions
            const width = window.innerWidth;
            const height = window.innerHeight;
            
            // Common laptop resolutions:
            // 1366x768, 1440x900, 1536x864, 1600x900, 1680x1050
            // Range: width 1025-1680px, height 700-1080px
            const isLaptopWidth = width >= 1025 && width <= 1680;
            const isLaptopHeight = height >= 700 && height <= 1080;
            
            // Also check aspect ratio to ensure it's a typical laptop screen
            const aspectRatio = width / height;
            const isLaptopAspect = aspectRatio >= 1.25 && aspectRatio <= 1.85;
            
            return isLaptopWidth && isLaptopHeight && isLaptopAspect;
        }
        
        function getZoomLevel() {
            // Priority 1: Detect body zoom style (if set via JavaScript) - most reliable
            // bodyStyle.zoom returns decimal (1.25 for 125%), not percentage
            let bodyZoom = 1;
            const bodyStyle = window.getComputedStyle(document.body);
            const bodyZoomValue = bodyStyle.zoom;
            if (bodyZoomValue && bodyZoomValue !== 'normal' && bodyZoomValue !== '1') {
                bodyZoom = parseFloat(bodyZoomValue);
                // bodyStyle.zoom already returns decimal (1.25), not percentage
                // Round to avoid floating point issues
                return Math.round(bodyZoom * 100) / 100;
            }
            
            // Priority 2: Check body.style.zoom directly (if set inline)
            if (document.body.style.zoom) {
                const inlineZoomStr = document.body.style.zoom;
                let inlineZoom = parseFloat(inlineZoomStr);
                if (!isNaN(inlineZoom) && inlineZoom > 0) {
                    // If value is > 1, it's likely a percentage (e.g., 100 = 100%), convert to decimal
                    if (inlineZoom > 1) {
                        inlineZoom = inlineZoom / 100;
                    }
                    return Math.round(inlineZoom * 100) / 100;
                }
            }
            
            // Priority 3: Use a test element to measure actual zoom
            let testElement = document.getElementById('phusa-zoom-test');
            if (!testElement) {
                testElement = document.createElement('div');
                testElement.id = 'phusa-zoom-test';
                testElement.style.cssText = 'position: fixed; width: 100px; height: 100px; visibility: hidden; pointer-events: none; top: -200px; z-index: -9999;';
                document.body.appendChild(testElement);
            }
            
            // Wait a bit for layout
            const testWidth = testElement.offsetWidth;
            const zoomFromTest = 100 / testWidth; // 100px expected / actual width
            
            // Priority 4: Compare outerWidth with innerWidth (works for browser zoom)
            const zoomFromOuter = window.outerWidth / window.innerWidth;
            
            // Use test element method as it's more accurate for CSS zoom
            let zoomLevel = zoomFromTest;
            
            // Fallback: if test method seems off, use outerWidth method
            if (zoomFromTest < 0.3 || zoomFromTest > 3) {
                zoomLevel = zoomFromOuter;
            }
            
            // Round to avoid floating point issues
            return Math.round(zoomLevel * 100) / 100;
        }
        
        function applyZoomResistance() {
            const zoomLevel = getZoomLevel();
            const isLaptop = isLaptopScreen();
            
            if (isLaptop) {
                // For laptop: Giữ nguyên kích thước header dù zoom lớn hay nhỏ
                // Sử dụng CSS zoom để đảo ngược zoom của body
                if (Math.abs(zoomLevel - 1) > 0.01) {
                    const inverseZoom = 1 / zoomLevel;
                    // Keep wrapper transform for centering only
                    headerWrapper.style.transform = 'translateX(-50%)';
                    // Apply inverse zoom to header-top to counteract body zoom
                    // Ensure zoom is set as a decimal value (0.8 for 80%, not 80)
                    headerTop.style.zoom = inverseZoom.toString();
                    // Reset transform
                    headerTop.style.transform = '';
                    // Set CSS variable for CSS to use (if needed)
                    document.documentElement.style.setProperty('--body-zoom', zoomLevel.toString());
                } else {
                    // Reset to normal when zoom is 100%
                    headerWrapper.style.transform = 'translateX(-50%)';
                    headerTop.style.zoom = '1';
                    headerTop.style.transform = '';
                    document.documentElement.style.setProperty('--body-zoom', '1');
                }
            } else {
                // For other screens: Apply original zoom resistance logic
                if (Math.abs(zoomLevel - 1) > 0.01) {
                    const inverseScale = 1 / zoomLevel;
                    // Apply scale to counteract zoom, but keep translateX for centering
                    headerWrapper.style.transform = `translateX(-50%) scale(${inverseScale})`;
                    headerTop.style.transform = '';
                } else {
                    // Reset to normal when zoom is 100%
                    headerWrapper.style.transform = 'translateX(-50%) scale(1)';
                    headerTop.style.transform = '';
                }
                document.documentElement.style.setProperty('--body-zoom', '1');
            }
        }
        
        // Apply on load (with small delay to ensure DOM is ready)
        setTimeout(applyZoomResistance, 50);
        
        // Apply on resize (which includes zoom changes)
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(applyZoomResistance, 100);
        });
        
        // Also listen for zoom events (some browsers fire these)
        window.addEventListener('wheel', function(e) {
            if (e.ctrlKey || e.metaKey) {
                // Ctrl/Cmd + wheel is zoom
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(applyZoomResistance, 150);
            }
        }, { passive: true });
        
        // Listen for body zoom changes (if zoom is applied via JavaScript)
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    clearTimeout(resizeTimeout);
                    resizeTimeout = setTimeout(applyZoomResistance, 100);
                }
            });
        });
        
        observer.observe(document.body, {
            attributes: true,
            attributeFilter: ['style']
        });
    }

    // ===== HEADER SCROLL EFFECT =====
    function initHeaderScroll() {
        const headerWrapper = document.querySelector('.phusa-header-wrapper');
        const readingProgressBar = document.getElementById('phusaReadingProgressBar');
        
        if (!headerWrapper) {
            console.warn('phusa-header-wrapper not found');
            return;
        }
        
        // Update reading progress bar
        function updateReadingProgress() {
            if (!readingProgressBar) return;
            
            const windowHeight = window.innerHeight || document.documentElement.clientHeight;
            const documentHeight = Math.max(
                document.body.scrollHeight,
                document.body.offsetHeight,
                document.documentElement.clientHeight,
                document.documentElement.scrollHeight,
                document.documentElement.offsetHeight
            );
            const scrollTop = window.scrollY 
                || window.pageYOffset 
                || document.documentElement.scrollTop 
                || document.body.scrollTop 
                || 0;
            
            const scrollableHeight = documentHeight - windowHeight;
            const progress = scrollableHeight > 0 ? (scrollTop / scrollableHeight) * 100 : 0;
            
            readingProgressBar.style.width = Math.min(progress, 100) + '%';
        }
        
        // Check initial scroll position
        function checkScroll() {
            // Check all possible scroll positions for maximum compatibility
            const scrollY = window.scrollY 
                || window.pageYOffset 
                || document.documentElement.scrollTop 
                || document.body.scrollTop 
                || 0;
            
            if (scrollY > 50) {
                headerWrapper.classList.add('phusa-scrolled');
                // Add class to body and html for scrollbar styling
                document.body.classList.add('phusa-header-scrolled');
                document.documentElement.classList.add('phusa-header-scrolled');
            } else {
                headerWrapper.classList.remove('phusa-scrolled');
                // Remove class from body and html
                document.body.classList.remove('phusa-header-scrolled');
                document.documentElement.classList.remove('phusa-header-scrolled');
            }
            
            // Update reading progress
            updateReadingProgress();
        }
        
        // Use requestAnimationFrame for smoother performance
        let ticking = false;
        function onScroll() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    checkScroll();
                    ticking = false;
                });
                ticking = true;
            }
        }
        
        // Track last scroll position to detect changes
        let lastScrollY = 0;
        
        // Use requestAnimationFrame to continuously check scroll position
        // This ensures we catch ALL scroll events including scrollbar dragging
        function continuousScrollCheck() {
            const currentScrollY = window.scrollY 
                || window.pageYOffset 
                || document.documentElement.scrollTop 
                || document.body.scrollTop 
                || 0;
            
            // If scroll position changed, update immediately
            if (Math.abs(currentScrollY - lastScrollY) > 0.5) {
                lastScrollY = currentScrollY;
                checkScroll();
            }
            
            requestAnimationFrame(continuousScrollCheck);
        }
        
        // Start continuous checking
        continuousScrollCheck();
        
        // Also listen to scroll events for immediate response (faster than RAF)
        window.addEventListener('scroll', onScroll, { passive: true });
        document.addEventListener('scroll', onScroll, { passive: true });
        document.documentElement.addEventListener('scroll', onScroll, { passive: true });
        document.body.addEventListener('scroll', onScroll, { passive: true });
        
        // Listen for wheel events
        window.addEventListener('wheel', function() {
            setTimeout(checkScroll, 10);
        }, { passive: true });
        
        // Listen for touch events (mobile)
        window.addEventListener('touchmove', function() {
            setTimeout(checkScroll, 10);
        }, { passive: true });
        
        // Listen for mouse events that might indicate scrollbar dragging
        let mouseDownOnScrollbar = false;
        document.addEventListener('mousedown', function(e) {
            // Check if mouse is near the right edge (where scrollbar usually is)
            const isNearRightEdge = (window.innerWidth - e.clientX) < 20;
            if (isNearRightEdge) {
                mouseDownOnScrollbar = true;
            }
        }, { passive: true });
        
        document.addEventListener('mousemove', function(e) {
            if (mouseDownOnScrollbar) {
                checkScroll();
            }
        }, { passive: true });
        
        document.addEventListener('mouseup', function() {
            mouseDownOnScrollbar = false;
            checkScroll();
        }, { passive: true });
        
        // Check initial state
        checkScroll();
        
        // Also check on resize (in case viewport changes)
        window.addEventListener('resize', checkScroll, { passive: true });
        
        // Check on load (in case page loads with scroll position)
        window.addEventListener('load', checkScroll, { passive: true });
    }

// ===== DESKTOP LANGUAGE TOGGLE =====
function initDesktopLanguageToggle() {
    const langToggle = document.getElementById('phusaLangToggle');
    const sliderText = document.getElementById('phusaSliderText');
    
    if (!langToggle || !sliderText) return;
    
    // Update display based on current locale - check HTML lang attribute or active class
    const htmlLang = document.documentElement.lang || 'vn';
    const activeLangOption = langToggle.querySelector('.phusa-lang-option.active');
    const isCurrentlyEn = htmlLang === 'en' || (activeLangOption && activeLangOption.classList.contains('phusa-en'));
    
    if (isCurrentlyEn) {
        langToggle.classList.add('phusa-en-active');
        sliderText.textContent = 'En';
    } else {
        langToggle.classList.remove('phusa-en-active');
        sliderText.textContent = 'Vi';
    }
    
    // Add toggle functionality - click on slider or toggle area to switch language
    const toggleSlider = langToggle.querySelector('.phusa-toggle-slider');
    
    // Click handler for toggle (excluding direct clicks on language links)
    function handleToggleClick(e) {
        // Don't trigger if clicking directly on language link
        if (e.target.closest('.phusa-lang-option')) {
            return; // Let the link handle it
        }
        
        e.preventDefault();
        e.stopPropagation();
        
        // Determine target locale based on current state
        const currentIsEn = langToggle.classList.contains('phusa-en-active');
        const targetLocale = currentIsEn ? 'vn' : 'en';
        
        // Navigate to language switch route (matches route('locale.switch', ['locale' => $locale]))
        const switchUrl = `/lang/${targetLocale}`;
        window.location.href = switchUrl;
    }
    
    // Add click handler to slider and toggle container (but not language links)
    if (toggleSlider) {
        toggleSlider.addEventListener('click', handleToggleClick);
    }
    
    // Also add to the toggle container itself, but make sure links still work
    langToggle.addEventListener('click', function(e) {
        // Only handle if not clicking on a language link
        if (!e.target.closest('.phusa-lang-option')) {
            handleToggleClick(e);
        }
    });
}

    // ===== MOBILE LANGUAGE TOGGLE =====
    function initMobileLanguageToggle() {
        const mobileLangToggle = document.getElementById('phusaMobileLangToggle');
        const mobileSliderText = document.getElementById('phusaMobileSliderText');
        
        if (!mobileLangToggle || !mobileSliderText) return;
        
        // Update display based on current locale - check HTML lang attribute or active class
        const htmlLang = document.documentElement.lang || 'vn';
        const activeLangOption = mobileLangToggle.querySelector('.phusa-lang-option.active');
        const isCurrentlyEn = htmlLang === 'en' || (activeLangOption && activeLangOption.classList.contains('phusa-en'));
        
        if (isCurrentlyEn) {
            mobileLangToggle.classList.add('phusa-en-active');
            mobileSliderText.textContent = 'En';
        } else {
            mobileLangToggle.classList.remove('phusa-en-active');
            mobileSliderText.textContent = 'Vi';
        }
        
        // Add toggle functionality - click on slider or toggle area to switch language
        const mobileToggleSlider = mobileLangToggle.querySelector('.phusa-toggle-slider');
        
        // Click handler for toggle (excluding direct clicks on language links)
        function handleMobileToggleClick(e) {
            // Don't trigger if clicking directly on language link
            if (e.target.closest('.phusa-lang-option')) {
                return; // Let the link handle it
            }
            
            e.preventDefault();
            e.stopPropagation();
            
            // Determine target locale based on current state
            const currentIsEn = mobileLangToggle.classList.contains('phusa-en-active');
            const targetLocale = currentIsEn ? 'vn' : 'en';
            
            // Navigate to language switch route (matches route('locale.switch', ['locale' => $locale]))
            const switchUrl = `/lang/${targetLocale}?from=${encodeURIComponent(window.location.href)}`;
            window.location.href = switchUrl;
        }
        
        // Add click handler to slider and toggle container (but not language links)
        if (mobileToggleSlider) {
            mobileToggleSlider.addEventListener('click', handleMobileToggleClick);
        }
        
        // Also add to the toggle container itself, but make sure links still work
        mobileLangToggle.addEventListener('click', function(e) {
            // Only handle if not clicking on a language link
            if (!e.target.closest('.phusa-lang-option')) {
                handleMobileToggleClick(e);
            }
        });
    }

    // ===== DESKTOP DROPDOWN MENU =====
    function initDesktopDropdown() {
        const dropdownToggles = document.querySelectorAll('.phusa-dropdown-toggle');
        let hoverTimeout = null;
        let leaveTimeout = null;
        
        dropdownToggles.forEach(function(toggle) {
            const dropdown = toggle.closest('.phusa-dropdown');
            if (!dropdown) return;
            
            const dropdownMenu = dropdown.querySelector('.phusa-dropdown-menu');
            if (!dropdownMenu) return;
            
            // Handle mouseenter on dropdown (menu item + submenu)
            function handleMouseEnter() {
                // Clear any pending close
                if (leaveTimeout) {
                    clearTimeout(leaveTimeout);
                    leaveTimeout = null;
                }
                
                // Close all other dropdowns first
                document.querySelectorAll('.phusa-dropdown').forEach(function(dd) {
                    if (dd !== dropdown) {
                        dd.classList.remove('active');
                    }
                });
                
                // Show dropdown immediately
                dropdown.classList.add('active');
            }
            
            // Handle mouseleave with delay to allow movement to submenu
            function handleMouseLeave() {
                // Clear any pending show
                if (hoverTimeout) {
                    clearTimeout(hoverTimeout);
                    hoverTimeout = null;
                }
                
                // Delay closing to allow user to move to submenu
                leaveTimeout = setTimeout(function() {
                    // Check if mouse is still not over dropdown
                    if (!dropdown.matches(':hover')) {
                        dropdown.classList.remove('active');
                    }
                }, 200); // 200ms delay
            }
            
            // Add event listeners to both dropdown container and menu
            dropdown.addEventListener('mouseenter', handleMouseEnter);
            dropdown.addEventListener('mouseleave', handleMouseLeave);
            dropdownMenu.addEventListener('mouseenter', handleMouseEnter);
            dropdownMenu.addEventListener('mouseleave', handleMouseLeave);
            
            // Allow click to navigate to page (href will work)
            // Also allow click to toggle dropdown if user wants
            toggle.addEventListener('click', function(e) {
                // If user clicks on the icon, toggle dropdown instead of navigating
                if (e.target.tagName === 'I' || e.target.closest('i')) {
                    e.preventDefault();
                    const isActive = dropdown.classList.contains('active');
                    
                    // Close all other dropdowns
                    document.querySelectorAll('.phusa-dropdown').forEach(function(dd) {
                        if (dd !== dropdown) {
                            dd.classList.remove('active');
                        }
                    });
                    
                    // Toggle current dropdown
                    dropdown.classList.toggle('active');
                }
                // Otherwise, let the link work normally (navigate to page)
            });
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.phusa-dropdown')) {
                document.querySelectorAll('.phusa-dropdown').forEach(function(dd) {
                    dd.classList.remove('active');
                });
            }
        });
    }

    // ===== MOBILE MENU TOGGLE =====
    function initMobileMenu() {
        const mobileToggle = document.getElementById('phusaMobileToggle');
        const mobileSidebar = document.getElementById('phusaMobileSidebar');
        const mobileOverlay = document.getElementById('phusaMobileOverlay');
        const mobileClose = document.getElementById('phusaMobileClose');

        if (!mobileToggle || !mobileSidebar || !mobileOverlay) return;

        function openMobileMenu() {
            mobileToggle.classList.add('phusa-active');
            mobileSidebar.classList.add('phusa-open');
            mobileOverlay.classList.add('phusa-active');
            document.body.style.overflow = 'hidden';
        }

        function closeMobileMenu() {
            mobileToggle.classList.remove('phusa-active');
            mobileSidebar.classList.remove('phusa-open');
            mobileOverlay.classList.remove('phusa-active');
            document.body.style.overflow = '';
        }

        mobileToggle.addEventListener('click', function() {
            if (mobileSidebar.classList.contains('phusa-open')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        });

        mobileOverlay.addEventListener('click', closeMobileMenu);
        
        // Close button click handler
        if (mobileClose) {
            mobileClose.addEventListener('click', closeMobileMenu);
        }

        // Handle mobile dropdown toggle - Use event delegation for dynamic content
        function handleDropdownToggle(e) {
            // Check if click is on toggle link or icon inside it
            const toggle = e.target.closest('.phusa-mobile-dropdown-toggle');
            if (!toggle) return;
            const href = (toggle.getAttribute('href') || '').trim();
            const hasRealLink = href !== '' && href !== '#' && !href.toLowerCase().startsWith('javascript:');
            const clickedIcon = !!e.target.closest('.phusa-mobile-dropdown-toggle i');

            // Nếu menu item có URL thật: click vào text để điều hướng bình thường.
            // Chỉ toggle submenu khi click vào icon mũi tên.
            if (hasRealLink && !clickedIcon) {
                closeMobileMenu();
                return;
            }
            
            // Prevent default navigation immediately
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            // Find parent dropdown container
            const dropdown = toggle.closest('.phusa-mobile-dropdown');
            if (!dropdown) return;
            
            // Close all other dropdowns first
            document.querySelectorAll('.phusa-mobile-dropdown').forEach(function(dd) {
                if (dd !== dropdown) {
                    dd.classList.remove('active');
                }
            });
            
            // Toggle current dropdown
            dropdown.classList.toggle('active');
            
            return false;
        }
        
        // Attach event listener to sidebar (event delegation)
        // This handles clicks on toggle links and icons inside them
        // Use capture phase to ensure we handle the event first
        if (mobileSidebar) {
            mobileSidebar.addEventListener('click', handleDropdownToggle, true);
        }
        
        // Close mobile menu when clicking on nav links (but not dropdown toggles or sub-menu items)
        const mobileNavLinks = document.querySelectorAll('.phusa-mobile-nav-menu > li > a:not(.phusa-mobile-dropdown-toggle)');
        mobileNavLinks.forEach(function(link) {
            link.addEventListener('click', closeMobileMenu);
        });
        
        // Don't close menu when clicking on sub-menu items, let them navigate normally
        const mobileSubMenuLinks = document.querySelectorAll('.phusa-mobile-dropdown-menu a');
        mobileSubMenuLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                // Allow normal navigation, don't close menu immediately
                // Menu will close when page navigates
            });
        });
    }

    // ===== CART COUNT UPDATE =====
    function initCartCount() {
        // Function to update cart count
        function updateCartCount(count) {
            const cartCountElements = document.querySelectorAll('.phusa-cart-count, .phusa-mobile-cart-count');
            cartCountElements.forEach(element => {
                element.textContent = count;
                if (count > 0) {
                    element.style.display = 'flex';
                } else {
                    element.style.display = 'none';
                }
            });
        }

        // Load cart count from server-rendered value
        function loadCartCount() {
            // Get cart count from server-rendered value in the DOM
            const serverCartCount = document.querySelector('.phusa-cart-count');
            if (serverCartCount) {
                const count = parseInt(serverCartCount.textContent) || 0;
                updateCartCount(count);
                localStorage.setItem('phusa_cart_count', count);
            } else {
                // Fallback to localStorage if server value not available
                const savedCount = localStorage.getItem('phusa_cart_count');
                if (savedCount !== null) {
                    updateCartCount(parseInt(savedCount));
                } else {
                    updateCartCount(0);
                }
            }
        }

        // Listen for cart updates
        window.addEventListener('cartUpdated', function(event) {
            const newCount = event.detail.count || 0;
            updateCartCount(newCount);
            localStorage.setItem('phusa_cart_count', newCount);
        });

        // Initialize cart count
        loadCartCount();
    }

    // ===== MOBILE DROPDOWN =====
    function initMobileDropdown() {
        // Dropdown mobile đã được xử lý bằng event delegation trong initMobileMenu().
        // Tránh bind trùng gây chặn click link.
        return;
        const mobileDropdowns = document.querySelectorAll('.phusa-mobile-dropdown');
        
        mobileDropdowns.forEach(function(dropdown) {
            const toggle = dropdown.querySelector('a');
            const menu = dropdown.querySelector('.phusa-mobile-dropdown-menu');
            
            if (!toggle || !menu) return;
            
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Close other dropdowns
                mobileDropdowns.forEach(function(otherDropdown) {
                    if (otherDropdown !== dropdown) {
                        otherDropdown.classList.remove('active');
                    }
                });
                
                // Toggle current dropdown
                dropdown.classList.toggle('active');
            });
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.phusa-mobile-dropdown')) {
                mobileDropdowns.forEach(function(dropdown) {
                    dropdown.classList.remove('active');
                });
            }
        });
    }

// ===== SEARCH FUNCTIONALITY =====
function initSearch() {
    // Desktop search
    const desktopSearchForm = document.querySelector('.phusa-search-box');
    const desktopSearchInput = document.querySelector('.phusa-search-box input');
    const desktopSearchIcon = document.querySelector('.phusa-search-box i');
    
    if (desktopSearchForm && desktopSearchInput) {
        // Submit form on Enter key
        desktopSearchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                desktopSearchForm.submit();
            }
        });
        
        // Submit form on icon click
        if (desktopSearchIcon) {
            desktopSearchIcon.addEventListener('click', function() {
                desktopSearchForm.submit();
            });
        }
    }
    
    // Mobile search
    const mobileSearchForm = document.querySelector('.phusa-mobile-search-box');
    const mobileSearchInput = document.querySelector('.phusa-mobile-search-box input');
    const mobileSearchIcon = document.querySelector('.phusa-mobile-search-box i');
    
    if (mobileSearchForm && mobileSearchInput) {
        // Submit form on Enter key
        mobileSearchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                mobileSearchForm.submit();
            }
        });
        
        // Submit form on icon click
        if (mobileSearchIcon) {
            mobileSearchIcon.addEventListener('click', function() {
                mobileSearchForm.submit();
            });
        }
    }
}

// ===== NOTIFICATION FUNCTIONALITY =====
function initNotifications() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const notificationList = document.getElementById('notificationList');
    const markAllReadBtn = document.getElementById('markAllRead');
    
    if (!notificationBtn || !notificationBadge || !notificationDropdown) return;
    
    const i18n = (window.phusaHeaderI18n && typeof window.phusaHeaderI18n === 'object')
        ? window.phusaHeaderI18n
        : {
            loginToView: 'Please log in to view notifications',
            noNotifications: 'No notifications'
        };

    let notifications = [];
    let isLoggedIn = false;
    
    // Get icon for notification type
    function getNotificationIcon(type) {
        const icons = {
            'order': 'fas fa-shopping-cart',
            'order_created': 'fas fa-shopping-cart',
            'order_paid': 'fas fa-check-circle',
            'order_shipped': 'fas fa-truck',
            'order_delivered': 'fas fa-box-check',
            'order_cancelled': 'fas fa-times-circle',
            'booking': 'fas fa-calendar-check',
            'payment_success': 'fas fa-dollar-sign',
            'deposit_success': 'fas fa-money-bill-wave',
            'promotion': 'fas fa-percent',
            'system': 'fas fa-cog',
            'news': 'fas fa-newspaper',
            'message': 'fas fa-envelope',
            'custom': 'fas fa-bell'
        };
        return icons[type] || 'fas fa-bell';
    }
    
    // Update badge display
    function updateNotificationBadge(count) {
        if (count > 0) {
            notificationBadge.textContent = count;
            notificationBadge.style.display = 'flex';
        } else {
            notificationBadge.style.display = 'none';
        }
    }
    
    // Render notifications
    function renderNotifications() {
        if (!notificationList) return;
        
        notificationList.innerHTML = '';
        
        if (!isLoggedIn) {
            notificationList.innerHTML = `<div style="padding: 20px; text-align: center; color: #666;"><i class="fas fa-user-lock" style="font-size: 24px; margin-bottom: 10px;"></i><br>${i18n.loginToView}</div>`;
            return;
        }
        
        // Chỉ hiển thị thông báo chưa đọc trong dropdown (đã đọc vẫn có thể xem ở trang "Xem tất cả").
        // Backend vẫn trả về đơn hàng đã đọc trong 7 ngày để đồng bộ logic; lọc ở đây để "đọc hết" khớp kỳ vọng.
        const unreadOnly = notifications.filter(n => !n.is_read);
        
        if (unreadOnly.length === 0) {
            notificationList.innerHTML = `<div style="padding: 20px; text-align: center; color: #666;"><i class="fas fa-bell-slash" style="font-size: 24px; margin-bottom: 10px;"></i><br>${i18n.noNotifications}</div>`;
            return;
        }
        
        unreadOnly.forEach(notification => {
            const notificationItem = document.createElement('div');
            notificationItem.className = `phusa-notification-item ${!notification.is_read ? 'unread' : ''}`;
            notificationItem.style.cursor = 'pointer';
            
            const icon = getNotificationIcon(notification.type);
            
            notificationItem.innerHTML = `
                <div class="phusa-notification-icon ${notification.type}">
                    <i class="${icon}"></i>
                </div>
                <div class="phusa-notification-content">
                    <div class="phusa-notification-title">${notification.title}</div>
                    <div class="phusa-notification-message">${notification.message}</div>
                    <div class="phusa-notification-time">${notification.time}</div>
                </div>
            `;
            
            notificationItem.addEventListener('click', function() {
                // Mark as read in backend
                if (!notification.is_read && notification.id) {
                    markNotificationAsRead(notification.id);
                }
                
                // Redirect to URL if available
                if (notification.url && notification.url !== '#') {
                    window.location.href = notification.url;
                }
                // If no URL, notification item click is handled (mark as read)
            });
            
            notificationList.appendChild(notificationItem);
        });
    }
    
    // Fetch notifications from server
    function fetchNotifications() {
        fetch('/ajax/frontend/notifications', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(response => {
            if (!response.ok) {
                if (response.status === 401) {
                    // User is not logged in - this is expected, not an error
                    isLoggedIn = false;
                    notifications = [];
                    updateNotificationBadge(0);
                    renderNotifications();
                    return null;
                }
                // For other HTTP errors, try to parse JSON error message
                return response.json().then(data => {
                    throw new Error(data.message || 'Network response was not ok');
                }).catch(() => {
                    throw new Error('Network response was not ok');
                });
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;
            
            if (data.success) {
                isLoggedIn = true;
                
                // Combine system and message notifications
                const systemNotifications = data.data.system_notifications || [];
                const messageNotifications = data.data.message_notifications || [];
                notifications = [...systemNotifications, ...messageNotifications];
                
                // Sort by timestamp (newest first)
                notifications.sort((a, b) => (b.timestamp || 0) - (a.timestamp || 0));
                
                // Update badge with unread count
                const unreadCount = data.data.unread_total || 0;
                updateNotificationBadge(unreadCount);
                
                // Render notifications
                renderNotifications();
            } else {
                // Only log error if it's not an authentication issue
                if (data.message && !data.message.includes('Unauthenticated') && !data.message.includes('not authenticated')) {
                    console.error('Failed to fetch notifications:', data.message);
                }
                isLoggedIn = false;
                notifications = [];
                updateNotificationBadge(0);
                renderNotifications();
            }
        })
        .catch(error => {
            // Only log actual network/server errors, not authentication errors
            const errorMsg = error.message || error.toString() || '';
            // Check if this is an authentication-related error
            const isAuthError = errorMsg.includes('Unauthenticated') || 
                               errorMsg.includes('401') || 
                               errorMsg.includes('not authenticated') ||
                               (errorMsg.includes('request failed') && errorMsg.includes('Unauthenticated'));
            
            if (!isAuthError) {
                console.error('Error fetching notifications:', errorMsg);
            }
            // Silently handle authentication errors - user is just not logged in
            isLoggedIn = false;
            notifications = [];
            updateNotificationBadge(0);
            renderNotifications();
        });
    }
    
    // Mark notification as read
    function markNotificationAsRead(notificationId) {
        fetch('/ajax/order/notifications/mark-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            credentials: 'same-origin',
            body: JSON.stringify({ notification_id: notificationId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update local notification state
                const notification = notifications.find(n => n.id === notificationId);
                if (notification) {
                    notification.is_read = true;
                }
                
                // Refresh notifications to update badge count
                fetchNotifications();
            }
        })
        .catch(error => {
            console.error('Error marking notification as read:', error);
        });
    }
    
    // Mark all as read
    function markAllNotificationsAsRead() {
        fetch('/ajax/order/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Refresh notifications
                fetchNotifications();
            }
        })
        .catch(error => {
            console.error('Error marking all notifications as read:', error);
        });
    }
    
    // Toggle dropdown
    notificationBtn.addEventListener('click', function(e) {
        e.preventDefault();
        notificationDropdown.classList.toggle('show');
        
        // Refresh notifications when opening dropdown
        if (notificationDropdown.classList.contains('show')) {
            fetchNotifications();
        }
    });
    
    // Mark all as read
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (isLoggedIn) {
                markAllNotificationsAsRead();
            }
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.phusa-notification-container')) {
            notificationDropdown.classList.remove('show');
        }
    });
    
    // Check if user is logged in before fetching notifications
    // Look for customer authentication marker in the page
    const isUserLoggedIn = document.querySelector('meta[name="customer-authenticated"]')?.content === 'true' 
                         || document.body.classList.contains('customer-logged-in')
                         || document.querySelector('[data-customer-id]')
                         || localStorage.getItem('customer_logged_in') === 'true';
    
    // Only fetch notifications if user is likely logged in
    if (isUserLoggedIn) {
        // Initialize - fetch notifications on page load
        fetchNotifications();
        
        // Auto-refresh notifications every 60 seconds
        setInterval(function() {
            if (isLoggedIn) {
                fetchNotifications();
            }
        }, 60000);
    } else {
        // User is not logged in, show appropriate message
        isLoggedIn = false;
        renderNotifications();
    }
}

// ===== SOCIAL SIDEBAR =====
function initSocialSidebar() {
    const sidebar = document.getElementById('phusaSocialSidebar');
    const toggleBtn = document.getElementById('phusaSocialToggle');
    
    if (!sidebar || !toggleBtn) return;
    
    const phusaSidebarStateKey = 'phusa_social_sidebar_state';
    
    function getSidebarElements() {
        return {
            sidebar: sidebar,
            icons: document.getElementById('phusaSocialIcons'),
            toggleIcon: toggleBtn.querySelector('i'),
        };
    }
    
    function applySocialSidebarState(shouldCollapse) {
        const { sidebar, icons, toggleIcon } = getSidebarElements();
        if (!sidebar || !icons || !toggleIcon) {
            return;
        }
        
        if (shouldCollapse) {
            sidebar.classList.add('collapsed');
            icons.style.opacity = '0';
            icons.style.transform = 'translateX(100%)';
            icons.style.pointerEvents = 'none';
            toggleIcon.style.transform = 'rotate(180deg)';
        } else {
            sidebar.classList.remove('collapsed');
            icons.style.opacity = '1';
            icons.style.transform = 'translateX(0)';
            icons.style.pointerEvents = 'auto';
            toggleIcon.style.transform = 'rotate(0deg)';
        }
    }
    
    function calculateInitialSidebarState() {
        const savedState = localStorage.getItem(phusaSidebarStateKey);
        if (savedState === 'collapsed') {
            return true;
        }
        if (savedState === 'expanded') {
            return false;
        }
        return window.innerWidth <= 768;
    }
    
    // Social Sidebar Toggle Function
    function toggleSocialSidebar() {
        if (!sidebar) {
            return;
        }
        
        const shouldCollapse = !sidebar.classList.contains('collapsed');
        applySocialSidebarState(shouldCollapse);
        localStorage.setItem(phusaSidebarStateKey, shouldCollapse ? 'collapsed' : 'expanded');
    }
    
    // Ensure button is always clickable
    toggleBtn.style.pointerEvents = 'auto';
    toggleBtn.style.cursor = 'pointer';
    toggleBtn.setAttribute('type', 'button');
    
    // Add click event to toggle button
    toggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        toggleSocialSidebar();
    });
    
    // Also handle mousedown for better responsiveness
    toggleBtn.addEventListener('mousedown', function(e) {
        e.preventDefault();
        e.stopPropagation();
    });
    
    // Initialize sidebar on load
    applySocialSidebarState(calculateInitialSidebarState());
    
    // Handle window resize without overriding user preference
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            const savedState = localStorage.getItem(phusaSidebarStateKey);
            const shouldCollapse = savedState ? savedState === 'collapsed' : window.innerWidth <= 768;
            applySocialSidebarState(shouldCollapse);
        }, 100);
    });
}

// ===== INJECT ?from= INTO LANG OPTION LINKS =====
// Ensures direct <a href> clicks on Vi/En also pass the current URL to the server,
// so the server can map shared-link pages (stay) vs different-link pages (redirect to target language URL).
function initLangLinkFromParam() {
    var currentUrl = encodeURIComponent(window.location.href);
    document.querySelectorAll('.phusa-lang-option').forEach(function(link) {
        var href = link.getAttribute('href');
        if (href && href.indexOf('/lang/') !== -1) {
            // Remove any existing ?from= to avoid duplication on re-init
            var base = href.split('?')[0];
            link.setAttribute('href', base + '?from=' + currentUrl);
        }
    });
}

// ===== INITIALIZE ALL =====
function init() {
    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initHeaderZoomResistance();
            initHeaderScroll();
            initDesktopLanguageToggle();
            initMobileLanguageToggle();
            initLangLinkFromParam();
            initDesktopDropdown();
            initMobileMenu();
            initCartCount();
            initMobileDropdown();
            initSearch();
            initNotifications();
            initSocialSidebar();
        });
    } else {
        // DOM is already ready
        initHeaderZoomResistance();
        initHeaderScroll();
        initDesktopLanguageToggle();
        initMobileLanguageToggle();
        initLangLinkFromParam();
        initDesktopDropdown();
        initMobileMenu();
        initCartCount();
        initMobileDropdown();
        initSearch();
        initNotifications();
        initSocialSidebar();
    }
}

    // Start initialization
    init();

})();

