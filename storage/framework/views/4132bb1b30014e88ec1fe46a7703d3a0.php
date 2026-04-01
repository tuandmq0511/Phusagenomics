<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
    <head>
        <!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-PHWVB3KB');</script>
<!-- End Google Tag Manager -->
        <?php echo $__env->make('frontend.component.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        
    </head>
    <body>

       

    <!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PHWVB3KB"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
        <?php echo $__env->make('frontend.component.phusa.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general')], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        
        
        

        
        <?php if(request()->is('/')): ?>
            <?php echo $__env->make('frontend.component.phusa.hero-section', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endif; ?>

        <main class="main-wrapper">
            <?php echo $__env->yieldContent('content'); ?>
        </main>

        <footer class="footer-wrapper">
            <?php echo $__env->make('frontend.component.phusa.footer', [
                'system' => $system ?? config('apps.general'),
                'menu' => $menu ?? []
            ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </footer>
        <?php echo $__env->make('frontend.component.script', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php echo $__env->yieldContent('script'); ?>
        
    </body>
</html>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/homepage/layout.blade.php ENDPATH**/ ?>