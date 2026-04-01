<div class="ibox">
    <div class="ibox-title">
        <h5><?php echo e(__('messages.seo')); ?></h5>
    </div>
    <div class="ibox-content">
        <div class="seo-container">
            <div class="meta-title">
                <?php echo e((old('meta_title', ($model->meta_title) ?? '')) ? old('meta_title', ($model->meta_title) ?? '') : __('messages.seoTitle')); ?>

                </div>
            <div class="canonical"><?php echo e((old('canonical', ($model->canonical) ?? '')) ? config('app.url').old('canonical', ($model->canonical) ?? '').config('apps.general.suffix') :  __('messages.seoCanonical')); ?></div>
            <div class="meta-description">
                <?php echo e((old('meta_description', ($model->meta_title) ?? '')) ? old('meta_description', ($model->meta_title) ?? '') : __('messages.seoDescription')); ?>

            </div>
        </div>
        <div class="seo-wrapper">
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="" class="control-label text-left">
                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                <span><?php echo e(__('messages.seoMetaTitle')); ?></span>
                                <span class="count_meta-title">0 <?php echo e(__('messages.character')); ?></span>
                            </div>
                        </label>
                        <input 
                            type="text"
                            name="meta_title"
                            value="<?php echo e(old('meta_title', ($model->meta_title) ?? '' )); ?>"
                            class="form-control"
                            placeholder=""
                            autocomplete="off"
                            <?php echo e((isset($disabled)) ? 'disabled' : ''); ?>

                        >
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="" class="control-label text-left">
                            <span><?php echo e(__('messages.seoMetaKeyword')); ?></span>
                        </label>
                        <input 
                            type="text"
                            name="meta_keyword"
                            value="<?php echo e(old('meta_keyword', ($model->meta_keyword) ?? '' )); ?>"
                            class="form-control"
                            placeholder=""
                            autocomplete="off"
                            <?php echo e((isset($disabled)) ? 'disabled' : ''); ?>

                        >
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="" class="control-label text-left">
                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                <span><?php echo e(__('messages.seoMetaDescription')); ?></span>
                                <span class="count_meta-description"><span class="countD">0</span> / 160 <?php echo e(__('messages.character')); ?></span>
                            </div>
                        </label>
                        <textarea 
                            name="meta_description"
                            class="form-control"
                            placeholder=""
                            autocomplete="off"
                            <?php echo e((isset($disabled)) ? 'disabled' : ''); ?>

                        ><?php echo e(old('meta_description', ($model->meta_description) ?? '')); ?></textarea>
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="" class="control-label text-left">
                            <span><?php echo e(__('messages.canonical')); ?> <?php echo e(__('messages.canonical_without_html_suffix')); ?> <span class="text-danger">*</span></span>
                        </label>
                       <div class="input-wrapper">
                            <input 
                                type="text"
                                name="canonical"
                                value="<?php echo e(old('canonical', ($model->canonical) ?? '' )); ?>"
                                class="form-control seo-canonical"
                                placeholder=""
                                autocomplete="off"
                                <?php echo e((isset($disabled)) ? 'disabled' : ''); ?>

                            >
                            <span class="baseUrl"><?php echo e(config('app.url')); ?></span>
                       </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/seo.blade.php ENDPATH**/ ?>