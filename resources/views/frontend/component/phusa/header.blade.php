{{-- 
    Phusa Header Component
    Navigation bar only (hero section moved to separate component)
    CSS: public/frontend/css/phusa-header.css
    JS: public/frontend/js/phusa-header.js
--}}

<!-- Reading Progress Bar -->
<div class="phusa-reading-progress" id="phusaReadingProgress">
    <div class="phusa-reading-progress-bar" id="phusaReadingProgressBar"></div>
</div>

<!-- Header -->
<div class="phusa-header-wrapper">
    <header class="phusa-header-top">
        <div class="phusa-header-content">
            <div class="phusa-logo-header">
                <a href="{{ route('home.index') }}">
                    <img src="{{ asset('userfiles/image/logo/PHUSA.png') }}" alt="Phusa Genomics Logo">
                </a>
            </div>

            <nav>
                <ul class="phusa-nav-menu">
                    @php
                        // Lấy menu data từ admin (main-menu)
                        $mainMenuData = [];
                        if(isset($menu['main-menu'])) {
                            // Nếu là HTML string, cần parse lại từ mobile menu data
                            if(is_string($menu['main-menu'])) {
                                // Fallback: dùng mobile menu data để render
                                $mainMenuData = isset($menu['mobile']) ? $menu['mobile'] : [];
                            } else {
                                $mainMenuData = $menu['main-menu'];
                            }
                        }
                        // Nếu không có main-menu, thử dùng mobile menu data
                        if(empty($mainMenuData) && isset($menu['mobile'])) {
                            $mainMenuData = $menu['mobile'];
                        }
                    @endphp
                    @if(!empty($mainMenuData) && is_array($mainMenuData))
                        {{-- Render menu từ admin --}}
                        {!! phusa_render_menu($mainMenuData, 1) !!}
                    @endif
                </ul>
            </nav>

            <div class="phusa-header-actions">
                <form class="phusa-search-box" action="{{ route('product.catalogue.search') }}" method="GET">
                    <i class="fas fa-search"></i>
                    <input type="text" name="keyword" placeholder="{{ __('messages.header.search') }}" value="{{ request('keyword') }}">
                    <button type="submit" style="display: none;"></button>
                </form>
                
                <!-- Login/Profile Button -->
                <div class="phusa-login-btn">
                    @if(auth()->guard('customer')->check())
                        {{-- User is logged in - show profile link --}}
                        <a href="{{ route('customer.profile') }}" class="phusa-btn-profile">
                            <i class="fas fa-user"></i>
                            <span>{{ auth()->guard('customer')->user()->name ?? auth()->guard('customer')->user()->email }}</span>
                        </a>
                    @else
                        {{-- User is not logged in - show login button --}}
                        <a href="{{ route('fe.auth.login.template') }}" class="phusa-btn-login">
                            <i class="fas fa-user"></i>
                            <span>{{ __('messages.header.login') }}</span>
                        </a>
                    @endif
                </div>
                
                <!-- Cart Button -->
                <div class="phusa-cart-btn">
                    <a href="{{ route('fe.cart.index') }}" class="phusa-btn-cart">
                        <i class="fas fa-shopping-cart"></i>
                        @if(($cartCount ?? 0) > 0)
                            <span class="phusa-cart-count">{{ $cartCount }}</span>
                        @endif
                    </a>
                </div>
                
                <div class="phusa-language-toggle" id="phusaLangToggle">
                    <div class="phusa-toggle-slider">
                        <span id="phusaSliderText">{{ app()->getLocale() == 'vn' ? 'Vi' : 'En' }}</span>
                    </div>
                    <div class="phusa-language-options">
                        <a href="{{ route('locale.switch', ['locale' => 'vn']) }}" class="phusa-lang-option phusa-vi {{ app()->getLocale() == 'vn' ? 'active' : '' }}">Vi</a>
                        <a href="{{ route('locale.switch', ['locale' => 'en']) }}" class="phusa-lang-option phusa-en {{ app()->getLocale() == 'en' ? 'active' : '' }}">En</a>
                    </div>
                </div>
            </div>

            <!-- Mobile Toggle Button -->
            <div class="phusa-mobile-toggle" id="phusaMobileToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </header>
</div>

<!-- Mobile Sidebar Menu -->
<div class="phusa-mobile-overlay" id="phusaMobileOverlay"></div>
<div class="phusa-mobile-sidebar" id="phusaMobileSidebar">
    <button class="phusa-mobile-close" id="phusaMobileClose" type="button">
        <i class="fas fa-times"></i>
    </button>
    <div class="phusa-mobile-sidebar-content">
        <ul class="phusa-mobile-nav-menu">
            @php
                $mobileMenu = isset($menu['mobile']) ? $menu['mobile'] : [];
            @endphp
            @if(!empty($mobileMenu) && is_array($mobileMenu))
                {{-- Render mobile menu từ admin với đệ quy đầy đủ các cấp --}}
                @php
                    // Lấy language_id hiện tại
                    $currentLanguageId = getCurrentLanguageId();
                @endphp
                {!! phusa_render_mobile_menu($mobileMenu, 1, $currentLanguageId) !!}
            @endif
        </ul>

        <div class="phusa-mobile-actions">
            <form class="phusa-mobile-search-box" action="{{ route('product.catalogue.search') }}" method="GET">
                <i class="fas fa-search"></i>
                <input type="text" name="keyword" placeholder="{{ __('messages.header.search') }}" value="{{ request('keyword') }}">
                <button type="submit" style="display: none;"></button>
            </form>
            
            <!-- Mobile Login/Profile Button -->
            <div class="phusa-mobile-login-btn">
                @if(auth()->guard('customer')->check())
                    {{-- User is logged in - show profile link --}}
                    <a href="{{ route('customer.profile') }}" class="phusa-mobile-btn-profile">
                        <i class="fas fa-user-circle"></i>
                        <div class="phusa-mobile-profile-details">
                            <span class="phusa-mobile-profile-name">{{ auth()->guard('customer')->user()->name ?? auth()->guard('customer')->user()->email }}</span>
                            <span class="phusa-mobile-profile-status">{{ __('messages.header.logged_in') }}</span>
                        </div>
                    </a>
                @else
                    {{-- User is not logged in - show login button --}}
                    <a href="{{ route('fe.auth.login.template') }}" class="phusa-mobile-btn-login">
                        <i class="fas fa-user"></i>
                        <span>{{ __('messages.header.login') }}</span>
                    </a>
                @endif
            </div>
            
                <!-- Mobile Cart Button -->
                <div class="phusa-mobile-cart-btn">
                    <a href="{{ route('fe.cart.index') }}" class="phusa-mobile-btn-cart">
                        <i class="fas fa-shopping-cart"></i>
                        @if(($cartCount ?? 0) > 0)
                            <span class="phusa-mobile-cart-count">{{ $cartCount }}</span>
                        @endif
                    </a>
                </div>
            
            <!-- Mobile Language Toggle -->
            <div class="phusa-mobile-language-btn">
                <div class="phusa-language-toggle" id="phusaMobileLangToggle">
                    <div class="phusa-toggle-slider">
                        <span id="phusaMobileSliderText">{{ app()->getLocale() == 'vn' ? 'Vi' : 'En' }}</span>
                    </div>
                    <div class="phusa-language-options">
                        <a href="{{ route('locale.switch', ['locale' => 'vn']) }}" class="phusa-lang-option phusa-vi {{ app()->getLocale() == 'vn' ? 'active' : '' }}">Vi</a>
                        <a href="{{ route('locale.switch', ['locale' => 'en']) }}" class="phusa-lang-option phusa-en {{ app()->getLocale() == 'en' ? 'active' : '' }}">En</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Social Sidebar -->
<div class="phusa-social-sidebar" id="phusaSocialSidebar">
    <!-- Social Icons Container -->
    <div class="phusa-social-icons" id="phusaSocialIcons">
        <!-- Facebook -->
        <a href="https://facebook.com/phusagenomics" target="_blank" class="phusa-social-icon" title="Facebook">
            <i class="fab fa-facebook-f"></i>
        </a>
        
        <!-- YouTube -->
        <a href="https://youtube.com/@phusagenomics" target="_blank" class="phusa-social-icon" title="YouTube">
            <i class="fab fa-youtube"></i>
        </a>
        
        <!-- Email -->
        @php
            $email = !empty($system['contact_email']) ? trim($system['contact_email']) : 'info@phusagenomics.com';
        @endphp
        <a href="mailto:{{ $email }}" class="phusa-social-icon" title="Email">
            <i class="fas fa-envelope"></i>
        </a>
        
        <!-- Notifications -->
        <div class="phusa-notification-container">
            <a href="#" class="phusa-social-icon phusa-notification-btn" title="{{ __('messages.header.notifications') }}" id="notificationBtn">
                <i class="fas fa-bell"></i>
                <span class="phusa-notification-badge" id="notificationBadge" style="display: none;">0</span>
            </a>
            
            <!-- Notification Dropdown -->
            <div class="phusa-notification-dropdown" id="notificationDropdown">
                <div class="phusa-notification-header">
                    <h3>{{ __('messages.header.notifications') }}</h3>
                    <button class="phusa-mark-all-read" id="markAllRead">{{ __('messages.header.mark_all_read') }}</button>
                </div>
                <div class="phusa-notification-list" id="notificationList">
                    <!-- Notifications will be populated by JavaScript -->
                </div>
                <div class="phusa-notification-footer">
                    <a href="{{ auth()->guard('customer')->check() ? route('customer.notifications') : route('fe.auth.login.template') }}" class="phusa-view-all">{{ __('messages.header.view_all_notifications') }}</a>
                </div>
            </div>
        </div>
    </div>
    <!-- Toggle Button -->
    <button class="phusa-social-toggle" id="phusaSocialToggle" type="button">
        <i class="fas fa-chevron-left"></i>
    </button>
</div>

<script>
window.phusaHeaderI18n = {
    loginToView: @json(__('messages.notification.login_to_view')),
    noNotifications: @json(__('messages.notification.no_notifications'))
};
</script>

