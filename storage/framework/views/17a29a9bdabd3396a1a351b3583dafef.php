<?php echo $__env->make('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('dashboard.page_title')], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<div class="wrapper wrapper-content">
    <?php echo $__env->make('backend.dashboard.component.statistic', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('backend.dashboard.component.chart', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <div class="row">
        <div class="col-lg-6">
            <?php echo $__env->make('backend.dashboard.component.order', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
        <div class="col-lg-6">
            <?php echo $__env->make('backend.dashboard.booking.component.booking', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
    </div>
</div>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/home/index.blade.php ENDPATH**/ ?>