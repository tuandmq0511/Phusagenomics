<script>
    window.orderBackendI18n = <?php echo json_encode(trans('order.backend.js'), 15, 512) ?>;
</script>
<?php echo $__env->make('backend.dashboard.component.breadcrumb', ['title' => $config['seo']], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title uk-flex uk-flex-middle uk-flex-space-between">
                <div class="uk-flex uk-flex-middle">
                    <h5><?php echo e(__('messages.order.index.table')); ?></h5>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('modules', 'order.index')): ?>
                        <a href="<?php echo e(route('order.create')); ?>" class="btn btn-primary btn-sm ml10" style="margin-left: 15px;">
                            <i class="fa fa-plus"></i> <?php echo e(__('messages.order.index.create_button')); ?>

                        </a>
                    <?php endif; ?>
                </div>
                <?php echo $__env->make('backend.dashboard.component.toolbox', ['model' => $config['model']], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
            <div class="ibox-content">
                <form action="<?php echo e(route('order.index')); ?>" id="order-filter-form" method="GET">
                    <?php echo $__env->make('backend.order.component.filter', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <?php echo $__env->make('backend.order.component.table', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </form>
            </div>
        </div>
    </div>
</div>

<?php echo $__env->make('backend.order.component.po-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('backend.order.component.shipping-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('backend.order.component.document-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/index.blade.php ENDPATH**/ ?>