{{-- 
    Phusa Hero Section Component
    Main banner/slide section with call-to-action
    CSS: public/frontend/css/phusa-hero.css
    JS: public/frontend/js/phusa-hero.js
    
    Usage: Requires $slides variable from controller (optional)
    If $slides is provided and contains 'main-slide', it will display as slider
    Otherwise, displays static content
--}}

@php
    // Lấy slide từ biến $slides nếu có, hoặc từ ViewComposer
    $slideKeyword = App\Enums\SlideEnum::MAIN;
    $slideKey = $slideKeyword->value;
    $slideBlock = isset($slides) && is_array($slides) ? ($slides[$slideKey] ?? null) : null;
    $hasSlide = !empty($slideBlock['item']) && is_array($slideBlock['item']) && count($slideBlock['item']) > 0;
    $slideSettings = $hasSlide ? ($slideBlock['setting'] ?? []) : [];
    
    // Lấy width và height từ settings với validation
    $slideWidth = isset($slideSettings['width']) && is_numeric($slideSettings['width']) && $slideSettings['width'] > 0 
        ? intval($slideSettings['width']) : null;
    $slideHeight = isset($slideSettings['height']) && is_numeric($slideSettings['height']) && $slideSettings['height'] > 0 
        ? intval($slideSettings['height']) : null;
    
    // Tính toán style cho hero section
    $heroStyle = '';
    $heroDataHeight = '';
    $heroDataAspectRatio = '';
    if ($slideWidth && $slideHeight && $slideHeight > 0) {
        // Tính aspect ratio để maintain tỷ lệ trên mobile
        $aspectRatio = round($slideWidth / $slideHeight, 2);
        $heroStyle = "min-height: {$slideHeight}px; height: {$slideHeight}px; aspect-ratio: {$aspectRatio};";
        $heroDataHeight = $slideHeight;
        $heroDataAspectRatio = $aspectRatio;
    }
    
    // Validate và sanitize slide items
    $validSlideItems = [];
    if ($hasSlide) {
        foreach ($slideBlock['item'] as $key => $val) {
            if (is_array($val) && !empty($val['media'] ?? $val['image'] ?? '')) {
                $validSlideItems[] = $val;
            }
        }
        $hasSlide = count($validSlideItems) > 0;
    }
@endphp

<!-- Hero Section -->
<section class="phusa-hero-section" 
         data-contact-url="{{ route('fe.contact.index') }}"
         role="banner"
         aria-label="{{ __('messages.hero.section_label') }}"
         @if($heroDataHeight) data-slide-height="{{ $heroDataHeight }}" data-slide-aspect="{{ $heroDataAspectRatio }}" style="--slide-height: {{ $heroDataHeight }}px; --slide-aspect: {{ $heroDataAspectRatio }};" @endif>
    @if($hasSlide)
        {{-- Hiển thị slide từ admin --}}
        <div class="phusa-hero-slider swiper-container" 
             data-settings="{{ htmlspecialchars(json_encode($slideSettings), ENT_QUOTES, 'UTF-8') }}"
             data-autoplay="{{ isset($slideSettings['autoplay']) && $slideSettings['autoplay'] === 'accept' ? 'true' : 'false' }}"
             data-pause-hover="{{ isset($slideSettings['pauseHover']) && $slideSettings['pauseHover'] === 'accept' ? 'true' : 'false' }}"
             data-animation-delay="{{ isset($slideSettings['animationDelay']) && is_numeric($slideSettings['animationDelay']) ? intval($slideSettings['animationDelay']) : 3000 }}"
             data-animation-speed="{{ isset($slideSettings['animationSpeed']) && is_numeric($slideSettings['animationSpeed']) ? intval($slideSettings['animationSpeed']) : 1000 }}"
             data-animation="{{ in_array($slideSettings['animation'] ?? 'fade', ['fade', 'slide', 'cube', 'coverflow', 'flip', 'cards', 'creative']) ? ($slideSettings['animation'] ?? 'fade') : 'fade' }}"
             role="region"
             aria-label="{{ __('messages.hero.slider_label') }}">
            <div class="swiper-wrapper">
                @foreach($validSlideItems as $key => $val)
                    @php
                        $itemType = in_array($val['type'] ?? 'image', ['image', 'video']) ? ($val['type'] ?? 'image') : 'image';
                        $itemMedia = $val['media'] ?? $val['image'] ?? '';
                        $itemLink = !empty($val['canonical']) ? $val['canonical'] : '#';
                        $itemTarget = isset($val['window']) && $val['window'] === '_blank' ? '_blank' : '_self';
                        $itemAlt = htmlspecialchars($val['alt'] ?? $val['name'] ?? __('messages.hero.slide_fallback') . ' ' . ($key + 1), ENT_QUOTES, 'UTF-8');
                        $itemPoster = $val['poster'] ?? '';
                    @endphp
                    <div class="swiper-slide" role="group" aria-roledescription="slide" aria-label="{{ $itemAlt }}">
                        @if($itemType === 'video' && !empty($itemMedia))
                            <div class="phusa-hero-slide-item phusa-hero-video">
                                <video class="phusa-hero-video-player" 
                                       autoplay 
                                       muted 
                                       loop 
                                       playsinline
                                       preload="{{ $key === 0 ? 'metadata' : 'none' }}"
                                       loading="lazy"
                                       aria-label="{{ $itemAlt }}"
                                       data-video-src="{{ $itemMedia }}"
                                       @if(!empty($itemPoster)) poster="{{ image($itemPoster) }}" @endif>
                                    {{-- Video sources sẽ được load lazy qua JavaScript --}}
                                    @if($key === 0)
                                        {{-- Chỉ load source cho video đầu tiên --}}
                                        @if(strpos($itemMedia, '.mp4') !== false || strpos($itemMedia, 'video/mp4') !== false)
                                            <source src="{{ $itemMedia }}" type="video/mp4">
                                        @endif
                                        @if(strpos($itemMedia, '.webm') !== false || strpos($itemMedia, 'video/webm') !== false)
                                            <source src="{{ $itemMedia }}" type="video/webm">
                                        @endif
                                        @if(strpos($itemMedia, '.ogg') !== false || strpos($itemMedia, 'video/ogg') !== false)
                                            <source src="{{ $itemMedia }}" type="video/ogg">
                                        @endif
                                        <source src="{{ $itemMedia }}" type="video/mp4">
                                    @endif
                                    <p>{{ __('messages.hero.video_not_supported') }}</p>
                                </video>
                                @if(!empty($itemLink) && $itemLink !== '#')
                                    <a href="{{ $itemLink }}" 
                                       target="{{ $itemTarget }}" 
                                       class="phusa-hero-video-link-overlay"
                                       aria-label="{{ __('messages.hero.view_more') }} {{ $itemAlt }}"
                                       @if($itemTarget === '_blank') rel="noopener noreferrer" @endif></a>
                                @endif
                                <button class="phusa-hero-video-mute-toggle" 
                                        type="button"
                                        aria-label="{{ __('messages.hero.unmute_video') }}"
                                        aria-pressed="false"
                                        title="{{ __('messages.hero.toggle_mute') }}">
                                    <span class="phusa-hero-mute-icon" aria-hidden="true">
                                        <i class="fas fa-volume-mute"></i>
                                    </span>
                                    <span class="phusa-hero-unmute-icon" aria-hidden="true">
                                        <i class="fas fa-volume-up"></i>
                                    </span>
                                </button>
                            </div>
                        @else
                            <div class="phusa-hero-slide-item phusa-hero-image">
                                @if(!empty($itemLink) && $itemLink !== '#')
                                    <a href="{{ $itemLink }}" 
                                       target="{{ $itemTarget }}" 
                                       class="phusa-hero-image-link" 
                                       aria-label="{{ $itemAlt }}"
                                       @if($itemTarget === '_blank') rel="noopener noreferrer" @endif>
                                        <img class="phusa-hero-artboard" 
                                             src="{{ image($itemMedia) }}" 
                                             alt="{{ $itemAlt }}"
                                             loading="{{ $key === 0 ? 'eager' : 'lazy' }}"
                                             decoding="async"
                                             width="{{ $slideWidth ?? '' }}"
                                             height="{{ $slideHeight ?? '' }}">
                                    </a>
                                @else
                                    <img class="phusa-hero-artboard" 
                                         src="{{ image($itemMedia) }}" 
                                         alt="{{ $itemAlt }}"
                                         loading="{{ $key === 0 ? 'eager' : 'lazy' }}"
                                         decoding="async"
                                         width="{{ $slideWidth ?? '' }}"
                                         height="{{ $slideHeight ?? '' }}">
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            
            {{-- Navigation arrows - chỉ hiển thị nếu có nhiều hơn 1 slide --}}
            @if(isset($slideSettings['arrow']) && $slideSettings['arrow'] === 'accept' && count($validSlideItems) > 1)
                <button class="swiper-button-next phusa-hero-arrow-next" 
                        aria-label="{{ __('messages.hero.next_slide') }}"
                        type="button"></button>
                <button class="swiper-button-prev phusa-hero-arrow-prev" 
                        aria-label="{{ __('messages.hero.prev_slide') }}"
                        type="button"></button>
            @endif
            
            {{-- Pagination dots - chỉ hiển thị nếu có nhiều hơn 1 slide --}}
            @if(isset($slideSettings['navigate']) && $slideSettings['navigate'] === 'dots' && count($validSlideItems) > 1)
                <div class="swiper-pagination phusa-hero-pagination" 
                     role="tablist"
                     aria-label="{{ __('messages.hero.slide_navigation') }}"></div>
            @endif
        </div>
    @else
        {{-- Fallback: Static content nếu không có slide --}}
        <img class="phusa-hero-artboard" 
             src="https://c.animaapp.com/B1pFyg11/img/artboard-1-1.png" 
             alt="{{ __('messages.hero.background_alt') }}"
             loading="eager"
             decoding="async"
             width="1920"
             height="799" />
    @endif
    
    @php
        // Lấy overlay opacity từ settings, mặc định 0.15 (15%) - nhẹ hơn để hình ảnh rõ hơn
        $overlayOpacity = isset($slideSettings['overlayOpacity']) && is_numeric($slideSettings['overlayOpacity']) 
            ? floatval($slideSettings['overlayOpacity']) : 0.15;
        // Đảm bảo opacity trong khoảng 0-1
        $overlayOpacity = max(0, min(1, $overlayOpacity));
    @endphp
    @if($overlayOpacity > 0)
    <div class="phusa-hero-overlay" 
         data-opacity="{{ $overlayOpacity }}"
         aria-hidden="true"></div>
    @endif
    <div class="phusa-hero-content phusa-hero-content-hidden">
        <h1 class="phusa-hero-title">{!! __('messages.hero.title') !!}</h1>
        <p class="phusa-hero-description"></p>
        <div class="phusa-hero-buttons">
            <button class="phusa-btn phusa-btn-secondary" 
                    type="button"
                    data-action="register"
                    data-register-url="{{ route('customer.register') }}"
                    aria-label="{{ __('messages.hero.register_aria') }}">{{ __('messages.hero.register') }}</button>
            <button class="phusa-btn phusa-btn-primary" 
                    type="button"
                    data-action="contact"
                    aria-label="{{ __('messages.hero.contact_aria') }}">{{ __('messages.hero.contact') }}</button>
        </div>
    </div>
    <button class="phusa-scroll-indicator" 
            type="button"
            aria-label="{{ __('messages.hero.scroll_down_aria') }}"
            title="{{ __('messages.hero.scroll_down') }}">
        <i class="fas fa-chevron-down" aria-hidden="true"></i>
    </button>
</section>




