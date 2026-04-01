<div class="row">
    <div class="col-lg-12 mb15">
        <div class="pull-right">
            <a href="<?php echo e(route('dashboard.exportCustomers')); ?>" class="btn btn-success mr5">
                <i class="fa fa-file-excel-o"></i> <?php echo e(__('dashboard.export_customers_excel')); ?>

            </a>
            <a href="<?php echo e(route('dashboard.export')); ?>" class="btn btn-primary">
                <i class="fa fa-file-excel-o"></i> <?php echo e(__('dashboard.export_report_excel')); ?>

            </a>
        </div>
    </div>
    
    <!-- Thống kê Orders -->
    <div class="col-lg-12 mb20">
        <h4><i class="fa fa-shopping-bag"></i> <?php echo e(__('dashboard.stats_orders_heading')); ?></h4>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-success pull-right"><?php echo e(__('dashboard.label_month')); ?></span>
                <h5><?php echo e(__('dashboard.orders_this_month')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e($orderStatistic['orderCurrentMonth']); ?></h1>
                <?php echo growHtml($orderStatistic['grow']); ?>

                <small><?php echo e(__('dashboard.growth_vs_last_month')); ?></small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-info pull-right"><?php echo e(__('dashboard.label_total_orders_count')); ?></span>
                <h5><?php echo e(__('dashboard.orders')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e($orderStatistic['totalOrders']); ?></h1>
                <div class="stat-percent font-bold text-info"><?php echo e($orderStatistic['cancelledPercent']); ?>%</div>
                <small><?php echo e(__('dashboard.cancelled_orders_note', ['count' => $orderStatistic['cancleOrders']])); ?></small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-primary pull-right"><?php echo e(__('dashboard.label_total')); ?></span>
                <h5><?php echo e(__('dashboard.total_orders_revenue')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e(convert_price($orderStatistic['revenue'], true)); ?>đ</h1>
                <small><?php echo e(__('dashboard.total_orders_revenue')); ?></small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-danger pull-right"><?php echo e(__('dashboard.label_customer')); ?></span>
                <h5><?php echo e(__('dashboard.total_order_customers')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e($customerStatistic['totalCustomers']); ?></h1>
                <small><?php echo e(__('dashboard.total_order_customers')); ?></small>
            </div>
        </div>
    </div>
    
    <!-- Thống kê Bookings -->
    <?php if(isset($bookingStatistic)): ?>
    <div class="col-lg-12 mb20 mt20">
        <h4><i class="fa fa-calendar"></i> <?php echo e(__('dashboard.stats_bookings_heading')); ?></h4>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-success pull-right"><?php echo e(__('dashboard.label_month')); ?></span>
                <h5><?php echo e(__('dashboard.bookings_this_month')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e($bookingStatistic['bookingCurrentMonth']); ?></h1>
                <?php echo growHtml($bookingStatistic['grow']); ?>

                <small><?php echo e(__('dashboard.growth_vs_last_month')); ?></small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-info pull-right"><?php echo e(__('dashboard.label_total_bookings_count')); ?></span>
                <h5><?php echo e(__('dashboard.bookings')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e($bookingStatistic['totalBookings']); ?></h1>
                <div class="stat-percent font-bold text-info"><?php echo e($bookingStatistic['cancelledPercent']); ?>%</div>
                <small><?php echo e(__('dashboard.cancelled_bookings_note', ['count' => $bookingStatistic['cancelledBookings']])); ?></small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-primary pull-right"><?php echo e(__('dashboard.label_total')); ?></span>
                <h5><?php echo e(__('dashboard.total_bookings_revenue')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e(convert_price($bookingStatistic['totalRevenue'], true)); ?>đ</h1>
                <small><?php echo e(__('dashboard.total_bookings_revenue')); ?></small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-danger pull-right"><?php echo e(__('dashboard.label_customer')); ?></span>
                <h5><?php echo e(__('dashboard.total_booking_customers')); ?></h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins"><?php echo e($bookingStatistic['totalCustomers']); ?></h1>
                <small><?php echo e(__('dashboard.total_booking_customers')); ?></small>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/statistic.blade.php ENDPATH**/ ?>