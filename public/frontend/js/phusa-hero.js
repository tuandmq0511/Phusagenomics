/**
 * Phusa Hero Section JavaScript
 * Handles hero section interactions, scroll indicator, and Swiper slider
 * 
 * Features:
 * - Swiper slider initialization with multiple effects
 * - Video autoplay and mute/unmute controls
 * - Smooth scroll indicator
 * - Hero button interactions
 * - Overlay opacity management
 * - Browser zoom compensation
 * - Accessibility support
 */

(function() {
    'use strict';

    // ===== UTILITY FUNCTIONS =====
    const utils = {
        /**
         * Safe JSON parse with fallback
         */
        safeJsonParse: function(str, fallback = {}) {
            try {
                return JSON.parse(str);
            } catch (e) {
                console.warn('JSON parse error:', e);
                return fallback;
            }
        },

        /**
         * Debounce function
         */
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Check if element is in viewport
         */
        isInViewport: function(element) {
            const rect = element.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.left >= 0 &&
                rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                rect.right <= (window.innerWidth || document.documentElement.clientWidth)
            );
        }
    };

    // ===== SWIPER SLIDER INITIALIZATION =====
    function initHeroSlider() {
        const sliderContainer = document.querySelector('.phusa-hero-slider');
        if (!sliderContainer) {
            return null;
        }

        // Check if Swiper is loaded
        if (typeof Swiper === 'undefined') {
            console.error('Swiper library is not loaded. Please ensure Swiper is included before this script.');
            return null;
        }

        // Check if there are slides
        const slides = sliderContainer.querySelectorAll('.swiper-slide');
        if (!slides || slides.length === 0) {
            console.warn('No slides found in hero slider');
            return null;
        }

        // Get settings from data attributes with validation
        const autoplay = sliderContainer.getAttribute('data-autoplay') === 'true';
        const pauseHover = sliderContainer.getAttribute('data-pause-hover') === 'true';
        const animationDelay = Math.max(1000, parseInt(sliderContainer.getAttribute('data-animation-delay')) || 3000);
        const animationSpeed = Math.max(100, parseInt(sliderContainer.getAttribute('data-animation-speed')) || 1000);
        const validAnimations = ['fade', 'slide', 'cube', 'coverflow', 'flip', 'cards', 'creative'];
        const animation = validAnimations.includes(sliderContainer.getAttribute('data-animation')) 
            ? sliderContainer.getAttribute('data-animation') 
            : 'fade';

        // Only enable loop if there are more than 1 slide
        const hasMultipleSlides = slides.length > 1;

        // Swiper configuration
        const swiperConfig = {
            // Effect
            effect: animation,
            fadeEffect: animation === 'fade' ? {
                crossFade: true
            } : undefined,
            cubeEffect: animation === 'cube' ? {
                shadow: true,
                slideShadows: true,
                shadowOffset: 20,
                shadowScale: 0.94
            } : undefined,
            coverflowEffect: animation === 'coverflow' ? {
                rotate: 50,
                stretch: 0,
                depth: 100,
                modifier: 1,
                slideShadows: true
            } : undefined,
            flipEffect: animation === 'flip' ? {
                slideShadows: true,
                limitRotation: true
            } : undefined,
            cardsEffect: animation === 'cards' ? {
                perSlideOffset: 8,
                perSlideRotate: 2,
                rotate: true,
                slideShadows: true
            } : undefined,
            creativeEffect: animation === 'creative' ? {
                prev: {
                    translate: [0, 0, -400],
                },
                next: {
                    translate: ['100%', 0, 0],
                }
            } : undefined,

            // Speed
            speed: animationSpeed,
            
            // Autoplay - only if multiple slides
            autoplay: (autoplay && hasMultipleSlides) ? {
                delay: animationDelay,
                disableOnInteraction: false,
                pauseOnMouseEnter: pauseHover
            } : false,

            // Loop - only if multiple slides
            loop: hasMultipleSlides,

            // Navigation - only if multiple slides
            navigation: hasMultipleSlides ? {
                nextEl: '.phusa-hero-arrow-next',
                prevEl: '.phusa-hero-arrow-prev',
            } : false,

            // Pagination - only if multiple slides
            pagination: hasMultipleSlides ? {
                el: '.phusa-hero-pagination',
                clickable: true,
                dynamicBullets: true
            } : false,

            // Keyboard control
            keyboard: {
                enabled: true,
            },

            // Mousewheel - TẮT để không chặn scroll của trang
            // Chỉ bật nếu thực sự cần và có nhiều slides
            mousewheel: false,

            // Responsive breakpoints
            breakpoints: {
                320: {
                    slidesPerView: 1,
                    spaceBetween: 0
                },
                768: {
                    slidesPerView: 1,
                    spaceBetween: 0
                },
                1024: {
                    slidesPerView: 1,
                    spaceBetween: 0
                }
            }
        };

        // Initialize Swiper with error handling
        let swiper;
        try {
            swiper = new Swiper(sliderContainer, swiperConfig);
        } catch (error) {
            console.error('Error initializing Swiper:', error);
            return null;
        }

        // Handle video autoplay on slide change
        const videos = sliderContainer.querySelectorAll('.phusa-hero-video-player');
        if (videos.length > 0) {
            // Handle video errors with better error reporting
            videos.forEach(function(video) {
                video.addEventListener('error', function(e) {
                    const error = video.error;
                    if (error) {
                        let errorMessage = 'Video load error: ';
                        switch (error.code) {
                            case error.MEDIA_ERR_ABORTED:
                                errorMessage += 'Video loading aborted';
                                break;
                            case error.MEDIA_ERR_NETWORK:
                                errorMessage += 'Network error while loading video';
                                break;
                            case error.MEDIA_ERR_DECODE:
                                errorMessage += 'Video decoding error';
                                break;
                            case error.MEDIA_ERR_SRC_NOT_SUPPORTED:
                                errorMessage += 'Video format not supported';
                                break;
                            default:
                                errorMessage += 'Unknown error';
                        }
                        console.warn(errorMessage, video.src);
                    }
                });

                // Handle video load events
                video.addEventListener('loadedmetadata', function() {
                    // Video metadata loaded successfully
                }, { once: true });

                video.addEventListener('canplay', function() {
                    // Video can start playing
                }, { once: true });
            });

            // Lazy load video sources
            function lazyLoadVideoSource(video) {
                const dataSrc = video.getAttribute('data-video-src');
                if (!dataSrc) return false;
                
                // Check if source already loaded
                const existingSource = video.querySelector('source[src="' + dataSrc + '"]');
                if (existingSource) return true;
                
                // Load video source
                const hasExistingSource = video.querySelector('source');
                if (!hasExistingSource) {
                    // No source yet, create one
                    const source = document.createElement('source');
                    source.src = dataSrc;
                    
                    // Determine type from extension
                    if (dataSrc.includes('.webm')) {
                        source.type = 'video/webm';
                    } else if (dataSrc.includes('.ogg')) {
                        source.type = 'video/ogg';
                    } else {
                        source.type = 'video/mp4';
                    }
                    
                    video.appendChild(source);
                    video.load();
                    return true;
                }
                return false;
            }

            if (hasMultipleSlides) {
                swiper.on('slideChange', function() {
                    // Pause all videos (nhưng giữ nguyên trạng thái muted của từng video)
                    videos.forEach(function(video) {
                        video.pause();
                    });
                    
                    // Play video in current slide
                    const activeSlide = sliderContainer.querySelector('.swiper-slide-active .phusa-hero-video-player');
                    if (activeSlide) {
                        // Lazy load video source if needed
                        lazyLoadVideoSource(activeSlide);
                        // Restore user's muted preference if set (mỗi video có trạng thái riêng)
                        const userMutedState = activeSlide.getAttribute('data-user-muted');
                        if (userMutedState !== null) {
                            // Khôi phục trạng thái muted riêng của video này
                            activeSlide.muted = userMutedState === 'true';
                            if (activeSlide.muted) {
                                activeSlide.setAttribute('muted', 'muted');
                            } else {
                                activeSlide.removeAttribute('muted');
                                // Đảm bảo volume không phải 0
                                if (activeSlide.volume === 0) {
                                    activeSlide.volume = 0.7;
                                }
                            }
                        } else {
                            // Default: muted - CHỈ unmute khi user click vào button
                            activeSlide.muted = true;
                            activeSlide.setAttribute('muted', 'muted');
                            // Set preference to muted (user chưa click button)
                            activeSlide.setAttribute('data-user-muted', 'true');
                            // KHÔNG set data-pending-unmute
                        }
                        
                        // Update button state cho video active này
                        const activeButton = activeSlide.closest('.phusa-hero-video')?.querySelector('.phusa-hero-video-mute-toggle');
                        if (activeButton) {
                            if (activeSlide.muted) {
                                activeButton.classList.remove('unmuted');
                                activeButton.setAttribute('aria-label', 'Bật tiếng video');
                                activeButton.setAttribute('aria-pressed', 'false');
                            } else {
                                activeButton.classList.add('unmuted');
                                activeButton.setAttribute('aria-label', 'Tắt tiếng video');
                                activeButton.setAttribute('aria-pressed', 'true');
                            }
                        }
                        
                        // Ensure video plays with better error handling
                        const playPromise = activeSlide.play();
                        if (playPromise !== undefined) {
                            playPromise.catch(function(error) {
                                // Silently handle autoplay errors (browser policy)
                                if (error.name !== 'NotAllowedError' && error.name !== 'NotSupportedError') {
                                    console.warn('Video autoplay prevented:', error.name, error.message);
                                }
                            });
                        }
                    }
                    
                    // Re-initialize mute buttons for new slide
                    // Remove initialization flag from button in new slide to allow re-initialization
                    const newSlideButton = activeSlide ? activeSlide.closest('.phusa-hero-video')?.querySelector('.phusa-hero-video-mute-toggle') : null;
                    if (newSlideButton) {
                        newSlideButton.removeAttribute('data-mute-initialized');
                    }
                    setTimeout(function() {
                        initVideoMuteToggle();
                    }, 100);
                    
                    // KHÔNG tự động unmute khi click bất kỳ đâu
                    // Chỉ unmute khi user click vào nút bật/tắt âm thanh
                    // Button handler sẽ xử lý việc unmute khi user click vào button
                });
            }

            // Play first video on load
            const firstVideo = sliderContainer.querySelector('.swiper-slide-active .phusa-hero-video-player');
            if (firstVideo) {
                // Lazy load first video source if needed
                lazyLoadVideoSource(firstVideo);
                
                // Default: muted (sound off) - CHỈ unmute khi user click vào button
                if (!firstVideo.hasAttribute('data-user-muted')) {
                    firstVideo.muted = true; // Start muted for autoplay
                    firstVideo.setAttribute('muted', 'muted');
                    firstVideo.setAttribute('data-user-muted', 'true'); // Preference: muted (user chưa click button)
                    // KHÔNG set data-pending-unmute - video sẽ luôn muted cho đến khi user click button
                } else {
                    // Restore user preference
                    const userMutedState = firstVideo.getAttribute('data-user-muted');
                    firstVideo.muted = userMutedState === 'true';
                    if (firstVideo.muted) {
                        firstVideo.setAttribute('muted', 'muted');
                    } else {
                        firstVideo.removeAttribute('muted');
                    }
                }
                
                // Function to play video
                const playVideo = function() {
                    // Đảm bảo video luôn muted khi autoplay (trừ khi user đã click button)
                    const userMutedState = firstVideo.getAttribute('data-user-muted');
                    if (userMutedState !== 'false') {
                        // Nếu user chưa click button để unmute, giữ muted
                        firstVideo.muted = true;
                        firstVideo.setAttribute('muted', 'muted');
                    }
                    
                    const playPromise = firstVideo.play();
                    if (playPromise !== undefined) {
                        playPromise.catch(function(error) {
                            // Silently handle autoplay errors (browser policy)
                            if (error.name !== 'NotAllowedError' && error.name !== 'NotSupportedError') {
                                console.warn('Video autoplay prevented:', error.name, error.message);
                            }
                        });
                    }
                };
                
                // Try when video is ready
                if (firstVideo.readyState >= 2) {
                    playVideo();
                } else {
                    firstVideo.addEventListener('loadeddata', playVideo, { once: true });
                    firstVideo.addEventListener('canplay', playVideo, { once: true });
                }
                
                // Show hero content when first video ends
                const showHeroContent = function() {
                    const heroContent = document.querySelector('.phusa-hero-content');
                    if (heroContent) {
                        heroContent.classList.remove('phusa-hero-content-hidden');
                    }
                };
                
                // Listen for video ended event
                firstVideo.addEventListener('ended', showHeroContent, { once: true });
                
                // Fallback: Show content after 30 seconds if video doesn't end (in case of errors)
                setTimeout(function() {
                    const heroContent = document.querySelector('.phusa-hero-content');
                    if (heroContent && heroContent.classList.contains('phusa-hero-content-hidden')) {
                        // Check if video is still playing or has error
                        if (firstVideo.ended || firstVideo.error || firstVideo.paused) {
                            showHeroContent();
                        }
                    }
                }, 30000);
                
                // KHÔNG tự động unmute khi click bất kỳ đâu
                // Chỉ unmute khi user click vào nút bật/tắt âm thanh
                // Giữ nguyên data-pending-unmute, button handler sẽ xử lý
            }
        }

        return swiper;
    }

    // ===== VIDEO MUTE/UNMUTE TOGGLE =====
    // CHỈ XỬ LÝ HERO SECTION - HOÀN TOÀN ĐỘC LẬP VỚI DANH MỤC SECTION
    // Hero section sử dụng: .phusa-hero-video-mute-toggle và .phusa-hero-video-player
    // Danh mục section sử dụng: .phusa-danhmuc-volume-control và .phusa-danhmuc-banner-video
    function initVideoMuteToggle() {
        // CHỈ tìm kiếm trong hero section, không ảnh hưởng đến danh mục section
        const heroSection = document.querySelector('.phusa-hero-section');
        if (!heroSection) {
            return; // Không có hero section, không cần xử lý
        }
        
        const muteButtons = heroSection.querySelectorAll('.phusa-hero-video-mute-toggle:not([data-mute-initialized])');
        
        muteButtons.forEach(function(button) {
            // CHỈ tìm video trong hero section
            const video = button.closest('.phusa-hero-video')?.querySelector('.phusa-hero-video-player');
            if (!video) {
                return;
            }

            // Mark as initialized to prevent duplicate initialization
            button.setAttribute('data-mute-initialized', 'true');
            console.log('🔴 [HERO MUTE BUTTON] Button initialized', {
                buttonId: button.id || 'no-id',
                buttonClass: button.className,
                hasVideo: !!video,
                videoSrc: video ? (video.src || video.querySelector('source')?.src || 'no-src') : 'no-video'
            });
            
            // Get icon elements
            const muteIcon = button.querySelector('.phusa-hero-mute-icon');
            const unmuteIcon = button.querySelector('.phusa-hero-unmute-icon');
            
            // Prevent overlay from blocking button clicks
            // Đảm bảo button có z-index cao và pointer-events hoạt động
            button.style.zIndex = '12';
            button.style.pointerEvents = 'auto';
            
            const overlay = button.closest('.phusa-hero-video')?.querySelector('.phusa-hero-video-link-overlay');
            if (overlay) {
                // Đảm bảo overlay không chặn button bằng cách set pointer-events: none ở vùng button
                // Hoặc đảm bảo button có z-index cao hơn
                function handleOverlayInteraction(e) {
                    const rect = button.getBoundingClientRect();
                    const clickX = e.clientX || (e.touches && e.touches[0] ? e.touches[0].clientX : 0);
                    const clickY = e.clientY || (e.touches && e.touches[0] ? e.touches[0].clientY : 0);
                    
                    const padding = 15; // Tăng padding để dễ click hơn
                    if (clickX >= (rect.left - padding) && clickX <= (rect.right + padding) && 
                        clickY >= (rect.top - padding) && clickY <= (rect.bottom + padding)) {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        // Trigger click trực tiếp trên button
                        button.click();
                        return false;
                    }
                }
                
                overlay.addEventListener('mousedown', handleOverlayInteraction, true);
                overlay.addEventListener('touchstart', handleOverlayInteraction, true);
                overlay.addEventListener('click', handleOverlayInteraction, true);
            }
            
            // Đảm bảo hero overlay không chặn button
            const heroOverlay = button.closest('.phusa-hero-section')?.querySelector('.phusa-hero-overlay');
            if (heroOverlay) {
                // Overlay đã có pointer-events: none trong CSS, nhưng đảm bảo thêm
                heroOverlay.style.pointerEvents = 'none';
            }

            // Update button state based on video muted property
            function updateButtonState() {
                // Đọc trạng thái trực tiếp từ video element
                const isMuted = video.muted;
                console.log('🔴 [HERO MUTE BUTTON] updateButtonState called', {
                    isMuted: isMuted,
                    videoMuted: video.muted,
                    videoPaused: video.paused,
                    videoVolume: video.volume
                });
                
                if (isMuted) {
                    // Video đang tắt tiếng - hiển thị icon mute (fa-volume-mute) để người dùng biết cần bật
                    button.classList.remove('unmuted');
                    button.setAttribute('aria-label', 'Bật tiếng video');
                    button.setAttribute('aria-pressed', 'false');
                    button.setAttribute('title', 'Bật tiếng video');
                    console.log('🔴 [HERO MUTE BUTTON] Button state: MUTED');
                } else {
                    // Video đang bật tiếng - hiển thị icon unmute (fa-volume-up) để người dùng biết cần tắt
                    button.classList.add('unmuted');
                    button.setAttribute('aria-label', 'Tắt tiếng video');
                    button.setAttribute('aria-pressed', 'true');
                    button.setAttribute('title', 'Tắt tiếng video');
                    console.log('🔴 [HERO MUTE BUTTON] Button state: UNMUTED');
                }
            }

            // Initialize button state
            const userMutedState = video.getAttribute('data-user-muted');
            if (userMutedState !== null) {
                // Restore user's preference
                const shouldBeMuted = userMutedState === 'true';
                video.muted = shouldBeMuted;
                if (shouldBeMuted) {
                    video.setAttribute('muted', 'muted');
                } else {
                    video.removeAttribute('muted');
                    if (video.volume === 0) {
                        video.volume = 0.7;
                    }
                }
            } else {
                // Default: muted (sound off) - CHỈ unmute khi user click vào button
                video.muted = true; // Start muted for autoplay
                video.setAttribute('muted', 'muted');
                video.setAttribute('data-user-muted', 'true'); // Preference: muted (user chưa click button)
                // KHÔNG set data-pending-unmute - video sẽ luôn muted cho đến khi user click button
                
                // Ensure video is playing
                if (video.paused) {
                    const ensureVideoPlaying = function() {
                        video.muted = true;
                        video.setAttribute('muted', 'muted');
                        const playPromise = video.play();
                        if (playPromise !== undefined) {
                            playPromise.catch(function(error) {
                                if (error.name !== 'NotAllowedError' && error.name !== 'NotSupportedError') {
                                    console.warn('Could not autoplay video:', error.name, error.message);
                                }
                            });
                        }
                    };
                    
                    if (video.readyState >= 2) {
                        ensureVideoPlaying();
                    } else {
                        const playWhenReady = function() {
                            ensureVideoPlaying();
                        };
                        video.addEventListener('loadeddata', playWhenReady, { once: true });
                        video.addEventListener('canplay', playWhenReady, { once: true });
                        video.addEventListener('canplaythrough', playWhenReady, { once: true });
                    }
                }
                
                // KHÔNG tự động unmute khi click bất kỳ đâu
                // Chỉ unmute khi user click vào nút bật/tắt âm thanh
                // Button handler sẽ xử lý việc unmute khi user click vào button
            }
            
            // Initialize button state - đảm bảo sync với video state
            // Đọc trạng thái từ video và update button ngay lập tức
            const initialMuted = video.muted === true || video.hasAttribute('muted');
            if (initialMuted) {
                button.classList.remove('unmuted');
                button.setAttribute('aria-label', 'Bật tiếng video');
                button.setAttribute('aria-pressed', 'false');
                button.setAttribute('title', 'Bật tiếng video');
            } else {
                button.classList.add('unmuted');
                button.setAttribute('aria-label', 'Tắt tiếng video');
                button.setAttribute('aria-pressed', 'true');
                button.setAttribute('title', 'Tắt tiếng video');
            }

            // Flag để ngăn pause() khi đang unmute (scope ngoài để có thể dùng trong nested functions)
            let isUnmuting = false;
            let pauseBlocked = false;
            let originalPause = null;
            
            // Toggle mute/unmute on button click (chỉ ảnh hưởng video này)
            // CÓ THỂ CLICK NHIỀU LẦN - không có debounce/throttle
            function handleButtonClick(e) {
                console.log('🔴 [HERO MUTE BUTTON] handleButtonClick called', {
                    timestamp: new Date().toISOString(),
                    eventType: e.type,
                    buttonDisabled: button.disabled,
                    videoMuted: video.muted,
                    videoPaused: video.paused,
                    videoVolume: video.volume,
                    isUnmuting: isUnmuting,
                    pauseBlocked: pauseBlocked,
                    hasOriginalPause: !!originalPause
                });
                
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                // Đảm bảo button không bị disable
                if (button.disabled) {
                    console.log('🔴 [HERO MUTE BUTTON] Button was disabled, enabling it');
                    button.disabled = false;
                }
                
                // Remove pending unmute flag if exists (should not exist anymore)
                if (video.hasAttribute('data-pending-unmute')) {
                    console.log('🔴 [HERO MUTE BUTTON] Removing data-pending-unmute flag (should not exist)');
                    video.removeAttribute('data-pending-unmute');
                }
                
                // Get current muted state - đọc trực tiếp từ video.muted (boolean)
                // CHỈ dựa vào video.muted, KHÔNG tự động unmute
                let currentMuted = video.muted;
                const newMutedState = !currentMuted;
                
                console.log('🔴 [HERO MUTE BUTTON] Current state:', {
                    currentMuted: currentMuted,
                    newMutedState: newMutedState,
                    videoMuted: video.muted,
                    dataUserMuted: video.getAttribute('data-user-muted')
                });
                
                console.log('🔴 [HERO MUTE BUTTON] State calculation', {
                    currentMuted: currentMuted,
                    newMutedState: newMutedState,
                    videoMuted: video.muted,
                    hasPendingUnmute: video.hasAttribute('data-pending-unmute')
                });
                
                // Update video muted state (chỉ video này)
                video.muted = newMutedState;
                console.log('🔴 [HERO MUTE BUTTON] Setting video.muted to', newMutedState);
                
                if (newMutedState) {
                    console.log('🔴 [HERO MUTE BUTTON] MUTING VIDEO');
                    video.setAttribute('muted', 'muted');
                    // Khôi phục pause() nếu đang bị override (khi mute, không cần block pause)
                    if (originalPause && video.pause !== originalPause) {
                        console.log('🔴 [HERO MUTE BUTTON] Restoring original pause() function');
                        video.pause = originalPause;
                        pauseBlocked = false;
                        isUnmuting = false;
                    }
                    console.log('🔴 [HERO MUTE BUTTON] Video muted. Final state:', {
                        muted: video.muted,
                        paused: video.paused,
                        volume: video.volume
                    });
                } else {
                    console.log('🔴 [HERO MUTE BUTTON] UNMUTING VIDEO');
                    // Set flag để ngăn pause() khi đang unmute
                    isUnmuting = true;
                    console.log('🔴 [HERO MUTE BUTTON] Setting isUnmuting = true');
                    
                    // Override pause() TRƯỚC KHI làm bất cứ điều gì khác
                    // Điều này đảm bảo pause() bị block ngay từ đầu
                    if (!originalPause) {
                        originalPause = video.pause.bind(video);
                        console.log('🔴 [HERO MUTE BUTTON] Saved original pause() function');
                    }
                    pauseBlocked = true;
                    console.log('🔴 [HERO MUTE BUTTON] Setting pauseBlocked = true');
                    video.pause = function() {
                        if (isUnmuting || pauseBlocked) {
                            console.log('🛑 [HERO MUTE BUTTON] Blocked pause() call during hero unmute', {
                                isUnmuting: isUnmuting,
                                pauseBlocked: pauseBlocked
                            });
                            return;
                        }
                        return originalPause();
                    };
                    console.log('🔴 [HERO MUTE BUTTON] Override pause() function installed');
                    
                    video.removeAttribute('muted');
                    // Set volume to reasonable level if it's 0
                    // QUAN TRỌNG: Set volume TRƯỚC khi unmute
                    if (video.volume === 0 || video.volume < 0.1) {
                        video.volume = 0.7;
                    }
                    
                    // Đảm bảo video được load đầy đủ trước khi unmute
                    if (video.readyState < 2) {
                        video.load();
                    }
                    
                    // Gọi play() để đảm bảo video phát sau khi unmute
                    // Đây là user interaction nên không bị chặn bởi autoplay policy
                    console.log('🔴 [HERO MUTE BUTTON] Calling video.play()', {
                        readyState: video.readyState,
                        currentTime: video.currentTime,
                        paused: video.paused,
                        muted: video.muted,
                        volume: video.volume
                    });
                    const playPromise = video.play();
                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            // Video đang phát với âm thanh
                            console.log('✅ [HERO MUTE BUTTON] Hero video playing with sound. Volume:', video.volume, 'muted:', video.muted, 'paused:', video.paused);
                            
                            // Đảm bảo video không bị pause và không bị mute
                            if (video.paused) {
                                console.log('Hero video was paused, replaying...');
                                video.play().catch(e => console.log('Replay failed:', e));
                            }
                            
                            // Double check muted state - QUAN TRỌNG
                            if (video.muted) {
                                console.log('Hero video still muted, fixing...');
                                video.muted = false;
                                video.removeAttribute('muted');
                                video.play().catch(e => console.log('Replay after fix muted failed:', e));
                            }
                            
                            // Kiểm tra volume một lần nữa
                            if (video.volume === 0) {
                                console.log('Hero volume is 0, setting to 0.7');
                                video.volume = 0.7;
                            }
                            
                            // Thử set volume trực tiếp một lần nữa để đảm bảo
                            video.volume = Math.max(video.volume, 0.7);
                            console.log('Final hero video state - Volume:', video.volume, 'muted:', video.muted, 'paused:', video.paused);
                            
                            // Khôi phục pause() sau khi play thành công
                            setTimeout(() => {
                                pauseBlocked = false;
                                video.pause = originalPause;
                                isUnmuting = false;
                                console.log('✅ [HERO MUTE BUTTON] Restored pause() after successful play', {
                                    pauseBlocked: pauseBlocked,
                                    isUnmuting: isUnmuting,
                                    videoMuted: video.muted,
                                    videoPaused: video.paused
                                });
                            }, 500);
                        }).catch(error => {
                            // Có thể bị chặn bởi autoplay policy
                            console.log('❌ [HERO MUTE BUTTON] Hero video play failed but unmuted:', error, {
                                errorName: error.name,
                                errorMessage: error.message,
                                videoMuted: video.muted,
                                videoPaused: video.paused
                            });
                            
                            // Khôi phục pause() ngay cả khi play failed
                            pauseBlocked = false;
                            video.pause = originalPause;
                            isUnmuting = false;
                            
                            // Thử play lại sau một chút
                            setTimeout(() => {
                                video.muted = false;
                                video.removeAttribute('muted');
                                if (video.volume === 0) {
                                    video.volume = 0.7;
                                }
                                video.play().then(() => {
                                    console.log('Hero retry play succeeded. Volume:', video.volume, 'muted:', video.muted);
                                }).catch(e => console.log('Hero retry play failed:', e));
                            }, 100);
                        });
                    } else {
                        // Fallback: đảm bảo video đang phát
                        if (video.paused) {
                            video.play().catch(e => console.log('Play failed:', e));
                        }
                        // Khôi phục pause()
                        setTimeout(() => {
                            pauseBlocked = false;
                            video.pause = originalPause;
                            isUnmuting = false;
                        }, 500);
                    }
                    
                    // Đảm bảo video không bị pause sau khi unmute
                    setTimeout(() => {
                        // Final check và fix
                        if (video.muted) {
                            video.muted = false;
                            video.removeAttribute('muted');
                        }
                        if (video.volume === 0) {
                            video.volume = 0.7;
                        }
                        if (video.paused && !video.muted) {
                            console.log('Hero video paused after unmute, replaying...');
                            video.play().catch(e => console.log('Ensure play failed:', e));
                        }
                        console.log('Final check hero - Volume:', video.volume, 'muted:', video.muted, 'paused:', video.paused);
                    }, 50);
                    
                    // QUAN TRỌNG: Khi bật âm thanh video hero, phải mute TẤT CẢ video danh mục
                    // Đảm bảo chỉ có 1 video phát âm thanh tại một thời điểm
                    const danhmucVideos = document.querySelectorAll('.phusa-danhmuc-banner-video');
                    danhmucVideos.forEach(function(danhmucVideo) {
                        if (danhmucVideo) {
                            danhmucVideo.muted = true;
                            danhmucVideo.setAttribute('muted', 'muted');
                            // Cập nhật icon của nút danh mục
                            const danhmucButton = danhmucVideo.closest('.phusa-danhmuc-banner-container')?.querySelector('.phusa-danhmuc-volume-control');
                            if (danhmucButton) {
                                const icon = danhmucButton.querySelector('i');
                                if (icon) {
                                    icon.className = 'fas fa-volume-mute';
                                    danhmucButton.title = 'Bật âm thanh';
                                    danhmucButton.classList.add('muted');
                                }
                            }
                        }
                    });
                }
                
                // Store user preference cho video này (override any pending unmute)
                video.setAttribute('data-user-muted', newMutedState ? 'true' : 'false');
                console.log('🔴 [HERO MUTE BUTTON] Stored user preference:', newMutedState ? 'muted' : 'unmuted');
                
                // Update button visual state ngay lập tức
                updateButtonState();
                console.log('🔴 [HERO MUTE BUTTON] Button state updated. Final button state:', {
                    ariaLabel: button.getAttribute('aria-label'),
                    title: button.getAttribute('title'),
                    hasUnmutedClass: button.classList.contains('unmuted'),
                    videoMuted: video.muted,
                    videoPaused: video.paused,
                    videoVolume: video.volume
                });
                
                // Đảm bảo các video khác trong hero section không bị ảnh hưởng
                // CHỈ xử lý video trong hero section, không ảnh hưởng đến danh mục section
                const heroSection = button.closest('.phusa-hero-section');
                if (heroSection) {
                    const allHeroVideos = heroSection.querySelectorAll('.phusa-hero-video-player');
                    allHeroVideos.forEach(function(otherVideo) {
                        if (otherVideo !== video && !otherVideo.paused) {
                            otherVideo.pause();
                        }
                    });
                }
                
                return false;
            }
            
            // Đảm bảo video không tự động unmute khi click ở nơi khác
            // CHỈ cho phép unmute khi click vào button này
            let userHasClickedButton = false;
            
            // Listen for any click on document - nếu click ở nơi khác, giữ muted
            document.addEventListener('click', function(e) {
                // Kiểm tra xem click có phải trên button không
                const clickedOnButton = button.contains(e.target) || e.target === button;
                
                if (!clickedOnButton) {
                    // Click ở nơi khác - đảm bảo video vẫn muted nếu user chưa click button
                    const userMutedState = video.getAttribute('data-user-muted');
                    if (userMutedState === 'true') {
                        // User chưa click button để unmute - giữ muted
                        if (!video.muted) {
                            console.log('🔴 [HERO MUTE BUTTON] Click detected outside button - keeping video muted');
                            video.muted = true;
                            video.setAttribute('muted', 'muted');
                            updateButtonState();
                        }
                    }
                }
            }, true); // Use capture phase để bắt trước các handler khác
            
            // Add event listeners - CÓ THỂ CLICK NHIỀU LẦN
            // Không sử dụng once: true, không có debounce/throttle
            // Event listener sẽ hoạt động cho mọi lần click
            console.log('🔴 [HERO MUTE BUTTON] Adding event listeners to button');
            button.addEventListener('click', function(e) {
                console.log('🔴 [HERO MUTE BUTTON] Click event fired on button');
                userHasClickedButton = true; // Đánh dấu user đã click button
                handleButtonClick(e);
            }, true);
            button.addEventListener('touchstart', function(e) {
                console.log('🔴 [HERO MUTE BUTTON] Touchstart event fired on button');
                userHasClickedButton = true; // Đánh dấu user đã click button
                e.preventDefault();
                handleButtonClick(e);
            }, { passive: false });
            console.log('🔴 [HERO MUTE BUTTON] Event listeners added successfully');
            
            // Đảm bảo button luôn có thể click (không bị disable)
            button.disabled = false;
            
            // Prevent context menu
            button.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            });
            
            // Watch for volume changes to keep button state in sync
            video.addEventListener('volumechange', function() {
                console.log('🔴 [HERO MUTE BUTTON] volumechange event fired', {
                    videoMuted: video.muted,
                    videoPaused: video.paused,
                    videoVolume: video.volume,
                    isUnmuting: isUnmuting,
                    pauseBlocked: pauseBlocked
                });
                // Đảm bảo button state luôn sync với video state
                const isMuted = video.muted;
                if (isMuted) {
                    button.classList.remove('unmuted');
                    button.setAttribute('aria-label', 'Bật tiếng video');
                    button.setAttribute('aria-pressed', 'false');
                    console.log('🔴 [HERO MUTE BUTTON] volumechange: Button state updated to MUTED');
                } else {
                    button.classList.add('unmuted');
                    button.setAttribute('aria-label', 'Tắt tiếng video');
                    button.setAttribute('aria-pressed', 'true');
                    console.log('🔴 [HERO MUTE BUTTON] volumechange: Button state updated to UNMUTED');
                }
            });
            
            // Update on loadedmetadata
            video.addEventListener('loadedmetadata', function() {
                const userMutedState = video.getAttribute('data-user-muted');
                if (userMutedState !== null) {
                    video.muted = userMutedState === 'true';
                    if (video.muted) {
                        video.setAttribute('muted', 'muted');
                    } else {
                        video.removeAttribute('muted');
                    }
                }
                updateButtonState();
            });
        });
    }

    // ===== SMOOTH SCROLL FOR SCROLL INDICATOR =====
    function initScrollIndicator() {
        const scrollIndicators = document.querySelectorAll('.phusa-scroll-indicator');
        
        if (scrollIndicators.length === 0) {
            // Nếu chưa có nút, thử lại sau một chút (có thể DOM chưa render xong)
            setTimeout(function() {
                initScrollIndicator();
            }, 100);
            return;
        }
        
        scrollIndicators.forEach(function(indicator) {
            // Kiểm tra xem đã có listener chưa để tránh attach nhiều lần
            if (indicator.getAttribute('data-scroll-listener-attached') === 'true') {
                return;
            }
            
            // Đảm bảo nút có thể click được
            indicator.style.pointerEvents = 'auto';
            indicator.style.zIndex = '15';
            indicator.style.position = 'absolute';
            
            // Handle click - sử dụng capture phase để bắt sớm hơn
            function handleScrollClick(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                console.log('Scroll indicator clicked');
                
                // Tìm phần tử tiếp theo sau hero section để scroll đến đó
                const heroSection = indicator.closest('.phusa-hero-section');
                let targetElement = null;
                
                if (heroSection) {
                    // Tìm phần tử tiếp theo (bỏ qua các style tags và script tags)
                    let next = heroSection.nextElementSibling;
                    while (next) {
                        if (next.tagName && 
                            next.tagName !== 'STYLE' && 
                            next.tagName !== 'SCRIPT' && 
                            next.tagName !== 'NOSCRIPT' &&
                            next.offsetHeight > 0) {
                            targetElement = next;
                            break;
                        }
                        next = next.nextElementSibling;
                    }
                }
                
                if (targetElement) {
                    // Scroll đến phần tử tiếp theo
                    targetElement.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    console.log('Scrolling to next section:', targetElement.tagName, targetElement.className);
                } else {
                    // Fallback: scroll theo chiều cao viewport
                    // Sử dụng cả window.scrollTo và document.body.scrollTop để đảm bảo hoạt động
                    const scrollAmount = window.innerHeight || document.documentElement.clientHeight;
                    const startPosition = window.pageYOffset || 
                                         document.documentElement.scrollTop || 
                                         document.body.scrollTop || 
                                         0;
                const targetPosition = startPosition + scrollAmount;
                const distance = targetPosition - startPosition;
                const duration = 800; // milliseconds
                let start = null;

                function step(timestamp) {
                    if (!start) start = timestamp;
                    const progress = timestamp - start;
                    const percentage = Math.min(progress / duration, 1);
                    
                    // Easing function (ease-in-out)
                    const ease = percentage < 0.5 
                        ? 2 * percentage * percentage 
                        : 1 - Math.pow(-2 * percentage + 2, 2) / 2;
                    
                        const currentPosition = startPosition + distance * ease;
                        
                        // Thử nhiều cách scroll để đảm bảo hoạt động
                        window.scrollTo(0, currentPosition);
                        document.documentElement.scrollTop = currentPosition;
                        document.body.scrollTop = currentPosition;
                    
                    if (progress < duration) {
                        window.requestAnimationFrame(step);
                    }
                }
                
                window.requestAnimationFrame(step);
                    console.log('Scrolling by viewport height:', scrollAmount);
                }
                
                return false;
            }
            
            // Attach listener với capture phase
            indicator.addEventListener('click', handleScrollClick, true);
            indicator.addEventListener('touchstart', handleScrollClick, { passive: false, capture: true });

            // Handle keyboard navigation
            indicator.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    handleScrollClick(e);
                }
            });
            
            // Đánh dấu đã attach listener
            indicator.setAttribute('data-scroll-listener-attached', 'true');
            console.log('Scroll indicator listener attached');
        });
    }

    // ===== HERO BUTTON INTERACTIONS =====
    function initHeroButtons() {
        // Xử lý nút Đăng ký
        const registerButton = document.querySelector('.phusa-hero-buttons .phusa-btn[data-action="register"]');
        if (registerButton) {
            registerButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleRegisterAction();
            });
        }

        // Xử lý nút Liên hệ
        const contactButton = document.querySelector('.phusa-hero-buttons .phusa-btn[data-action="contact"]');
        if (contactButton) {
            contactButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleContactAction();
            });
        }
    }

    // ===== HANDLE REGISTER ACTION =====
    function handleRegisterAction() {
        // Navigate to customer registration page
        const registerButton = document.querySelector('.phusa-hero-buttons .phusa-btn[data-action="register"]');
        if (registerButton) {
            const registerUrl = registerButton.getAttribute('data-register-url');
            if (registerUrl) {
                window.location.href = registerUrl;
                return;
            }
        }
        // Fallback: use route name if data attribute not found
        window.location.href = '/customer/register.html';
    }

    // ===== HANDLE CONTACT ACTION =====
    function handleContactAction() {
        // Navigate directly to contact page
        window.location.href = 'lien-he.html';
    }

    // ===== SET OVERLAY OPACITY =====
    function initOverlayOpacity() {
        const overlay = document.querySelector('.phusa-hero-overlay');
        if (overlay) {
            const opacity = overlay.getAttribute('data-opacity');
            if (opacity) {
                overlay.style.opacity = opacity;
            }
        }
    }

    // ===== MAINTAIN SIZE ON BROWSER ZOOM =====
    function maintainSizeOnZoom() {
        const heroSection = document.querySelector('.phusa-hero-section');
        if (!heroSection) return;

        // Store original height from CSS or data attribute
        let originalHeight = heroSection.getAttribute('data-slide-height');
        if (!originalHeight) {
            const computedStyle = window.getComputedStyle(heroSection);
            originalHeight = computedStyle.height || computedStyle.minHeight || '799px';
        }

        function getZoomLevel() {
            // Use visualViewport if available (most accurate for mobile)
            if (window.visualViewport && window.visualViewport.width > 0) {
                const viewportZoom = window.innerWidth / window.visualViewport.width;
                if (viewportZoom > 0.1 && viewportZoom < 10) {
                    return viewportZoom;
                }
            }
            
            // Alternative method using outer/inner width ratio
            if (window.outerWidth && window.innerWidth && window.innerWidth > 0) {
                const widthRatio = window.outerWidth / window.innerWidth;
                if (widthRatio > 0.5 && widthRatio < 10) {
                    return widthRatio;
                }
            }
            
            // Fallback: Compare innerWidth with screen width
            if (screen.width && window.innerWidth > 0) {
                const baseWidth = screen.width;
                const currentWidth = window.innerWidth;
                const zoomLevel = baseWidth / currentWidth;
                
                if (zoomLevel > 0.1 && zoomLevel < 10) {
                    return zoomLevel;
                }
            }
            
            // Default: assume 100% zoom
            return 1;
        }

        function applyZoomCompensation() {
            try {
                const zoomLevel = getZoomLevel();
                
                // Only compensate if zoom is significantly different from 100%
                if (Math.abs(zoomLevel - 1) > 0.01) {
                    const scale = 1 / zoomLevel;
                    heroSection.style.transform = `scale(${scale})`;
                    heroSection.style.transformOrigin = 'center top';
                    heroSection.style.width = '100%';
                    
                    // Maintain original height by scaling it up
                    if (originalHeight) {
                        const heightValue = parseFloat(originalHeight);
                        if (!isNaN(heightValue) && heightValue > 0) {
                            heroSection.style.height = (heightValue * zoomLevel) + 'px';
                            heroSection.style.minHeight = (heightValue * zoomLevel) + 'px';
                        }
                    }
                } else {
                    // Reset if zoom is 100%
                    heroSection.style.transform = '';
                    heroSection.style.height = '';
                    heroSection.style.minHeight = '';
                }
            } catch (error) {
                console.warn('Error applying zoom compensation:', error);
            }
        }

        // Apply on load (with small delay to ensure layout is complete)
        setTimeout(function() {
            applyZoomCompensation();
        }, 50);

        // Re-apply on zoom change (resize event) with debounce
        const handleZoomChange = utils.debounce(function() {
            applyZoomCompensation();
        }, 150);

        window.addEventListener('resize', handleZoomChange, { passive: true });

        // Also listen to visualViewport resize (for mobile zoom)
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', handleZoomChange, { passive: true });
            window.visualViewport.addEventListener('scroll', handleZoomChange, { passive: true });
        }
    }

    // ===== ENSURE ALL VIDEOS AUTOPLAY =====
    function ensureVideosAutoplay() {
        const allVideos = document.querySelectorAll('.phusa-hero-video-player');
        
        allVideos.forEach(function(video) {
            // Chỉ xử lý video đang active (visible)
            const slide = video.closest('.swiper-slide');
            if (slide && !slide.classList.contains('swiper-slide-active')) {
                // Video không active - giữ nguyên trạng thái và pause
                video.pause();
                return;
            }
            
            // Skip if already playing
            if (!video.paused) {
                return;
            }
            
            // Nếu user đã set preference, giữ nguyên trạng thái đó
            if (video.hasAttribute('data-user-muted')) {
                const userMutedState = video.getAttribute('data-user-muted');
                video.muted = userMutedState === 'true';
                if (video.muted) {
                    video.setAttribute('muted', 'muted');
                } else {
                    video.removeAttribute('muted');
                    if (video.volume === 0) {
                        video.volume = 0.7;
                    }
                }
            } else {
                // If no user preference set, default to muted - CHỈ unmute khi user click button
                video.muted = true; // Start muted for autoplay
                video.setAttribute('muted', 'muted');
                video.setAttribute('data-user-muted', 'true'); // Preference: muted (chưa click button)
                // KHÔNG set data-pending-unmute
            }
            
            // Function to play video
            const playVideo = function() {
                // Đảm bảo video luôn muted khi autoplay (trừ khi user đã click button)
                const userMutedState = video.getAttribute('data-user-muted');
                if (userMutedState !== 'false') {
                    // Nếu user chưa click button để unmute, giữ muted
                    video.muted = true;
                    video.setAttribute('muted', 'muted');
                }
                
                const playPromise = video.play();
                if (playPromise !== undefined) {
                    playPromise.catch(function(error) {
                        // Silently handle autoplay errors (browser policy)
                        if (error.name !== 'NotAllowedError' && error.name !== 'NotSupportedError') {
                            console.warn('Video autoplay prevented:', error.name, error.message);
                        }
                    });
                }
            };
            
            // Try when video is ready
            if (video.readyState >= 2) {
                playVideo();
            } else {
                video.addEventListener('loadeddata', playVideo, { once: true });
                video.addEventListener('canplay', playVideo, { once: true });
            }
            
            // KHÔNG tự động unmute khi click bất kỳ đâu
            // Chỉ unmute khi user click vào nút bật/tắt âm thanh
            // Button handler sẽ xử lý việc unmute khi user click vào button
        });
    }

    // ===== INITIALIZE ALL =====
    function init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                initializeComponents();
            });
        } else {
            // DOM is already ready
            initializeComponents();
        }
    }

    // ===== HANDLE HERO CONTENT VISIBILITY =====
    function initHeroContentVisibility() {
        const heroSection = document.querySelector('.phusa-hero-section');
        if (!heroSection) return;
        
        const heroContent = heroSection.querySelector('.phusa-hero-content');
        if (!heroContent) return;
        
        // Check if there's a video in the first slide
        const firstVideo = heroSection.querySelector('.swiper-slide-active .phusa-hero-video-player, .phusa-hero-video-player');
        
        if (!firstVideo) {
            // No video, show content immediately
            heroContent.classList.remove('phusa-hero-content-hidden');
        } else {
            // Has video, wait for video to end
            // The event listener is already added in initHeroSlider()
            // Just ensure content is hidden initially
            heroContent.classList.add('phusa-hero-content-hidden');
        }
    }

    // ===== INITIALIZE COMPONENTS =====
    function initializeComponents() {
        try {
            initOverlayOpacity();
            initHeroSlider();
            initScrollIndicator();
            initHeroButtons();
            initVideoMuteToggle();
            maintainSizeOnZoom();
            initHeroContentVisibility();
            
            // Retry initScrollIndicator sau một chút để đảm bảo DOM đã render xong
            setTimeout(function() {
                initScrollIndicator();
            }, 200);
            
            // Ensure all videos autoplay after initialization
            setTimeout(function() {
                ensureVideosAutoplay();
            }, 100);
        } catch (error) {
            console.error('Error initializing hero section components:', error);
        }
    }

    // Start initialization
    init();

})();

