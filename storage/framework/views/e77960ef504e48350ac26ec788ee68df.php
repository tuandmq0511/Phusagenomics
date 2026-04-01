<?php echo $__env->make('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['index']['title']], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<script>
    window.productionBackendI18n = <?php echo json_encode(trans('production.backend.js'), 15, 512) ?>;
</script>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title uk-flex uk-flex-middle uk-flex-space-between">
                <h5><?php echo e($config['seo']['index']['table']); ?></h5>
                <?php echo $__env->make('backend.dashboard.component.toolbox', ['model' => $config['model']], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
            <div class="ibox-content">
                <form action="<?php echo e(route('production.index')); ?>" id="production-filter-form" method="GET">
                    <?php echo $__env->make('backend.production.component.filter', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <?php echo $__env->make('backend.production.component.table', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </form>
            </div>
        </div>
    </div>
</div>


<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/production/index.blade.php ENDPATH**/ ?>