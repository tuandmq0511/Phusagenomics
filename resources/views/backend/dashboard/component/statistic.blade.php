<div class="row">
    <div class="col-lg-12 mb15">
        <div class="pull-right">
            <a href="{{ route('dashboard.exportCustomers') }}" class="btn btn-success mr5">
                <i class="fa fa-file-excel-o"></i> {{ __('dashboard.export_customers_excel') }}
            </a>
            <a href="{{ route('dashboard.export') }}" class="btn btn-primary">
                <i class="fa fa-file-excel-o"></i> {{ __('dashboard.export_report_excel') }}
            </a>
        </div>
    </div>
    
    <!-- Thống kê Orders -->
    <div class="col-lg-12 mb20">
        <h4><i class="fa fa-shopping-bag"></i> {{ __('dashboard.stats_orders_heading') }}</h4>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-success pull-right">{{ __('dashboard.label_month') }}</span>
                <h5>{{ __('dashboard.orders_this_month') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $orderStatistic['orderCurrentMonth'] }}</h1>
                {!! growHtml($orderStatistic['grow']) !!}
                <small>{{ __('dashboard.growth_vs_last_month') }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-info pull-right">{{ __('dashboard.label_total_orders_count') }}</span>
                <h5>{{ __('dashboard.orders') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $orderStatistic['totalOrders'] }}</h1>
                <div class="stat-percent font-bold text-info">{{ $orderStatistic['cancelledPercent'] }}%</div>
                <small>{{ __('dashboard.cancelled_orders_note', ['count' => $orderStatistic['cancleOrders']]) }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-primary pull-right">{{ __('dashboard.label_total') }}</span>
                <h5>{{ __('dashboard.total_orders_revenue') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ convert_price($orderStatistic['revenue'], true) }}đ</h1>
                <small>{{ __('dashboard.total_orders_revenue') }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-danger pull-right">{{ __('dashboard.label_customer') }}</span>
                <h5>{{ __('dashboard.total_order_customers') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $customerStatistic['totalCustomers'] }}</h1>
                <small>{{ __('dashboard.total_order_customers') }}</small>
            </div>
        </div>
    </div>
    
    <!-- Thống kê Bookings -->
    @if(isset($bookingStatistic))
    <div class="col-lg-12 mb20 mt20">
        <h4><i class="fa fa-calendar"></i> {{ __('dashboard.stats_bookings_heading') }}</h4>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-success pull-right">{{ __('dashboard.label_month') }}</span>
                <h5>{{ __('dashboard.bookings_this_month') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $bookingStatistic['bookingCurrentMonth'] }}</h1>
                {!! growHtml($bookingStatistic['grow']) !!}
                <small>{{ __('dashboard.growth_vs_last_month') }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-info pull-right">{{ __('dashboard.label_total_bookings_count') }}</span>
                <h5>{{ __('dashboard.bookings') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $bookingStatistic['totalBookings'] }}</h1>
                <div class="stat-percent font-bold text-info">{{ $bookingStatistic['cancelledPercent'] }}%</div>
                <small>{{ __('dashboard.cancelled_bookings_note', ['count' => $bookingStatistic['cancelledBookings']]) }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-primary pull-right">{{ __('dashboard.label_total') }}</span>
                <h5>{{ __('dashboard.total_bookings_revenue') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ convert_price($bookingStatistic['totalRevenue'], true) }}đ</h1>
                <small>{{ __('dashboard.total_bookings_revenue') }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-danger pull-right">{{ __('dashboard.label_customer') }}</span>
                <h5>{{ __('dashboard.total_booking_customers') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $bookingStatistic['totalCustomers'] }}</h1>
                <small>{{ __('dashboard.total_booking_customers') }}</small>
            </div>
        </div>
    </div>
    @endif
</div>
