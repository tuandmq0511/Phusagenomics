

<?php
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
?>

<!-- Hero Section -->
<section class="phusa-hero-section" 
         data-contact-url="<?php echo e(route('fe.contact.index')); ?>"
         role="banner"
         aria-label="<?php echo e(__('messages.hero.section_label')); ?>"
         <?php if($heroDataHeight): ?> data-slide-height="<?php echo e($heroDataHeight); ?>" data-slide-aspect="<?php echo e($heroDataAspectRatio); ?>" style="--slide-height: <?php echo e($heroDataHeight); ?>px; --slide-aspect: <?php echo e($heroDataAspectRatio); ?>;" <?php endif; ?>>
    <?php if($hasSlide): ?>
        
        <div class="phusa-hero-slider swiper-container" 
             data-settings="<?php echo e(htmlspecialchars(json_encode($slideSettings), ENT_QUOTES, 'UTF-8')); ?>"
             data-autoplay="<?php echo e(isset($slideSettings['autoplay']) && $slideSettings['autoplay'] === 'accept' ? 'true' : 'false'); ?>"
             data-pause-hover="<?php echo e(isset($slideSettings['pauseHover']) && $slideSettings['pauseHover'] === 'accept' ? 'true' : 'false'); ?>"
             data-animation-delay="<?php echo e(isset($slideSettings['animationDelay']) && is_numeric($slideSettings['animationDelay']) ? intval($slideSettings['animationDelay']) : 3000); ?>"
             data-animation-speed="<?php echo e(isset($slideSettings['animationSpeed']) && is_numeric($slideSettings['animationSpeed']) ? intval($slideSettings['animationSpeed']) : 1000); ?>"
             data-animation="<?php echo e(in_array($slideSettings['animation'] ?? 'fade', ['fade', 'slide', 'cube', 'coverflow', 'flip', 'cards', 'creative']) ? ($slideSettings['animation'] ?? 'fade') : 'fade'); ?>"
             role="region"
             aria-label="<?php echo e(__('messages.hero.slider_label')); ?>">
            <div class="swiper-wrapper">
                <?php $__currentLoopData = $validSlideItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $itemType = in_array($val['type'] ?? 'image', ['image', 'video']) ? ($val['type'] ?? 'image') : 'image';
                        $itemMedia = $val['media'] ?? $val['image'] ?? '';
                        $itemLink = !empty($val['canonical']) ? $val['canonical'] : '#';
                        $itemTarget = isset($val['window']) && $val['window'] === '_blank' ? '_blank' : '_self';
                        $itemAlt = htmlspecialchars($val['alt'] ?? $val['name'] ?? __('messages.hero.slide_fallback') . ' ' . ($key + 1), ENT_QUOTES, 'UTF-8');
                        $itemPoster = $val['poster'] ?? '';
                    ?>
                    <div class="swiper-slide" role="group" aria-roledescription="slide" aria-label="<?php echo e($itemAlt); ?>">
                        <?php if($itemType === 'video' && !empty($itemMedia)): ?>
                            <div class="phusa-hero-slide-item phusa-hero-video">
                                <video class="phusa-hero-video-player" 
                                       autoplay 
                                       muted 
                                       loop 
                                       playsinline
                                       preload="<?php echo e($key === 0 ? 'metadata' : 'none'); ?>"
                                       loading="lazy"
                                       aria-label="<?php echo e($itemAlt); ?>"
                                       data-video-src="<?php echo e($itemMedia); ?>"
                                       <?php if(!empty($itemPoster)): ?> poster="<?php echo e(image($itemPoster)); ?>" <?php endif; ?>>
                                    
                                    <?php if($key === 0): ?>
                                        
                                        <?php if(strpos($itemMedia, '.mp4') !== false || strpos($itemMedia, 'video/mp4') !== false): ?>
                                            <source src="<?php echo e($itemMedia); ?>" type="video/mp4">
                                        <?php endif; ?>
                                        <?php if(strpos($itemMedia, '.webm') !== false || strpos($itemMedia, 'video/webm') !== false): ?>
                                            <source src="<?php echo e($itemMedia); ?>" type="video/webm">
                                        <?php endif; ?>
                                        <?php if(strpos($itemMedia, '.ogg') !== false || strpos($itemMedia, 'video/ogg') !== false): ?>
                                            <source src="<?php echo e($itemMedia); ?>" type="video/ogg">
                                        <?php endif; ?>
                                        <source src="<?php echo e($itemMedia); ?>" type="video/mp4">
                                    <?php endif; ?>
                                    <p><?php echo e(__('messages.hero.video_not_supported')); ?></p>
                                </video>
                                <?php if(!empty($itemLink) && $itemLink !== '#'): ?>
                                    <a href="<?php echo e($itemLink); ?>" 
                                       target="<?php echo e($itemTarget); ?>" 
                                       class="phusa-hero-video-link-overlay"
                                       aria-label="<?php echo e(__('messages.hero.view_more')); ?> <?php echo e($itemAlt); ?>"
                                       <?php if($itemTarget === '_blank'): ?> rel="noopener noreferrer" <?php endif; ?>></a>
                                <?php endif; ?>
                                <button class="phusa-hero-video-mute-toggle" 
                                        type="button"
                                        aria-label="<?php echo e(__('messages.hero.unmute_video')); ?>"
                                        aria-pressed="false"
                                        title="<?php echo e(__('messages.hero.toggle_mute')); ?>">
                                    <span class="phusa-hero-mute-icon" aria-hidden="true">
                                        <i class="fas fa-volume-mute"></i>
                                    </span>
                                    <span class="phusa-hero-unmute-icon" aria-hidden="true">
                                        <i class="fas fa-volume-up"></i>
                                    </span>
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="phusa-hero-slide-item phusa-hero-image">
                                <?php if(!empty($itemLink) && $itemLink !== '#'): ?>
                                    <a href="<?php echo e($itemLink); ?>" 
                                       target="<?php echo e($itemTarget); ?>" 
                                       class="phusa-hero-image-link" 
                                       aria-label="<?php echo e($itemAlt); ?>"
                                       <?php if($itemTarget === '_blank'): ?> rel="noopener noreferrer" <?php endif; ?>>
                                        <img class="phusa-hero-artboard" 
                                             src="<?php echo e(image($itemMedia)); ?>" 
                                             alt="<?php echo e($itemAlt); ?>"
                                             loading="<?php echo e($key === 0 ? 'eager' : 'lazy'); ?>"
                                             decoding="async"
                                             width="<?php echo e($slideWidth ?? ''); ?>"
                                             height="<?php echo e($slideHeight ?? ''); ?>">
                                    </a>
                                <?php else: ?>
                                    <img class="phusa-hero-artboard" 
                                         src="<?php echo e(image($itemMedia)); ?>" 
                                         alt="<?php echo e($itemAlt); ?>"
                                         loading="<?php echo e($key === 0 ? 'eager' : 'lazy'); ?>"
                                         decoding="async"
                                         width="<?php echo e($slideWidth ?? ''); ?>"
                                         height="<?php echo e($slideHeight ?? ''); ?>">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            
            
            <?php if(isset($slideSettings['arrow']) && $slideSettings['arrow'] === 'accept' && count($validSlideItems) > 1): ?>
                <button class="swiper-button-next phusa-hero-arrow-next" 
                        aria-label="<?php echo e(__('messages.hero.next_slide')); ?>"
                        type="button"></button>
                <button class="swiper-button-prev phusa-hero-arrow-prev" 
                        aria-label="<?php echo e(__('messages.hero.prev_slide')); ?>"
                        type="button"></button>
            <?php endif; ?>
            
            
            <?php if(isset($slideSettings['navigate']) && $slideSettings['navigate'] === 'dots' && count($validSlideItems) > 1): ?>
                <div class="swiper-pagination phusa-hero-pagination" 
                     role="tablist"
                     aria-label="<?php echo e(__('messages.hero.slide_navigation')); ?>"></div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        
        <img class="phusa-hero-artboard" 
             src="https://c.animaapp.com/B1pFyg11/img/artboard-1-1.png" 
             alt="<?php echo e(__('messages.hero.background_alt')); ?>"
             loading="eager"
             decoding="async"
             width="1920"
             height="799" />
    <?php endif; ?>
    
    <?php
        // Lấy overlay opacity từ settings, mặc định 0.15 (15%) - nhẹ hơn để hình ảnh rõ hơn
        $overlayOpacity = isset($slideSettings['overlayOpacity']) && is_numeric($slideSettings['overlayOpacity']) 
            ? floatval($slideSettings['overlayOpacity']) : 0.15;
        // Đảm bảo opacity trong khoảng 0-1
        $overlayOpacity = max(0, min(1, $overlayOpacity));
    ?>
    <?php if($overlayOpacity > 0): ?>
    <div class="phusa-hero-overlay" 
         data-opacity="<?php echo e($overlayOpacity); ?>"
         aria-hidden="true"></div>
    <?php endif; ?>
    <div class="phusa-hero-content phusa-hero-content-hidden">
        <h1 class="phusa-hero-title"><?php echo __('messages.hero.title'); ?></h1>
        <p class="phusa-hero-description"></p>
        <div class="phusa-hero-buttons">
            <button class="phusa-btn phusa-btn-secondary" 
                    type="button"
                    data-action="register"
                    data-register-url="<?php echo e(route('customer.register')); ?>"
                    aria-label="<?php echo e(__('messages.hero.register_aria')); ?>"><?php echo e(__('messages.hero.register')); ?></button>
            <button class="phusa-btn phusa-btn-primary" 
                    type="button"
                    data-action="contact"
                    aria-label="<?php echo e(__('messages.hero.contact_aria')); ?>"><?php echo e(__('messages.hero.contact')); ?></button>
        </div>
    </div>
    <button class="phusa-scroll-indicator" 
            type="button"
            aria-label="<?php echo e(__('messages.hero.scroll_down_aria')); ?>"
            title="<?php echo e(__('messages.hero.scroll_down')); ?>">
        <i class="fas fa-chevron-down" aria-hidden="true"></i>
    </button>
</section>




<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/hero-section.blade.php ENDPATH**/ ?>