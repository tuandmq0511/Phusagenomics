<style>
    .phusa-danhmuc-container-bg {
        position: relative;
        width: 100%;
        margin: 0;
        margin-top: -35px;
        background-color: #ffffff;
        border-radius: 40px 40px 0px 0px;
        padding: 50px 0 100px 0;
        z-index: 10;
    }

    .phusa-danhmuc-container {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        gap: 15px;
        padding: 0 30px;
        position: relative;
    }

    .phusa-danhmuc-sidebar {
        display: flex;
        flex-direction: column;
        gap: 15px;
        flex-shrink: 0;
        margin-top: 30px;
    }

    .phusa-danhmuc-card {
        width: 240px;
        height: 120px;
        border-radius: 20px;
        overflow: visible;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        /* Tách biệt transform để không ảnh hưởng layout */
        transform-origin: center center;
    }

    .phusa-danhmuc-card-wrapper {
        width: 100%;
        height: 100%;
        border-radius: 20px;
        overflow: hidden;
        position: relative;
    }

    .phusa-danhmuc-card.phusa-danhmuc-active {
        width: 264px;
        height: 132px;
        transform: translateX(-12px);
    }

    .phusa-danhmuc-card:hover:not(.phusa-danhmuc-active) {
        transform: scale(1.05);
        filter: brightness(1.2);
        z-index: 10;
        /* Sử dụng transform thay vì thay đổi kích thước để tránh nhảy layout */
        will-change: transform;
    }

    .phusa-danhmuc-card:hover:not(.phusa-danhmuc-active)::before {
        opacity: 0.3;
    }

    /* Priority indicator - màu xanh ở dưới khung ảnh khi hover */
    .phusa-danhmuc-card-priority {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, #72ACD6 0%, #0D0C55 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 3;
        border-radius: 0 0 20px 20px;
    }

    .phusa-danhmuc-card:hover:not(.phusa-danhmuc-active) .phusa-danhmuc-card-priority {
        opacity: 1;
    }

    /* Video container */
    .phusa-danhmuc-card-video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 0;
        border-radius: 20px;
    }

    .phusa-danhmuc-card:hover:not(.phusa-danhmuc-active) .phusa-danhmuc-card-video {
        opacity: 1;
    }

    .phusa-danhmuc-card-image {
        transition: opacity 0.3s ease;
        border-radius: 20px;
    }

    .phusa-danhmuc-card:hover:not(.phusa-danhmuc-active) .phusa-danhmuc-card-image {
        opacity: 0;
    }

    /* Nút xem thêm */
    .phusa-danhmuc-card-viewmore {
        position: absolute;
        bottom: 15px;
        right: 15px;
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.95);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transform: scale(0.8);
        transition: all 0.3s ease;
        z-index: 4;
        cursor: pointer;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }

    .phusa-danhmuc-card-viewmore:hover {
        background: rgba(255, 255, 255, 1);
        transform: scale(1.1);
    }

    .phusa-danhmuc-card-viewmore i {
        color: #020238;
        font-size: 16px;
        margin-left: 3px;
    }

    .phusa-danhmuc-card:hover:not(.phusa-danhmuc-active) .phusa-danhmuc-card-viewmore {
        opacity: 1;
        transform: scale(1);
    }

    .phusa-danhmuc-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(
            0deg,
            rgba(2, 2, 56, 1) 0%,
            rgba(2, 2, 56, 1) 100%
        );
        opacity: 0.4;
        z-index: 1;
        border-radius: 20px;
    }

    .phusa-danhmuc-card.phusa-danhmuc-active::before {
        opacity: 0.8;
    }

    /* Background màu xanh kéo dài từ card sang banner khi active */
    .phusa-danhmuc-card.phusa-danhmuc-active::after {
        content: '';
        position: absolute;
        top: -10px;
        left: -10px;
        right: -65vw;
        bottom: -10px;
        background: linear-gradient(90deg, #72ACD6 0%, #FFFFFF 100%);
        border-radius: 30px 0 0 30px;
        z-index: -1;
        pointer-events: none;
    }

    .phusa-danhmuc-card-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        position: relative;
        z-index: 0;
        border-radius: 20px;
        display: block;
    }

    .phusa-danhmuc-card-title {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        color: white;
        font-size: 18px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0;
        text-shadow: 5px 5px 10px rgba(0, 0, 0, 0.5);
        white-space: nowrap;
        z-index: 2;
        text-align: center;
    }

    .phusa-danhmuc-main {
        flex: 1;
        border-radius: 25px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 500px;
        position: relative;
        margin-top: 30px;
        z-index: 1;
        /* Đảm bảo banner không bị ảnh hưởng khi hover card */
        isolation: isolate;
    }

    .phusa-danhmuc-banner {
        width: 100%;
        max-width: 1000px;
        height: 100%;
        max-height: 500px;
        border-radius: 25px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        background: linear-gradient(
            90deg,
            #72ACD6 0%,
            #EEFFFF 100%
        );
        position: relative;
        /* Giữ nguyên kích thước để tránh nhảy */
        flex-shrink: 0;
        will-change: contents;
    }

    /* Nút phóng to màn hình */
    .phusa-danhmuc-fullscreen-btn {
        position: absolute;
        top: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        background: rgba(0, 0, 0, 0.7);
        border: 2px solid rgba(255, 255, 255, 0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 100;
        transition: all 0.3s ease;
    }

    .phusa-danhmuc-fullscreen-btn:hover {
        background: rgba(0, 0, 0, 0.9);
        border-color: rgba(255, 255, 255, 1);
        transform: scale(1.1);
    }

    .phusa-danhmuc-fullscreen-btn i {
        color: white;
        font-size: 20px;
    }

    /* Nút bật/tắt âm thanh */
    .phusa-danhmuc-volume-btn {
        position: absolute;
        top: 20px;
        right: 80px;
        width: 50px;
        height: 50px;
        background: rgba(0, 0, 0, 0.7);
        border: 2px solid rgba(255, 255, 255, 0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 100;
        transition: all 0.3s ease;
    }

    .phusa-danhmuc-volume-btn:hover {
        background: rgba(0, 0, 0, 0.9);
        border-color: rgba(255, 255, 255, 1);
        transform: scale(1.1);
    }

    .phusa-danhmuc-volume-btn i {
        color: white;
        font-size: 20px;
    }


    .phusa-danhmuc-banner.fullscreen {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        max-width: 100vw;
        max-height: 100vh;
        z-index: 9999;
        border-radius: 0;
    }

    .phusa-danhmuc-banner.fullscreen .phusa-danhmuc-banner-image {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .phusa-danhmuc-banner-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: opacity 0.3s ease;
    }

    .phusa-danhmuc-banner-video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: opacity 0.3s ease;
    }

    /* Responsive - Laptop nhỏ (1025px - 1280px) - Scale nhỏ phù hợp */
    @media (min-width: 1025px) and (max-width: 1280px) {
        .phusa-danhmuc-container-bg {
            margin-top: -35px;
        }

        .phusa-danhmuc-container {
            max-width: 1100px;
            padding: 0 18px;
            gap: 10px;
        }

        .phusa-danhmuc-card {
            width: 165px;
            height: 82px;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active {
            width: 182px;
            height: 90px;
            transform: translateX(-8px);
        }

        .phusa-danhmuc-card-title {
            font-size: 14px;
        }

        .phusa-danhmuc-banner {
            max-width: 100%;
            max-height: 390px;
        }

        .phusa-danhmuc-main {
            min-height: 390px;
        }
    }

    /* Responsive - Laptop trung bình (1281px - 1400px) - Scale vừa phải */
    @media (min-width: 1281px) and (max-width: 1400px) {
        .phusa-danhmuc-container-bg {
            margin-top: -35px;
        }

        .phusa-danhmuc-container {
            max-width: 1200px;
            padding: 0 20px;
            gap: 11px;
        }

        .phusa-danhmuc-card {
            width: 195px;
            height: 97px;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active {
            width: 215px;
            height: 107px;
            transform: translateX(-10px);
        }

        .phusa-danhmuc-card-title {
            font-size: 15px;
        }

        .phusa-danhmuc-banner {
            max-width: 100%;
            max-height: 440px;
        }

        .phusa-danhmuc-main {
            min-height: 440px;
        }
    }

    /* Responsive - Chuyển sang layout dọc từ 1024px trở xuống */
    @media (max-width: 1024px) {
        .phusa-danhmuc-container-bg {
            margin-top: -35px;
            padding: 50px 0 100px 0;
        }

        .phusa-danhmuc-container {
            flex-direction: column;
            padding: 0 15px;
            gap: 15px;
        }

        .phusa-danhmuc-sidebar {
            flex-direction: row;
            flex-wrap: nowrap;
            justify-content: space-between;
            gap: 12px;
            padding-top: 10px;
            padding-bottom: 10px;
            width: 100%;
            overflow-x: auto;
            overflow-y: visible;
            margin-top: 15px;
            margin-bottom: 0;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none; /* Firefox - ẩn scrollbar */
            -ms-overflow-style: none; /* IE và Edge - ẩn scrollbar */
        }

        .phusa-danhmuc-sidebar::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera - ẩn scrollbar */
        }

        .phusa-danhmuc-main {
            margin-top: 0;
            min-height: 450px;
        }

        .phusa-danhmuc-banner {
            max-height: 450px;
        }

        .phusa-danhmuc-card {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 90px !important;
            aspect-ratio: 2 / 1;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 100px !important;
            transform: translateY(-10px);
            z-index: 10;
            position: relative;
        }

        .phusa-danhmuc-card-title {
            font-size: 15px;
            white-space: normal;
            padding: 0 8px;
            line-height: 1.2;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active::after {
            background: transparent;
        }
    }

    @media (max-width: 768px) {
        .phusa-danhmuc-volume-btn {
            top: 15px;
            right: 70px;
            width: 45px;
            height: 45px;
        }

        .phusa-danhmuc-volume-btn i {
            font-size: 18px;
        }

        .phusa-danhmuc-fullscreen-btn {
            top: 15px;
            right: 15px;
            width: 45px;
            height: 45px;
        }

        .phusa-danhmuc-fullscreen-btn i {
            font-size: 18px;
        }

        .phusa-danhmuc-container-bg {
            margin-top: -35px;
            border-radius: 30px 30px 0px 0px;
            padding: 40px 0 80px 0;
        }

        .phusa-danhmuc-container {
            padding: 0 15px;
            gap: 15px;
        }

        .phusa-danhmuc-sidebar {
            gap: 10px;
            margin-top: 10px;
            padding-top: 10px;
            padding-bottom: 10px;
            margin-bottom: 0;
            justify-content: space-between;
            overflow-y: visible;
        }

        .phusa-danhmuc-card {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 80px !important;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 90px !important;
            z-index: 10;
            position: relative;
        }

        .phusa-danhmuc-card-title {
            font-size: 14px;
            padding: 0 6px;
        }

        .phusa-danhmuc-main {
            min-height: 400px;
            margin-top: 0;
        }

        .phusa-danhmuc-banner {
            max-height: 400px;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active::after {
            background: transparent;
        }
    }

    @media (max-width: 640px) {
        .phusa-danhmuc-volume-btn {
            top: 10px;
            right: 60px;
            width: 40px;
            height: 40px;
        }

        .phusa-danhmuc-volume-btn i {
            font-size: 16px;
        }

        .phusa-danhmuc-fullscreen-btn {
            top: 10px;
            right: 10px;
            width: 40px;
            height: 40px;
        }

        .phusa-danhmuc-fullscreen-btn i {
            font-size: 16px;
        }

        .phusa-danhmuc-container-bg {
            margin-top: -35px;
            padding: 30px 0 60px 0;
        }

        .phusa-danhmuc-container {
            padding: 0 12px;
            gap: 12px;
        }

        .phusa-danhmuc-sidebar {
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            padding-bottom: 8px;
            margin-bottom: 0;
            justify-content: space-between;
            overflow-y: visible;
        }

        .phusa-danhmuc-card {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 70px !important;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 80px !important;
            z-index: 10;
            position: relative;
        }

        .phusa-danhmuc-card-title {
            font-size: 12px;
            padding: 0 5px;
            line-height: 1.1;
        }

        .phusa-danhmuc-main {
            min-height: 350px;
            margin-top: 0;
        }

        .phusa-danhmuc-banner {
            max-height: 350px;
        }

        .phusa-danhmuc-card-viewmore {
            width: 35px;
            height: 35px;
            bottom: 8px;
            right: 8px;
        }

        .phusa-danhmuc-card-viewmore i {
            font-size: 14px;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active::after {
            background: transparent;
        }
    }

    @media (max-width: 480px) {
        .phusa-danhmuc-volume-btn {
            top: 8px;
            right: 50px;
            width: 35px;
            height: 35px;
        }

        .phusa-danhmuc-volume-btn i {
            font-size: 14px;
        }

        .phusa-danhmuc-fullscreen-btn {
            top: 8px;
            right: 8px;
            width: 35px;
            height: 35px;
        }

        .phusa-danhmuc-fullscreen-btn i {
            font-size: 14px;
        }

        .phusa-danhmuc-container-bg {
            margin-top: -35px;
            padding: 25px 0 50px 0;
        }

        .phusa-danhmuc-container {
            padding: 0 10px;
            gap: 10px;
        }

        .phusa-danhmuc-sidebar {
            gap: 6px;
            margin-top: 10px;
            padding-top: 10px;
            padding-bottom: 6px;
            margin-bottom: 0;
            justify-content: space-between;
            overflow-y: visible;
        }

        .phusa-danhmuc-card {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 60px !important;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            width: auto;
            height: 70px !important;
            z-index: 10;
            position: relative;
        }

        .phusa-danhmuc-card-title {
            font-size: 11px;
            padding: 0 4px;
            line-height: 1.1;
        }

        .phusa-danhmuc-card-viewmore {
            width: 30px;
            height: 30px;
            bottom: 6px;
            right: 6px;
        }

        .phusa-danhmuc-card-viewmore i {
            font-size: 12px;
        }

        .phusa-danhmuc-main {
            min-height: 300px;
            margin-top: 0;
        }

        .phusa-danhmuc-banner {
            max-height: 300px;
        }

        .phusa-danhmuc-card.phusa-danhmuc-active::after {
            background: transparent;
        }
    }

    @media (max-width: 400px) {
        .phusa-danhmuc-container-bg {
            margin-top: -35px;
        }
    }

    @media (max-width: 360px) {
        .phusa-danhmuc-container-bg {
            margin-top: -35px;
        }
    }
</style>

<?php
    $danhMucSlide = $slides['danh-muc'] ?? null;
    $danhMucItems = $danhMucSlide['item'] ?? [];
    $firstItem = !empty($danhMucItems) ? $danhMucItems[0] : null;
    $firstVideo = '';
    $firstPoster = '';
    
    if ($firstItem) {
        $firstItemType = $firstItem['type'] ?? 'image';
        if ($firstItemType === 'video') {
            $firstVideo = $firstItem['media'] ?? '';
            $firstPoster = !empty($firstItem['poster']) ? image($firstItem['poster']) : '';
        } else {
            $firstPoster = !empty($firstItem['media'] ?? $firstItem['image'] ?? '') ? image($firstItem['media'] ?? $firstItem['image']) : '';
        }
    }
?>

<div class="phusa-danhmuc-container-bg">
    <div class="phusa-danhmuc-container">
        <div class="phusa-danhmuc-sidebar">
            <?php if(!empty($danhMucItems)): ?>
                <?php $__currentLoopData = $danhMucItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $itemType = $item['type'] ?? 'image';
                        $itemMedia = $item['media'] ?? $item['image'] ?? '';
                        $itemPoster = '';
                        $itemVideo = '';
                        
                        if ($itemType === 'video') {
                            $itemVideo = $itemMedia;
                            $itemPoster = !empty($item['poster']) ? image($item['poster']) : '';
                        } else {
                            $itemPoster = !empty($itemMedia) ? image($itemMedia) : '';
                        }
                        
                        // UI label: use whichever field actually has content (some slides store label in description)
                        $itemDescription = trim((string) ($item['description'] ?? ''));
                        if ($itemDescription === '') {
                            $itemDescription = trim((string) ($item['name'] ?? ''));
                        }
                        $itemCanonical = $item['canonical'] ?? '#';
                        $itemIndex = $index;
                    ?>
                    <div class="phusa-danhmuc-card <?php echo e($index === 0 ? 'phusa-danhmuc-active' : ''); ?>" 
                         data-category="danh-muc-<?php echo e($index); ?>" 
                         data-index="<?php echo e($index); ?>"
                         data-video="<?php echo e($itemVideo); ?>"
                         data-poster="<?php echo e($itemPoster); ?>">
                        <div class="phusa-danhmuc-card-wrapper">
                            <?php if(!empty($itemPoster)): ?>
                                <img src="<?php echo e($itemPoster); ?>" alt="<?php echo e($itemDescription); ?>" class="phusa-danhmuc-card-image">
                            <?php endif; ?>
                            <?php if(!empty($itemVideo)): ?>
                                <video class="phusa-danhmuc-card-video" 
                                       muted 
                                       loop 
                                       playsinline
                                       preload="none"
                                       loading="lazy"
                                       data-video-src="<?php echo e($itemVideo); ?>"
                                       <?php if(!empty($itemPoster)): ?> poster="<?php echo e($itemPoster); ?>" <?php endif; ?>>
                                    
                                </video>
                            <?php endif; ?>
                            <div class="phusa-danhmuc-card-priority"></div>
                        </div>
                        <div class="phusa-danhmuc-card-title"><?php echo e(strtoupper($itemDescription)); ?></div>
                        <?php if(!empty($itemCanonical) && $itemCanonical !== '#'): ?>
                            <a href="<?php echo e($itemCanonical); ?>" class="phusa-danhmuc-card-viewmore">
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php else: ?>
                            <div class="phusa-danhmuc-card-viewmore">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </div>

        <div class="phusa-danhmuc-main">
            <div class="phusa-danhmuc-banner phusa-danhmuc-banner-container">
                <?php if(!empty($firstVideo)): ?>
                    <video class="phusa-danhmuc-banner-video phusa-danhmuc-banner-image" 
                           autoplay 
                           muted 
                           loop 
                           playsinline
                           preload="metadata"
                           loading="lazy"
                           data-video-src="<?php echo e($firstVideo); ?>"
                           <?php if(!empty($firstPoster)): ?> poster="<?php echo e($firstPoster); ?>" <?php endif; ?>>
                        <source src="<?php echo e($firstVideo); ?>" type="video/mp4">
                    </video>
                <?php elseif(!empty($firstPoster)): ?>
                    <img src="<?php echo e($firstPoster); ?>" alt="Banner chính" class="phusa-danhmuc-banner-image phusa-danhmuc-banner-img">
                <?php else: ?>
                    <img src="https://images.unsplash.com/photo-1509062522246-3755977927d7?w=1400&h=800&fit=crop"
                        alt="Banner chính" class="phusa-danhmuc-banner-image phusa-danhmuc-banner-img">
                <?php endif; ?>
                <div class="phusa-danhmuc-volume-btn phusa-danhmuc-volume-control" title="Bật/Tắt âm thanh" style="display: none;">
                    <i class="fas fa-volume-up"></i>
                </div>
                <div class="phusa-danhmuc-fullscreen-btn phusa-danhmuc-fullscreen-control" title="Phóng to màn hình">
                    <i class="fas fa-expand"></i>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/danh-muc.blade.php ENDPATH**/ ?>