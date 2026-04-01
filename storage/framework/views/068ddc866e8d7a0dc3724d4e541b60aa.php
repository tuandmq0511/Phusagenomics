<style>
    a {
        text-decoration: none !important;
    }

    .component-spacing {
        margin-bottom: 90px;
        /* Adjust the value as needed */
    }
</style>

<?php $__env->startSection('content'); ?>
    
    <?php if(!auth()->guard('customer')->check() && isset($slides)): ?>
        <?php
            // Lấy slide banner-login
            $bannerLoginSlide = isset($slides) && is_array($slides) ? ($slides['banner-login'] ?? null) : null;
            $bannerLoginSettings = $bannerLoginSlide['setting'] ?? [];
            $bannerLoginItems = $bannerLoginSlide['item'] ?? [];
            
            // Kiểm tra slide có publish không (toggle "Tình trạng" trong admin)
            // QUAN TRỌNG: publish = 2 là BẬT (toggle checked), publish = 1 là TẮT (toggle unchecked)
            // Convention: Backend slide table: {{ ($slide->publish == 2) ? 'checked' : '' }}
            $isPublished = ($bannerLoginSlide['publish'] ?? 0) == 2;
            
            // Mặc định: Nếu slide đã publish (toggle BẬT) thì hiển thị
            $displayBannerLogin = $isPublished;
            
            // Lấy ảnh đầu tiên từ slide items (ưu tiên image, nếu không có thì lấy video poster)
            $bannerLoginImage = '';
            if (!empty($bannerLoginItems) && is_array($bannerLoginItems)) {
                foreach ($bannerLoginItems as $item) {
                    if (isset($item['type']) && $item['type'] === 'image' && !empty($item['media'] ?? $item['image'] ?? '')) {
                        $bannerLoginImage = $item['media'] ?? $item['image'] ?? '';
                        break;
                    } elseif (isset($item['type']) && $item['type'] === 'video' && !empty($item['poster'] ?? '')) {
                        $bannerLoginImage = $item['poster'] ?? '';
                        break;
                    }
                }
            }
            
            // Fallback: nếu không có item, dùng ảnh từ setting cũ (backward compatibility)
            if (empty($bannerLoginImage)) {
                $bannerLoginImage = $bannerLoginSettings['anhquangcao'] ?? '';
            }
            
            // Strip production domain nếu có (chuyển full URL về relative path cho localhost)
            if (!empty($bannerLoginImage)) {
                // Loại bỏ https://phusagenomics.com hoặc http://phusagenomics.com
                $bannerLoginImage = preg_replace('#^https?://[^/]+#', '', $bannerLoginImage);
            }
            
            // Fix đường dẫn nếu trỏ sai (không có /slide/)
            // CHỈ thêm /slide/ nếu file KHÔNG tồn tại ở đường dẫn gốc
            if (!empty($bannerLoginImage) && strpos($bannerLoginImage, '/userfiles/image/Artboard') !== false && strpos($bannerLoginImage, '/slide/') === false) {
                // Kiểm tra xem file có tồn tại ở đường dẫn gốc không
                $originalPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, ltrim($bannerLoginImage, '/')));
                if (!file_exists($originalPath)) {
                    // File không tồn tại ở đường dẫn gốc, thử thêm /slide/
                    $bannerLoginImage = str_replace('/userfiles/image/Artboard', '/userfiles/image/slide/Artboard', $bannerLoginImage);
                }
                // Nếu file tồn tại ở đường dẫn gốc, giữ nguyên đường dẫn
            }
            
            // Fallback cuối cùng: nếu slide đã publish nhưng không có hình ảnh, dùng ảnh mặc định
            if (empty($bannerLoginImage) && $isPublished) {
                $bannerLoginImage = '/userfiles/image/slide/Artboard 1.png';
            }
            
            // Dùng chung width và height của slide (đã có sẵn trong cài đặt slide)
            // Chuyển đổi từ pixel sang viewport units (vw/vh) để không bị ảnh hưởng khi zoom
            $slideWidth = $bannerLoginSettings['width'] ?? null;
            $slideHeight = $bannerLoginSettings['height'] ?? null;
            
            // Xử lý width: chuyển pixel sang viewport width (vw)
            if ($slideWidth !== null && $slideWidth !== '') {
                if (is_numeric($slideWidth)) {
                    $widthInVw = round((int)$slideWidth / 19.2, 2);
                    $bannerLoginWidth = $widthInVw . 'vw';
                } elseif (strpos($slideWidth, '%') !== false || strpos($slideWidth, 'vw') !== false || strpos($slideWidth, 'vh') !== false) {
                    $bannerLoginWidth = $slideWidth;
                } else {
                    $pxValue = (int)preg_replace('/[^0-9]/', '', $slideWidth);
                    if ($pxValue > 0) {
                        $widthInVw = round($pxValue / 19.2, 2);
                        $bannerLoginWidth = $widthInVw . 'vw';
                    } else {
                        $bannerLoginWidth = '46.35vw';
                    }
                }
            } else {
                $bannerLoginWidth = '46.35vw';
            }
            
            // Xử lý height: chuyển pixel sang viewport height (vh)
            if ($slideHeight !== null && $slideHeight !== '') {
                if (is_numeric($slideHeight)) {
                    $heightInVh = round((int)$slideHeight / 10.8, 2);
                    $bannerLoginHeight = $heightInVh . 'vh';
                } elseif (strpos($slideHeight, '%') !== false || strpos($slideHeight, 'vw') !== false || strpos($slideHeight, 'vh') !== false) {
                    $bannerLoginHeight = $slideHeight;
                } else {
                    $pxValue = (int)preg_replace('/[^0-9]/', '', $slideHeight);
                    if ($pxValue > 0) {
                        $heightInVh = round($pxValue / 10.8, 2);
                        $bannerLoginHeight = $heightInVh . 'vh';
                    } else {
                        $bannerLoginHeight = '78.7vh';
                    }
                }
            } else {
                $bannerLoginHeight = '78.7vh';
            }
        ?>
        
        <?php if($displayBannerLogin && !empty($bannerLoginImage)): ?>
            <div id="banner-login-overlay" style="position:fixed;z-index:9998;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;">
                <div id="banner-login-popup" style="position:relative;background:transparent;padding:0;border-radius:18px !important;box-shadow:0 8px 32px rgba(0,0,0,0.25);width:<?php echo e($bannerLoginWidth); ?>;max-width:95vw;height:<?php echo e($bannerLoginHeight); ?>;max-height:90vh;overflow:hidden !important;opacity:0;transition:opacity 0.15s ease;">
                    <button id="banner-login-close" style="position:absolute;top:12px;right:16px;background:#e53935;color:#fff;border:none;border-radius:50%;width:36px;height:36px;font-size:1.6rem;cursor:pointer;z-index:2;display:flex;align-items:center;justify-content:center;">&times;</button>
                    <img src="<?php echo e(image($bannerLoginImage)); ?>" alt="Banner quảng cáo" style="display:block;width:100%;height:100%;object-fit:contain;border-radius:18px !important;">
                </div>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var closeBtn = document.getElementById('banner-login-close');
                    var overlay = document.getElementById('banner-login-overlay');
                    var popup = document.getElementById('banner-login-popup');
                    var img = popup ? popup.querySelector('img') : null;
                    
                    // Lấy banner image URL và publish status để tạo hash
                    // QUAN TRỌNG: Phải thêm publish vào hash để khi admin bật/tắt, hash thay đổi
                    // Nếu không có publish trong hash, localStorage sẽ cache trạng thái cũ
                    var currentBannerUrl = img ? img.src : '';
                    var publishStatus = <?php echo e($bannerLoginSlide['publish'] ?? 0); ?>;
                    var currentBannerHash = '';
                    if (currentBannerUrl) {
                        try {
                            var urlObj = new URL(currentBannerUrl);
                            // Lấy pathname + publish status để tạo hash
                            currentBannerHash = urlObj.pathname + '_pub' + publishStatus;
                        } catch (e) {
                            // Fallback: nếu không parse được URL, dùng cách cũ
                            currentBannerHash = currentBannerUrl.split('?')[0].split('/').slice(-2).join('/') + '_pub' + publishStatus;
                        }
                    } else {
                        currentBannerHash = 'banner-login_pub' + publishStatus;
                    }
                    
                    // Kiểm tra localStorage để xem popup đã được đóng trước đó chưa
                    var bannerLoginData = localStorage.getItem('banner-login-data');
                    var shouldShowPopup = true;
                    
                    if (bannerLoginData) {
                        try {
                            var data = JSON.parse(bannerLoginData);
                            var closedTimestamp = data.timestamp || 0;
                            var closedBannerHash = data.bannerHash || '';
                            var hoursSinceClosed = (Date.now() - closedTimestamp) / (1000 * 60 * 60); // Chuyển sang giờ
                            
                            // Kiểm tra: nếu banner mới hoặc đã quá 4 giờ thì hiển thị lại
                            if (closedBannerHash === currentBannerHash && hoursSinceClosed < 4) {
                                // Banner giống và chưa quá 4 giờ => ẩn popup
                                shouldShowPopup = false;
                            }
                            // Nếu banner khác hoặc đã quá 4 giờ => hiển thị popup (shouldShowPopup = true)
                        } catch (e) {
                            // Nếu parse lỗi, hiển thị popup
                            shouldShowPopup = true;
                        }
                    }
                    
                    if (!shouldShowPopup && overlay) {
                        // Nếu không cần hiển thị, ẩn popup ngay từ đầu
                        overlay.style.display = 'none';
                        return; // Không cần xử lý gì thêm
                    }
                    
                    // Điều chỉnh width của popup theo tỷ lệ hình ảnh để loại bỏ khoảng trắng 2 bên
                    if (popup && img) {
                        function adjustPopupWidth() {
                            if (img.complete && img.naturalWidth > 0 && img.naturalHeight > 0) {
                                var imgAspectRatio = img.naturalWidth / img.naturalHeight;
                                var popupHeight = popup.offsetHeight;
                                var calculatedWidth = popupHeight * imgAspectRatio;
                                var maxWidth = window.innerWidth * 0.95; // 95vw
                                var maxHeight = window.innerHeight * 0.9; // 90vh
                                
                                // Đảm bảo border-radius và overflow được giữ nguyên
                                popup.style.setProperty('border-radius', '18px', 'important');
                                popup.style.setProperty('overflow', 'hidden', 'important');
                                
                                // Điều chỉnh width để khớp với tỷ lệ hình ảnh
                                if (calculatedWidth <= maxWidth) {
                                    // Set width với !important để override inline style
                                    popup.style.setProperty('width', calculatedWidth + 'px', 'important');
                                    popup.style.setProperty('min-width', 'auto', 'important');
                                } else {
                                    // Nếu width tính toán vượt quá maxWidth, điều chỉnh height
                                    var adjustedHeight = maxWidth / imgAspectRatio;
                                    if (adjustedHeight <= maxHeight) {
                                        popup.style.setProperty('width', maxWidth + 'px', 'important');
                                        popup.style.setProperty('height', adjustedHeight + 'px', 'important');
                                        popup.style.setProperty('min-width', 'auto', 'important');
                                    }
                                }
                                
                                // Hiện popup sau khi đã điều chỉnh xong (tránh layout shift)
                                popup.style.setProperty('opacity', '1', 'important');
                            }
                        }
                        
                        // Điều chỉnh khi hình ảnh load xong
                        if (img.complete) {
                            adjustPopupWidth();
                        } else {
                            img.addEventListener('load', adjustPopupWidth);
                        }
                        
                        // Fallback: nếu hình ảnh không load được sau 500ms, vẫn hiện popup
                        setTimeout(function() {
                            if (popup && popup.style.opacity === '0') {
                                popup.style.setProperty('opacity', '1', 'important');
                            }
                        }, 500);
                        
                        // Điều chỉnh khi resize window
                        window.addEventListener('resize', adjustPopupWidth);
                    }
                    
                    if(closeBtn && overlay) {
                        closeBtn.addEventListener('click', function() {
                            // Lưu trạng thái đóng vào localStorage (bao gồm timestamp và banner hash)
                            var closeData = {
                                timestamp: Date.now(),
                                bannerHash: currentBannerHash
                            };
                            localStorage.setItem('banner-login-data', JSON.stringify(closeData));
                            // Ẩn popup
                            overlay.style.display = 'none';
                        });
                    }
                });
            </script>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php echo $__env->make('frontend.component.phusa.danh-muc', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('frontend.component.phusa.nghien-cuu', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>


    <!-- Wrapper để background chạy dài liên tục qua cả 2 component -->
    <div class="phusa-sanpham-tintuc-wrapper">
        <?php echo $__env->make('frontend.component.phusa.san-pham', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php echo $__env->make('frontend.component.phusa.tin-tuc', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>

    <?php echo $__env->make('frontend.component.phusa.logo-doi-tac', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>


    <script>
        // Header interactions are now handled in phusa-header.js
        
        // Danh mục
        const cards = document.querySelectorAll('.phusa-danhmuc-card');
        const mainBannerContainer = document.querySelector('.phusa-danhmuc-banner-container');
        const container = document.querySelector('.phusa-danhmuc-container');
        
        // Kiểm tra và thêm class nếu đã có card active khi page load
        if (container) {
            const activeCard = document.querySelector('.phusa-danhmuc-card.phusa-danhmuc-active');
            if (activeCard) {
                container.classList.add('has-active-card');
            }
        }

        // Intersection Observer để lazy load banner video khi vào viewport
        let bannerObserver = null;
        if ('IntersectionObserver' in window && mainBannerContainer) {
            bannerObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const video = entry.target.querySelector('.phusa-danhmuc-banner-video');
                        if (video) {
                            const dataSrc = video.getAttribute('data-video-src');
                            if (dataSrc) {
                                const existingSource = video.querySelector('source');
                                if (!existingSource || existingSource.src !== dataSrc) {
                                    // Chỉ load source nếu chưa có hoặc khác
                                    if (existingSource) {
                                        existingSource.src = dataSrc;
                                    } else {
                                        const source = document.createElement('source');
                                        source.src = dataSrc;
                                        source.type = 'video/mp4';
                                        video.appendChild(source);
                                }
                                video.load();
                                }
                                // Play video - sử dụng Promise để tránh AbortError
                                const playPromise = video.play();
                                if (playPromise !== undefined) {
                                    playPromise.catch(e => {
                                        // Chỉ log nếu không phải AbortError
                                        if (e.name !== 'AbortError') {
                                            console.log('Banner video play failed:', e);
                                        }
                                    });
                                }
                            }
                        }
                        bannerObserver.unobserve(entry.target);
                    }
                });
            }, {
                rootMargin: '50px' // Load trước 50px khi vào viewport
            });
            
            bannerObserver.observe(mainBannerContainer);
        }

        // Hàm cập nhật banner (video hoặc image)
        function updateBanner(videoUrl, posterUrl) {
            if (!mainBannerContainer) return;
            
            const volumeBtn = mainBannerContainer.querySelector('.phusa-danhmuc-volume-control');
            const mainBannerVideo = mainBannerContainer.querySelector('.phusa-danhmuc-banner-video');
            const mainBanner = mainBannerContainer.querySelector('.phusa-danhmuc-banner-img');
            
            if (videoUrl) {
                // Hiển thị nút âm thanh nếu có video
                if (volumeBtn) {
                    volumeBtn.style.display = 'flex';
                }
                
                // Nếu có video, hiển thị video
                if (mainBannerVideo) {
                    // Lưu trạng thái muted hiện tại (nếu đang unmute thì giữ nguyên)
                    const wasUnmuted = !mainBannerVideo.muted;
                    
                    mainBannerVideo.style.opacity = '0';
                    setTimeout(() => {
                        const source = mainBannerVideo.querySelector('source');
                        const currentSrc = source ? source.src : '';
                        
                        // Kiểm tra nếu video URL mới khác với video hiện tại
                        if (!source || currentSrc !== videoUrl) {
                            // Cập nhật hoặc tạo source element
                            if (!source) {
                                const newSource = document.createElement('source');
                                newSource.src = videoUrl;
                                newSource.type = 'video/mp4';
                                mainBannerVideo.appendChild(newSource);
                            } else {
                                source.src = videoUrl;
                            }
                            
                            // Cập nhật data-video-src attribute
                            mainBannerVideo.setAttribute('data-video-src', videoUrl);
                            
                            // Cập nhật poster nếu có
                            if (posterUrl) {
                                mainBannerVideo.setAttribute('poster', posterUrl);
                            }
                            
                            // Load và phát video mới
                            mainBannerVideo.load();
                        }
                        
                        // Chỉ mute nếu video chưa được unmute bởi user
                        // Nếu đang unmute, giữ nguyên trạng thái unmuted
                        if (!wasUnmuted) {
                            mainBannerVideo.muted = true; // Đảm bảo mặc định tắt tiếng
                        }
                        
                        // Play video - sử dụng Promise để tránh AbortError
                        const playPromise = mainBannerVideo.play();
                        if (playPromise !== undefined) {
                            playPromise.catch(e => {
                                // Chỉ log nếu không phải AbortError (vì có thể bị interrupt bởi user)
                                if (e.name !== 'AbortError') {
                                    console.log('Video play failed:', e);
                                }
                            });
                        }
                        mainBannerVideo.style.opacity = '1';
                        // Cập nhật icon âm thanh
                        if (volumeBtn) {
                            const icon = volumeBtn.querySelector('i');
                            if (icon) {
                                icon.className = 'fas fa-volume-mute';
                                volumeBtn.title = 'Bật âm thanh';
                                volumeBtn.classList.add('muted');
                            }
                        }
                    }, 150);
                } else {
                    // Tạo video element nếu chưa có
                    const video = document.createElement('video');
                    video.className = 'phusa-danhmuc-banner-video phusa-danhmuc-banner-image';
                    video.autoplay = true;
                    video.muted = true;
                    video.loop = true;
                    video.playsInline = true;
                    video.setAttribute('data-video-src', videoUrl);
                    if (posterUrl) {
                        video.setAttribute('poster', posterUrl);
                    }
                    video.style.opacity = '0';
                    video.style.transition = 'opacity 0.3s ease';
                    
                    const source = document.createElement('source');
                    source.src = videoUrl;
                    source.type = 'video/mp4';
                    video.appendChild(source);
                    
                    if (mainBanner) {
                        mainBanner.style.display = 'none';
                    }
                    mainBannerContainer.appendChild(video);
                    
                    setTimeout(() => {
                        video.style.opacity = '1';
                        video.play().catch(e => console.log('Video play failed:', e));
                        // Cập nhật icon âm thanh sau khi video được tạo
                        if (volumeBtn) {
                            const icon = volumeBtn.querySelector('i');
                            if (icon) {
                                icon.className = 'fas fa-volume-mute';
                                volumeBtn.title = 'Bật âm thanh';
                                volumeBtn.classList.add('muted');
                            }
                        }
                    }, 150);
                }
                
                if (mainBanner) {
                    mainBanner.style.display = 'none';
                }
            } else if (posterUrl) {
                // Ẩn nút âm thanh nếu không có video
                if (volumeBtn) {
                    volumeBtn.style.display = 'none';
                }
                
                // Nếu không có video nhưng có poster/image, hiển thị image
                if (mainBannerVideo) {
                    mainBannerVideo.pause();
                    mainBannerVideo.style.display = 'none';
                }
                
                // Tạo image element nếu chưa có
                if (!mainBanner) {
                    const img = document.createElement('img');
                    img.className = 'phusa-danhmuc-banner-image phusa-danhmuc-banner-img';
                    img.src = posterUrl;
                    img.alt = 'Banner chính';
                    img.style.opacity = '0';
                    img.style.transition = 'opacity 0.3s ease';
                    mainBannerContainer.appendChild(img);
                    setTimeout(() => {
                        img.style.opacity = '1';
                    }, 150);
                } else {
                    mainBanner.style.opacity = '0';
                    setTimeout(() => {
                        mainBanner.src = posterUrl;
                        mainBanner.style.display = 'block';
                        mainBanner.style.opacity = '1';
                    }, 150);
                }
            }
        }

        cards.forEach((card) => {
            const videoUrl = card.getAttribute('data-video');
            const posterUrl = card.getAttribute('data-poster');
            const videoElement = card.querySelector('.phusa-danhmuc-card-video');
            let videoLoaded = false;
            
            // Lazy load video source chỉ khi hover
            function loadVideoIfNeeded() {
                if (videoElement && videoUrl && !videoLoaded) {
                    const dataSrc = videoElement.getAttribute('data-video-src');
                    if (dataSrc) {
                        const source = document.createElement('source');
                        source.src = dataSrc;
                        source.type = 'video/mp4';
                        videoElement.appendChild(source);
                        videoElement.load();
                        videoLoaded = true;
                    }
                }
            }

            // Hover effect - chỉ phát video trên card, không đổi banner
            card.addEventListener('mouseenter', function() {
                if (!this.classList.contains('phusa-danhmuc-active')) {
                    // Load và phát video card nếu có (chỉ preview trên card)
                    if (videoElement && videoUrl) {
                        loadVideoIfNeeded();
                        videoElement.play().catch(e => console.log('Video play failed:', e));
                    }
                    // KHÔNG đổi banner khi hover - chỉ khi click
                }
            });

            card.addEventListener('mouseleave', function() {
                if (!this.classList.contains('phusa-danhmuc-active')) {
                    // Dừng video card
                    if (videoElement) {
                        videoElement.pause();
                        videoElement.currentTime = 0;
                    }
                    // KHÔNG khôi phục banner - banner chỉ đổi khi click
                }
            });

            // Click handler
            card.addEventListener('click', function() {
                const container = document.querySelector('.phusa-danhmuc-container');
                cards.forEach((c) => {
                    c.classList.remove('phusa-danhmuc-active');
                    const v = c.querySelector('.phusa-danhmuc-card-video');
                    if (v) {
                        v.pause();
                        v.currentTime = 0;
                    }
                });
                this.classList.add('phusa-danhmuc-active');
                
                // Thêm class để hiển thị gradient
                if (container) {
                    container.classList.add('has-active-card');
                }

                // Cập nhật banner khi click
                updateBanner(videoUrl, posterUrl);
            });

            // Nút xem thêm - không cần xử lý vì đã có link trong HTML
        });

        // Chức năng bật/tắt âm thanh cho video DANH MỤC SECTION
        // HOÀN TOÀN ĐỘC LẬP VỚI HERO SECTION
        // Hero section sử dụng: .phusa-hero-video-mute-toggle và .phusa-hero-video-player (xử lý trong phusa-hero.js)
        // Danh mục section sử dụng: .phusa-danhmuc-volume-control và .phusa-danhmuc-banner-video (xử lý ở đây)
        function initVolumeButton() {
            if (!mainBannerContainer) return;
            
            // CHỈ tìm kiếm trong danh mục section, không ảnh hưởng đến hero section
            const volumeBtn = mainBannerContainer.querySelector('.phusa-danhmuc-volume-control');
            const currentVideo = mainBannerContainer.querySelector('.phusa-danhmuc-banner-video');
            
            if (!volumeBtn) return;
            
            // Flag để ngăn pause() khi đang unmute
            let isUnmuting = false;
            let pauseBlocked = false;
            let originalPause = null;
            
            // Hàm cập nhật icon và trạng thái nút
            function updateVolumeIcon(video) {
                if (!video || !volumeBtn) return;
                const icon = volumeBtn.querySelector('i');
                if (icon) {
                    if (video.muted) {
                        icon.className = 'fas fa-volume-mute';
                        volumeBtn.title = 'Bật âm thanh';
                        volumeBtn.classList.add('muted');
                    } else {
                        icon.className = 'fas fa-volume-up';
                        volumeBtn.title = 'Tắt âm thanh';
                        volumeBtn.classList.remove('muted');
                    }
                }
            }
            
            // Xử lý click nút âm thanh - CHỈ ảnh hưởng đến video trong danh mục section
            // CÓ THỂ CLICK NHIỀU LẦN - không có debounce/throttle
            volumeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation(); // Ngăn event bubbling đến các handler khác
                
                // Đảm bảo button không bị disable
                if (volumeBtn.disabled) {
                    volumeBtn.disabled = false;
                }
                
                // CHỈ tìm video trong danh mục banner, không ảnh hưởng đến hero section
                const video = mainBannerContainer.querySelector('.phusa-danhmuc-banner-video');
                if (!video) {
                    console.log('No video found');
                    return false;
                }
                
                // Get current muted state - đọc trực tiếp từ video.muted (boolean)
                const currentMuted = video.muted;
                const newMutedState = !currentMuted;
                
                console.log('Volume button clicked. Current muted:', currentMuted, 'New muted:', newMutedState);
                console.log('Video state - paused:', video.paused, 'volume:', video.volume, 'muted:', video.muted);
                
                // Update video muted state
                if (newMutedState) {
                    // Mute video
                    video.muted = true;
                    video.setAttribute('muted', 'muted');
                    console.log('Video muted');
                } else {
                    // Set flag để ngăn pause() khi đang unmute
                    isUnmuting = true;
                    
                    // Override pause() TRƯỚC KHI làm bất cứ điều gì khác
                    // Điều này đảm bảo pause() bị block ngay từ đầu
                    if (!originalPause) {
                        originalPause = video.pause.bind(video);
                    }
                    pauseBlocked = true;
                    video.pause = function() {
                        if (isUnmuting || pauseBlocked) {
                            console.log('Blocked pause() call during unmute');
                            return;
                        }
                        return originalPause();
                    };
                    
                    // Unmute video - QUAN TRỌNG: Set volume TRƯỚC khi unmute
                    // Đảm bảo volume > 0 (set volume trước khi unmute)
                    if (video.volume === 0 || video.volume < 0.1) {
                        video.volume = 0.7;
                    }
                    
                    // Unmute video
                    video.muted = false;
                    video.removeAttribute('muted');
                    
                    console.log('Video unmuted. Volume:', video.volume, 'muted:', video.muted);
                    
                    // Đảm bảo video đang phát và có âm thanh
                    // Gọi play() để đảm bảo video phát sau khi unmute
                    // Đây là user interaction nên không bị chặn bởi autoplay policy
                    
                    // Kiểm tra xem video có đang phát không
                    const wasPlaying = !video.paused;
                    
                    // Đảm bảo video được load đầy đủ trước khi unmute
                    if (video.readyState < 2) {
                        video.load();
                    }
                    
                    // Luôn gọi play() để đảm bảo video phát
                    const playPromise = video.play();
                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            // Video đang phát với âm thanh
                            console.log('Video playing with sound. Volume:', video.volume, 'muted:', video.muted, 'paused:', video.paused);
                            
                            // Kiểm tra xem video có audio track không
                            // Lưu ý: audioTracks API không được hỗ trợ rộng rãi, nhưng có thể kiểm tra bằng cách khác
                            if (video.mozHasAudio !== undefined) {
                                console.log('Video has audio track (mozHasAudio):', video.mozHasAudio);
                                if (!video.mozHasAudio) {
                                    console.warn('⚠️ Video file does NOT contain an audio track!');
                                }
                            }
                            
                            // Kiểm tra audioTracks nếu có
                            if (video.audioTracks) {
                                if (video.audioTracks.length > 0) {
                                    console.log('Video has audio tracks:', video.audioTracks.length);
                                } else {
                                    console.warn('⚠️ Video has NO audio tracks! This video file may not contain audio.');
                                }
                            }
                            
                            // Đảm bảo video không bị pause và không bị mute
                            if (video.paused) {
                                console.log('Video was paused, replaying...');
                                video.play().catch(e => console.log('Replay failed:', e));
                            }
                            
                            // Double check muted state - QUAN TRỌNG
                            if (video.muted) {
                                console.log('Video still muted, fixing...');
                                video.muted = false;
                                video.removeAttribute('muted');
                                // Play lại sau khi fix muted
                                video.play().catch(e => console.log('Replay after fix muted failed:', e));
                            }
                            
                            // Kiểm tra volume một lần nữa
                            if (video.volume === 0) {
                                console.log('Volume is 0, setting to 0.7');
                                video.volume = 0.7;
                            }
                            
                            // Kiểm tra xem video có audio track bằng cách kiểm tra duration và readyState
                            console.log('Video readyState:', video.readyState, 'duration:', video.duration);
                            
                            // Thử set volume trực tiếp một lần nữa để đảm bảo
                            video.volume = Math.max(video.volume, 0.7);
                            console.log('Final video state - Volume:', video.volume, 'muted:', video.muted, 'paused:', video.paused, 'readyState:', video.readyState);
                            
                            // Kiểm tra xem có thể phát âm thanh không
                            if (video.volume > 0 && !video.muted && !video.paused) {
                                // Kiểm tra audioTracks (nếu có)
                                if (video.audioTracks && video.audioTracks.length > 0) {
                                    console.log('✅ Video has audio tracks:', video.audioTracks.length, '- Audio should be playing');
                                } else if (video.audioTracks && video.audioTracks.length === 0) {
                                    console.warn('⚠️ Video has NO audio tracks! This video file does not contain audio.');
                                } else {
                                    // audioTracks API không được hỗ trợ, nhưng video đã được unmute và play
                                    console.log('✅ Video is unmuted and playing. If you cannot hear audio, please check:');
                                    console.log('   1. System volume is not muted');
                                    console.log('   2. Browser tab volume is not muted');
                                    console.log('   3. The video file actually contains an audio track');
                                }
                            }
                            
                            // Khôi phục pause() sau khi play thành công
                            setTimeout(() => {
                                pauseBlocked = false;
                                video.pause = originalPause;
                                isUnmuting = false;
                                console.log('Restored pause() after successful play');
                            }, 500);
                        }).catch(error => {
                            // Có thể bị chặn bởi autoplay policy
                            console.log('Video play failed but unmuted:', error);
                            
                            // Khôi phục pause() ngay cả khi play failed
                            pauseBlocked = false;
                            video.pause = originalPause;
                            isUnmuting = false;
                            
                            // Thử play lại sau một chút
                            setTimeout(() => {
                                // Đảm bảo unmuted
                                video.muted = false;
                                video.removeAttribute('muted');
                                if (video.volume === 0) {
                                    video.volume = 0.7;
                                }
                                video.play().then(() => {
                                    console.log('Retry play succeeded. Volume:', video.volume, 'muted:', video.muted);
                                }).catch(e => console.log('Retry play failed:', e));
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
                            console.log('Video paused after unmute, replaying...');
                            video.play().catch(e => console.log('Ensure play failed:', e));
                        }
                        // Final check
                        console.log('Final check - Volume:', video.volume, 'muted:', video.muted, 'paused:', video.paused);
                    }, 50);
                    
                    // QUAN TRỌNG: Khi bật âm thanh video danh mục, phải mute TẤT CẢ video hero
                    // Đảm bảo chỉ có 1 video phát âm thanh tại một thời điểm
                    const heroVideos = document.querySelectorAll('.phusa-hero-video-player');
                    heroVideos.forEach(function(heroVideo) {
                        if (heroVideo) {
                            heroVideo.muted = true;
                            heroVideo.setAttribute('muted', 'muted');
                            // Cập nhật icon của nút hero
                            const heroButton = heroVideo.closest('.phusa-hero-video')?.querySelector('.phusa-hero-video-mute-toggle');
                            if (heroButton) {
                                heroButton.classList.remove('unmuted');
                                heroButton.setAttribute('aria-label', 'Bật tiếng video');
                                heroButton.setAttribute('aria-pressed', 'false');
                                heroButton.setAttribute('title', 'Bật tiếng video');
                            }
                        }
                    });
                }
                
                // Cập nhật icon của nút danh mục
                updateVolumeIcon(video);
                
                return false;
            });
            
            // Đảm bảo button luôn có thể click (không bị disable)
            volumeBtn.disabled = false;
            
            // Cập nhật icon ban đầu nếu có video
            if (currentVideo) {
                updateVolumeIcon(currentVideo);
            }
            
            // Lắng nghe sự kiện khi video được tạo mới hoặc thay đổi trong danh mục section
            // CHỈ quan sát mainBannerContainer, không ảnh hưởng đến hero section
            const observer = new MutationObserver(function(mutations) {
                // CHỈ tìm video trong danh mục banner
                const newVideo = mainBannerContainer.querySelector('.phusa-danhmuc-banner-video');
                if (newVideo) {
                    newVideo.muted = true; // Mặc định tắt tiếng
                    updateVolumeIcon(newVideo);
                }
            });
            
            // CHỈ quan sát mainBannerContainer (danh mục section)
            observer.observe(mainBannerContainer, { childList: true, subtree: true });
        }
        
        // Khởi tạo nút âm thanh
        initVolumeButton();
        
        // Đảm bảo video ban đầu (nếu có) được set muted và icon được cập nhật
        // VÀ HIỂN THỊ NÚT NẾU CÓ VIDEO
        if (mainBannerContainer) {
            const mainBannerVideo = mainBannerContainer.querySelector('.phusa-danhmuc-banner-video');
            const volumeBtn = mainBannerContainer.querySelector('.phusa-danhmuc-volume-control');
            
            if (mainBannerVideo) {
                // Có video - hiển thị nút
                if (volumeBtn) {
                    volumeBtn.style.display = 'flex';
                    mainBannerVideo.muted = true;
                    const icon = volumeBtn.querySelector('i');
                    if (icon) {
                        icon.className = 'fas fa-volume-mute';
                        volumeBtn.title = 'Bật âm thanh';
                        volumeBtn.classList.add('muted');
                    }
                }
            } else {
                // Kiểm tra card đầu tiên có video không
                const firstCard = document.querySelector('.phusa-danhmuc-card.phusa-danhmuc-active');
                if (firstCard) {
                    const firstVideoUrl = firstCard.getAttribute('data-video');
                    if (firstVideoUrl && volumeBtn) {
                        // Card đầu tiên có video - hiển thị nút ngay
                        volumeBtn.style.display = 'flex';
                    }
                }
            }
        }

        // Chức năng phóng to màn hình cho banner
        const bannerContainer = mainBannerContainer;
        const fullscreenBtn = bannerContainer ? bannerContainer.querySelector('.phusa-danhmuc-fullscreen-control') : null;
        let scrollPosition = 0;
        
        if (fullscreenBtn && bannerContainer) {
            fullscreenBtn.addEventListener('click', function() {
                if (!document.fullscreenElement && !document.webkitFullscreenElement && 
                    !document.mozFullScreenElement && !document.msFullscreenElement) {
                    // Lưu vị trí scroll hiện tại
                    scrollPosition = window.pageYOffset || document.documentElement.scrollTop;
                    
                    // Vào chế độ fullscreen
                    if (bannerContainer.requestFullscreen) {
                        bannerContainer.requestFullscreen();
                    } else if (bannerContainer.webkitRequestFullscreen) {
                        bannerContainer.webkitRequestFullscreen();
                    } else if (bannerContainer.mozRequestFullScreen) {
                        bannerContainer.mozRequestFullScreen();
                    } else if (bannerContainer.msRequestFullscreen) {
                        bannerContainer.msRequestFullscreen();
                    }
                    bannerContainer.classList.add('fullscreen');
                    fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
                } else {
                    // Thoát chế độ fullscreen
                    if (document.exitFullscreen) {
                        document.exitFullscreen();
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    } else if (document.mozCancelFullScreen) {
                        document.mozCancelFullScreen();
                    } else if (document.msExitFullscreen) {
                        document.msExitFullscreen();
                    }
                    bannerContainer.classList.remove('fullscreen');
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                    
                    // Khôi phục vị trí scroll
                    setTimeout(function() {
                        window.scrollTo(0, scrollPosition);
                    }, 100);
                }
            });

            // Lắng nghe sự kiện khi thoát fullscreen bằng phím ESC
            document.addEventListener('fullscreenchange', function() {
                if (!document.fullscreenElement) {
                    bannerContainer.classList.remove('fullscreen');
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                    // Khôi phục vị trí scroll
                    setTimeout(function() {
                        window.scrollTo(0, scrollPosition);
                    }, 100);
                }
            });
            document.addEventListener('webkitfullscreenchange', function() {
                if (!document.webkitFullscreenElement) {
                    bannerContainer.classList.remove('fullscreen');
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                    // Khôi phục vị trí scroll
                    setTimeout(function() {
                        window.scrollTo(0, scrollPosition);
                    }, 100);
                }
            });
            document.addEventListener('mozfullscreenchange', function() {
                if (!document.mozFullScreenElement) {
                    bannerContainer.classList.remove('fullscreen');
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                    // Khôi phục vị trí scroll
                    setTimeout(function() {
                        window.scrollTo(0, scrollPosition);
                    }, 100);
                }
            });
            document.addEventListener('MSFullscreenChange', function() {
                if (!document.msFullscreenElement) {
                    bannerContainer.classList.remove('fullscreen');
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                    // Khôi phục vị trí scroll
                    setTimeout(function() {
                        window.scrollTo(0, scrollPosition);
                    }, 100);
                }
            });
        }



        // Section Navigation Script
        (function() {
            'use strict';
            
            // Định nghĩa các section
            const sectionSelectors = [
                '.phusa-hero-section',
                '.phusa-danhmuc-container-bg',
                '.phusa-nghien-cuu-container',
                '.phusa-san-pham-container-bg',
                '.phusa-tin-tuc-container-bg',
                '.phusa-logo-doi-tac-section',
                '.phusa-newsletter-section'
            ];
            
            // Lọc các section tồn tại
            const sections = sectionSelectors
                .map(selector => document.querySelector(selector))
                .filter(element => element !== null);

            if (sections.length === 0) {
                return;
            }

            let currentSectionIndex = 0;
            let isScrolling = false;
            const HEADER_OFFSET = 80;


            // Lấy scroll position
            function getScrollY() {
                return window.scrollY || window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
            }

            // Cuộn đến section tiếp theo
            function scrollToNextSection() {
                if (isScrolling || currentSectionIndex >= sections.length - 1) {
                    return;
                }
                currentSectionIndex++;
                scrollToSection(currentSectionIndex);
            }

            // Cuộn đến section trước đó
            function scrollToPreviousSection() {
                if (isScrolling || currentSectionIndex <= 0) {
                    return;
                }
                currentSectionIndex--;
                scrollToSection(currentSectionIndex);
            }

            // Cuộn đến section cụ thể
            function scrollToSection(index) {
                if (index < 0 || index >= sections.length || !sections[index]) {
                    return;
                }
                
                isScrolling = true;
                currentSectionIndex = index;
                updateButtonStates();
                
                sections[index].scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Reset flag sau khi scroll
                setTimeout(() => {
                    isScrolling = false;
                    updateCurrentSection();
                }, 500);
            }

            // Cập nhật trạng thái
            function updateButtonStates() {
                // Đồng bộ với phusaScrollTop
                syncScrollTopButton();
            }
            
            // Đồng bộ phusaScrollTop với trạng thái của Up/Down buttons
            function syncScrollTopButton() {
                const scrollTopBtn = document.getElementById('phusaScrollTop');
                if (!scrollTopBtn) return;
                
                const scrollY = getScrollY();
                // Logic: Ẩn khi ở đầu trang (currentSectionIndex === 0 và scrollY <= 50)
                // Hiển thị khi không ở đầu trang hoặc ở cuối trang (để có thể quay lại đầu trang)
                const isAtTop = currentSectionIndex === 0 && scrollY <= 50;
                const isAtBottom = currentSectionIndex >= sections.length - 1;
                
                // Ẩn khi ở đầu trang, hiển thị khi không ở đầu trang hoặc ở cuối trang
                const shouldShow = !isAtTop || isAtBottom;
                
                if (shouldShow) {
                    scrollTopBtn.classList.add('show');
                    scrollTopBtn.style.opacity = '1';
                    scrollTopBtn.style.visibility = 'visible';
                    scrollTopBtn.style.pointerEvents = 'auto';
                } else {
                    scrollTopBtn.classList.remove('show');
                    scrollTopBtn.style.opacity = '0';
                    scrollTopBtn.style.visibility = 'hidden';
                    scrollTopBtn.style.pointerEvents = 'none';
                }
            }

            // Theo dõi scroll để cập nhật current section
            function updateCurrentSection() {
                if (isScrolling) return;
                
                const scrollY = getScrollY();
                const viewportHeight = window.innerHeight;
                const docHeight = Math.max(document.body.scrollHeight, document.documentElement.scrollHeight);
                
                // Kiểm tra đầu/cuối trang
                if (scrollY <= 50) {
                    if (currentSectionIndex !== 0) {
                        currentSectionIndex = 0;
                        updateButtonStates();
                    }
                    return;
                }
                
                if (scrollY + viewportHeight >= docHeight - 50) {
                    const lastIndex = sections.length - 1;
                    if (currentSectionIndex !== lastIndex) {
                        currentSectionIndex = lastIndex;
                        updateButtonStates();
                    }
                    return;
                }
                
                // Tìm section hiện tại dựa trên vị trí scroll
                const referencePoint = scrollY + HEADER_OFFSET;
                let newIndex = currentSectionIndex;
                
                sections.forEach((section, index) => {
                    if (!section) return;
                    const rect = section.getBoundingClientRect();
                    const sectionTop = rect.top + scrollY;
                    const sectionBottom = sectionTop + rect.height;
                    
                    if (referencePoint >= sectionTop && referencePoint < sectionBottom) {
                        newIndex = index;
                    }
                });
                
                if (newIndex !== currentSectionIndex) {
                    currentSectionIndex = newIndex;
                    updateButtonStates();
                } else {
                    // Vẫn cần đồng bộ scrollTop button ngay cả khi section không đổi
                    syncScrollTopButton();
                }
            }

            // Khởi tạo
            function init() {
                setTimeout(() => {
                    // Theo dõi scroll - luôn cập nhật khi scroll, kể cả khi kéo thanh scrollbar
                    let ticking = false;
                    let lastScrollY = getScrollY();
                    let isDraggingScrollbar = false;
                    let scrollbarCheckInterval = null;
                    
                    window.addEventListener('scroll', () => {
                        const currentScrollY = getScrollY();
                        const scrollDelta = Math.abs(currentScrollY - lastScrollY);
                        lastScrollY = currentScrollY;
                        
                        // Nếu scroll delta lớn (kéo thanh scrollbar), luôn cập nhật
                        // Nếu scroll delta nhỏ (có thể từ smooth scroll), chỉ cập nhật nếu không phải isScrolling
                        if (ticking) return;
                        if (isScrolling && scrollDelta < 10 && !isDraggingScrollbar) return; // Bỏ qua nếu đang smooth scroll và delta nhỏ
                        
                        ticking = true;
                        requestAnimationFrame(() => {
                            updateCurrentSection();
                            ticking = false;
                        });
                    }, { passive: true });
                    
                    // Phát hiện khi click và kéo thanh scrollbar
                    let mouseDownScrollY = 0;
                    let lastCheckScrollY = 0;
                    
                    document.addEventListener('mousedown', (e) => {
                        // Lưu scroll position khi mousedown
                        mouseDownScrollY = getScrollY();
                        lastCheckScrollY = mouseDownScrollY;
                        
                        // Bắt đầu interval để kiểm tra scroll position liên tục
                        // Nếu scroll position thay đổi mà không có scroll event, có thể đang drag scrollbar
                        if (scrollbarCheckInterval) {
                            clearInterval(scrollbarCheckInterval);
                        }
                        scrollbarCheckInterval = setInterval(() => {
                            const currentScrollY = getScrollY();
                            // Nếu scroll position thay đổi đáng kể, cập nhật
                            if (Math.abs(currentScrollY - lastCheckScrollY) > 1) {
                                isDraggingScrollbar = true;
                                updateCurrentSection();
                                lastCheckScrollY = currentScrollY;
                            }
                        }, 30); // Kiểm tra mỗi 30ms
                    }, { passive: true });
                    
                    document.addEventListener('mousemove', (e) => {
                        if (isDraggingScrollbar) {
                            // Cập nhật ngay khi đang drag
                            updateCurrentSection();
                        }
                    }, { passive: true });
                    
                    document.addEventListener('mouseup', () => {
                        if (scrollbarCheckInterval) {
                            clearInterval(scrollbarCheckInterval);
                            scrollbarCheckInterval = null;
                        }
                        if (isDraggingScrollbar) {
                            isDraggingScrollbar = false;
                            // Cập nhật một lần nữa sau khi thả chuột
                            setTimeout(() => {
                                updateCurrentSection();
                            }, 100);
                        }
                    }, { passive: true });
                    
                    // Thêm wheel event để bắt khi người dùng scroll bằng chuột
                    window.addEventListener('wheel', () => {
                        setTimeout(() => {
                            if (!isScrolling) {
                                updateCurrentSection();
                            }
                        }, 100);
                    }, { passive: true });
                    
                    updateCurrentSection();
                }, 300);
            }

            // Khởi tạo khi DOM ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('frontend.homepage.layout2', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/homepage/home/index.blade.php ENDPATH**/ ?>