<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
       <h2><?php echo e($title); ?></h2>
       <ol class="breadcrumb" style="margin-bottom:10px;">
          <li>
             <a href="<?php echo e(route('dashboard.index')); ?>"><?php echo e(__('dashboard.page_title')); ?></a>
          </li>
          <li class="active"><strong><?php echo e($title); ?></strong></li>
       </ol>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/breadcrumb.blade.php ENDPATH**/ ?>