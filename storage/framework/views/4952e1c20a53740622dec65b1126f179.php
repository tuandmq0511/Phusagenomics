<style>
    .phusa-nghien-cuu-container {
        margin: 0;
        margin-top: 0px;
        padding: 40px 30px;
        min-height: auto;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        border-radius: 40px 40px 0px 0px;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        position: relative;
        z-index: 11;
    }

    .phusa-nghien-cuu-background {
        background-size: cover;
        padding: 50px 0 80px 0;
        border-radius: 40px 40px 0px 0px;
    }

    .phusa-nghien-cuu-title {
        text-align: center;
        font-size: 32px;
        font-weight: 700;
        font-family: 'Montserrat', sans-serif;
        color: #0D0C55;
        margin-top: -30px;
        margin-bottom: 50px;
        text-transform: uppercase;
        letter-spacing: 0;
        /* Improve font rendering */
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    .phusa-nghien-cuu-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 35px;
        padding: 0 30px;
        max-width: 1400px;
        margin: 0 auto;
    }

    .phusa-nghien-cuu-card {
        position: relative;
        border-radius: 22px;
        overflow: visible;
        cursor: pointer;
        height: 420px;
        min-width: auto;
        transition: all 0.4s ease;
    }

    .phusa-nghien-cuu-card-inner {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 22px;
        overflow: hidden;
        transition: all 0.4s ease;
    }

    .phusa-nghien-cuu-card:hover .phusa-nghien-cuu-card-inner {
        height: 80%;
    }

    .phusa-nghien-cuu-card-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .phusa-nghien-cuu-card-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(to bottom, rgba(0, 0, 0, 0.15) 0%, rgba(0, 0, 0, 0.35) 50%, rgba(0, 0, 0, 0.65) 100%);
        padding: 25px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .phusa-nghien-cuu-card-header {
        color: white;
    }

    .phusa-nghien-cuu-card-title {
        color: white;
        font-size: 22px;
        font-weight: 700;
        font-family: 'Montserrat', sans-serif;
        margin-bottom: 15px;
        line-height: 1.3;
        text-shadow: 2px 2px 6px rgba(0, 0, 0, 0.4);
        /* Improve font rendering */
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    .phusa-nghien-cuu-card-description {
        font-size: 14px;
        line-height: 1.5;
        font-family: 'SVN-Shape', sans-serif;
        color: rgba(255, 255, 255, 0.95);
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        display: -webkit-box;
        -webkit-line-clamp: 4;
        line-clamp: 4;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        /* Improve font rendering */
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* Nút "Xem thêm" clickable */
    .phusa-nghien-cuu-card-link {
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%) translateY(20px);
        width: 280px;
        height: 60px;
        background-color: #0D0C55;
        border-radius: 50px;
        box-shadow: 0 4px 15px rgba(13, 12, 85, 0.35);
        display: flex;
        align-items: center;
        padding-left: 28px;
        color: white;
        font-size: 16px;
        font-weight: 600;
        font-family: 'Montserrat', sans-serif;
        text-decoration: none;
        opacity: 0;
        visibility: hidden;
        transition: all 0.4s ease;
        z-index: 2;
        /* Improve font rendering */
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    .phusa-nghien-cuu-card:hover .phusa-nghien-cuu-card-link {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    .phusa-nghien-cuu-card-link:hover {
        box-shadow: 0 6px 20px rgba(13, 12, 85, 0.5);
    }

    /* Icon mũi tên */
    .phusa-nghien-cuu-card-arrow {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        width: 48px;
        height: 48px;
        background-color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #0D0C55;
        font-size: 24px;
        font-weight: bold;
    }

    /* Laptop nhỏ (1025px - 1280px) */
    @media (min-width: 1025px) and (max-width: 1280px) {
        .phusa-nghien-cuu-container {
            padding: 38px 28px;
        }
        
        .phusa-nghien-cuu-title {
            font-size: 30px;
            margin-top: -28px;
            margin-bottom: 48px;
        }
        
        .phusa-nghien-cuu-grid {
            gap: 30px;
            padding: 0 28px;
            max-width: 1150px;
        }
        
        .phusa-nghien-cuu-card {
            height: 400px;
        }
        
        .phusa-nghien-cuu-card-title {
            font-size: 21px;
        }
        
        .phusa-nghien-cuu-card-link {
            width: 270px;
            height: 58px;
            font-size: 15px;
            padding-left: 26px;
        }
        
        .phusa-nghien-cuu-card-arrow {
            width: 46px;
            height: 46px;
        }
    }
    
    /* Laptop trung bình (1281px - 1400px) */
    @media (min-width: 1281px) and (max-width: 1400px) {
        .phusa-nghien-cuu-container {
            padding: 40px 30px;
        }
        
        .phusa-nghien-cuu-title {
            font-size: 31px;
            margin-top: -29px;
            margin-bottom: 49px;
        }
        
        .phusa-nghien-cuu-grid {
            gap: 32px;
            padding: 0 30px;
            max-width: 1250px;
        }
        
        .phusa-nghien-cuu-card {
            height: 410px;
        }
        
        .phusa-nghien-cuu-card-title {
            font-size: 21px;
        }
        
        .phusa-nghien-cuu-card-link {
            width: 275px;
            height: 59px;
            font-size: 15px;
            padding-left: 27px;
        }
        
        .phusa-nghien-cuu-card-arrow {
            width: 47px;
            height: 47px;
        }
    }
    
    /* Tablet */
    @media (max-width: 1200px) {
        .phusa-nghien-cuu-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 35px;
        }

        .phusa-nghien-cuu-card:last-child {
            grid-column: 1 / -1;
            max-width: 700px;
            margin: 0 auto;
            width: 100%;
        }

        .phusa-nghien-cuu-title {
            font-size: 28px;
            margin-top: -25px;
            margin-bottom: 45px;
        }

        .phusa-nghien-cuu-card {
            min-width: auto;
            height: 400px;
        }
    }

    /* Mobile Large */
    @media (max-width: 768px) {
        .phusa-nghien-cuu-container {
            padding: 40px 30px;
        }

        .phusa-nghien-cuu-background {
            padding: 60px 0 100px 0;
            border-radius: 20px 20px 0 0;
        }

        .phusa-nghien-cuu-title {
            font-size: 24px;
            margin-top: -30px;
            margin-bottom: 50px;
            letter-spacing: 1.5px;
            padding: 0 15px;
        }

        .phusa-nghien-cuu-grid {
            grid-template-columns: 1fr;
            gap: 40px;
            padding: 0 30px;
        }

        .phusa-nghien-cuu-card {
            min-width: auto;
            height: 520px;
        }

        .phusa-nghien-cuu-card:last-child {
            grid-column: 1;
            max-width: 100%;
        }

        .phusa-nghien-cuu-card-title {
            font-size: 26px;
            margin-bottom: 15px;
        }

        .phusa-nghien-cuu-card-description {
            font-size: 15px;
            -webkit-line-clamp: 4;
            line-clamp: 4;
        }

        .phusa-nghien-cuu-card-overlay {
            padding: 30px;
        }

        .phusa-nghien-cuu-card-link {
            width: 340px;
            height: 70px;
            padding-left: 35px;
            font-size: 18px;
        }

        .phusa-nghien-cuu-card-arrow {
            width: 56px;
            height: 56px;
            font-size: 28px;
            right: 8px;
        }
    }

    /* Mobile Small */
    @media (max-width: 480px) {
        .phusa-nghien-cuu-container {
            padding: 30px 30px;
        }

        .phusa-nghien-cuu-background {
            padding: 50px 0 80px 0;
            border-radius: 18px 18px 0 0;
        }

        .phusa-nghien-cuu-title {
            font-size: 22px;
            margin-top: -20px;
            margin-bottom: 40px;
            letter-spacing: 0;
        }

        .phusa-nghien-cuu-grid {
            gap: 30px;
            padding: 0 30px;
        }

        .phusa-nghien-cuu-card {
            min-width: auto;
            height: 470px;
            border-radius: 18px;
        }

        .phusa-nghien-cuu-card-title {
            font-size: 24px;
            margin-bottom: 12px;
        }

        .phusa-nghien-cuu-card-description {
            font-size: 14px;
            line-height: 1.5;
        }

        .phusa-nghien-cuu-card-overlay {
            padding: 25px;
        }

        .phusa-nghien-cuu-card-link {
            width: 300px;
            height: 65px;
            padding-left: 30px;
            font-size: 16px;
        }

        .phusa-nghien-cuu-card-arrow {
            width: 50px;
            height: 50px;
            font-size: 24px;
            right: 6px;
        }
    }

    /* Mobile Extra Small */
    @media (max-width: 360px) {
        .phusa-nghien-cuu-title {
            font-size: 20px;
            margin-top: -20px;
            margin-bottom: 35px;
        }

        .phusa-nghien-cuu-card {
            height: 450px;
        }

        .phusa-nghien-cuu-card-title {
            font-size: 22px;
        }

        .phusa-nghien-cuu-card-description {
            font-size: 13px;
        }

        .phusa-nghien-cuu-card-overlay {
            padding: 22px;
        }

        .phusa-nghien-cuu-card-link {
            width: 280px;
            height: 60px;
            padding-left: 25px;
            font-size: 15px;
        }

        .phusa-nghien-cuu-card-arrow {
            width: 48px;
            height: 48px;
            font-size: 22px;
            right: 5px;
        }
    }
</style>

<div class="phusa-nghien-cuu-container" style="background-image: url('<?php echo e(asset('images/nghien-cuu.png')); ?>');">
    <div class="phusa-nghien-cuu-background">
        <h1 class="phusa-nghien-cuu-title"><?php echo e(__('messages.post.featured_research')); ?></h1>

        <div class="phusa-nghien-cuu-grid">
            <?php if(isset($nghienCuuPosts) && $nghienCuuPosts->count() > 0): ?>
                <?php $__currentLoopData = $nghienCuuPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $postLanguage = $post->languages->first();
                        $name = $postLanguage ? $postLanguage->pivot->name : '';
                        $description = $postLanguage ? $postLanguage->pivot->description : '';
                        
                        // Decode HTML entities để hiển thị đúng ký tự tiếng Việt
                        $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        
                        // Lấy image từ post
                        $postImage = $post->image ?? $post->getAttribute('image') ?? '';
                        $image = !empty($postImage) ? image($postImage) : '';
                        $canonical = $postLanguage ? write_url($postLanguage->pivot->canonical) : '#';
                        // Làm sạch HTML từ description và giới hạn độ dài
                        $cleanDescription = strip_tags($description);
                        $shortDescription = mb_strlen($cleanDescription) > 150 ? mb_substr($cleanDescription, 0, 150) . '...' : $cleanDescription;
                    ?>
                    <div class="phusa-nghien-cuu-card">
                        <div class="phusa-nghien-cuu-card-inner">
                            <?php if(!empty($image)): ?>
                            <img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>"
                                class="phusa-nghien-cuu-card-image">
                            <?php endif; ?>
                            <div class="phusa-nghien-cuu-card-overlay">
                                <div class="phusa-nghien-cuu-card-header">
                                    <h2 class="phusa-nghien-cuu-card-title"><?php echo e($name); ?></h2>
                                    <p class="phusa-nghien-cuu-card-description">
                                        <?php echo e($shortDescription); ?>

                                    </p>
                                </div>
                            </div>
                        </div>
                        <a href="<?php echo e($canonical); ?>" class="phusa-nghien-cuu-card-link">
                            <span><?php echo e(__('messages.post.read_more')); ?></span>
                            <div class="phusa-nghien-cuu-card-arrow">→</div>
                        </a>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/nghien-cuu.blade.php ENDPATH**/ ?>