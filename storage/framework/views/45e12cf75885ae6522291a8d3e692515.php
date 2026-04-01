<style>
    /* Sidebar styling */
    .list-group {
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        border-radius: 16px;
        overflow: hidden;
        background: white;
        position: relative;
        z-index: 1;
    }
    
    .list-group-item {
        border: none;
        border-bottom: 1px solid #f0f0f0;
        padding: 15px 20px;
        transition: all 0.3s ease;
        font-weight: 500;
        color: #4b5563;
        text-decoration: none;
        display: block;
    }
    
    .list-group-item:last-child {
        border-bottom: none;
    }
    
    .list-group-item:hover {
        background: linear-gradient(to right, #EEFFFF 0%, #fff 100%);
        padding-left: 28px;
        color: #0D0C55;
        text-decoration: none;
    }
    
    .list-group-item.active {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.4);
    }
    
    .list-group-item.active:hover {
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
        padding-left: 28px;
        color: white;
        text-decoration: none;
    }
    
    .list-group-item i {
        margin-right: 8px;
        width: 20px;
        text-align: center;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .list-group {
            margin-bottom: 20px;
        }
    }
</style>

<div class="list-group">
    <a href="<?php echo e(route('customer.profile')); ?>" class="list-group-item list-group-item-action<?php echo e(request()->routeIs('customer.profile') ? ' active' : ''); ?>">
        <i class="fas fa-user"></i> <?php echo e(__('messages.my_order.my_account')); ?>

    </a>
    <a href="<?php echo e(route('my-order.index.html')); ?>" class="list-group-item list-group-item-action<?php echo e(request()->routeIs('my-order.*') ? ' active' : ''); ?>">
        <i class="fas fa-shopping-bag"></i> <?php echo e(__('messages.my_order.my_orders')); ?>

    </a>
    <a href="<?php echo e(route('customer.bookings.html')); ?>" class="list-group-item list-group-item-action<?php echo e(request()->routeIs('customer.bookings.html') ? ' active' : ''); ?>">
        <i class="fas fa-calendar-check"></i> <?php echo e(__('messages.my_order.booking_history')); ?>

    </a>
    <a href="<?php echo e(route('accumulated-fund.index.html')); ?>" class="list-group-item list-group-item-action<?php echo e(request()->routeIs('accumulated-fund.*') ? ' active' : ''); ?>">
        <i class="fas fa-wallet"></i> <?php echo e(__('messages.customer_profile.sidebar_accumulated_fund')); ?>

    </a>
    <a href="<?php echo e(route('customer.password.change')); ?>" class="list-group-item list-group-item-action<?php echo e(request()->routeIs('customer.password.change') ? ' active' : ''); ?>">
        <i class="fas fa-key"></i> <?php echo e(__('messages.my_order.change_password')); ?>

    </a>
    
    <?php if(auth()->guard('customer')->check()): ?>
        <?php if(Auth::guard('customer')->user()->can('modules', 'system.access')): ?>
        <a href="<?php echo e(url('/admin')); ?>" class="list-group-item list-group-item-action" style="background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%); color: white; font-weight: bold; border: none;">
            <i class="fas fa-tachometer-alt"></i> <?php echo e(__('messages.customer_profile.sidebar_admin')); ?>

        </a>
        <?php endif; ?>
    <?php endif; ?>
    
    <a href="<?php echo e(route('customer.logout')); ?>" class="list-group-item list-group-item-action">
        <i class="fas fa-sign-out-alt"></i> <?php echo e(__('messages.my_order.logout')); ?>

    </a>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/auth/customer/components/sidebar.blade.php ENDPATH**/ ?>