<script>
window.dashboardI18n = {
    order_revenue: <?php echo json_encode(__('dashboard.chart_dataset_order'), 15, 512) ?>,
    booking_revenue: <?php echo json_encode(__('dashboard.chart_dataset_booking'), 15, 512) ?>,
    currency: <?php echo json_encode(__('dashboard.chart_tooltip_currency'), 15, 512) ?>,
};
</script>
<div class="row">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5><?php echo e(__('dashboard.chart_title', ['year' => date('Y')])); ?></h5>
                <div class="pull-right">
                    <div class="btn-group">
                        <button type="button" class="btn btn-xs btn-white chartButton active" data-chart="1"><?php echo e(__('dashboard.chart_btn_year')); ?></button>
                        <button type="button" class="btn btn-xs btn-white chartButton" data-chart="30"><?php echo e(__('dashboard.chart_btn_current_month')); ?></button>
                        <button type="button" class="btn btn-xs btn-white chartButton" data-chart="7"><?php echo e(__('dashboard.chart_btn_7_days')); ?></button>
                        <button type="button" class="btn btn-xs btn-white chartButton" data-chart="range"><?php echo e(__('dashboard.chart_btn_range')); ?></button>
                    </div>
                </div>
            </div>
            <div class="ibox-content">
                <div class="row mb10" id="chartRangeFilter" style="display:none;">
                    <div class="col-lg-12">
                        <div style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                            <div>
                                <label class="control-label mb5"><?php echo e(__('dashboard.date_from')); ?></label>
                                <input type="date" id="chart-start-date" class="form-control" style="height:34px;">
                            </div>
                            <div>
                                <label class="control-label mb5"><?php echo e(__('dashboard.date_to')); ?></label>
                                <input type="date" id="chart-end-date" class="form-control" style="height:34px;">
                            </div>
                            <div>
                                <button type="button" class="btn btn-primary btn-sm" id="applyChartRange" style="height:34px;"><?php echo e(__('dashboard.filter')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-9">
                        <div class="chartContainer">
                            <canvas id="barChart" height="100"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <ul class="stat-list">
                            <li>
                                <h2 class="no-margins"><?php echo e($orderStatistic['totalOrders']); ?></h2>
                                <small><?php echo e(__('dashboard.chart_side_total_orders')); ?></small>
                                
                                <div class="progress progress-mini">
                                    <div style="width: 48%;" class="progress-bar"></div>
                                </div>
                            </li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>


<?php
    $label = $orderStatistic['revenueChart']['label'] ?? [];
    $orderData = $orderStatistic['revenueChart']['orders'] ?? [];
    $bookingData = $orderStatistic['revenueChart']['bookings'] ?? [];
?>

<script>
    var label = <?php echo json_encode($label, 15, 512) ?>;
    var orderData = <?php echo json_encode($orderData, 15, 512) ?>;
    var bookingData = <?php echo json_encode($bookingData, 15, 512) ?>;
</script>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/chart.blade.php ENDPATH**/ ?>