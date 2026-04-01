<?php
    $currentLanguageId = function_exists('getCurrentLanguageId') ? getCurrentLanguageId() : 1;
    $productLanguage = null;
    if (isset($product->languages) && $product->languages) {
        $productLanguage = $product->languages->where('id', $currentLanguageId)->first() ?: $product->languages->first();
    }

    $name = $productLanguage?->pivot?->name ?? $product->name;
    
    $canonical = write_url($product->canonical);
    $image = image($product->image);
    $price = getPrice($product);
    $catName = $productCatalogue->name;
    $review = getReview($product);
    $catCanonical = write_url($productCatalogue->canonical); //
    $description = $productLanguage?->pivot?->description ?? $product->description;
    // attributeCatalogue đã bị xóa khỏi database (migration 2025_11_16_000001_drop_attribute_entities.php)
    // Hệ thống hiện sử dụng product_variants thay thế
    $attributeCatalogue = null;
    $gallery = json_decode($product->album);

    // Nhận diện Oligo không phụ thuộc locale/canonical để tránh mất chức năng khi đổi ngôn ngữ.
    $categoryCanonical = strtolower((string) ($productCatalogue->canonical ?? ''));
    $categoryType = strtolower((string) ($productCatalogue->product_type ?? ''));
    $productName = preg_replace('/\s+/u', ' ', strtolower(trim((string) ($name ?? '').' '.(string) ($product->name ?? ''))));

    $containsAny = function (string $haystack, array $needles): bool {
        foreach ($needles as $needle) {
            if ($needle !== '' && strpos($haystack, strtolower((string) $needle)) !== false) {
                return true;
            }
        }
        return false;
    };

    $isOligoByType = in_array($categoryType, ['oli', 'oligo'], true);
    $isOligoPrimer = $containsAny($categoryCanonical, ['oligo-tubes', 'oligo-tube', 'oligo-primer', 'primer-oligo', 'long-oligo', 'oligo-long', 'tube', 'tubes']);
    $isOligoModification = $containsAny($categoryCanonical, ['oligo-modification', 'oligo-mod'])
        || (str_contains($categoryCanonical, 'modification') && str_contains($categoryCanonical, 'oligo'));
    $isOligoPlate = $containsAny($categoryCanonical, ['oligo-plate', 'oligo-screening', 'screening-plate', 'plate'])
        || (str_contains($categoryCanonical, 'oligo') && str_contains($categoryCanonical, 'screening'));
    $isOligoProduct = $isOligoByType || $isOligoPrimer || $isOligoModification || $isOligoPlate;
    
    // Xác định loại sản phẩm Oligo cụ thể
    $oligoType = 'unknown';

    // Ưu tiên nhận diện theo tên sản phẩm (ổn định giữa VN/EN).
    if ($containsAny($productName, ['taqman', 'taq man'])) {
        $oligoType = 'taqman';
        $isOligoModification = true;
    } elseif ($containsAny($productName, ['endo-exo', 'endo exo'])) {
        $oligoType = 'endo-exo';
        $isOligoModification = true;
    } elseif ($containsAny($productName, ['single fluorescence', 'single-fluorescence', 'single flourescene'])) {
        $oligoType = 'single-fluorescence';
        $isOligoModification = true;
    } elseif ($containsAny($productName, ['gspga', 'genomic screening', 'oligo screening', 'genomic oligo', 'genomic'])) {
        $oligoType = 'gspga';
        $isOligoPlate = true;
    } elseif ($containsAny($productName, ['hiod', 'hi od'])) {
        $oligoType = 'hiod';
        $isOligoPrimer = true;
    } elseif (strpos($productName, 'long') !== false) {
        $oligoType = 'long';
        $isOligoPrimer = true;
    } elseif (strpos($productName, 'premium') !== false) {
        $oligoType = 'premium';
        $isOligoPrimer = true;
    } elseif ($isOligoPlate) {
        // Nhóm plate (slug EN thường không có từ khóa trong tên) → GSPGA, không dùng form premium tube.
        $oligoType = 'gspga';
    } elseif ($isOligoModification) {
        $oligoType = 'probe';
    } elseif ($isOligoPrimer || $isOligoProduct) {
        $oligoType = 'premium';
    }

    $isOligoProduct = $isOligoByType || $isOligoPrimer || $isOligoModification || $isOligoPlate;
?>
<div class="panel-body">
    <div class="uk-grid uk-grid-medium">
        <div class="uk-width-large-1-3">
            <?php if(!is_null($gallery) && count($gallery) > 0): ?>
            <div class="popup-gallery">
                <div class="swiper-container">
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-wrapper big-pic">
                        <?php foreach($gallery as $key => $val){  ?>
                        <div class="swiper-slide" data-swiper-autoplay="2000">
                            <a href="<?php echo e(image($val)); ?>" data-uk-lightbox="{group:'my-group'}" class="image img-scaledown"><img src="<?php echo e(image($val)); ?>" alt="<?php echo $val ?>"></a>
                        </div>
                        <?php }  ?>
                    </div>
                    <div class="swiper-pagination"></div>
                </div>
                <div class="swiper-container-thumbs">
                    <div class="swiper-wrapper pic-list">
                        <?php foreach($gallery as $key => $val){  ?>
                        <div class="swiper-slide">
                            <span  class="image img-scaledown"><img src="<?php echo e(image($val)); ?>" alt="<?php echo $val ?>"></span>
                        </div>
                        <?php }  ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            
            <div class="popup-gallery">
                <div class="swiper-container">
                    <div class="swiper-wrapper big-pic">
                        <div class="swiper-slide">
                            <span class="image img-scaledown"><img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>"></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="uk-width-large-2-3">
            <div class="popup-product">
                
                <div class="product-title-section">
                    <h1 class="title product-main-title"><span><?php echo e($name); ?></span></h1>
                    <div class="product-rating-inline">
                        <?php
                            // Sử dụng biến $review đã được lấy ở đầu file (dòng 8)
                            $totalReviews = (int) ($review['count'] ?? 0);
                            $totalRate = $review['rate'] ?? '0';
                            $starPercent = (float) ($review['star'] ?? 0);
                            
                            // Đảm bảo starPercent trong khoảng 0-100
                            $starPercent = max(0, min(100, $starPercent));
                        ?>
                        <div class="rating" style="display: flex; align-items: center; line-height: 1.5;">
                            <?php if($totalReviews > 0): ?>
                            <div class="star-rating" style="line-height: 1.5;">
                                <div class="stars" style="--star-width: <?php echo e(number_format($starPercent, 2)); ?>%"></div>
                            </div>
                            <span class="rating-text" style="margin-left: 5px; line-height: 1.5;">
                                (<?php echo e($totalRate); ?>/5 - <?php echo e($totalReviews); ?> <?php echo e(__('messages.product_review.reviews')); ?>)
                            </span>
                            <?php else: ?>
                            <div class="star-rating" style="line-height: 1.5;">
                                <div class="stars" style="--star-width: 0%"></div>
                            </div>
                            <span class="rating-text" style="margin-left: 5px; color: #999; line-height: 1.5;">
                                (<?php echo e(__('messages.product_detail.no_reviews')); ?>)
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                
                <?php if(!empty($product->has_variants)): ?>
                    <div class="variant-selector-section mt10 mb10">
                        <?php echo $__env->make('frontend.product.product.component.variant', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </div>
                <?php endif; ?>
                
                
                <div class="product-info-actions-row mt10">
                    
                    <div class="product-left-section">
                        <div class="quantity-price-group">
                            
                            <div class="quantity">
                                <div class="uk-flex uk-flex-middle">
                                    <?php if(!$isOligoProduct): ?>
                                    <?php
                                        $minQuantity = !is_null($product->min_order_quantity) && (int)$product->min_order_quantity > 0
                                            ? (int)$product->min_order_quantity
                                            : 1;
                                    ?>
                                    <div class="quantitybox uk-flex uk-flex-middle">
                                        <div class="minus quantity-button">-</div>
                                        <input 
                                            type="text" 
                                            name="quantity" 
                                            value="<?php echo e($minQuantity); ?>" 
                                            class="quantity-text"
                                            min="<?php echo e($minQuantity); ?>"
                                            data-min-qty="<?php echo e($minQuantity); ?>"
                                        >
                                        <div class="plus quantity-button">+</div>
                                    </div>
                                    <?php if($minQuantity > 1): ?>
                                    <div class="uk-margin-small-left" style="font-size: 12px; color: #666;">
                                        (<?php echo e(__('messages.product_detail.minimum_quantity')); ?>: <?php echo e($minQuantity); ?>)
                                    </div>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            
                            <?php if(empty($product->has_variants)): ?>
                                <?php if($price['price'] > 0): ?>
                                    <?php
                                        // ✅ Giá từ getPrice() đã bao gồm VAT
                                        $basePrice = (float) ($price['price'] ?? 0);
                                    ?>
                                    <div class="product-price-left" data-base-price="<?php echo e($basePrice); ?>" data-vat-rate="<?php echo e($product->vat_rate ?? 10); ?>">
                                        <div class="product-price-display" style="font-size:28px; font-weight:900; color:#00319a;">
                                            <span id="product-price-text"><?php echo e(number_format($basePrice, 0, ',', '.')); ?> đ</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                
                                <div class="product-price-left variant-price-wrapper">
                                    <?php 
                                        $variants = $product->product_variants ?? collect();
                                        $activeVariant = $variants->first();
                                        $baseVariantPrice = (float) ($activeVariant->price ?? 0);
                                        // ✅ Tính giá bao gồm VAT cho variant
                                        $vatRate = (float)($product->vat_rate ?? 10);
                                        $activePrice = $baseVariantPrice > 0 ? round($baseVariantPrice * (1 + $vatRate / 100)) : 0;
                                    ?>
                                    <?php if($activePrice > 0): ?>
                                        <div class="variant-price" style="font-size:28px; font-weight:900; color:#00319a;" data-base-price="<?php echo e($activePrice); ?>" data-original-price="<?php echo e($baseVariantPrice); ?>" data-vat-rate="<?php echo e($vatRate); ?>">
                                            <span id="variant-price-text"><?php echo e(number_format($activePrice, 0, ',', '.')); ?> đ</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="variant-price contact-price" style="font-size:28px; font-weight:750; color:#00319a;" data-base-price="0" data-original-price="0" data-vat-rate="<?php echo e($vatRate); ?>">
                                            <span id="variant-price-text"><?php echo e(__('messages.product_detail.contact')); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    
                    <div class="product-right-section">
                        <div class="btn-group uk-flex uk-flex-middle">
                            <div class="btn-item btn-1 addToCart desktop-only" id="add-to-cart-btn-desktop"
                                 data-id="<?php echo e($product->id); ?>"
                                 data-is-oligo="<?php echo e(($isOligoProduct) ? 'true' : 'false'); ?>"
                                 data-oligo-type="<?php echo e($oligoType); ?>"
                                 data-has-variants="<?php echo e(!empty($product->has_variants) ? '1' : '0'); ?>"
                                 style="display: none;">
                                <a href="" title="">
                                    <?php
                                        // Kiểm tra giá: nếu price = 0 hoặc null thì là "Liên hệ"
                                        $productPrice = $product->price ?? 0;
                                        $priceValue = $price['price'] ?? $productPrice;
                                        $isContactPrice = ($productPrice == 0 && $priceValue == 0) || (empty($priceValue) && $productPrice == 0);
                                    ?>
                                    <?php if($isContactPrice): ?>
                                        <i class="fa fa-shopping-cart" style="margin-right: 5px;"></i><span><?php echo e(__('messages.product_detail.order_now')); ?></span>
                                    <?php else: ?>
                                        <i class="fa fa-shopping-bag" style="margin-right: 5px;"></i><span><?php echo e(__('messages.product_detail.buy_now')); ?></span>
                                    <?php endif; ?>
                                </a>
                            </div>
                        </div>
                        
                        <div class="btn-item btn-1 addToCart mobile-only" id="add-to-cart-btn-mobile"
                             data-id="<?php echo e($product->id); ?>"
                             data-is-oligo="<?php echo e(($isOligoProduct) ? 'true' : 'false'); ?>"
                             data-oligo-type="<?php echo e($oligoType); ?>"
                             data-has-variants="<?php echo e(!empty($product->has_variants) ? '1' : '0'); ?>"
                             style="display: none;">
                            <a href="" title="">
                                <?php
                                    // Kiểm tra giá: nếu price = 0 hoặc null thì là "Liên hệ"
                                    $productPrice = $product->price ?? 0;
                                    $priceValue = $price['price'] ?? $productPrice;
                                    $isContactPrice = ($productPrice == 0 && $priceValue == 0) || (empty($priceValue) && $productPrice == 0);
                                ?>
                                <?php if($isContactPrice): ?>
                                    <i class="fa fa-shopping-cart" style="margin-right: 5px;"></i><span><?php echo e(__('messages.product_detail.order_now')); ?></span>
                                <?php else: ?>
                                    <i class="fa fa-shopping-bag" style="margin-right: 5px;"></i><span><?php echo e(__('messages.product_detail.buy_now')); ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>
                <div style="border-bottom: 1px solid #DDE4F0; margin-bottom: 0;"></div>

                <!-- Tabs -->
                <div class="product-tabs-section" style="margin-top: 0;">
                    <div class="panel-product-detail mb20">
                        <!-- Tab Navigation -->
                        <div class="product-tabs-wrapper">
                            <ul class="product-tabs-nav uk-tab" data-uk-tab>
                                <li class="uk-active">
                                    <a href="#tab-info">
                                        <span><?php echo e(__('messages.product_detail.description')); ?></span>
                                    </a>
                                </li>
                                <li>
                                    <a href="#tab-product-info">
                                        <span><?php echo e(__('messages.product_detail.product_info')); ?></span>
                                    </a>
                                </li>
                                <li>
                                    <a href="#tab-reviews">
                                        <span><?php echo e(__('messages.product_detail.reviews')); ?></span>
                                    </a>
                                </li>
                                <li>
                                    <a href="#tab-documents">
                                        <span><?php echo e(__('messages.product_detail.related_documents')); ?></span>
                                    </a>
                                </li>
                                <li>
                                    <a href="#tab-ordering-guide">
                                        <span><?php echo e(__('messages.product_detail.ordering_guide')); ?></span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Tab Content -->
                        <ul class="uk-switcher uk-margin">
                            <!-- Tab 1: Thông tin -->
                            <li id="tab-info" class="uk-active">
                                <div class="tab-content-wrapper">
                                    <?php
                                        $shortDescription = $productLanguage?->pivot?->description ?? $product->description ?? '';
                                    ?>
                                    <?php if(!empty($shortDescription)): ?>
                                        <div class="product-info-content">
                                            <?php echo $shortDescription; ?>

                                        </div>
                                    <?php else: ?>
                                        <div class="no-documents" style="text-align: center; padding: 40px 20px;">
                                            <i class="fa fa-info-circle" style="font-size: 48px; color: #d3dbe2; margin-bottom: 15px;"></i>
                                            <p class="uk-text-muted"><?php echo e(__('messages.product_detail.no_info')); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </li>

                            <!-- Tab 2: Thông tin sản phẩm -->
                            <li id="tab-product-info">
                                <div class="tab-content-wrapper">
                                    <?php
                                        $productContent = $product->content ?? '';
                                        $hasGeneralContent = !$isOligoProduct;
                                    ?>
                                    <?php if(!empty($productContent) || $hasGeneralContent): ?>
                                        <?php if(!empty($productContent)): ?>
                                            <div class="productContent">
                                                <?php echo $productContent; ?>

                                            </div>
                                        <?php endif; ?>
                                        <?php if($hasGeneralContent): ?>
                                            <div class="product-wrapper <?php echo e(!empty($productContent) ? 'mt20' : ''); ?>">
                                                <?php echo $__env->make('frontend.product.product.component.general', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="no-documents" style="text-align: center; padding: 40px 20px;">
                                            <i class="fa fa-file-o" style="font-size: 48px; color: #d3dbe2; margin-bottom: 15px;"></i>
                                            <p class="uk-text-muted"><?php echo e(__('messages.product_detail.no_documents')); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </li>

                            <!-- Tab 3: Đánh giá -->
                            <li id="tab-reviews">
                                <div class="tab-content-wrapper">
                                    <?php echo $__env->make('frontend.product.product.component.review', ['model' => $product, 'reviewable' => 'App\Models\Product'], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                </div>
                            </li>

                            <!-- Tab 4: Tài liệu liên quan -->
                            <li id="tab-documents">
                                <div class="tab-content-wrapper">
                                    <div class="product-documents">
                                        <?php
                                            $documents = $product->documents ?? collect();
                                        ?>
                                        <?php if($documents->count() > 0): ?>
                                            <div class="document-list">
                                                <ul class="uk-list uk-list-divider" style="padding: 0;">
                                                    <?php $__currentLoopData = $documents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $doc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <?php
                                                            $fileIcon = 'fa-file-o';
                                                            $fileColor = '#666';
                                                            if ($doc->file_type) {
                                                                $ext = strtolower($doc->file_type);
                                                                if (in_array($ext, ['pdf'])) {
                                                                    $fileIcon = 'fa-file-pdf-o';
                                                                    $fileColor = '#d32f2f';
                                                                } elseif (in_array($ext, ['doc', 'docx'])) {
                                                                    $fileIcon = 'fa-file-word-o';
                                                                    $fileColor = '#2b579a';
                                                                } elseif (in_array($ext, ['xls', 'xlsx'])) {
                                                                    $fileIcon = 'fa-file-excel-o';
                                                                    $fileColor = '#1d6f42';
                                                                } elseif (in_array($ext, ['zip', 'rar'])) {
                                                                    $fileIcon = 'fa-file-archive-o';
                                                                    $fileColor = '#ff9800';
                                                                }
                                                            }
                                                            $fileSize = $doc->file_size ? number_format($doc->file_size / 1024, 2) . ' KB' : '';
                                                            $downloadUrl = route('product.document.download', ['id' => $product->id, 'documentId' => $doc->id]);
                                                        ?>
                                                        <li style="padding: 15px; margin-bottom: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid <?php echo e($fileColor); ?>;">
                                                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                                                <div class="uk-flex uk-flex-middle" style="flex: 1;">
                                                                    <i class="fa <?php echo e($fileIcon); ?>" style="font-size: 24px; color: <?php echo e($fileColor); ?>; margin-right: 15px;"></i>
                                                                    <div>
                                                                        <strong style="display: block; font-size: 15px; color: #333; margin-bottom: 5px;">
                                                                            <?php echo e($doc->name ?? $doc->file_name ?? __('messages.product_detail.document')); ?>

                                                                        </strong>
                                                                        <?php if($fileSize): ?>
                                                                            <small style="color: #999; font-size: 13px;">
                                                                                <i class="fa fa-info-circle"></i> <?php echo e($fileSize); ?>

                                                                            </small>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>
                                                                <div>
                                                                    <a href="<?php echo e($downloadUrl); ?>" target="_blank" class="btn btn-primary btn-sm" style="min-width: 100px;">
                                                                        <i class="fa fa-download"></i> <?php echo e(__('messages.product_detail.download')); ?>

                                                                    </a>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </ul>
                                            </div>
                                        <?php else: ?>
                                            <div class="no-documents" style="text-align: center; padding: 40px 20px;">
                                                <i class="fa fa-file-o" style="font-size: 48px; color: #d3dbe2; margin-bottom: 15px;"></i>
                                                <p class="uk-text-muted"><?php echo e(__('messages.product_detail.no_documents')); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>

                            <!-- Tab 5: Hướng dẫn đặt hàng -->
                            <li id="tab-ordering-guide">
                                <div class="tab-content-wrapper">
                                    <div class="product-ordering-guide">
                                        <div class="ordering-content">
                                            <?php
                                                $orderingGuide = $productLanguage?->pivot?->ordering_guide ?? null;
                                            ?>
                                            <?php if(!empty($orderingGuide)): ?>
                                                <?php echo $orderingGuide; ?>

                                            <?php else: ?>
                                                <div class="no-documents" style="text-align: center; padding: 40px 20px;">
                                                    <i class="fa fa-file-o" style="font-size: 48px; color: #d3dbe2; margin-bottom: 15px;"></i>
                                                    <p class="uk-text-muted"><?php echo e(__('messages.product_detail.no_documents')); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form oligo phải nằm trên "Thông tin chi tiết" và "Danh mục sản phẩm" -->
    <?php if($isOligoProduct): ?>
    <div class="mt30">
        <?php echo $__env->make('frontend.product.product.component.general', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
    <?php endif; ?>

    <div class="product-related" style="margin-top: 40px;">
        <div class="uk-container uk-container-center">
            <div class="panel-product">
                <div class="main-heading">
                    <div class="panel-head">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <h2 class="heading-1"><span><?php echo e(__('messages.product_detail.products_in_same_category')); ?></span></h2>
                            <a href="<?php echo e($catCanonical); ?>" class="readmore"><?php echo e(__('messages.product_detail.all_products')); ?></a>
                        </div>
                    </div>
                </div>
                <div class="panel-body list-product">
                    <?php if(count($productCatalogue->products)): ?>
                    <div class="uk-grid uk-grid-medium">
                        <?php $__currentLoopData = $productCatalogue->products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($index > 7): ?> <?php break; ?> <?php endif; ?>
                        <div class="uk-width-1-2 uk-width-small-1-2 uk-width-medium-1-3 uk-width-large-1-5 mb20">
                            <?php echo $__env->make('frontend.component.product-item', ['product' => $product], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Sản phẩm nổi bật -->
    <?php if(isset($widgets['products-hl']) && isset($widgets['products-hl']->object) && count($widgets['products-hl']->object) > 0): ?>
    <div class="product-related">
        <div class="uk-container uk-container-center">
            <div class="panel-product">
                <div class="main-heading">
                    <div class="panel-head">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <h2 class="heading-1"><span><?php echo e(__('messages.product_detail.featured_products')); ?></span></h2>
                        </div>
                    </div>
                </div>
                <div class="panel-body list-product">
                    <div class="uk-grid uk-grid-medium">
                        <?php $__currentLoopData = $widgets['products-hl']->object; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $featuredProduct): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="uk-width-1-2 uk-width-small-1-2 uk-width-medium-1-3 uk-width-large-1-5 mb20">
                            <?php echo $__env->make('frontend.component.product-item', ['product' => $featuredProduct], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Sản phẩm đã xem -->
    <div class="product-related">
        <div class="uk-container uk-container-center">
            <div class="panel-product">
                <div class="main-heading">
                    <div class="panel-head">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <h2 class="heading-1"><span><?php echo e(__('messages.product_detail.viewed_products')); ?></span></h2>
                        </div>
                    </div>
                </div>
                <div class="panel-body list-product">
                    <?php if(!is_null($cartSeen) && $cartSeen->count() > 0): ?>
                        <div class="uk-grid uk-grid-medium">
                            <?php $__currentLoopData = $cartSeen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $localizedSeen = $seenLocalized[(int) $val->id] ?? null;
                                    $name = $localizedSeen['name'] ?? $val->name;
                                    $canonicalRaw = $localizedSeen['canonical'] ?? ($val->options['canonical'] ?? '');
                                    $canonical = !empty($canonicalRaw) ? write_url($canonicalRaw) : '#';
                                    $image = image($val->options['image'] ?? '');
                                    // Tạo object giả để sử dụng getPrice function
                                    $tempProduct = (object) [
                                        'price' => $val->price,
                                        'promotions' => null
                                    ];
                                    $priceData = getPrice($tempProduct);
                                    $priceSeen = $priceData['html'];
                                ?>
                                <div class="uk-width-1-2 uk-width-small-1-2 uk-width-medium-1-3 uk-width-large-1-5 mb20">
                                    <div class="product-item product">
                                        <a href="<?php echo e($canonical); ?>" class="image img-scaledown img-zoomin">
                                            <img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>" onerror="this.src='/frontend/resources/img/placeholder.jpg'">
                                        </a>
                                        <div class="info">
                                            <h3 class="title">
                                                <a href="<?php echo e($canonical); ?>" title="<?php echo e($name); ?>"><?php echo e($name); ?></a>
                                            </h3>
                                            <div class="price">
                                                <?php echo $priceSeen; ?>

                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php else: ?>
                        <div class="uk-text-center uk-padding">
                            <p class="uk-text-muted"><?php echo e(__('messages.product_detail.no_viewed_products')); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
   
</div>


<input type="hidden" class="productName" value="<?php echo e($name); ?>">

<input type="hidden" class="productCanonical" value="<?php echo e(write_url($product->canonical)); ?>">

<style>
.description-wrapper {
    overflow-y: auto;
    overflow-x: hidden;
    max-height: 300px;
    min-height: 150px;
    padding-right: 15px;
    margin-bottom: 15px;
    /* Đảm bảo scrollbar luôn hiển thị khi có nội dung dài */
    scrollbar-width: thin;
    scrollbar-color: #0066cc #f1f1f1;
}
.description-wrapper::-webkit-scrollbar {
    width: 10px;
}
.description-wrapper::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 5px;
    border: 1px solid #e0e0e0;
}
.description-wrapper::-webkit-scrollbar-thumb {
    background: #0066cc;
    border-radius: 5px;
    border: 2px solid #f1f1f1;
}
.description-wrapper::-webkit-scrollbar-thumb:hover {
    background: #0052a3;
}
.description {
    word-wrap: break-word;
}

/* Product info row - Đánh giá, Mã sản phẩm, Tình trạng */
.product-info-row {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 0;
    line-height: 1.5;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #DDE4F0;
}
.product-info-row .spec-row {
    white-space: nowrap;
    font-size: 14px;
    line-height: 1.5;
}
.product-info-row .rating {
    display: flex;
    align-items: center;
    line-height: 1.5;
    border-bottom: none !important;
    padding-bottom: 0 !important;
    margin-bottom: 0 !important;
}
.product-info-row .rating .author,
.product-info-row .rating .star-rating,
.product-info-row .rating .rating-text {
    line-height: 1.5;
}

/* Ensure button text displays fully */
.addToCart a {
    white-space: nowrap;
    overflow: visible;
    text-overflow: clip;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto;
    min-width: fit-content;
}
.addToCart {
    white-space: nowrap;
    overflow: visible;
    min-width: fit-content;
}

/* Product Title Section - Tên sản phẩm và đánh giá cùng hàng */
.product-title-section {
    margin-bottom: 0 !important;
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 15px;
    min-width: 0;
    overflow: hidden;
}
.product-title-section .product-main-title {
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
    flex: 1 1 auto;
    min-width: 0;
    margin: 0;
    padding: 0;
    display: flex;
    align-items: center;
    line-height: 1.5;
    vertical-align: middle;
    font-size: 22px !important;
}
.product-title-section .product-main-title span {
    display: inline-block;
    vertical-align: middle;
    line-height: 1.5;
    font-size: 22px !important;
}

/* Product Rating Inline - Đánh giá nằm cùng hàng với tên sản phẩm */
.product-rating-inline {
    flex-shrink: 0;
    display: flex;
    align-items: center;
}
.product-rating-inline .rating {
    display: flex;
    align-items: center;
    line-height: 1.5;
    white-space: nowrap;
    margin: 0;
}
.product-rating-inline .rating .author,
.product-rating-inline .rating .star-rating,
.product-rating-inline .rating .rating-text {
    line-height: 1.5;
    display: flex;
    align-items: center;
}
@media (max-width: 768px) {
    .product-title-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    .product-rating-inline {
        width: 100%;
    }
    .product-rating-inline .rating {
        white-space: normal;
    }
}

/* Variant Selector Section */
.variant-selector-section {
    width: 100%;
    margin-bottom: 15px;
}

/* Product Info and Actions Row - Số lượng + giá bên trái, nút mua bên phải */
.product-info-actions-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    width: 100%;
    margin-top: 10px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

/* Phần bên trái: Số lượng và giá tiền */
.product-left-section {
    display: flex;
    align-items: center;
    flex: 1 1 auto;
    min-width: 0;
}

.quantity-price-group {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.product-left-section .quantity {
    display: flex;
    justify-content: flex-start;
    margin: 0;
}

.product-price-left {
    display: flex;
    align-items: center;
}

/* Phần bên phải: Nút mua hàng */
.product-right-section {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-shrink: 0;
}

.product-right-section .btn-group {
    display: flex;
    justify-content: flex-end;
    margin: 0;
}

.product-right-section .btn-item {
    margin: 0;
}

/* Responsive cho mobile */
@media (max-width: 768px) {
    .product-info-actions-row {
        flex-direction: column;
        align-items: stretch;
        gap: 15px;
    }
    
    .product-left-section {
        width: 100%;
        justify-content: flex-start;
    }
    
    .product-right-section {
        width: 100%;
        justify-content: center;
    }
    
    .quantity-price-group {
        width: 100%;
        justify-content: flex-start;
    }
}

/* Đảm bảo "Liên Hệ" có cùng font-size với số tiền */
.popup-product .price .price-sale {
    font-size: 28px !important;
    font-weight: 900;
}

/* Chữ "Liên hệ" không in đậm */
.contact-price {
    font-weight: 750 !important;
}

/* ===== PRODUCT GALLERY SWIPER - CODE LẠI HOÀN TOÀN ===== */

/* Main container - khung chính chứa hình */
.popup-gallery .swiper-container:not(.swiper-container-thumbs) {
    width: 100% !important;
    height: 450px !important;
    overflow: hidden !important;
    position: relative !important;
    background: #f5f5f5;
}

/* Wrapper chứa tất cả các slides - quan trọng để slides xếp theo hàng ngang */
.popup-gallery .swiper-container:not(.swiper-container-thumbs) .swiper-wrapper {
    width: 100% !important;
    height: 450px !important;
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
}

/* Mỗi slide - QUAN TRỌNG: width 100% và flex-shrink 0 để đảm bảo chỉ 1 slide hiển thị */
.popup-gallery .swiper-container:not(.swiper-container-thumbs) .swiper-slide {
    width: 100% !important;
    height: 450px !important;
    flex-shrink: 0 !important;
    flex-grow: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    position: relative !important;
}

/* Link/anchor chứa hình */
.popup-gallery .swiper-container:not(.swiper-container-thumbs) .swiper-slide .image {
    width: 100% !important;
    height: 100% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 20px;
}

/* Hình ảnh chính - fill đầy khung */
.popup-gallery .swiper-container:not(.swiper-container-thumbs) .swiper-slide .image img {
    width: 100% !important;
    height: 100% !important;
    object-fit: contain !important;
    display: block !important;
}

/* Thumbnail container */
.popup-gallery .swiper-container-thumbs {
    margin-top: 10px !important;
    height: auto !important;
}

.popup-gallery .swiper-container-thumbs .swiper-slide {
    opacity: 0.5;
    cursor: pointer;
    transition: opacity 0.3s;
}

.popup-gallery .swiper-container-thumbs .swiper-slide-thumb-active {
    opacity: 1;
    border: 2px solid #0066cc;
}

/* Product Tabs Styling - Modern Design */
.product-tabs-wrapper {
    background: #fff;
    border-radius: 8px 8px 0 0;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    margin-bottom: 0;
}
.product-tabs-nav {
    border-bottom: 2px solid #e5e5e5;
    margin-bottom: 0;
    background: #f8f9fa;
    padding: 0;
    display: flex;
    flex-wrap: nowrap;
    list-style: none;
    overflow: visible;
    width: 100%;
}
.product-tabs-nav li {
    margin-bottom: 0;
    flex: 1 1 0;
    min-width: 0;
    display: flex;
}
.product-tabs-nav li a {
    padding: 14px 12px;
    color: #666;
    text-decoration: none;
    border-bottom: 3px solid transparent;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    position: relative;
    font-weight: 500;
    font-size: 14px;
    background: transparent;
    border-top: none;
    border-left: none;
    border-right: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    width: 100%;
    text-align: center;
}
.product-tabs-nav li a span {
    transition: all 0.3s ease;
}
.product-tabs-nav li.uk-active a {
    color: #0066cc;
    border-bottom-color: #0066cc;
    background: #fff;
    font-weight: 600;
}
.product-tabs-nav li a:hover {
    color: #0066cc;
    background: rgba(0, 102, 204, 0.05);
    border-bottom-color: rgba(0, 102, 204, 0.3);
}
.uk-switcher {
    background: #fff;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    padding: 0;
    margin: 0;
}
.uk-switcher > li {
    padding: 30px;
    min-height: 200px;
    display: none;
    animation: fadeIn 0.3s ease-in-out;
}
.uk-switcher > li.uk-active {
    display: block;
}
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.product-documents,
.product-ordering-guide {
    padding: 10px 0;
}
/* Responsive tabs */
@media (max-width: 768px) {
    .product-tabs-nav {
        flex-direction: column;
    }
    .product-tabs-nav li {
        flex: none;
        width: 100%;
    }
    .product-tabs-nav li a {
        justify-content: center;
        padding: 14px 16px;
        border-bottom: 1px solid #e5e5e5;
        border-left: 3px solid transparent;
        text-align: center;
    }
    .product-tabs-nav li.uk-active a {
        border-left-color: #0066cc;
        border-bottom-color: #e5e5e5;
    }
    .uk-switcher > li {
        padding: 20px 15px;
    }
}

/* Ordering Guide Styling */
.ordering-steps {
    padding: 10px 0;
}
.step-item {
    padding: 15px;
    background: #f9f9f9;
    border-radius: 5px;
    border-left: 4px solid #0066cc;
}
.step-title {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    font-size: 16px;
}
.step-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    background: #0066cc;
    color: #fff;
    border-radius: 50%;
    font-weight: bold;
    margin-right: 10px;
    flex-shrink: 0;
}
.step-item p {
    margin: 0;
    line-height: 1.6;
    color: #555;
}
.ordering-note {
    margin-top: 20px;
}
.ordering-note p {
    margin: 0;
    line-height: 1.6;
}

/* Tab Content Wrapper - Có scroll khi nội dung dài */
.tab-content-wrapper {
    position: relative;
    max-height: 400px;
    overflow-y: auto;
    overflow-x: hidden;
    transition: max-height 0.4s ease-in-out;
    padding-right: 10px;
    /* Custom scrollbar */
    scrollbar-width: thin;
    scrollbar-color: #0066cc #f1f1f1;
}
.tab-content-wrapper::-webkit-scrollbar {
    width: 8px;
}
.tab-content-wrapper::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}
.tab-content-wrapper::-webkit-scrollbar-thumb {
    background: #0066cc;
    border-radius: 4px;
}
.tab-content-wrapper::-webkit-scrollbar-thumb:hover {
    background: #0052a3;
}

/* Product Info Content - Đảm bảo font-size đủ lớn và hiển thị bảng */
.product-info-content {
    font-size: 15px;
    line-height: 1.6;
    color: #333;
    overflow-x: auto;
    width: 100%;
}
.product-info-content p {
    font-size: 15px;
    line-height: 1.6;
    margin-bottom: 10px;
}
.product-info-content strong {
    font-size: 15px;
    font-weight: 600;
}
.product-info-content * {
    font-size: inherit !important;
}
.product-info-content table {
    width: 100%;
    border-collapse: collapse;
    margin: 15px 0;
    display: table !important;
    border: 1px solid #ddd;
}
.product-info-content table th,
.product-info-content table td {
    border: 1px solid #ddd;
    padding: 8px 12px;
    text-align: left;
    font-size: 15px !important;
}
.product-info-content table th {
    background-color: #f5f5f5;
    font-weight: 600;
}
.product-info-content table tr:nth-child(even) {
    background-color: #f9f9f9;
}

</style>

<script>
$(document).ready(function () {
    const productDetailI18n = {
        contact: <?php echo json_encode(__('messages.product_detail.contact'), 15, 512) ?>,
        selectFluorescence: <?php echo json_encode(__('messages.product_detail.select_fluorescence'), 15, 512) ?>,
        select5PrimeModification: <?php echo json_encode(__('messages.product_detail.select_5prime_modification'), 15, 512) ?>,
        select3PrimeModification: <?php echo json_encode(__('messages.product_detail.select_3prime_modification'), 15, 512) ?>,
    };

    // ✅ Khởi tạo window.currentCartQuantity với giá trị mặc định
    const initialQuantity = parseInt($('.quantity-text').val()) || 1;
    window.currentCartQuantity = initialQuantity;
    console.log('Initial quantity set:', window.currentCartQuantity);
    
    // ✅ Hiển thị nút đặt hàng/mua hàng khi trang đã load xong
    function showAddToCartButtons() {
        const desktopBtn = document.getElementById('add-to-cart-btn-desktop');
        const mobileBtn = document.getElementById('add-to-cart-btn-mobile');
        
        if (desktopBtn) {
            desktopBtn.style.display = '';
            console.log('Desktop add to cart button displayed');
        }
        
        if (mobileBtn) {
            mobileBtn.style.display = '';
            console.log('Mobile add to cart button displayed');
        }
    }
    
    // Hiển thị nút khi DOM ready
    showAddToCartButtons();
    
    // ✅ Cập nhật giá khi số lượng thay đổi
    function updatePriceByQuantity() {
        const quantity = parseInt($('.quantity-text').val()) || 1;
        
        // Lấy giá gốc từ variant hoặc product price
        let basePrice = 0;
        const $variantPrice = $('.variant-price[data-base-price]');
        const $productPrice = $('.product-price-left[data-base-price]');
        
        if ($variantPrice.length) {
            // Sản phẩm có variant
            basePrice = parseFloat($variantPrice.attr('data-base-price')) || 0;
        } else if ($productPrice.length) {
            // Sản phẩm không có variant
            basePrice = parseFloat($productPrice.attr('data-base-price')) || 0;
        }
        
        if (basePrice > 0) {
            // Tính giá mới
            const totalPrice = basePrice * quantity;
            const formattedPrice = totalPrice.toLocaleString('vi-VN') + ' đ';
            
            // Cập nhật hiển thị giá
            if ($variantPrice.length) {
                // Cập nhật giá variant
                const $priceText = $('#variant-price-text');
                $priceText.text(formattedPrice);
                $variantPrice.css({
                    'font-size': '28px',
                    'font-weight': '900',
                    'color': '#00319a'
                }).removeClass('text-muted contact-price');
            } else if ($productPrice.length) {
                // Cập nhật giá sản phẩm
                const $priceText = $('#product-price-text');
                if ($priceText.length) {
                    $priceText.text(formattedPrice);
                } else {
                    // Nếu không có element, tạo mới
                    $productPrice.html('<div class="product-price-display" style="font-size:28px; font-weight:900; color:#00319a;"><span id="product-price-text">' + formattedPrice + '</span></div>');
                }
            }
        } else {
            // Hiển thị "Liên hệ" với font-weight normal
            if ($variantPrice.length) {
                const $priceText = $('#variant-price-text');
                const contactText = $priceText.text() || productDetailI18n.contact;
                $variantPrice.addClass('contact-price').css({
                    'font-size': '28px',
                    'font-weight': '750',
                    'color': '#00319a'
                }).removeClass('text-muted');
            }
        }
    }
    
    // Lắng nghe sự kiện thay đổi số lượng
    $(document).on('click', '.quantity-button', function() {
        // Đợi một chút để số lượng được cập nhật trước
        setTimeout(function() {
            updatePriceByQuantity();
            // Cập nhật window.currentCartQuantity
            const quantity = parseInt($('.quantity-text').val()) || 1;
            window.currentCartQuantity = quantity;
        }, 100);
    });
    
    // Lắng nghe khi người dùng nhập trực tiếp vào input
    $(document).on('change input', '.quantity-text', function() {
        updatePriceByQuantity();
        // Cập nhật window.currentCartQuantity
        const quantity = parseInt($(this).val()) || 1;
        window.currentCartQuantity = quantity;
    });
    
    // Cập nhật giá khi variant thay đổi (nếu có) - hỗ trợ cả single-select và multi-select
    $(document).on('click', '.variant-tab', function() {
        setTimeout(function() {
            updatePriceByQuantity();
        }, 200);
    });
    
    // Cập nhật giá khi variant checkbox thay đổi (multi-select mode)
    $(document).on('change', '.variant-checkbox', function() {
        setTimeout(function() {
            // Logic cập nhật giá đã được xử lý trong variant.blade.php
            // Chỉ cần đảm bảo quantity được cập nhật
            const quantity = parseInt($('.quantity-text').val()) || 1;
            window.currentCartQuantity = quantity;
        }, 100);
    });
    
    // Cập nhật giá khi trang load xong (đảm bảo giá đúng với số lượng ban đầu)
    setTimeout(function() {
        updatePriceByQuantity();
    }, 500);
    
    // ✅ Đảm bảo quantity được lấy đúng khi click nút addToCart
    // Override logic lấy quantity để đảm bảo lấy đúng giá trị
    $(document).on('click', '.addToCart:not([data-is-oligo="true"])', function(e) {
        // Tìm quantity input - ưu tiên tìm trong product-info-actions-row
        let $quantityInput = null;
        
        // Thử tìm theo thứ tự ưu tiên
        const $row = $(this).closest('.product-info-actions-row');
        if ($row.length > 0) {
            $quantityInput = $row.find('.quantity-text').first();
        }
        
        // Nếu không tìm thấy, thử tìm trong product-left-section
        if (!$quantityInput || $quantityInput.length === 0) {
            const $leftSection = $(this).closest('.product-left-section');
            if ($leftSection.length > 0) {
                $quantityInput = $leftSection.find('.quantity-text').first();
            }
        }
        
        // Nếu vẫn không tìm thấy, tìm trong toàn bộ trang
        if (!$quantityInput || $quantityInput.length === 0) {
            $quantityInput = $('.quantity-text').first();
        }
        
        if ($quantityInput && $quantityInput.length > 0) {
            let quantity = parseInt($quantityInput.val()) || 1;
            if (quantity < 1) quantity = 1;
            if (quantity > 999) quantity = 999;
            
            console.log('✅ Quantity found:', quantity, 'from input:', $quantityInput);
            
            // Đảm bảo input có giá trị đúng
            $quantityInput.val(quantity);
            
            // Lưu vào window để cart.js có thể lấy
            window.currentCartQuantity = quantity;
            
            // Trigger custom event với quantity
            $(document).trigger('cart:quantity:set', [quantity]);
        } else {
            console.warn('⚠️ Quantity input not found, using default: 1');
            window.currentCartQuantity = 1;
        }
    });
    
    // Xử lý Product Tabs
    function initProductTabs() {
        const $tabNav = $('.product-tabs-nav');
        const $tabLinks = $tabNav.find('a');
        const $tabContents = $('.uk-switcher > li');
        
        // Đảm bảo tab active đầu tiên được hiển thị
        $tabContents.each(function() {
            const $tab = $(this);
            if ($tab.hasClass('uk-active')) {
                $tab.css('display', 'block').show();
            } else {
                $tab.css('display', 'none').hide();
            }
        });
        
        // Xử lý click trên tab links
        $tabLinks.on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const $clickedLink = $(this);
            const targetId = $clickedLink.attr('href');
            const $targetContent = $(targetId);
            
            // Kiểm tra nếu tab đã active thì không làm gì
            if ($clickedLink.parent('li').hasClass('uk-active')) {
                return false;
            }
            
            // Remove active class từ tất cả tabs và ẩn tất cả contents
            $tabNav.find('li').removeClass('uk-active');
            $tabContents.removeClass('uk-active').css('display', 'none').hide();
            
            // Add active class cho tab được click và hiển thị content tương ứng
            $clickedLink.parent('li').addClass('uk-active');
            $targetContent.addClass('uk-active').css('display', 'block').show();
            
            return false;
        });
    }
    
    // Khởi tạo tabs khi DOM ready
    initProductTabs();
    
    // Đảm bảo tab active được hiển thị sau khi trang load xong
    $(window).on('load', function() {
        const $activeTab = $('.uk-switcher > li.uk-active');
        if ($activeTab.length) {
            $activeTab.css('display', 'block').show();
        }
    });
    
    // Khởi tạo lại nếu có dynamic content được load sau
    $(document).on('DOMNodeInserted', function() {
        if ($('.product-tabs-nav').length && !$('.product-tabs-nav').data('initialized')) {
            $('.product-tabs-nav').data('initialized', true);
            initProductTabs();
        }
    });
    
    // Đồng bộ chiều cao mô tả với chiều cao hình ảnh sản phẩm
    function syncDescriptionHeight() {
        const $descriptionWrapper = $('#description-scroll-wrapper');
        
        if ($descriptionWrapper.length) {
            // Lấy chiều cao từ swiper-container chính (phần hình ảnh lớn, KHÔNG bao gồm thumbnail)
            let galleryHeight = 0;
            
            // Lấy từ .popup-gallery > .swiper-container (phần big-pic, không phải swiper-container-thumbs)
            const $gallery = $('.popup-gallery');
            if ($gallery.length) {
                // Tìm swiper-container đầu tiên (không phải swiper-container-thumbs)
                const $mainSwiper = $gallery.find('.swiper-container').not('.swiper-container-thumbs').first();
                if ($mainSwiper.length) {
                    galleryHeight = $mainSwiper.outerHeight();
                }
            }
            
            // Nếu không có, thử lấy từ swiper-container đầu tiên (không phải thumbs)
            if (galleryHeight === 0 || galleryHeight < 100) {
                const $mainSwiper = $('.swiper-container').not('.swiper-container-thumbs').first();
                if ($mainSwiper.length) {
                    galleryHeight = $mainSwiper.outerHeight();
                }
            }
            
            // Nếu vẫn không có, thử lấy từ hình ảnh đầu tiên trong swiper chính
            if (galleryHeight === 0 || galleryHeight < 100) {
                const $firstImage = $('.popup-gallery .swiper-container:not(.swiper-container-thumbs) .swiper-slide img').first();
                if ($firstImage.length) {
                    // Đợi hình ảnh load xong
                    if ($firstImage[0].complete) {
                        const imgHeight = $firstImage.outerHeight();
                        if (imgHeight > 0) {
                            galleryHeight = imgHeight;
                        }
                    } else {
                        $firstImage.on('load', function() {
                            const imgHeight = $(this).outerHeight();
                            if (imgHeight > 100) {
                                const adjustedHeight = Math.floor(imgHeight * 1.2);
                                const maxHeight = Math.min(adjustedHeight, 300);
                                $descriptionWrapper.css('max-height', maxHeight + 'px');
                            }
                        });
                    }
                }
            }
            
            // Tăng chiều cao mô tả lên 120% của chiều cao hình ảnh để có nhiều không gian hơn
            if (galleryHeight > 100) {
                const adjustedHeight = Math.floor(galleryHeight * 1.2);
                // Giới hạn tối đa 300px để không quá dài
                const maxHeight = Math.min(adjustedHeight, 300);
                $descriptionWrapper.css('max-height', maxHeight + 'px');
            }
        }
    }
    
    // Hàm đợi tất cả hình ảnh load xong
    function waitForImages(callback) {
        const $images = $('.popup-gallery .swiper-container:not(.swiper-container-thumbs) img');
        let loadedCount = 0;
        const totalImages = $images.length;
        
        if (totalImages === 0) {
            callback();
            return;
        }
        
        $images.each(function() {
            if (this.complete) {
                loadedCount++;
                if (loadedCount === totalImages) {
                    callback();
                }
            } else {
                $(this).on('load', function() {
                    loadedCount++;
                    if (loadedCount === totalImages) {
                        callback();
                    }
                }).on('error', function() {
                    loadedCount++;
                    if (loadedCount === totalImages) {
                        callback();
                    }
                });
            }
        });
    }
    
    // Gọi hàm khi trang load
    setTimeout(function() {
        waitForImages(function() {
            syncDescriptionHeight();
        });
    }, 100);
    
    // Gọi lại khi window load xong
    $(window).on('load', function() {
        setTimeout(function() {
            waitForImages(function() {
                syncDescriptionHeight();
            });
        }, 200);
    });
    
    // Gọi lại khi resize window
    let resizeTimer;
    $(window).on('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(syncDescriptionHeight, 250);
    });
    
    // Gọi lại khi swiper thay đổi slide (nếu có)
    if (typeof Swiper !== 'undefined') {
        setTimeout(function() {
            const swiper = document.querySelector('.popup-gallery .swiper-container:not(.swiper-container-thumbs)')?.swiper;
            if (swiper) {
                swiper.on('slideChange', function() {
                    setTimeout(syncDescriptionHeight, 100);
                });
            }
        }, 500);
    }
    
    console.log('DOM loaded, setting up oligo handlers');
    
    // ✅ Fallback: Hiển thị nút khi window load hoàn tất (bao gồm cả images và resources)
    window.addEventListener('load', function() {
        showAddToCartButtons();
        console.log('Add to cart buttons displayed after window load');
    });
    
    // Chỉ xử lý sản phẩm oligo, không can thiệp vào sản phẩm thường
    $(document).on('click', '.addToCart[data-is-oligo="true"]', function(e) {
        console.log('Oligo AddToCart clicked');
        
        const oligoType = $(this).attr('data-oligo-type');
        console.log('Oligo type:', oligoType);
        
        // Single Fluorescence và Genomic Plate đã gỡ bỏ

        // Ngăn hành động mặc định (thêm vào giỏ hàng)
        e.preventDefault();
        e.stopPropagation();

        if (oligoType === 'taqman') {
            // Xử lý đặc biệt cho Taqman Probe - chỉ hiển thị tab "Thêm từng dòng"
            console.log('Taqman Probe detected - showing single tab only');
            
            // Load probe options for Taqman Probe
            if (typeof loadProbeOptions === 'function') {
                loadProbeOptions();
            }
            
            // Ẩn form tùy chỉnh nếu đang hiển thị
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.hide();
            }
            
            // Hiển thị form nhập trình tự
            const sequenceEntry = $('#oligo-sequence-entry');
            if (sequenceEntry.length) {
                sequenceEntry.show();
                
                // Cập nhật loại sản phẩm cho form
                sequenceEntry.attr('data-oligo-type', oligoType);
                
                // Hiển thị thông tin sản phẩm Taqman Probe
                showOligoTypeInfo('TaqmanProbe.01');
                
                // Ẩn tất cả tabs navigation
                const tabsNav = sequenceEntry.find('.oligo-tabs-nav');
                if (tabsNav.length) {
                    tabsNav.hide();
                }
                
                // Ẩn tất cả tab contents
                const tabContents = sequenceEntry.find('.oligo-tab-pane');
                tabContents.removeClass('active').hide();
                
                // Chỉ hiển thị tab Taqman Probe đặc biệt
                const taqmanTab = sequenceEntry.find('#tab-content-taqman-probe');
                if (taqmanTab.length) {
                    taqmanTab.addClass('active').show();
                    console.log('Taqman Probe: Special tab displayed');
                    
                    // Load probe options for Taqman Probe dropdown
                    if (typeof loadProbeOptions === 'function') {
                        loadProbeOptions();
                    }
                    
                    // Check modification button after showing Taqman tab
                    setTimeout(() => {
                        if (typeof checkAndShowModificationButton === 'function') {
                            console.log('Calling checkAndShowModificationButton for Taqman Probe');
                            checkAndShowModificationButton();
                        }
                    }, 1000);
                }
                
                // Cuộn đến form
                sequenceEntry[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('Taqman Probe single tab displayed');
            } else {
                console.error('Sequence entry form not found!');
            }
        } else if (oligoType === 'endo-exo') {
            // Xử lý đặc biệt cho Endo-Exo Modification - chỉ hiển thị tab "Thêm từng dòng"
            console.log('Endo-Exo Modification detected - showing single tab only');
            
            // Ẩn form tùy chỉnh nếu đang hiển thị
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.hide();
            }
            
            // Hiển thị form nhập trình tự
            const sequenceEntry = $('#oligo-sequence-entry');
            if (sequenceEntry.length) {
                sequenceEntry.show();
                
                // Cập nhật loại sản phẩm cho form
                sequenceEntry.attr('data-oligo-type', oligoType);
                
                // Hiển thị thông tin sản phẩm Endo-Exo Modification
                showOligoTypeInfo('EndoExoMod.01');
                
                // Ẩn tất cả tabs navigation
                const tabsNav = sequenceEntry.find('.oligo-tabs-nav');
                if (tabsNav.length) {
                    tabsNav.hide();
                }
                
                // Ẩn tất cả tab contents
                const tabContents = sequenceEntry.find('.oligo-tab-pane');
                tabContents.removeClass('active').hide();
                
                // Hiển thị form riêng cho Endo-Exo Modification
                const endoExoTab = sequenceEntry.find('#tab-content-endo_exo');
                if (endoExoTab.length) {
                    endoExoTab.addClass('active').show();
                    console.log('Endo-Exo Modification: Endo-Exo form displayed');
                    
                    // Load Endo-Exo options
                    loadEndoExoOptions();
                } else {
                    console.error('Endo-Exo tab not found!');
                }
                
                // Ẩn field Probe cho các loại khác Taqman
                const probeSelect = sequenceEntry.find('#oligo-probe-select');
                if (probeSelect.length) {
                    probeSelect.hide();
                }
                
                // Cuộn đến form
                sequenceEntry[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('Endo-Exo Modification single tab displayed');
            } else {
                console.error('Sequence entry form not found!');
            }
        } else if (oligoType === 'single-fluorescence') {
            // Xử lý đặc biệt cho Single Fluorescence - hiển thị tab modification
            console.log('Single Fluorescence detected - showing modification form');
            
            // Ẩn form tùy chỉnh nếu đang hiển thị
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.hide();
            }
            
            // Hiển thị form nhập trình tự
            const sequenceEntry = $('#oligo-sequence-entry');
            if (sequenceEntry.length) {
                sequenceEntry.show();
                
                // Cập nhật loại sản phẩm cho form
                sequenceEntry.attr('data-oligo-type', oligoType);
                
                // Hiển thị thông tin sản phẩm Single Fluorescence
                showOligoTypeInfo('Single.Premium 01');
                
                // Ẩn tất cả tabs navigation
                const tabsNav = sequenceEntry.find('.oligo-tabs-nav');
                if (tabsNav.length) {
                    tabsNav.hide();
                }
                
                // Ẩn tất cả tab contents
                sequenceEntry.find('.oligo-tab-pane').removeClass('active').hide();
                
                // Chỉ hiển thị tab "Single Fluorescence Modification"
                const addLineTab = sequenceEntry.find('#tab-content-single-fluorescence');
                if (addLineTab.length) {
                    addLineTab.addClass('active').show();
                    
                    // Hiển thị combobox và load Single Fluorescence options
                    const combobox = addLineTab.find('#oligo-5prime-fluor-select');
                    if (combobox.length) {
                        combobox.show(); // Hiển thị combobox
                    }
                    loadSingleFluorescenceOptions();
                    
                    console.log('Single Fluorescence single tab displayed');
                } else {
                    console.error('Single Fluorescence tab not found!');
                }
                
                // Cuộn đến form
                sequenceEntry[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                console.error('Sequence entry form not found!');
            }
        } else if (oligoType === 'premium') {
            // Xử lý riêng cho Premium Oligo
            console.log('Premium Oligo detected - showing custom form first');
            
            // Hiển thị form tùy chỉnh
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.show();
                
                // Cập nhật loại sản phẩm cho form
                oligoForm.attr('data-oligo-type', oligoType);
                
                // Hiển thị thông tin sản phẩm Premium Oligo
                showOligoTypeInfo('PremiumOligo.02');
                
                // Ẩn form nhập trình tự
                const sequenceEntry = $('#oligo-sequence-entry');
                if (sequenceEntry.length) {
                    sequenceEntry.hide();
                }
                
                // Ẩn field Probe cho các loại khác Taqman
                const probeSelect = $('#oligo-probe-select');
                if (probeSelect.length) {
                    probeSelect.hide();
                }
                
                // Cuộn đến form
                oligoForm[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('Premium Oligo custom form displayed');
            } else {
                console.error('Custom form not found!');
            }
        } else if (oligoType === 'hiod') {
            // Xử lý riêng cho HiOD Oligo
            console.log('HiOD Oligo detected - showing custom form first');
            
            // Hiển thị form tùy chỉnh
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.show();
                
                // Cập nhật loại sản phẩm cho form
                oligoForm.attr('data-oligo-type', oligoType);
                
                // Hiển thị thông tin sản phẩm HiOD Oligo
                showOligoTypeInfo('HiODOligo.02');
                
                // Ẩn form nhập trình tự
                const sequenceEntry = $('#oligo-sequence-entry');
                if (sequenceEntry.length) {
                    sequenceEntry.hide();
                }
                
                // Ẩn field Probe cho các loại khác Taqman
                const probeSelect = $('#oligo-probe-select');
                if (probeSelect.length) {
                    probeSelect.hide();
                }
                
                // Cuộn đến form
                oligoForm[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('HiOD Oligo custom form displayed');
            } else {
                console.error('Custom form not found!');
            }
        } else if (oligoType === 'long') {
            // Xử lý riêng cho Long Oligo
            console.log('Long Oligo detected - showing custom form first');
            
            // Hiển thị form tùy chỉnh
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.show();
                
                // Cập nhật loại sản phẩm cho form
                oligoForm.attr('data-oligo-type', oligoType);
                
                // Hiển thị thông tin sản phẩm Long Oligo
                showOligoTypeInfo('LongOligo.02');
                
                // Ẩn form nhập trình tự
                const sequenceEntry = $('#oligo-sequence-entry');
                if (sequenceEntry.length) {
                    sequenceEntry.hide();
                }
                
                // Ẩn field Probe cho các loại khác Taqman
                const probeSelect = $('#oligo-probe-select');
                if (probeSelect.length) {
                    probeSelect.hide();
                }
                
                // Cuộn đến form
                oligoForm[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('Long Oligo custom form displayed');
            } else {
                console.error('Custom form not found!');
            }
        } else if (oligoType === 'gspga') {
            // Xử lý đặc biệt cho GSPGA (Oligo Screening Plate) - hiển thị tab riêng
            console.log('GSPGA (Oligo Screening Plate) detected - showing Genomic Plate tab');
            
            // Ẩn form tùy chỉnh nếu đang hiển thị
            const oligoForm = $('#oligo-custom-form');
            if (oligoForm.length) {
                oligoForm.hide();
            }
            
            // Hiển thị form nhập trình tự
            const sequenceEntry = $('#oligo-sequence-entry');
            if (sequenceEntry.length) {
                sequenceEntry.show();
                
                // Cập nhật loại sản phẩm cho form
                sequenceEntry.attr('data-oligo-type', 'genomic-plate');
                
                // Hiển thị thông tin sản phẩm GSPGA (Oligo Screening Plate)
                showOligoTypeInfo('GSPGA.01.02'); // Sử dụng GSPGA pricing
                
                // Hiển thị tabs navigation để có thể chuyển sang Excel/List
                const tabsNav = sequenceEntry.find('.oligo-tabs-nav');
                if (tabsNav.length) {
                    tabsNav.show();
                }
                
                // Ẩn tất cả tab contents
                const tabContents = sequenceEntry.find('.oligo-tab-pane');
                tabContents.removeClass('active').hide();
                
                // Hiển thị tab RIÊNG cho Oligo Screening Plate
                const genomicTab = sequenceEntry.find('#tab-content-genomic-plate');
                if (genomicTab.length) {
                    genomicTab.addClass('active').show();
                    console.log('Genomic Plate tab activated');
                } else {
                    console.error('Genomic Plate tab not found!');
                }
                
                // Cập nhật tab navigation để highlight tab "Thêm từng dòng"
                const tabLinks = sequenceEntry.find('.oligo-tab-link');
                tabLinks.removeClass('active');
                const singleTabLink = sequenceEntry.find('.oligo-tab-link[data-tab="single"]');
                if (singleTabLink.length) {
                    singleTabLink.addClass('active');
                }
                
                // Ẩn field Probe cho GSPGA (Oligo Screening Plate)
                const probeSelect = sequenceEntry.find('#oligo-probe-select');
                if (probeSelect.length) {
                    probeSelect.hide();
                }
                
                // Cuộn đến form
                sequenceEntry[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('GSPGA (Oligo Screening Plate): Genomic Plate form displayed');
            } else {
                console.error('Sequence entry form not found!');
            }
        } else {
            // Xử lý bình thường cho các loại Oligo khác
            const oligoForm = $('#oligo-custom-form');
            console.log('Oligo form found:', oligoForm.length);
            
            if (oligoForm.length) {
                oligoForm.show();
                
                // Cập nhật loại sản phẩm cho form
                oligoForm.attr('data-oligo-type', oligoType);

                // Cuộn đến form
                oligoForm[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                console.log('Oligo form displayed');
            } else {
                console.error('Oligo form not found!');
            }
        }
        return false; // Ngăn không cho event bubble lên
    });
    
    // Function hiển thị thông tin loại Oligo từ database
    function showOligoTypeInfo(oligoType) {
        const infoContainer = document.getElementById('oligo-type-info');
        if (!infoContainer) return;
        
        // Load pricing data from database
        const apiUrl = window.location.origin + '/api/oligo/pricing/settings';
        
        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data[oligoType]) {
                    const info = data.data[oligoType];
                    
                    const range = info.base_range || 'N/A';
                    const od = info.purity || 'N/A';
                    const purity = info.yield || 'N/A';
                    const time = info.tat || 'N/A';
                    const price = info.unit_price ? `${info.unit_price.toLocaleString()}₫/base` : 'N/A';
                    
                    infoContainer.innerHTML = `
                        <div style="background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 4px; padding: 10px; margin-top: 10px; font-size: 13px;">
                            <strong>📋 Thông tin ${oligoType}:</strong><br>
                            • Độ dài: ${range}<br>
                            • OD đảm bảo: ${od}<br>
                            • Độ tinh khiết: ${purity}<br>
                            • Thời gian: ${time}<br>
                            • Đơn giá: ${price}<br>
                            <strong>⏰ Lưu ý:</strong> Thời gian sản xuất chưa bao gồm thời gian giao hàng
                        </div>
                    `;
                    infoContainer.style.display = 'block';
                } else {
                    infoContainer.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Error loading pricing data:', error);
                infoContainer.style.display = 'none';
            });
    }
});

// Function to load Single Fluorescence options
function loadSingleFluorescenceOptions() {
    console.log('Loading Single Fluorescence options...');
    
    // Lấy dropdown cho Single Fluorescence
    const singleSelect = document.getElementById('oligo-5prime-fluor-select');
    console.log('Single Fluorescence dropdown found:', singleSelect);
    
    if (singleSelect) {
        // Load options từ database
        const timestamp = new Date().getTime();
        fetch(`/api/oligo/pricing/settings?t=${timestamp}`)
            .then(response => {
                console.log('API response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('API response data:', data);
                
                const sfBlock = data.success && data.data['single_fluor'] ? data.data['single_fluor'] : null;
                const sfFeeList = sfBlock && (
                    (sfBlock.extras && Array.isArray(sfBlock.extras.fee_list) && sfBlock.extras.fee_list.length)
                        ? sfBlock.extras.fee_list
                        : (Array.isArray(sfBlock.fee_list) && sfBlock.fee_list.length ? sfBlock.fee_list : null)
                );
                if (sfFeeList) {
                    console.log('Found Single Fluorescence data:', sfFeeList);
                    
                    // Clear existing options
                    singleSelect.innerHTML = `<option value="">${productDetailI18n.selectFluorescence}</option>`;
                    
                    // Add options from database
                    sfFeeList.forEach(item => {
                        if (!Array.isArray(item) || item.length < 2) return;
                        const [fluorescence, price] = item;
                        const p = Number(price);
                        const option = document.createElement('option');
                        option.value = String(fluorescence);
                        // Hiển thị cả tên và giá
                        option.textContent = `${fluorescence} - ${(Number.isFinite(p) ? p : 0).toLocaleString('vi-VN')} VND`;
                        singleSelect.appendChild(option);
                        console.log('Added option:', fluorescence, 'Price:', price);
                    });
                    
                    console.log('Single Fluorescence options loaded successfully');
                } else {
                    console.log('No Single Fluorescence data found in API response');
                    console.log('Available data keys:', Object.keys(data.data || {}));
                }
            })
            .catch(error => {
                console.error('Error loading Single Fluorescence options:', error);
            });
    } else {
        console.error('Single Fluorescence dropdown not found');
    }
}

// Function to load Endo-Exo options
function loadEndoExoOptions() {
    console.log('Loading Endo-Exo options...');
    
    // Lấy dropdown cho 5' modification
    const fiveSelect = document.getElementById('oligo-5prime-select');
    console.log('5\' modification dropdown found:', fiveSelect);
    
    // Lấy dropdown cho 3' modification
    const threeSelect = document.getElementById('oligo-3prime-select');
    console.log('3\' modification dropdown found:', threeSelect);
    
    if (fiveSelect || threeSelect) {
        // Load options từ database
        const timestamp = new Date().getTime();
        fetch(`/api/oligo/pricing/settings?t=${timestamp}`)
            .then(response => {
                console.log('API response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('API response data:', data);
                
                if (data.success && data.data['endo_exo'] && data.data['endo_exo'].extras) {
                    console.log('Found Endo-Exo data:', data.data['endo_exo'].extras);
                    
                    // Load 5' modification options
                    const mod5 = data.data['endo_exo'].extras && Array.isArray(data.data['endo_exo'].extras.mod5)
                        ? data.data['endo_exo'].extras.mod5 : [];
                    const mod3 = data.data['endo_exo'].extras && Array.isArray(data.data['endo_exo'].extras.mod3)
                        ? data.data['endo_exo'].extras.mod3 : [];
                    if (fiveSelect && mod5.length) {
                        console.log('Loading 5\' modification options:', mod5);
                        fiveSelect.innerHTML = `<option value="">${productDetailI18n.select5PrimeModification}</option>`;
                        mod5.forEach(item => {
                            if (!Array.isArray(item) || item.length < 3) return;
                            const [modification, description, price] = item;
                            const p = Number(price);
                            const option = document.createElement('option');
                            option.value = modification;
                            option.textContent = `${modification} - ${(Number.isFinite(p) ? p : 0).toLocaleString('vi-VN')} VND`;
                            fiveSelect.appendChild(option);
                            console.log('Added 5\' option:', modification, 'Price:', price);
                        });
                    }
                    
                    // Load 3' modification options
                    if (threeSelect && mod3.length) {
                        console.log('Loading 3\' modification options:', mod3);
                        threeSelect.innerHTML = `<option value="">${productDetailI18n.select3PrimeModification}</option>`;
                        mod3.forEach(item => {
                            if (!Array.isArray(item) || item.length < 3) return;
                            const [modification, description, price] = item;
                            const p = Number(price);
                            const option = document.createElement('option');
                            option.value = modification;
                            option.textContent = `${modification} - ${(Number.isFinite(p) ? p : 0).toLocaleString('vi-VN')} VND`;
                            threeSelect.appendChild(option);
                            console.log('Added 3\' option:', modification, 'Price:', price);
                        });
                    }
                    
                    console.log('Endo-Exo options loaded successfully');
                } else {
                    console.log('No Endo-Exo data found in API response');
                    console.log('Available data keys:', Object.keys(data.data || {}));
                }
            })
            .catch(error => {
                console.error('Error loading Endo-Exo options:', error);
            });
    } else {
        console.error('Endo-Exo dropdowns not found');
    }
}
</script>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/product/product/component/detail.blade.php ENDPATH**/ ?>