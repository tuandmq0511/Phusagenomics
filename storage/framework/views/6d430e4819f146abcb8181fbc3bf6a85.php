<?php
    $coreScript = [
        'backend/js/plugins/toastr/toastr.min.js',
        'frontend/resources/plugins/wow/dist/wow.min.js',
        'frontend/resources/uikit/js/uikit.min.js',
        'frontend/resources/uikit/js/components/sticky.min.js',
        'frontend/resources/uikit/js/components/lightbox.min.js',
        'frontend/core/plugins/jquery-nice-select-1.1.0/js/jquery.nice-select.min.js',
        'frontend/resources/function.js'
    ];
    if(isset($config['js'])){
        foreach($config['js'] as $key => $val){
            array_push($coreScript, $val);
        }
    }
?>
<?php if(isset($config['externalJs'])): ?>
    <?php $__currentLoopData = $config['externalJs']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <script src="<?php echo e($item); ?>"></script>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php $__currentLoopData = $coreScript; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <script src="<?php echo e(asset($item)); ?>"></script>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


<!-- jQuery CDN -->
<script src="https://phusagenomics.com/fe/js/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lodash.js/4.17.4/lodash.min.js"></script>
<script src="https://ajax.aspnetcdn.com/ajax/jquery.validate/1.11.1/jquery.validate.min.js"></script>
<!-- Bootstrap js -->
<script src="https://phusagenomics.com/fe/js/bootstrap/bootstrap.bundle.min.js"></script>

<!-- Owl Carousel js -->
<link href="https://phusagenomics.com/fe/css/owl.carousel/owl.carousel.min.css" rel="stylesheet" />
<script src="https://phusagenomics.com/fe/js/owl.carousel/owl.carousel.min.js"></script>

<!-- Custom js -->
<script src="https://phusagenomics.com/fe/js/script.js?v=1.0"></script>


    
    
    
    
    
    

    <div class="menu-overlay"></div><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/tuan/lab/script.blade.php ENDPATH**/ ?>