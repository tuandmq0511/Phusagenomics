<?php echo $__env->make('backend.dashboard.component.breadcrumb', ['title' => $config['seo']], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('backend.dashboard.component.formError', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php
    $isProductWithVariants = $option['model'] === 'Product'
        && !empty($object)
        && !empty($object->has_variants)
        && $object->product_variants->count() > 0;

    $variantTransMap = [];
    if ($isProductWithVariants) {
        $targetLangId = (int) $option['languageId'];
        foreach ($object->product_variants as $sv) {
            $variantTransMap[$sv->id] = \Illuminate\Support\Facades\DB::table('product_variant_language')
                ->where('product_variant_id', $sv->id)
                ->where('language_id', $targetLangId)
                ->first();
        }
    }
?>

<form action="<?php echo e(route('language.storeTranslate')); ?>" method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="option[id]" value="<?php echo e($option['id']); ?>">
    <input type="hidden" name="option[languageId]" value="<?php echo e($option['languageId']); ?>">
    <input type="hidden" name="option[model]" value="<?php echo e($option['model']); ?>">
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">

            
            <div class="col-lg-6">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><?php echo e(__('messages.tableHeading')); ?></h5>
                    </div>
                    <div class="ibox-content">
                        <?php echo $__env->make('backend.dashboard.component.content', ['model' => ($object) ?? null, 'disabled' => 1], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                        <?php if($option['model'] === 'Lab'): ?>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label class="control-label text-left"><?php echo e(__('messages.address')); ?></label>
                                    <input type="text" class="form-control" value="<?php echo e($object->address ?? ''); ?>" disabled>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php echo $__env->make('backend.dashboard.component.seo', ['model' => ($object) ?? null, 'disabled' => 1], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

                <?php if($isProductWithVariants): ?>
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><?php echo e(__('product.backend.variants.title')); ?></h5>
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th><?php echo e(__('product.backend.variants.code')); ?></th>
                                        <th><?php echo e(__('product.backend.variants.specification')); ?></th>
                                        <th><?php echo e(__('product.backend.variants.delivery_time')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $object->product_variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $variant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td class="text-center text-muted"><?php echo e($i + 1); ?></td>
                                        <td><input type="text" class="form-control form-control-sm" value="<?php echo e($variant->code); ?>" disabled></td>
                                        <td><input type="text" class="form-control form-control-sm" value="<?php echo e($variant->specification); ?>" disabled></td>
                                        <td><input type="text" class="form-control form-control-sm" value="<?php echo e($variant->delivery_time); ?>" disabled></td>
                                    </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            
            <div class="col-lg-6">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><?php echo e(__('messages.tableHeading')); ?></h5>
                    </div>
                    <div class="ibox-content">
                        <?php echo $__env->make('backend.dashboard.component.translate', ['model' => ($objectTransate) ?? null], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                        <?php if($option['model'] === 'Lab'): ?>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label class="control-label text-left"><?php echo e(__('messages.address')); ?></label>
                                    <input
                                        type="text"
                                        name="translate_address"
                                        value="<?php echo e(old('translate_address', $objectTransate->address ?? '')); ?>"
                                        class="form-control"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php echo $__env->make('backend.dashboard.component.seoTranslate', ['model' => ($objectTransate) ?? null], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

                <?php if($isProductWithVariants): ?>
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><?php echo e(__('product.backend.variants.title')); ?></h5>
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th><?php echo e(__('product.backend.variants.code')); ?></th>
                                        <th><?php echo e(__('product.backend.variants.specification')); ?></th>
                                        <th><?php echo e(__('product.backend.variants.delivery_time')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $object->product_variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $variant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $trans = $variantTransMap[$variant->id] ?? null; ?>
                                    <tr>
                                        <td class="text-center text-muted"><?php echo e($i + 1); ?></td>
                                        <input type="hidden" name="variants[<?php echo e($i); ?>][id]" value="<?php echo e($variant->id); ?>">
                                        <td>
                                            <input type="text"
                                                   name="variants[<?php echo e($i); ?>][code]"
                                                   class="form-control form-control-sm"
                                                   value="<?php echo e(old("variants.$i.code", $trans->code ?? $variant->code)); ?>"
                                                   placeholder="<?php echo e($variant->code); ?>">
                                        </td>
                                        <td>
                                            <input type="text"
                                                   name="variants[<?php echo e($i); ?>][specification]"
                                                   class="form-control form-control-sm"
                                                   value="<?php echo e(old("variants.$i.specification", $trans->specification ?? $variant->specification)); ?>"
                                                   placeholder="<?php echo e($variant->specification); ?>">
                                        </td>
                                        <td>
                                            <input type="text"
                                                   name="variants[<?php echo e($i); ?>][delivery_time]"
                                                   class="form-control form-control-sm"
                                                   value="<?php echo e(old("variants.$i.delivery_time", $trans->delivery_time ?? $variant->delivery_time)); ?>"
                                                   placeholder="<?php echo e($variant->delivery_time); ?>">
                                        </td>
                                    </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted"><small><?php echo e(__('product.backend.variants.skip_row_note')); ?></small></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php echo $__env->make('backend.dashboard.component.button', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
</form>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/language/translate.blade.php ENDPATH**/ ?>