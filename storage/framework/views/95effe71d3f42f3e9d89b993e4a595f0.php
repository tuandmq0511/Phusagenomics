<?php
    $locale = strtolower((string) app()->getLocale());
    $modelLanguage = !is_null($model)
        ? ($model->languages->firstWhere('canonical', $locale) ?? $model->languages->first())
        : null;
    $modelName = $modelLanguage ? $modelLanguage->pivot->name : '';
?>
<div class="page-breadcrumb background">      
    <div class="uk-container uk-container-center">
        <ul class="uk-list uk-clearfix">
            <li><a href="/"><i class="fi-rs-home mr5"></i><?php echo e(__('frontend.home')); ?></a></li>
            <?php if(!is_null($breadcrumb) && $breadcrumb->isNotEmpty()): ?>
                <?php $__currentLoopData = $breadcrumb; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $language = $val->languages->firstWhere('canonical', $locale) ?? $val->languages->first();
                    if($language && isset($language->pivot)){
                        $name = $language->pivot->name ?? '';
                        $canonical = isset($language->pivot->canonical) ? write_url($language->pivot->canonical, true, true) : '#';
                    } else {
                        $name = '';
                        $canonical = '#';
                    }
                ?>
                <?php if(!empty($name)): ?>
                    <li><a href="<?php echo e($canonical); ?>" title="<?php echo e($name); ?>"><?php echo e($name); ?></a></li>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </ul>
    </div>
</div><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/breadcrumb.blade.php ENDPATH**/ ?>