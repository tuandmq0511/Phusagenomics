
<?php $__env->startSection('title', __('messages.notification.all_notifications')); ?>
<?php $__env->startSection('content'); ?>
<div class="container my-order-container">
    <div class="row">
        <div class="col-12 col-md-4 col-lg-3">
            <?php echo $__env->make('frontend.auth.customer.components.sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
        <div class="col-12 col-md-8 col-lg-9">
            <h2 class="text-center mb-4 page-title">
                <i class="fas fa-bell"></i>
                <?php echo e(__('messages.notification.all_notifications')); ?>

            </h2>
            
            <?php if(session('success') || session('error')): ?>
                <div class="mb-3">
                    <?php if(session('success')): ?>
                        <div class="alert alert-success"><?php echo e(session('success')); ?></div>
                    <?php endif; ?>
                    <?php if(session('error')): ?>
                        <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if(empty($allNotifications) || count($allNotifications) === 0): ?>
                <div class="alert alert-info text-center mt-4">
                    <i class="fas fa-bell-slash" style="font-size: 32px; margin-bottom: 10px; opacity: 0.5;"></i>
                    <br>
                    <?php echo e(__('messages.notification.no_notifications')); ?>

                </div>
            <?php else: ?>
                <div class="notification-list-page">
                    <?php $__currentLoopData = $allNotifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e($notification['url'] ?? '#'); ?>" class="notification-item-page <?php echo e(!($notification['is_read'] ?? false) ? 'unread' : ''); ?>">
                            <div class="notification-icon-page <?php echo e($notification['type'] ?? 'custom'); ?>">
                                <?php
                                    $icons = [
                                        'order' => 'fas fa-shopping-cart',
                                        'order_created' => 'fas fa-shopping-cart',
                                        'order_paid' => 'fas fa-check-circle',
                                        'order_shipped' => 'fas fa-truck',
                                        'order_delivered' => 'fas fa-box-check',
                                        'order_cancelled' => 'fas fa-times-circle',
                                        'booking' => 'fas fa-calendar-check',
                                        'payment_success' => 'fas fa-dollar-sign',
                                        'deposit_success' => 'fas fa-money-bill-wave',
                                        'promotion' => 'fas fa-percent',
                                        'system' => 'fas fa-cog',
                                        'news' => 'fas fa-newspaper',
                                        'message' => 'fas fa-envelope',
                                    ];
                                    $icon = $icons[$notification['type'] ?? 'custom'] ?? 'fas fa-bell';
                                ?>
                                <i class="<?php echo e($icon); ?>"></i>
                            </div>
                            <div class="notification-content-page">
                                <div class="notification-title-page">
                                    <?php echo e($notification['title'] ?? __('messages.notification.notification')); ?>

                                </div>
                                <div class="notification-message-page">
                                    <?php echo e($notification['message'] ?? ''); ?>

                                </div>
                                <div class="notification-time-page">
                                    <?php echo e($notification['time'] ?? ''); ?>

                                </div>
                            </div>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('css'); ?>
<style>
    /* Fonts */
    * {
        font-family: 'SVN-Shape', sans-serif;
    }
    
    /* Container animation */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .container {
        animation: fadeInUp 0.6s ease-out;
    }
    
    /* Prevent overlap with footer */
    .my-order-container {
        padding-bottom: 80px !important;
        margin-bottom: 50px;
    }
    
    /* Page title styling */
    .page-title {
        font-family: 'Montserrat', sans-serif;
        color: #0D0C55;
        font-weight: 700;
        font-size: 32px;
        margin-bottom: 30px !important;
        letter-spacing: 0.5px;
    }
    
    .page-title i {
        color: #72ACD6;
        margin-right: 10px;
    }
    
    /* Alert styles - same as profile */
    .alert-success {
        min-height: 64px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(16,185,129,0.10) 0%, rgba(59,130,246,0.06) 100%);
        border: 2px dashed #10b981;
        color: #065f46;
        font-weight: 600;
        margin-bottom: 24px;
    }
    
    .alert-danger {
        min-height: 64px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(239,68,68,0.08) 0%, rgba(249,115,22,0.06) 100%);
        border: 2px dashed #ef4444;
        color: #991b1b;
        font-weight: 600;
        margin-bottom: 24px;
    }
    
    .alert-info {
        min-height: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(13, 12, 85, 0.1) 0%, rgba(114, 172, 214, 0.1) 100%);
        border: 2px dashed #72ACD6;
        color: #0D0C55;
        font-weight: 600;
    }
    
    /* Notification list container - same style as profile cards */
    .notification-list-page {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 24px #e0e7ef;
        overflow: hidden;
        margin-bottom: 30px;
    }
    
    /* Notification item - same style as info-card */
    .notification-item-page {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 20px;
        border-bottom: 1px solid #f0f0f0;
        transition: all 0.3s ease;
        cursor: pointer;
        text-decoration: none;
        color: inherit;
        background: white;
    }
    
    .notification-item-page:last-child {
        border-bottom: none;
    }
    
    .notification-item-page:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        text-decoration: none;
        color: inherit;
        background: #f8f9fa;
    }
    
    .notification-item-page.unread {
        background: #f0f7ff;
        border-left: 4px solid #72ACD6;
    }
    
    .notification-item-page.unread:hover {
        background: #e6f2ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }
    
    /* Notification icon - same style as card-icon */
    .notification-icon-page {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }
    
    /* Icon colors with gradients like profile */
    .notification-icon-page.order,
    .notification-icon-page.order_created {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }
    
    .notification-icon-page.order_paid {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    
    .notification-icon-page.order_shipped {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }
    
    .notification-icon-page.order_delivered {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .notification-icon-page.order_cancelled {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
    
    .notification-icon-page.booking {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    
    .notification-icon-page.payment_success,
    .notification-icon-page.deposit_success {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }
    
    .notification-icon-page.promotion {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }
    
    .notification-icon-page.system {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .notification-icon-page.news {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
    
    .notification-icon-page.message {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    
    .notification-icon-page.custom {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
    }
    
    /* Notification content - same style as card-content */
    .notification-content-page {
        flex: 1;
        min-width: 0;
    }
    
    .notification-title-page {
        font-size: 16px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 5px;
    }
    
    .notification-message-page {
        font-size: 14px;
        color: #666;
        margin-bottom: 8px;
        line-height: 1.5;
    }
    
    .notification-time-page {
        font-size: 12px;
        color: #7f8c8d;
        font-weight: 500;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .my-order-container {
            padding-bottom: 100px !important;
            margin-bottom: 70px;
        }
        
        .col-12.col-md-4.col-lg-3 {
            margin-bottom: 20px;
        }
        
        .col-12.col-md-8.col-lg-9 {
            padding: 20px 15px;
        }
        
        .notification-item-page {
            padding: 15px;
            gap: 15px;
        }
        
        .notification-icon-page {
            width: 40px;
            height: 40px;
            font-size: 16px;
        }
        
        .notification-title-page {
            font-size: 14px;
        }
        
        .notification-message-page {
            font-size: 13px;
        }
    }
    
    /* Smooth scrollbar */
    ::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }
    
    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
    }
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('frontend.homepage.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/notification/index.blade.php ENDPATH**/ ?>