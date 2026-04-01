<?php
    $seo = $seo ?? [];
    $seo['meta_title'] = $seo['meta_title'] ?? '';
    $seo['meta_description'] = $seo['meta_description'] ?? '';
    $seo['meta_keyword'] = $seo['meta_keyword'] ?? '';
    $seo['meta_image'] = $seo['meta_image'] ?? '';
    $seo['canonical'] = $seo['canonical'] ?? '';
?>
<base href="<?php echo e(config('app.url')); ?>" />
<meta http-equiv="content-type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0,maximum-scale=1,user-scalable=0">
<!-- <meta name="viewport" content="width=device-width, initial-scale=1.0"> -->
<meta name="robots" content="index,follow"/>
<meta name="author" content="<?php echo e($system['homepage_company'] ?? ''); ?>"/>
<meta name="copyright" content="<?php echo e($system['homepage_company'] ?? ''); ?>" />
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<meta name="customer-authenticated" content="<?php echo e(auth()->guard('customer')->check() ? 'true' : 'false'); ?>">
<meta http-equiv="refresh" content="1800" />
<link rel="icon" href="<?php echo e($system['homepage_favicon'] ?? ''); ?>" type="image/png" sizes="30x30">
<!-- GOOGLE -->
<title><?php echo $__env->yieldContent('title', $seo['meta_title'] ?? ($system['homepage_company'] ?? 'Phusa Genomics')); ?></title>
<meta name="description"  content="<?php echo e($seo['meta_description'] ?? ''); ?>" />
<meta name="keyword"  content="<?php echo e($seo['meta_keyword'] ?? ''); ?>" />
<link rel="canonical" href="<?php echo e($seo['canonical'] ?? ''); ?>" />		
<meta property="og:locale" content="vi_VN" />
<!-- for Facebook -->
<meta property="og:title" content="<?php echo e($seo['meta_title']); ?>" />
<meta property="og:type" content="website" />
<meta property="og:image" content="<?php echo e($seo['meta_image']); ?>" />
<meta property="og:url" content="<?php echo e($seo['canonical']); ?>" />		
<meta property="og:description" content="<?php echo e($seo['meta_description']); ?>" />
<meta property="og:site_name" content="" />
<meta property="fb:admins" content=""/>
<meta property="fb:app_id" content="" />
<meta name="twitter:card" content="summary" />
<meta name="twitter:title" content="<?php echo e($seo['meta_title']); ?>" />
<meta name="twitter:description" content="<?php echo e($seo['meta_description']); ?>" />
<meta name="twitter:image" content="<?php echo e($seo['meta_image']); ?>" />

 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
 <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Instrument+Sans:700,600,400">
 <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,300;8..144,400;8..144,500;8..144,600;8..144,700&display=swap">

<link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
<!-- <link href="backend/css/bootstrap.min.css" rel="stylesheet"> -->
<?php
    $coreCss = [
        'backend/css/plugins/toastr/toastr.min.css',
        'frontend/resources/fonts/font-awesome-4.7.0/css/font-awesome.min.css',
        'frontend/resources/uikit/css/uikit.modify.css',
        'frontend/resources/library/css/library.css',
        'frontend/resources/plugins/wow/css/libs/animate.css',
        'frontend/core/plugins/jquery-nice-select-1.1.0/css/nice-select.css',
        'frontend/resources/style.css?v=' . config('app.version'),
        'frontend/css/slide-dimensions.css',
        'frontend/css/slide-video.css',
        'frontend/css/phusa-header.css?v=' . config('app.version'), // Phusa header styles
        'frontend/css/phusa-hero.css?v=' . config('app.version'), // Phusa hero section styles
        'frontend/css/phusa-common.css?v=' . config('app.version'), // Phusa common styles (shared background, etc.)
        'frontend/css/font-override.css?v=' . config('app.version'), // Font override styles
        'frontend/css/responsive.css?v=' . config('app.version'), // Responsive styles
    ];
    if(isset($config['css'])){
        foreach($config['css'] as $key => $val){
            array_push($coreCss, $val);
        }
    }
?>
<?php $__currentLoopData = $coreCss; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <link rel="stylesheet" href="<?php echo e(asset($item)); ?>">
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<script src="<?php echo e(asset('frontend/resources/library/js/jquery.js')); ?>"></script>

<?php echo $__env->yieldContent('css'); ?>









    
    
    
    


     <style>
        .owl-dots {
            /* ẩn ....    <?php echo $__env->make('frontend.homepage.carousel', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>*/
            display: none;
        }

        .layout-wrap {
            overflow: visible !important;
        }

        .sub-arrow {
            display: none !important;
        }

        .footer-contact p {
            color: #111111;
        }

        /* Sticky Footer Layout */
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
        }
        
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .main-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .footer-wrapper {
            margin-top: auto;
        }
        
        /* Ensure content takes full height when needed */
        .main-content {
            min-height: 60vh;
        }
    </style><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/head.blade.php ENDPATH**/ ?>