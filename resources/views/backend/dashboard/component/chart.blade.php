<script>
window.dashboardI18n = {
    order_revenue: @json(__('dashboard.chart_dataset_order')),
    booking_revenue: @json(__('dashboard.chart_dataset_booking')),
    currency: @json(__('dashboard.chart_tooltip_currency')),
};
</script>
<div class="row">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('dashboard.chart_title', ['year' => date('Y')]) }}</h5>
                <div class="pull-right">
                    <div class="btn-group">
                        <button type="button" class="btn btn-xs btn-white chartButton active" data-chart="1">{{ __('dashboard.chart_btn_year') }}</button>
                        <button type="button" class="btn btn-xs btn-white chartButton" data-chart="30">{{ __('dashboard.chart_btn_current_month') }}</button>
                        <button type="button" class="btn btn-xs btn-white chartButton" data-chart="7">{{ __('dashboard.chart_btn_7_days') }}</button>
                        <button type="button" class="btn btn-xs btn-white chartButton" data-chart="range">{{ __('dashboard.chart_btn_range') }}</button>
                    </div>
                </div>
            </div>
            <div class="ibox-content">
                <div class="row mb10" id="chartRangeFilter" style="display:none;">
                    <div class="col-lg-12">
                        <div style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                            <div>
                                <label class="control-label mb5">{{ __('dashboard.date_from') }}</label>
                                <input type="date" id="chart-start-date" class="form-control" style="height:34px;">
                            </div>
                            <div>
                                <label class="control-label mb5">{{ __('dashboard.date_to') }}</label>
                                <input type="date" id="chart-end-date" class="form-control" style="height:34px;">
                            </div>
                            <div>
                                <button type="button" class="btn btn-primary btn-sm" id="applyChartRange" style="height:34px;">{{ __('dashboard.filter') }}</button>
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
                                <h2 class="no-margins">{{ $orderStatistic['totalOrders'] }}</h2>
                                <small>{{ __('dashboard.chart_side_total_orders') }}</small>
                                {{-- <div class="stat-percent">48% <i class="fa fa-level-up text-navy"></i></div> --}}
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


@php
    $label = $orderStatistic['revenueChart']['label'] ?? [];
    $orderData = $orderStatistic['revenueChart']['orders'] ?? [];
    $bookingData = $orderStatistic['revenueChart']['bookings'] ?? [];
@endphp

<script>
    var label = @json($label);
    var orderData = @json($orderData);
    var bookingData = @json($bookingData);
</script>
