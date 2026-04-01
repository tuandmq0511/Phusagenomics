<style>
.phusa-san-pham-container {
     max-width: 1400px;
     min-height: auto;
     padding: 30px 30px;
     margin: 0 auto;
     display: grid;
     grid-template-columns: 1fr 1fr;
     gap: 30px;
     border-radius: 30px;
}

.phusa-san-pham-container-bg {
    position: relative;
    margin: 0;
    margin-top: -30px;
    padding: 40px 30px;
    border-radius: 40px 40px 0px 0px;
    background-color: transparent;
    z-index: 12;
}

.phusa-san-pham-title-main {
     text-align: center;
     font-size: 32px;
     font-weight: 700;
     font-family: 'Montserrat', sans-serif;
     color: #FFFFFF;
     margin-top: 20px;
     margin-bottom: 50px;
     text-transform: uppercase;
     letter-spacing: 0;
     /* Improve font rendering */
     -webkit-font-smoothing: antialiased;
     -moz-osx-font-smoothing: grayscale;
}

.phusa-san-pham-image-main {
     width: auto;
     max-width: 280px;
     height: auto;
     object-fit: contain;
     border-radius: 20px;
     display: block;
}

.phusa-san-pham-card-link {
     text-decoration: none;
     display: contents;
     color: inherit;
     cursor: pointer;
}

.phusa-san-pham-card {
     background: #72ACD6;
     border-radius: 30px;
     padding: 30px;
     box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
     transition: transform 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
     overflow: hidden;
     position: relative;
}

.phusa-san-pham-card-link:hover .phusa-san-pham-card {
     transform: translateY(-5px);
     box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
     background-color: #F5F5F5;
}

.phusa-san-pham-main {
     grid-row: span 2;
     height: 480px;
     display: flex;
     flex-direction: column;
     justify-content: space-between;
}

.phusa-san-pham-title {
     color: #FFFFFF;
     font-size: 26px;
     font-weight: 700;
     font-family: 'Montserrat', sans-serif;
     margin-bottom: 12px;
     line-height: 1.2;
     transition: color 0.3s ease;
     /* Improve font rendering */
     -webkit-font-smoothing: antialiased;
     -moz-osx-font-smoothing: grayscale;
}

.phusa-san-pham-subtitle {
     color: #FFFFFF;
     font-size: 14px;
     font-family: 'SVN-Shape', sans-serif;
     margin-bottom: 10px;
     transition: color 0.3s ease;
     /* Improve font rendering */
     -webkit-font-smoothing: antialiased;
     -moz-osx-font-smoothing: grayscale;
}

.phusa-san-pham-link {
     color: #FFFFFF;
     text-decoration: underline !important;
     text-underline-offset: 4px;
     font-size: 14px;
     font-weight: normal;
     font-family: 'Montserrat', sans-serif;
     display: inline-block;
     margin-bottom: 20px;
     cursor: pointer;
     transition: color 0.3s ease, text-decoration 0.3s ease;
     /* Improve font rendering */
     -webkit-font-smoothing: antialiased;
     -moz-osx-font-smoothing: grayscale;
}

.phusa-san-pham-card-link:hover .phusa-san-pham-title {
     color: #72ACD6;
}

.phusa-san-pham-card-link:hover .phusa-san-pham-subtitle {
     color: #72ACD6;
}

.phusa-san-pham-card-link:hover .phusa-san-pham-link {
     color: #72ACD6;
     text-decoration: none !important;
}

.phusa-san-pham-link:hover {
     color: #EEFFFF;
}

.phusa-san-pham-image-wrapper {
     width: 100%;
     overflow: visible;
     border-radius: 20px;
}

.phusa-san-pham-main .phusa-san-pham-image-wrapper {
     display: flex;
     justify-content: flex-end;
     align-items: flex-end;
     margin-top: -50px;
     padding-top: 50px;
     position: relative;
     z-index: 2;
     height: 100%;
     min-height: 250px;
}

.phusa-san-pham-image {
     width: 100%;
     height: auto;
     display: block;
     object-fit: cover;
     border-radius: 20px;
}

/* Override cho secondary cards để đảm bảo không bị ảnh hưởng bởi rule chung */
.phusa-san-pham-secondary .phusa-san-pham-image,
.phusa-san-pham-device .phusa-san-pham-image {
     width: auto !important;
     object-fit: contain !important;
}

.phusa-san-pham-main .phusa-san-pham-image {
     min-height: 250px;
     max-width: 280px;
     width: auto;
     height: auto;
     object-fit: contain;
     border-radius: 20px;
     display: block;
}

.phusa-san-pham-secondary {
     background: #72ACD6;
     color: white;
     position: relative;
     overflow: hidden;
     display: flex;
     flex-direction: column;
     min-height: 200px;
     height: 230px;
}

.phusa-san-pham-secondary .phusa-san-pham-title {
     color: white;
     font-size: 24px;
     margin-bottom: 10px;
}

.phusa-san-pham-secondary .phusa-san-pham-subtitle {
     color: white;
     font-size: 14px;
     margin-bottom: 12px;
}

.phusa-san-pham-secondary .phusa-san-pham-link {
     color: #FFFFFF;
     font-weight: normal;
     text-decoration: underline !important;
}

.phusa-san-pham-content {
     margin-bottom: 0;
     flex-grow: 1;
}

.phusa-san-pham-secondary .phusa-san-pham-image-wrapper {
     display: flex;
     justify-content: flex-end;
     align-items: center;
     margin-top: -45px;
     position: relative;
     z-index: 2;
     border-radius: 20px;
     overflow: hidden;
     width: fit-content;
     margin-left: auto;
}

.phusa-san-pham-secondary .phusa-san-pham-image {
     max-width: 130px;
     min-height: 100px;
     width: auto;
     height: auto;
     object-fit: contain;
     border-radius: 20px !important;
     display: block;
     flex-shrink: 0;
}

.phusa-san-pham-device .phusa-san-pham-image {
     max-width: 130px;
     min-height: 100px;
     border-radius: 20px !important;
     display: block;
     flex-shrink: 0;
}

/* ===== RESPONSIVE CODE - BẮT ĐẦU ===== */

/* Laptop nhỏ (1025px - 1280px) */
@media (min-width: 1025px) and (max-width: 1280px) {
     .phusa-san-pham-container {
          max-width: 1150px;
          gap: 25px;
          padding: 28px 28px;
     }
     
     .phusa-san-pham-title-main {
          font-size: 30px;
          margin-bottom: 45px;
     }
     
     .phusa-san-pham-card {
          padding: 28px;
     }
     
     .phusa-san-pham-main {
          height: 450px;
     }
     
     .phusa-san-pham-title {
          font-size: 24px;
     }
     
     .phusa-san-pham-secondary {
          height: 220px;
     }
     
     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 22px;
     }
}

/* Laptop trung bình (1281px - 1400px) */
@media (min-width: 1281px) and (max-width: 1400px) {
     .phusa-san-pham-container {
          max-width: 1250px;
          gap: 28px;
          padding: 30px 30px;
     }
     
     .phusa-san-pham-title-main {
          font-size: 31px;
          margin-bottom: 48px;
     }
     
     .phusa-san-pham-card {
          padding: 29px;
     }
     
     .phusa-san-pham-main {
          height: 465px;
     }
     
     .phusa-san-pham-title {
          font-size: 25px;
     }
     
     .phusa-san-pham-secondary {
          height: 225px;
     }
     
     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 23px;
     }
}

/* Tablet lớn */
@media (max-width: 1200px) {
     .phusa-san-pham-container {
          gap: 30px;
          padding: 30px 30px;
     }

     .phusa-san-pham-main {
          height: auto;
          min-height: 520px;
     }

     .phusa-san-pham-secondary {
          height: auto;
          min-height: 250px;
     }
}

@media (max-width: 1024px) {
     .phusa-san-pham-container {
          grid-template-columns: 1fr;
          gap: 30px;
          padding: 30px 30px;
     }

     .phusa-san-pham-main {
          grid-row: span 1;
          height: auto;
          min-height: 450px;
     }

     .phusa-san-pham-card {
          padding: 35px;
     }

     .phusa-san-pham-title {
          font-size: 26px;
     }

     .phusa-san-pham-secondary {
          min-height: 230px;
          height: auto;
     }

     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 24px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image-wrapper {
          margin-top: -40px;
          border-radius: 20px;
          overflow: hidden;
          width: fit-content;
          margin-left: auto;
     }
     
     .phusa-san-pham-main .phusa-san-pham-image-wrapper {
          margin-top: -45px;
     }
}

/* Tablet nhỏ */
@media (max-width: 768px) {
     .phusa-san-pham-image-main {
          width: auto;
          max-width: 100%;
     }
     
     .phusa-san-pham-main .phusa-san-pham-image-wrapper {
          margin-top: -45px;
          min-height: 320px;
          overflow: visible;
     }

     .phusa-san-pham-container {
          padding: 35px 30px;
          gap: 30px;
     }

     .phusa-san-pham-card {
          padding: 40px;
          border-radius: 30px;
     }

     .phusa-san-pham-main {
          min-height: 500px;
     }

     .phusa-san-pham-title-main {
          font-size: 24px;
     }

     .phusa-san-pham-title {
          font-size: 28px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 28px;
     }

     .phusa-san-pham-subtitle {
          font-size: 15px;
     }

     .phusa-san-pham-image-main {
          max-width: 100%;
          width: auto;
     }

     .phusa-san-pham-main .phusa-san-pham-image {
          min-height: 320px;
          max-width: 100%;
          width: auto;
          border-radius: 20px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image {
          max-width: 130px;
          min-height: 100px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-device .phusa-san-pham-image {
          max-width: 130px;
          min-height: 100px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image-wrapper {
          margin-top: -25px;
          border-radius: 20px;
          overflow: hidden;
          width: fit-content;
          margin-left: auto;
     }
}

@media (max-width: 640px) {
     .phusa-san-pham-container {
          padding: 30px 30px;
          gap: 25px;
     }

     .phusa-san-pham-card {
          padding: 35px;
          border-radius: 25px;
     }

     .phusa-san-pham-main {
          min-height: 450px;
     }

     .phusa-san-pham-title-main {
          font-size: 22px;
     }

     .phusa-san-pham-title {
          font-size: 26px;
          margin-bottom: 15px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 26px;
     }

     .phusa-san-pham-subtitle {
          font-size: 15px;
          margin-bottom: 10px;
     }

     .phusa-san-pham-link {
          font-size: 15px;
          margin-bottom: 25px;
     }

     .phusa-san-pham-image-main {
          max-width: 100%;
          width: auto;
     }

     .phusa-san-pham-main .phusa-san-pham-image {
          min-height: 280px;
          max-width: 100%;
          width: auto;
          border-radius: 20px;
     }

     .phusa-san-pham-secondary {
          min-height: 260px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image {
          max-width: 130px;
          min-height: 90px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-device .phusa-san-pham-image {
          max-width: 130px;
          min-height: 90px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image-wrapper {
          margin-top: -20px;
          border-radius: 20px;
          overflow: hidden;
          width: fit-content;
          margin-left: auto;
     }
     
     .phusa-san-pham-main .phusa-san-pham-image-wrapper {
          margin-top: -35px;
          overflow: visible;
          min-height: 280px;
     }
}

/* Mobile nhỏ */
@media (max-width: 480px) {
     .phusa-san-pham-container {
          padding: 25px 30px;
          gap: 20px;
     }

     .phusa-san-pham-card {
          padding: 30px;
          border-radius: 22px;
     }

     .phusa-san-pham-main {
          min-height: 470px;
     }

     .phusa-san-pham-title-main {
          font-size: 20px;
     }

     .phusa-san-pham-title {
          font-size: 24px;
          margin-bottom: 12px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 24px;
     }

     .phusa-san-pham-subtitle {
          font-size: 14px;
          margin-bottom: 10px;
     }

     .phusa-san-pham-link {
          font-size: 14px;
          margin-bottom: 20px;
     }

     .phusa-san-pham-image-main {
          max-width: 100%;
          width: auto;
     }

     .phusa-san-pham-main .phusa-san-pham-image {
          min-height: 250px;
          max-width: 100%;
          width: auto;
          border-radius: 20px;
     }

     .phusa-san-pham-secondary {
          min-height: 280px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image {
          max-width: 120px;
          min-height: 85px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-device .phusa-san-pham-image {
          max-width: 120px;
          min-height: 85px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image-wrapper {
          margin-top: -15px;
          border-radius: 20px;
          overflow: hidden;
          width: fit-content;
          margin-left: auto;
     }
     
     .phusa-san-pham-main .phusa-san-pham-image-wrapper {
          margin-top: -28px;
          overflow: visible;
          min-height: 250px;
     }
}

/* Mobile rất nhỏ */
@media (max-width: 360px) {
     .phusa-san-pham-container {
          padding: 20px 30px;
          gap: 18px;
     }

     .phusa-san-pham-card {
          padding: 25px;
          border-radius: 20px;
     }

     .phusa-san-pham-main {
          min-height: 370px;
     }

     .phusa-san-pham-title-main {
          font-size: 18px;
     }

     .phusa-san-pham-title {
          font-size: 22px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-title {
          font-size: 22px;
     }

     .phusa-san-pham-subtitle {
          font-size: 13px;
     }

     .phusa-san-pham-link {
          font-size: 13px;
     }

     .phusa-san-pham-image-main {
          max-width: 100%;
          width: auto;
     }

     .phusa-san-pham-main .phusa-san-pham-image {
          min-height: 220px;
          max-width: 100%;
          width: auto;
          border-radius: 20px;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image {
          max-width: 115px;
          min-height: 80px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-device .phusa-san-pham-image {
          max-width: 115px;
          min-height: 80px;
          border-radius: 20px !important;
          display: block;
          flex-shrink: 0;
     }

     .phusa-san-pham-secondary .phusa-san-pham-image-wrapper {
          margin-top: -12px;
          border-radius: 20px;
          overflow: hidden;
          width: fit-content;
          margin-left: auto;
     }
     
     .phusa-san-pham-main .phusa-san-pham-image-wrapper {
          margin-top: -22px;
          overflow: visible;
          min-height: 220px;
     }
}

/* ===== RESPONSIVE CODE - KẾT THÚC ===== */

</style>



<div class="phusa-san-pham-container-bg">


    <h1 class="phusa-san-pham-title-main"><?php echo e(__('messages.product.products')); ?></h1>

    <div class="phusa-san-pham-container">
        <?php if(isset($sanPhamPosts) && $sanPhamPosts->count() > 0): ?>
            <?php $__currentLoopData = $sanPhamPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $postLanguage = $post->languages->first();
                    $name = $postLanguage ? $postLanguage->pivot->name : '';
                    $description = $postLanguage ? $postLanguage->pivot->description : '';
                    
                    // Decode HTML entities để hiển thị đúng ký tự tiếng Việt
                    $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    
                    $postImage = $post->image ?? $post->getAttribute('image') ?? '';
                    $image = !empty($postImage) ? image($postImage) : '';
                    $canonical = $postLanguage ? write_url($postLanguage->pivot->canonical) : '#';
                    // Làm sạch HTML từ description và giới hạn độ dài
                    $cleanDescription = strip_tags($description);
                    $shortDescription = mb_strlen($cleanDescription) > 80 ? mb_substr($cleanDescription, 0, 80) . '...' : $cleanDescription;
                ?>

                <?php if($index == 0): ?>
                    <!-- Main Product Card - Bài viết đầu tiên -->
                    <a href="<?php echo e($canonical); ?>" class="phusa-san-pham-card-link">
                        <div class="phusa-san-pham-card phusa-san-pham-main">
                            <div class="phusa-san-pham-content">
                                <h1 class="phusa-san-pham-title"><?php echo e($name); ?></h1>
                                <p class="phusa-san-pham-subtitle"><?php echo e($shortDescription); ?></p>
                                <span class="phusa-san-pham-link"><?php echo e(__('messages.product.details')); ?></span>
                            </div>
                            <?php if(!empty($image)): ?>
                            <div class="phusa-san-pham-image-wrapper">
                                <img class="phusa-san-pham-image-main phusa-san-pham-image" src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>">
                            </div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php else: ?>
                    <!-- Secondary Card - Bài viết thứ 2 và 3 -->
                    <a href="<?php echo e($canonical); ?>" class="phusa-san-pham-card-link">
                        <div class="phusa-san-pham-card phusa-san-pham-secondary <?php echo e($index == 1 ? 'phusa-san-pham-device' : ''); ?>">
                            <div class="phusa-san-pham-content">
                                <h2 class="phusa-san-pham-title"><?php echo e($name); ?></h2>
                                <p class="phusa-san-pham-subtitle"><?php echo e($shortDescription); ?></p>
                                <span class="phusa-san-pham-link"><?php echo e(__('messages.product.details')); ?></span>
                            </div>
                            <?php if(!empty($image)): ?>
                            <div class="phusa-san-pham-image-wrapper">
                                <img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>" class="phusa-san-pham-image">
                            </div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </div>


</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/san-pham.blade.php ENDPATH**/ ?>