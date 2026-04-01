<div class="row">
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-success pull-right">Tháng</span>
                <h5>Đặt lịch trong tháng</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $bookingStatistic['bookingCurrentMonth'] }}</h1>
                {!! growHtml($bookingStatistic['grow']) !!}
                <small>Tăng trưởng so với tháng trước</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-info pull-right">Tổng số đặt lịch</span>
                <h5>Bookings</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $bookingStatistic['totalBookings'] }}</h1>
                @php
                    $cancelRate = ($bookingStatistic['totalBookings'] ?? 0) > 0
                        ? (($bookingStatistic['cancelledBookings'] ?? 0) / $bookingStatistic['totalBookings']) * 100
                        : 0;
                @endphp
                <div class="stat-percent font-bold text-info">{{ number_format($cancelRate, 1) }}%</div>
                <small>Số booking hủy {{ $bookingStatistic['cancelledBookings'] }} chiếm tỷ lệ</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-primary pull-right">Total</span>
                <h5>Tổng doanh thu</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ convert_price($bookingStatistic['totalRevenue'], true) }}đ</h1>
                <small>Tổng doanh thu</small>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-danger pull-right">Customer</span>
                <h5>Tổng số khách hàng</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ $bookingStatistic['totalCustomers'] }}</h1>
                <small>Tổng số khách hàng</small>
            </div>
        </div>
    </div>
</div>

