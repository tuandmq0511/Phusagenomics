<?php $__env->startSection('content'); ?>
    <div class="product-catalogue page-wrapper" main-content>
        <?php echo $__env->make('frontend.component.breadcrumb', ['model' => $productCatalogue, 'breadcrumb' => $breadcrumb], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        
        
        <?php if(isset($isGuest) && $isGuest): ?>
            <div class="uk-container uk-container-center mt20">
                <div class="guest-notice-banner">
                    <div class="notice-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="notice-content">
                        <h3 class="notice-title"><?php echo e(__('messages.common.not_logged_in')); ?></h3>
                        <p class="notice-text"><?php echo e(__('messages.common.login_to_view_price')); ?></p>
                    </div>
                    <div class="notice-actions">
                        <a href="<?php echo e(route('fe.auth.login.template')); ?>" class="notice-btn btn-login">
                            <i class="fas fa-sign-in-alt"></i>
                            <?php echo e(__('messages.auth.login')); ?>

                        </a>
                        <a href="<?php echo e(route('customer.register')); ?>" class="notice-btn btn-register">
                            <i class="fas fa-user-plus"></i>
                            <?php echo e(__('messages.auth.register')); ?>

                        </a>
                    </div>
                    <button class="notice-close" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="uk-container uk-container-center mt20">
           
            <div class="panel-body">
                <div class="uk-grid uk-grid-medium">
                    <div class="uk-width-large-1-4 uk-hidden-small">
                        <div class="aside">
                            <?php if(isset($widgets['categories']) && isset($widgets['categories']->object) && count($widgets['categories']->object) > 0): ?>
                            <div class="aside-category">
                                <div class="aside-heading"><?php echo e(__('messages.product_catalogue.product_categories')); ?></div>
                                <div class="aside-body">
                                    <ul class="category-tree uk-list uk-clearfix">
                                        <?php
                                            // Repository đã sắp xếp theo order ASC, sau đó lft ASC
                                            // Nhưng khi nhóm theo parent_id, cần sắp xếp lại để đảm bảo thứ tự đúng
                                            $sortedCategories = $widgets['categories']->object->sortBy([
                                                function($category) {
                                                    return [$category->order ?? 0, $category->lft ?? 0];
                                                }
                                            ]);
                                            
                                            // Nhóm categories theo parent_id để tạo cấu trúc tree
                                            $categoryTree = [];
                                            foreach($sortedCategories as $category) {
                                                $parentId = $category->parent_id ?? 0;
                                                if(!isset($categoryTree[$parentId])) {
                                                    $categoryTree[$parentId] = [];
                                                }
                                                $categoryTree[$parentId][] = $category;
                                            }
                                            
                                            // Sắp xếp lại từng nhóm trong categoryTree theo order, sau đó lft
                                            foreach($categoryTree as $parentId => &$categories) {
                                                usort($categories, function($a, $b) {
                                                    $orderA = $a->order ?? 0;
                                                    $orderB = $b->order ?? 0;
                                                    if ($orderA != $orderB) {
                                                        return $orderA <=> $orderB;
                                                    }
                                                    return ($a->lft ?? 0) <=> ($b->lft ?? 0);
                                                });
                                            }
                                            unset($categories);
                                        ?>
                                        <?php
                                            $currentLanguageId = getCurrentLanguageId();
                                        ?>
                                        <?php $__currentLoopData = $categoryTree[0] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category1): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $categoryLanguage1 = $category1->languages->where('id', $currentLanguageId)->first() ?: $category1->languages->first();
                                            if($categoryLanguage1 && isset($categoryLanguage1->pivot)){
                                                $name1 = $categoryLanguage1->pivot->name ?? '';
                                                $canonical1 = isset($categoryLanguage1->pivot->canonical) ? write_url($categoryLanguage1->pivot->canonical) : '#';
                                            } else {
                                                $name1 = '';
                                                $canonical1 = '#';
                                            }
                                            if(empty($name1)) continue;
                                            
                                            $categoryId1 = isset($category1->id) ? $category1->id : uniqid('cat-');
                                            $hasChildren1 = isset($categoryTree[$categoryId1]) && !empty($categoryTree[$categoryId1]);
                                        ?>
                                        <li class="category-item category-level-1" 
                                            data-level="1" 
                                            data-id="<?php echo e($categoryId1); ?>"
                                            data-parent-id="0">
                                            <div class="category-link-wrapper">
                                                <a href="<?php echo e($canonical1); ?>" 
                                                   class="category-link <?php echo e($hasChildren1 ? 'has-children' : ''); ?>" 
                                                   title="<?php echo e($name1); ?>">
                                                    <?php echo e($name1); ?>

                                                </a>
                                            </div>
                                            
                                            <?php if($hasChildren1): ?>
                                                <ul class="category-children category-level-2">
                                                    <?php $__currentLoopData = $categoryTree[$categoryId1] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category2): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php
                                                        $categoryLanguage2 = $category2->languages->where('id', $currentLanguageId)->first() ?: $category2->languages->first();
                                                        if($categoryLanguage2 && isset($categoryLanguage2->pivot)){
                                                            $name2 = $categoryLanguage2->pivot->name ?? '';
                                                            $canonical2 = isset($categoryLanguage2->pivot->canonical) ? write_url($categoryLanguage2->pivot->canonical) : '#';
                                                        } else {
                                                            $name2 = '';
                                                            $canonical2 = '#';
                                                        }
                                                        if(empty($name2)) continue;
                                                        
                                                        $categoryId2 = isset($category2->id) ? $category2->id : uniqid('cat-');
                                                        $hasChildren3 = isset($categoryTree[$categoryId2]) && !empty($categoryTree[$categoryId2]);
                                                    ?>
                                                    <li class="category-item category-level-2 <?php echo e($hasChildren3 ? 'has-deep-children' : ''); ?>" 
                                                        data-level="2" 
                                                        data-id="<?php echo e($categoryId2); ?>"
                                                        data-parent-id="<?php echo e($categoryId1); ?>">
                                                        <div class="category-link-wrapper">
                                                            <a href="<?php echo e($canonical2); ?>" 
                                                               class="category-link" 
                                                               title="<?php echo e($name2); ?>">
                                                                <?php echo e($name2); ?>

                                                                <?php if($hasChildren3): ?>
                                                                    <i class="fas fa-chevron-right hover-indicator"></i>
                                                                <?php endif; ?>
                                                            </a>
                                                            
                                                            <?php if($hasChildren3): ?>
                                                                <div class="category-hover-menu">
                                                                    <ul class="category-hover-list">
                                                                        <?php $__currentLoopData = $categoryTree[$categoryId2] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category3): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                        <?php
                                                                            $categoryLanguage3 = $category3->languages->where('id', $currentLanguageId)->first() ?: $category3->languages->first();
                                                                            if($categoryLanguage3 && isset($categoryLanguage3->pivot)){
                                                                                $name3 = $categoryLanguage3->pivot->name ?? '';
                                                                                $canonical3 = isset($categoryLanguage3->pivot->canonical) ? write_url($categoryLanguage3->pivot->canonical) : '#';
                                                                            } else {
                                                                                $name3 = '';
                                                                                $canonical3 = '#';
                                                                            }
                                                                            if(empty($name3)) continue;
                                                                            
                                                                            $categoryId3 = isset($category3->id) ? $category3->id : uniqid('cat-');
                                                                            $hasChildren4 = isset($categoryTree[$categoryId3]) && !empty($categoryTree[$categoryId3]);
                                                                        ?>
                                                                        <li class="category-hover-item<?php echo e($hasChildren4 ? ' has-children' : ''); ?>">
                                                                            <a href="<?php echo e($canonical3); ?>" class="category-hover-link" title="<?php echo e($name3); ?>">
                                                                                <?php echo e($name3); ?>

                                                                                <?php if($hasChildren4): ?>
                                                                                    <i class="fas fa-chevron-right hover-arrow"></i>
                                                                                <?php endif; ?>
                                                                            </a>
                                                                            <?php if($hasChildren4): ?>
                                                                                <ul class="category-hover-submenu">
                                                                                    <?php $__currentLoopData = $categoryTree[$categoryId3] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category4): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                                    <?php
                                                                                        $categoryLanguage4 = $category4->languages->where('id', $currentLanguageId)->first() ?: $category4->languages->first();
                                                                                        if($categoryLanguage4 && isset($categoryLanguage4->pivot)){
                                                                                            $name4 = $categoryLanguage4->pivot->name ?? '';
                                                                                            $canonical4 = isset($categoryLanguage4->pivot->canonical) ? write_url($categoryLanguage4->pivot->canonical) : '#';
                                                                                        } else {
                                                                                            $name4 = '';
                                                                                            $canonical4 = '#';
                                                                                        }
                                                                                        if(empty($name4)) continue;
                                                                                    ?>
                                                                                    <li>
                                                                                        <a href="<?php echo e($canonical4); ?>" class="category-hover-sublink" title="<?php echo e($name4); ?>">
                                                                                            <?php echo e($name4); ?>

                                                                                        </a>
                                                                                    </li>
                                                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                                </ul>
                                                                            <?php endif; ?>
                                                                        </li>
                                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                    </ul>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </li>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if(isset($widgets['products-hl']) && isset($widgets['products-hl']->object) && count($widgets['products-hl']->object) > 0): ?>
                            <div class="aside-category aside-product mt20">
                                <div class="aside-heading"><?php echo e(__('messages.product_catalogue.featured_products')); ?></div>
                                <div class="aside-body">
                                    <?php $__currentLoopData = $widgets['products-hl']->object; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $productLanguage = $product->languages->where('id', $currentLanguageId)->first() ?: $product->languages->first();
                                        if($productLanguage && isset($productLanguage->pivot)){
                                            $name = $productLanguage->pivot->name ?? '';
                                            $canonical = isset($productLanguage->pivot->canonical) ? write_url($productLanguage->pivot->canonical) : '#';
                                        } else {
                                            $name = '';
                                            $canonical = '#';
                                        }
                                        $image  = $product->image;
                                        $price = getPrice($product);
                                    ?>
                                    <div class="aside-product uk-clearfix">
                                        <a href="<?php echo e($canonical); ?>" class="image img-cover"><img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>"></a>
                                        <div class="info">
                                            <h3 class="title"><a href="<?php echo e($canonical); ?>" title="<?php echo e($name); ?>"><?php echo e($name); ?></a></h3>
                                            <?php echo $price['html']; ?>

                                        </div>
                                    </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                            <?php endif; ?>

                        </div>
                    </div>
                    <div class="uk-width-large-3-4">
                        <div class="wrapper ">
                            <div class="uk-flex uk-flex-middle uk-flex-space-between mb20">
                                <?php
                                    $catalogueName = $productCatalogue->name ?? '';
                                    if (empty($catalogueName)) {
                                        $catalogueLanguage = $productCatalogue->languages->where('id', $currentLanguageId)->first() ?: $productCatalogue->languages->first();
                                        $catalogueName = ($catalogueLanguage && isset($catalogueLanguage->pivot)) ? ($catalogueLanguage->pivot->name ?? '') : '';
                                    }
                                ?>
                                <h1 class="heading-2"><span><?php echo e($catalogueName); ?></span></h1>
                                
                            </div>
                            <?php echo $__env->make('frontend.product.catalogue.component.filterContent', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                            <?php if(!is_null($products)): ?>
                                <div class="product-list">
                                    <div class="uk-grid uk-grid-medium product-grid-3cols">
                                        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <div class="uk-width-1-2 uk-width-small-1-2 uk-width-medium-1-3 uk-width-large-1-3 mb20">
                                                <?php echo $__env->make('frontend.component.product-item', ['product' => $product], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>

                                <div class="uk-flex uk-flex-right">
                                    <?php echo $__env->make('frontend.component.pagination', ['model' => $products], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                </div>
                            <?php endif; ?>
                            <?php
                                $catalogueDescription = $productCatalogue->description ?? '';
                                if (empty($catalogueDescription)) {
                                    $catalogueLanguage = $productCatalogue->languages->where('id', $currentLanguageId)->first() ?: $productCatalogue->languages->first();
                                    $catalogueDescription = ($catalogueLanguage && isset($catalogueLanguage->pivot)) ? ($catalogueLanguage->pivot->description ?? '') : '';
                                }
                            ?>
                            <?php if(!empty($catalogueDescription)): ?>
                                <div class="product-catalogue-description">
                                    <?php echo $catalogueDescription; ?>

                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('css'); ?>
<style>
    /* Guest Notice Banner */
    .guest-notice-banner {
        background: linear-gradient(135deg, rgba(13, 12, 85, 0.95), rgba(114, 172, 214, 0.95));
        border-radius: 12px;
        padding: 16px 24px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(13, 12, 85, 0.2);
        display: flex;
        align-items: center;
        gap: 20px;
        position: relative;
        overflow: hidden;
        animation: slideDown 0.5s ease-out;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .guest-notice-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #F4763E, #ffa366, #F4763E);
    }

    .notice-icon {
        font-size: 36px;
        color: #F4763E;
        flex-shrink: 0;
        animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
    }

    .notice-content {
        flex: 1;
        color: white;
    }

    .notice-title {
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 4px 0;
        color: white;
    }

    .notice-text {
        font-size: 14px;
        margin: 0;
        opacity: 0.95;
        line-height: 1.4;
    }

    .notice-actions {
        display: flex;
        gap: 12px;
        flex-shrink: 0;
    }

    .notice-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
    }

    .btn-login {
        background: white;
        color: #0D0C55;
        box-shadow: 0 4px 12px rgba(255, 255, 255, 0.2);
    }

    .btn-login:hover {
        background: #F4763E;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(244, 118, 62, 0.3);
    }

    .btn-register {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 2px solid white;
    }

    .btn-register:hover {
        background: white;
        color: #0D0C55;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(255, 255, 255, 0.3);
    }

    .notice-close {
        position: absolute;
        top: 16px;
        right: 16px;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        font-size: 16px;
    }

    .notice-close:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: rotate(90deg);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .guest-notice-banner {
            flex-direction: column;
            padding: 20px;
            text-align: center;
        }

        .notice-icon {
            font-size: 36px;
        }

        .notice-title {
            font-size: 18px;
        }

        .notice-text {
            font-size: 14px;
        }

        .notice-actions {
            flex-direction: column;
            width: 100%;
        }

        .notice-btn {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .guest-notice-banner {
            padding: 16px;
        }

        .notice-icon {
            font-size: 32px;
        }

        .notice-btn {
            padding: 10px 20px;
            font-size: 14px;
        }

        .notice-close {
            top: 12px;
            right: 12px;
            width: 28px;
            height: 28px;
        }
    }

    /* Product Grid 3 Columns Layout */
    .product-grid-3cols {
        margin-left: -15px;
        margin-right: -15px;
    }

    .product-grid-3cols > div {
        padding-left: 15px;
        padding-right: 15px;
    }

    .product-list .product-item {
        height: 100%;
        display: flex;
        flex-direction: column;
        background: #f5f5f5;
        transition: all 0.3s ease;
    }

    .product-list .product-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .product-list .product-item .image {
        height: 240px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        border-radius: 5px 5px 0 0;
    }

    .product-list .product-item .image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 10px;
        transition: transform 0.3s ease;
    }

    .product-list .product-item:hover .image img {
        transform: scale(1.05);
    }

    .product-list .product-item .info {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 15px;
    }

    .product-list .product-item .title {
        min-height: 40px;
        max-height: 40px;
        overflow: hidden;
        margin-bottom: 5px;
        line-height: 1.3;
    }

    .product-list .product-item .title > * {
        font-size: 16px;
        color: #000;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .product-list .product-item .product-group {
        margin-top: 0;
    }

    .product-list .product-item .product-group .price {
        margin-top: 0 !important;
    }

    .product-list .product-item .price-sale {
        color: #00319a;
        font-weight: 700;
        font-size: 16px;
    }

    /* Responsive adjustments */
    @media (max-width: 960px) {
        .product-list .product-item .image {
            height: 220px;
        }
    }

    @media (max-width: 640px) {
        .product-list .product-item .image {
            height: 180px;
        }

        .product-list .product-item .title {
            min-height: 32px;
            max-height: 32px;
        }

        .product-list .product-item .title > * {
            font-size: 14px;
        }
    }

    /* Category Tree Styles */
    .category-tree {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .category-item {
        margin: 0;
        padding: 0;
        list-style: none;
        position: relative;
    }

    .category-link-wrapper {
        display: flex;
        align-items: center;
        position: relative;
        overflow: visible;
    }

    .category-item.category-level-2 {
        overflow: visible;
    }

    .category-link {
        flex: 1;
        display: block;
        padding: 8px 12px;
        text-decoration: none;
        color: #333;
        border-radius: 4px;
        transition: all 0.3s ease;
        font-size: 14px;
        line-height: 1.4;
    }

    .category-link:hover {
        background-color: #f0f8ff;
        color: #0066cc;
        padding-left: 16px;
    }

    /* Căn chỉnh dấu > khi có children */
    .category-item.has-deep-children .category-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .category-item.has-deep-children .category-link:hover {
        padding-left: 16px;
    }

    .category-item[data-level="1"] > .category-link-wrapper > .category-link {
        font-weight: 600;
        color: #0D0C55;
    }

    .category-children {
        list-style: none;
        padding: 0;
        margin: 0;
        margin-left: 20px;
        margin-top: 2px;
        position: relative;
    }

    .category-level-2 .category-link {
        font-size: 13px;
        padding-left: 0;
    }

    /* Hover indicator cho cấp 2 có children */
    .hover-indicator {
        font-size: 10px;
        color: #999;
        margin-left: auto;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }

    .category-item.has-deep-children:hover .hover-indicator {
        transform: translateX(4px);
        color: #0066cc;
    }

    /* Hover menu cho cấp 3+ */
    .category-hover-menu {
        position: absolute;
        left: 100%;
        top: 0;
        background: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        border-radius: 6px;
        padding: 4px 0;
        min-width: 200px;
        max-width: 300px;
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transform: translateX(0);
        transition: all 0.2s ease;
        pointer-events: none;
        margin-left: -100px;
    }

    .category-item.category-level-2.has-deep-children:hover .category-hover-menu {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
        pointer-events: all;
    }

    /* Đảm bảo hover menu không bị overflow */
    .category-link-wrapper {
        overflow: visible;
    }

    .category-hover-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .category-hover-item {
        position: relative;
        margin: 0;
    }

    .category-hover-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 16px;
        text-decoration: none;
        color: #333;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .category-hover-link:hover {
        background-color: #f0f8ff;
        color: #0066cc;
        padding-left: 20px;
    }

    .category-hover-item.has-children > .category-hover-link .hover-arrow {
        font-size: 10px;
        color: #999;
        transition: transform 0.2s ease;
    }

    .category-hover-item.has-children:hover > .category-hover-link .hover-arrow {
        transform: translateX(4px);
    }

    .category-hover-submenu {
        position: absolute;
        left: 100%;
        top: 0;
        background: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        border-radius: 6px;
        padding: 4px 0;
        min-width: 180px;
        list-style: none;
        opacity: 0;
        visibility: hidden;
        transform: translateX(0);
        transition: all 0.2s ease;
        pointer-events: none;
        z-index: 1001;
        margin-left: -100px;
    }

    .category-hover-item.has-children:hover > .category-hover-submenu {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
        pointer-events: all;
    }

    .category-hover-sublink {
        display: block;
        padding: 8px 16px;
        text-decoration: none;
        color: #666;
        font-size: 13px;
        transition: all 0.2s ease;
    }

    .category-hover-sublink:hover {
        background-color: #f0f8ff;
        color: #0066cc;
        padding-left: 20px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .category-link {
            font-size: 13px;
            padding: 6px 10px;
        }

        .category-children {
            margin-left: 15px;
        }

        /* Trên mobile, ẩn hover menu */
        .category-hover-menu {
            display: none;
        }
    }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Giữ hover menu mở khi hover vào menu
    const hoverMenus = document.querySelectorAll('.category-hover-menu');
    hoverMenus.forEach(menu => {
        const parentItem = menu.closest('.category-item.category-level-2');
        if (parentItem) {
            parentItem.addEventListener('mouseenter', function() {
                menu.style.opacity = '1';
                menu.style.visibility = 'visible';
                menu.style.transform = 'translateX(0)';
                menu.style.pointerEvents = 'all';
            });
            
            parentItem.addEventListener('mouseleave', function() {
                menu.style.opacity = '0';
                menu.style.visibility = 'hidden';
                menu.style.transform = 'translateX(0)';
                menu.style.pointerEvents = 'none';
            });

    // Giữ hover menu mở khi hover vào chính menu đó
    hoverMenus.forEach(menu => {
        menu.addEventListener('mouseenter', function() {
            this.style.opacity = '1';
            this.style.visibility = 'visible';
            this.style.transform = 'translateX(0)';
            this.style.pointerEvents = 'all';
        });
        
        menu.addEventListener('mouseleave', function() {
            this.style.opacity = '0';
            this.style.visibility = 'hidden';
            this.style.transform = 'translateX(0)';
            this.style.pointerEvents = 'none';
        });
    });
        }
    });
});
</script>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('frontend.homepage.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/product/catalogue/index.blade.php ENDPATH**/ ?>