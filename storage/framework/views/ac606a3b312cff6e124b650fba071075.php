<div class="filter-content filter-minimize">
    <div class="filter-overlay">
        <div class="filter-close">
            <i class="fi fi-rs-cross"></i>
        </div>
        <div class="filter-content-container">
            
            <?php if(!is_null($filters)): ?>
                <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $catName = $val->languages->first()->pivot->name;
                    if(is_null($val->attributes) || count($val->attributes) == 0) continue;
                ?>
                <div class="filter-item">
                    <div class="filter-heading"><?php echo e($catName); ?></div>
                    <?php if(count($val->attributes)): ?>
                    <div class="filter-body">
                        <?php $__currentLoopData = $val->attributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $attributeName = $item->languages->first()->pivot->name;
                            $id = $item->id;
                        ?>
                        <div class="filter-choose">
                            <input 
                                type="checkbox" 
                                id="attribute-<?php echo e($id); ?>" 
                                class="input-checkbox filtering filterAttribute"
                                value="<?php echo e($id); ?>"
                                data-group= "<?php echo e($val->id); ?>"
                            >
                            <label for="attribute-<?php echo e($id); ?>"><?php echo e($attributeName); ?></label>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
            <div class="filter-item filter-price slider-box">
                <div class="filter-heading" for="priceRange"><?php echo e(__('messages.product_filter.filter_by_price')); ?>:</div>
                <div class="filter-price-content">
                    <input type="text" id="priceRange" readonly="" class="uk-hidden">
                    <div id="price-range" class="slider ui-slider ui-slider-horizontal ui-widget ui-widget-content ui-corner-all"><div class="ui-slider-range ui-widget-header ui-corner-all" style="left: 0%; width: 100%;"></div><span class="ui-slider-handle ui-state-default ui-corner-all" tabindex="0" style="left: 0%;"></span><span class="ui-slider-handle ui-state-default ui-corner-all" tabindex="0" style="left: 100%;"></span></div>
                </div>
                <div class="filter-input-value mt5">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <input type="text" class="min-value input-value" value="0đ">
                        <input type="text" class="max-value input-value" value="20.000.000đ">
                    </div>
                </div>
            </div>

            
            <div class="filter-input-value-mobile mt5">
                <div class="filter-heading" for="priceRange"><?php echo e(__('messages.product_filter.filter_by_price')); ?>:</div>
                <a type="text" class="input-value" data-from="0" data-to="499.999"><?php echo e(__('messages.product_filter.under_500k')); ?></a>
                <a type="text" class="input-value" data-from="500.000" data-to="1.000.000"><?php echo e(__('messages.product_filter.from_500k_to_1m')); ?></a>
                <a type="text" class="input-value" data-from="1.000.000" data-to="2.000.000"><?php echo e(__('messages.product_filter.from_1m_to_2m')); ?></a>
                <a type="text" class="input-value" data-from="2.000.000" data-to="4.000.000"><?php echo e(__('messages.product_filter.from_2m_to_4m')); ?></a>
                <a type="text" class="input-value" data-from="4.000.000" data-to="7.000.000"><?php echo e(__('messages.product_filter.from_4m_to_7m')); ?></a>
                <a type="text" class="input-value" data-from="7.000.000" data-to="13.000.000"><?php echo e(__('messages.product_filter.from_7m_to_13m')); ?></a>
                <a type="text" class="input-value" data-from="13.000.000" data-to="20.000.000"><?php echo e(__('messages.product_filter.from_13m_to_20m')); ?></a>
            </div>

            <?php if(!is_null($filters)): ?>
                <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $catName = $val->languages->first()->pivot->name;
                    if(is_null($val->attributes) || count($val->attributes) == 0) continue;
                ?>
                <div class="filter-input-value-mobile">
                    <div class="filter-heading"><?php echo e($catName); ?></div>
                    <?php if(count($val->attributes)): ?>
                    
                    <div class="filter-body" style="margin-left: 20px">
                        <?php $__currentLoopData = $val->attributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $attributeName = $item->languages->first()->pivot->name;
                            $id = $item->id;
                        ?>
                        <div class="filter-choose">
                            <input
                                type="checkbox" 
                                id="attribute-<?php echo e($id); ?>" 
                                class="input-checkbox filtering filterAttribute"
                                value="<?php echo e($id); ?>"
                                data-group= "<?php echo e($val->id); ?>"
                            >
                            <label for="attribute-<?php echo e($id); ?>"><?php echo e($attributeName); ?></label>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>



            
            <div class="filter-review">
                <div class="filter-heading"><?php echo e(__('messages.product_filter.filter_by_rating')); ?></div>
                <div class="filter-choose uk-flex uk-flex-middle">
                    <input id="input-rate-5" type="checkbox" name="rate[]" value="5" class="input-checkbox filtering">
                    <label for="input-rate-5 uk-flex uk-flex-middle">
                        <div class="filter-star">
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                        </div>
                    </label>
                    <span class="totalProduct ml5 mb5">(5)</span>
                </div>
                <div class="filter-choose uk-flex uk-flex-middle">
                    <input id="input-rate-5" type="checkbox" name="rate[]" value="4" class="input-checkbox filtering">
                    <label for="input-rate-5 uk-flex uk-flex-middle">
                        <div class="filter-star">
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                        </div>
                    </label>
                    <span class="totalProduct ml5 mb5">(4)</span>
                </div>
                <div class="filter-choose uk-flex uk-flex-middle">
                    <input id="input-rate-5" type="checkbox" name="rate[]" value="3" class="input-checkbox filtering">
                    <label for="input-rate-5 uk-flex uk-flex-middle">
                        <div class="filter-star">
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                        </div>
                    </label>
                    <span class="totalProduct ml5 mb5">(3)</span>
                </div>
                <div class="filter-choose uk-flex uk-flex-middle">
                    <input id="input-rate-5" type="checkbox" name="rate[]" value="2" class="input-checkbox filtering">
                    <label for="input-rate-5 uk-flex uk-flex-middle">
                        <div class="filter-star">
                            <i class="fi-rs-star"></i>
                            <i class="fi-rs-star"></i>
                        </div>
                    </label>
                    <span class="totalProduct ml5 mb5">(2)</span>
                </div>
                <div class="filter-choose uk-flex uk-flex-middle">
                    <input id="input-rate-5" type="checkbox" name="rate[]" value="1" class="input-checkbox filtering">
                    <label for="input-rate-5 uk-flex uk-flex-middle">
                        <div class="filter-star">
                            <i class="fi-rs-star"></i>
                        </div>
                    </label>
                    <span class="totalProduct ml5 mb5">(1)</span>
                </div>
            </div>

            
        </div>
    </div>
</div>

<input type="hidden" class="product_catalogue_id" value="<?php echo e($productCatalogue->id); ?>"><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/product/catalogue/component/filterContent.blade.php ENDPATH**/ ?>