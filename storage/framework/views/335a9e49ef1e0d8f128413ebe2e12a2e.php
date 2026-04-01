<style>
    .phusa-logo-doi-tac-section {
        background-color: #ffffff;
        padding: 0px 0;
        margin-top: -160px;
        width: 100%;
        position: relative;
        z-index: 14;
    }

    .phusa-logo-doi-tac-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 30px;
    }

    .phusa-logo-doi-tac-title {
        text-align: center;
        font-size: 32px;
        font-weight: 600;
        color: #0D0C55;
        margin-bottom: 0;
        letter-spacing: 0;
        line-height: normal;
    }

    .phusa-logo-doi-tac-carousel {
        margin-top: 0;
        padding: 0;
    }

    .phusa-logo-doi-tac-carousel .brand-container {
        max-width: 100%;
        width: 100%;
    }

    .phusa-logo-doi-tac-carousel .brand-owl-carousel {
        width: 100%;
    }

    .phusa-logo-doi-tac-carousel .brand-owl-stage-outer {
        width: 100%;
    }

    .phusa-logo-doi-tac-carousel .brand-owl-stage {
        width: 100%;
    }

    /* Tăng size logo */
    .phusa-logo-doi-tac-carousel .brand-item img {
        max-height: 120px !important;
        max-width: 100% !important;
        height: auto !important;
        object-fit: contain !important;
    }

    .phusa-logo-doi-tac-carousel .brand-owl-item {
        min-width: 180px !important;
    }

    .phusa-logo-doi-tac-carousel .brand-owl-carousel .brand-owl-item {
        width: 180px !important;
        min-width: 180px !important;
    }

    .phusa-logo-doi-tac-carousel .brand-item {
        padding: 12px !important;
    }

    /* Responsive */
    /* Laptop nhỏ (1025px - 1280px) */
    @media (min-width: 1025px) and (max-width: 1280px) {
        .phusa-logo-doi-tac-container {
            max-width: 1150px;
            padding: 0 28px;
        }
        
        .phusa-logo-doi-tac-title {
            font-size: 30px;
        }
        
        .phusa-logo-doi-tac-carousel .brand-item img {
            max-height: 110px !important;
        }
        
        .phusa-logo-doi-tac-carousel .brand-owl-item {
            min-width: 170px !important;
        }
        
        .phusa-logo-doi-tac-carousel .brand-owl-carousel .brand-owl-item {
            width: 170px !important;
            min-width: 170px !important;
        }
    }
    
    /* Laptop trung bình (1281px - 1400px) */
    @media (min-width: 1281px) and (max-width: 1400px) {
        .phusa-logo-doi-tac-container {
            max-width: 1250px;
            padding: 0 30px;
        }
        
        .phusa-logo-doi-tac-title {
            font-size: 31px;
        }
        
        .phusa-logo-doi-tac-carousel .brand-item img {
            max-height: 115px !important;
        }
        
        .phusa-logo-doi-tac-carousel .brand-owl-item {
            min-width: 175px !important;
        }
        
        .phusa-logo-doi-tac-carousel .brand-owl-carousel .brand-owl-item {
            width: 175px !important;
            min-width: 175px !important;
        }
    }
    
    @media (max-width: 768px) {
        .phusa-logo-doi-tac-section {
            padding: 15px 0;
        }

        .phusa-logo-doi-tac-title {
            font-size: 28px;
        }

        .phusa-logo-doi-tac-carousel .brand-item img {
            max-height: 90px !important;
        }

        .phusa-logo-doi-tac-carousel .brand-owl-item {
            min-width: 140px !important;
        }

        .phusa-logo-doi-tac-carousel .brand-owl-carousel .brand-owl-item {
            width: 140px !important;
            min-width: 140px !important;
        }
    }

    @media (max-width: 480px) {
        .phusa-logo-doi-tac-section {
            padding: 12px 0;
        }

        .phusa-logo-doi-tac-title {
            font-size: 22px;
        }

        .phusa-logo-doi-tac-carousel .brand-item img {
            max-height: 70px !important;
        }

        .phusa-logo-doi-tac-carousel .brand-owl-item {
            min-width: 110px !important;
        }

        .phusa-logo-doi-tac-carousel .brand-owl-carousel .brand-owl-item {
            width: 110px !important;
            min-width: 110px !important;
        }
    }

    @media (max-width: 360px) {
        .phusa-logo-doi-tac-title {
            font-size: 20px;
        }
    }
</style>

<!-- Logo đối tác Section -->
<div class="phusa-logo-doi-tac-section">
    <div class="phusa-logo-doi-tac-container"> 
        <!-- Brand Carousel -->
        <section class="brand-section phusa-logo-doi-tac-carousel">
            <div class="brand-container">
                <div class="brand-owl-carousel">
                    <div class="brand-owl-stage-outer">
                        <div class="brand-owl-stage">
                            <!-- Brand items -->
                            <?php
                                // Danh sách các logo đối tác
                                $brands = [
                                    ['image' => 'logo_clrri.png', 'name' => 'CLRRI', 'alt' => 'CLRRI brand logo'],
                                    ['image' => 'logo_ctu.png', 'name' => 'CTU', 'alt' => 'CTU brand logo'],
                                    ['image' => 'logo_ctump.png', 'name' => 'CTUMP', 'alt' => 'CTUMP brand logo'],
                                    ['image' => 'logo_eurogentec.png', 'name' => 'EUROGENTEC', 'alt' => 'Eurogentec brand logo'],
                                    ['image' => 'logo_khtn.png', 'name' => 'KHTN', 'alt' => 'KHTN brand logo'],
                                    ['image' => 'logo_millipore_sigma.png', 'name' => 'MILLIPORE SIGMA', 'alt' => 'Millipore Sigma brand logo'],
                                    ['image' => 'logo_t4oligo.png', 'name' => 'T4OLIGO', 'alt' => 'T4Oligo brand logo'],
                                    ['image' => 'logo_utah.png', 'name' => 'UTAH', 'alt' => 'Utah brand logo'],
                                    ['image' => 'logo_vienhanlam.png', 'name' => 'VIEN HAN LAM', 'alt' => 'Vien Han Lam brand logo'],
                                    ['image' => 'logo_yale.png', 'name' => 'YALE', 'alt' => 'Yale brand logo'],
                                ];
                                
                                // Lặp lại 5 lần để tạo hiệu ứng carousel vô hạn
                                $repeatCount = 5;
                            ?>
                            
                            <?php for($i = 0; $i < $repeatCount; $i++): ?>
                                <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="brand-owl-item">
                                <div class="brand-item">
                                            <img src="<?php echo e(asset('frontend/images/brands/' . $brand['image'])); ?>" 
                                                 alt="<?php echo e($brand['alt']); ?>" 
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="brand-fallback"><?php echo e($brand['name']); ?></div>
                                </div>
                            </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/logo-doi-tac.blade.php ENDPATH**/ ?>