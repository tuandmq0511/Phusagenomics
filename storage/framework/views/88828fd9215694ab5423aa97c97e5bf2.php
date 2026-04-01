<?php
    use App\Services\NotificationService;
    $notificationService = new NotificationService();
    $unreadNotifications = $notificationService->getUnreadCount();
    // ✅ TẤT CẢ chưa đọc + 5 đã đọc (mặc định)
    $systemNotifications = $notificationService->getSystemRecentNotifications();
    $messageNotifications = $notificationService->getMessageRecentNotifications();
?>

<!DOCTYPE html>
<html>

<head>
    <?php echo $__env->make('backend.dashboard.component.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

</head>

    <body>
        <div id="wrapper" style="min-height: 100vh !important; display: flex !important; flex-direction: column !important;">
            <?php echo $__env->make('backend.dashboard.component.sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

            <div id="page-wrapper" class="gray-bg" style="flex: 1 !important; display: flex !important; flex-direction: column !important; min-height: 100vh !important;">
                <?php echo $__env->make('backend.dashboard.component.nav', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <div class="wrapper-content-container" style="flex: 1 !important;">
                    <?php if(isset($template) && $template): ?>
                        <?php echo $__env->make($template, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <?php else: ?>
                        <?php echo $__env->yieldContent('content'); ?>
                    <?php endif; ?>
                </div>
                <?php echo $__env->make('backend.dashboard.component.footer', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        </div>
        <?php echo $__env->make('backend.dashboard.component.script', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php echo $__env->yieldPushContent('scripts'); ?>
    </body>
</html>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/layout.blade.php ENDPATH**/ ?>