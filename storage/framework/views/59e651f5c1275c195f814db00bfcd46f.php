<?php
    // Chỉ lấy parent reviews đã được duyệt (không tính replies)
    $parentReviews = $model->reviews()
        ->where('publish', 1)
        ->where('parent_id', 0)
        ->where('reviewable_type', $reviewable ?? 'App\\Models\\Product')
        ->where('reviewable_id', $model->id);
    
    // Chỉ tính reviews có score > 0 (loại trừ replies có score = 0)
    $reviewsWithScore = $parentReviews->where('score', '>', 0);
    
    $totalReviews = $parentReviews->count();
    $avgScore = $reviewsWithScore->count() > 0 ? $reviewsWithScore->avg('score') : 0;
    $totalRate = number_format($avgScore, 1);
    $starPercent = ($avgScore > 0) ? ($avgScore / 5 * 100) : 0;

    $fiveStar = $parentReviews->where('score', 5)->count();
?>
<div class="review-container">
    <div class="panel-head">
       <h2 class="review-heading"><?php echo e(__('messages.product_review.product_reviews')); ?></h2>
       <div class="review-statistic">
            <div class="uk-grid uk-grid-medium uk-flex uk-flex-middle">
                <div class="uk-width-large-1-3">
                    <div class="review-averate review-item">
                        <div class="title"><?php echo e(__('messages.product_review.average_rating')); ?></div>
                        <div class="score"><?php echo e($totalRate); ?>/5</div>
                        <div class="star-rating">
                            <div class="stars" style="--star-width: <?php echo e($starPercent); ?>%"></div>
                        </div>
                        <div class="total-rate"><?php echo e($totalReviews); ?> <?php echo e(__('messages.product_review.reviews')); ?></div>
                    </div>
                </div>
                <div class="uk-width-large-1-3">
                    <div class="progress-block review-item">
                        <?php for($i = 5; $i >= 1; $i--): ?>
                        <?php
                            // Chỉ đếm parent reviews theo từng sao (không tính replies)
                            $countStar = $model->reviews()
                                ->where('publish', 1)
                                ->where('parent_id', 0)
                                ->where('reviewable_type', $reviewable ?? 'App\\Models\\Product')
                                ->where('reviewable_id', $model->id)
                                ->where('score', $i)
                                ->count();
                            $starPercent = ($totalReviews > 0 && $countStar > 0) ? $countStar / $totalReviews * 100 : 0;
                        ?>
                        <div class="progress-item">
                            <div class="uk-flex uk-flex-middle">
                                <span class="text"><?php echo e($i); ?></span>
                                <i class="fa fa-star"></i>
                                <div class="uk-progress">
                                    <div class="uk-progress-bar" style="width: <?php echo e($starPercent); ?>%"></div>
                                </div>
                                <span class="text"><?php echo e($countStar); ?></span>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="uk-width-large-1-3">
                    <div class="review-action review-item">
                        <div class="text"><?php echo e(__('messages.product_review.have_you_used_this_product')); ?></div>
                        <button class="btn btn-review" data-uk-modal="{target:'#review'}"><?php echo e(__('messages.product_review.submit_review')); ?></button>
                    </div>
                </div>
            </div>
       </div>
    </div>
    <div class="panel-body">
        <div class="review-filter">
            <div class="uk-flex uk-flex-middle">
                <span class="filter-text"><?php echo e(__('messages.product_review.filter_by')); ?>: </span>
                <div class="filter-item">
                    <span><?php echo e(__('messages.product_review.verified_purchase')); ?></span>
                    <span>5 <?php echo e(__('messages.product_review.stars')); ?></span>
                    <span>4 <?php echo e(__('messages.product_review.stars')); ?></span>
                    <span>3 <?php echo e(__('messages.product_review.stars')); ?></span>
                    <span>2 <?php echo e(__('messages.product_review.stars')); ?></span>
                    <span>1 <?php echo e(__('messages.product_review.star')); ?></span>
                </div>
            </div>
        </div>
        <div class="review-wrapper">
            <?php if(!is_null($model->reviews)): ?>
                <?php
                    // Lấy tất cả reviews đã duyệt, sắp xếp theo lft để giữ nested structure
                    $allReviews = $model->reviews()
                        ->where('publish', 1)
                        ->where('reviewable_type', $reviewable ?? 'App\\Models\\Product')
                        ->where('reviewable_id', $model->id)
                        ->orderBy('lft', 'asc')
                        ->get();
                    
                    // Chỉ lấy parent reviews (parent_id = 0)
                    $parentReviews = $allReviews->where('parent_id', 0);
                ?>
                <?php $__currentLoopData = $parentReviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $review): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $avatar = getReviewName($review->fullname);
                    $name = $review->fullname;
                    $email = $review->email;
                    $phone = $review->phone;
                    $description = $review->description;
                    $rating = $review->score ? generateStar($review->score) : '';
                    $created_at = convertDateTime($review->created_at);
                    
                    // Lấy replies của review này (parent_id = review->id)
                    $replies = $allReviews->where('parent_id', $review->id);
                ?>
                <div class="review-block-item" data-review-id="<?php echo e($review->id); ?>">
                    <div class="review-general uk-clearfix">
                        <div class="review-avatar">
                            <span class="shae"><?php echo e($avatar); ?></span>
                        </div>
                        <div class="review-content-block">
                            <div class="review-content">
                                <div class="name uk-flex uk-flex-middle">
                                    <span><?php echo e($name); ?></span>
                                </div>
                                <?php if($rating): ?>
                                <?php echo $rating; ?>

                                <?php endif; ?>
                                <div class="description">
                                    <?php echo e($description); ?>

                                </div>
                                <div class="review-toolbox">
                                    <div class="uk-flex uk-flex-middle">
                                        <div class="created_at"><?php echo e(__('messages.product_review.date')); ?> <?php echo e($created_at); ?></div>
                                        <div class="review-reply" data-review-id="<?php echo e($review->id); ?>" data-uk-modal="{target:'#review-reply'}">
                                            <?php echo e(__('messages.product_review.reply')); ?>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php if($replies->count() > 0): ?>
                        <?php $__currentLoopData = $replies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reply): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $replyAvatar = getReviewName($reply->fullname);
                            $replyName = $reply->fullname;
                            $replyDescription = $reply->description;
                            $replyCreatedAt = convertDateTime($reply->created_at);
                        ?>
                        <div class="review-block-item uk-clearfix reply-block" style="margin-left: 60px; margin-top: 15px;">
                            <div class="review-avatar">
                                <span class="shae"><?php echo e($replyAvatar); ?></span>
                            </div>
                            <div class="review-content-block">
                                <div class="review-content">
                                    <div class="name uk-flex uk-flex-middle">
                                        <span><?php echo e($replyName); ?></span>
                                    </div>
                                    <div class="description">
                                        <?php echo e($replyDescription); ?>

                                    </div>
                                    <div class="review-toolbox">
                                        <div class="uk-flex uk-flex-middle">
                                            <div class="created_at"><?php echo e(__('messages.product_review.date')); ?> <?php echo e($replyCreatedAt); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="review" class="uk-modal">
    <div class="uk-modal-dialog">
        <a class="uk-modal-close uk-close"></a>
        <div class="review-popup-wrapper">
            <div class="panel-head"><?php echo e(__('messages.product_review.product_reviews')); ?></div>
            <div class="panel-body">
                <div class="product-preview">
                    <span class="image img-scaledown"><img src="<?php echo e(image($model->image)); ?>" alt="<?php echo e($model->name); ?>"></span>
                    <div class="product-title uk-text-center"><?php echo e($model->name); ?></div>
                    <div class="popup-rating uk-clearfix uk-text-center">
                        <div class="rate uk-clearfix ">
                            <input type="radio" id="star5" name="rate" class="rate" value="5" />
                            <label for="star5" title="<?php echo e(__('messages.product_review.excellent')); ?>">5 <?php echo e(__('messages.product_review.stars')); ?></label>
                            <input type="radio" id="star4" name="rate" class="rate" value="4" />
                            <label for="star4" title="<?php echo e(__('messages.product_review.satisfied')); ?>">4 <?php echo e(__('messages.product_review.stars')); ?></label>
                            <input type="radio" id="star3" name="rate" class="rate" value="3" />
                            <label for="star3" title="<?php echo e(__('messages.product_review.average')); ?>">3 <?php echo e(__('messages.product_review.stars')); ?></label>
                            <input type="radio" id="star2" name="rate" class="rate" value="2" />
                            <label for="star2" title="<?php echo e(__('messages.product_review.acceptable')); ?>">2 <?php echo e(__('messages.product_review.stars')); ?></label>
                            <input type="radio" id="star1" name="rate" class="rate" value="1" />
                            <label for="star1" title="<?php echo e(__('messages.product_review.dislike')); ?>">1 <?php echo e(__('messages.product_review.star')); ?></label>
                        </div>
                        <div class="rate-text uk-hidden">
                            <?php echo e(__('messages.product_review.dislike')); ?>

                        </div>
                    </div>
                    <div class="review-form">
                        <div action="" class="uk-form form">
                            <div class="form-row">
                                <textarea name="" id="" class="review-textarea" placeholder="<?php echo e(__('messages.product_review.share_your_experience')); ?>"></textarea>
                            </div>
                            <div class="form-row">
                                <div class="uk-flex uk-flex-middle">
                                    <div class="gender-item uk-flex uk-flex-middle">
                                        <input type="radio" name="gender" class="gender" value="Nam" id="male">
                                        <label for="male"><?php echo e(__('messages.product_review.male')); ?></label>
                                    </div>
                                    <div class="gender-item uk-flex uk-flex-middle">
                                        <input type="radio" name="gender" class="gender" value="Nữ" id="femail">
                                        <label for="femail"><?php echo e(__('messages.product_review.female')); ?></label>
                                    </div>
                                </div>
                            </div>
                            <div class="uk-grid uk-grid-medium">
                                <div class="uk-width-large-1-2">
                                    <div class="form-row">
                                        <?php
                                            $customerFullname = $customerAuth->name ?? '';
                                        ?>
                                        <input 
                                            type="text" 
                                            name="fullname" 
                                            value="<?php echo e($customerFullname); ?>" 
                                            class="review-text"
                                            placeholder="<?php echo e(__('messages.product_review.enter_full_name')); ?>"
                                        >
                                    </div>
                                </div>
                                <div class="uk-width-large-1-2">
                                    <div class="form-row">
                                        <?php
                                            $customerPhone = $customerAuth->phone ?? '';
                                        ?>
                                        <input 
                                            type="text" 
                                            name="phone" 
                                            value="<?php echo e($customerPhone); ?>" 
                                            class="review-text"
                                            placeholder="<?php echo e(__('messages.product_review.enter_phone_number')); ?>"
                                        >
                                    </div>
                                </div>
                            </div>
                            <div class="form-row">
                                <?php
                                    $customerEmail = $customerAuth->email ?? '';
                                ?>
                                <input 
                                    type="text" 
                                    name="email" 
                                    value="<?php echo e($customerEmail); ?>" 
                                    class="review-text"
                                    placeholder="<?php echo e(__('messages.product_review.enter_email')); ?>"
                                >
                            </div>
                            <div class="uk-text-center">
                                <button type="submit" value="send" class="btn-send-review" name="create"><?php echo e(__('messages.product_review.complete')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<input type="hidden" class="reviewable_type" value="<?php echo e($reviewable); ?>">
<input type="hidden" class="reviewable_id" value="<?php echo e($model->id); ?>">
<input type="hidden" class="review_parent_id" value="0">

<!-- Modal for Reply -->
<div id="review-reply" class="uk-modal">
    <div class="uk-modal-dialog">
        <a class="uk-modal-close uk-close"></a>
        <div class="review-popup-wrapper">
            <div class="panel-head"><?php echo e(__('messages.product_review.reply')); ?></div>
            <div class="panel-body">
                <div class="product-preview">
                    <span class="image img-scaledown"><img src="<?php echo e(image($model->image)); ?>" alt="<?php echo e($model->name); ?>"></span>
                    <div class="product-title uk-text-center"><?php echo e($model->name); ?></div>
                    <div class="review-form">
                        <div action="" class="uk-form form">
                            <div class="form-row">
                                <textarea name="" id="" class="review-textarea-reply" placeholder="<?php echo e(__('messages.product_review.share_your_experience')); ?>"></textarea>
                            </div>
                            <div class="form-row">
                                <div class="uk-flex uk-flex-middle">
                                    <div class="gender-item uk-flex uk-flex-middle">
                                        <input type="radio" name="gender-reply" class="gender-reply" value="Nam" id="male-reply">
                                        <label for="male-reply"><?php echo e(__('messages.product_review.male')); ?></label>
                                    </div>
                                    <div class="gender-item uk-flex uk-flex-middle">
                                        <input type="radio" name="gender-reply" class="gender-reply" value="Nữ" id="femail-reply">
                                        <label for="femail-reply"><?php echo e(__('messages.product_review.female')); ?></label>
                                    </div>
                                </div>
                            </div>
                            <div class="uk-grid uk-grid-medium">
                                <div class="uk-width-large-1-2">
                                    <div class="form-row">
                                        <?php
                                            $customerFullname = $customerAuth->name ?? '';
                                        ?>
                                        <input 
                                            type="text" 
                                            name="fullname" 
                                            value="<?php echo e($customerFullname); ?>" 
                                            class="review-text review-text-reply"
                                            placeholder="<?php echo e(__('messages.product_review.enter_full_name')); ?>"
                                        >
                                    </div>
                                </div>
                                <div class="uk-width-large-1-2">
                                    <div class="form-row">
                                        <?php
                                            $customerPhone = $customerAuth->phone ?? '';
                                        ?>
                                        <input 
                                            type="text" 
                                            name="phone" 
                                            value="<?php echo e($customerPhone); ?>" 
                                            class="review-text review-text-reply"
                                            placeholder="<?php echo e(__('messages.product_review.enter_phone_number')); ?>"
                                        >
                                    </div>
                                </div>
                            </div>
                            <div class="form-row">
                                <?php
                                    $customerEmail = $customerAuth->email ?? '';
                                ?>
                                <input 
                                    type="text" 
                                    name="email" 
                                    value="<?php echo e($customerEmail); ?>" 
                                    class="review-text review-text-reply"
                                    placeholder="<?php echo e(__('messages.product_review.enter_email')); ?>"
                                >
                            </div>
                            <div class="uk-text-center">
                                <button type="submit" value="send" class="btn-send-review-reply" name="create"><?php echo e(__('messages.product_review.complete')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<input type="hidden" class="review_parent_id_reply" value="0"><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/product/product/component/review.blade.php ENDPATH**/ ?>