<form action="{{ route('report.time') }}" method="get">
    @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('report.seo_default')])
    <div class="wrapper wrapper-content report-time">
        <div class="row mb15">
            <div class="col-lg-5 col-md-12">
                <div class="panel-head">
                    <div class="panel-title">{{ __('report.title_revenue_by_time') }}</div>
                    <div class="panel-description">
                        <p>{{ __('report.panel_generic_desc_1') }}</p>
                        <p>{!! __('report.panel_generic_desc_2') !!}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 col-md-12">
                <h2 class="heading-1 panel-title"><span>{{ __('report.choose_date_range') }}</span></h2>
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="form-row mb15">
                                    <label for="" class="control-label text-left">{{ __('report.start_date') }}<span class="text-danger">{{ __('report.required_mark') }}</span></label>
                                    <div class="form-date">
                                        <input 
                                            type="text" 
                                            name="startDate" 
                                            value="{{ request('startDate') ?: old('startDate') }}" 
                                            class="form-control datepickerReport" 
                                            placeholder="" 
                                            autocomplete="off"
                                        >
                                        <span><i class="fa fa-calendar"></i></span>
                                    </div>
                                </div>       
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="form-row mb15">
                                    <label for="" class="control-label text-left">{{ __('report.end_date') }}<span class="text-danger">{{ __('report.required_mark') }}</span></label>
                                    <div class="form-date">
                                        <input 
                                            type="text" 
                                            name="endDate" 
                                            value="{{ request('endDate') ?: old('endDate') }}" 
                                            class="form-control datepickerReport"
                                            placeholder="" 
                                            autocomplete="off"
                                        >
                                        <span><i class="fa fa-calendar"></i></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-12 col-md-12 col-sm-12">
                                <button class="btn btn-success btn-block-mobile" type="submit" value="name">
                                    <i class="fa fa-search"></i> {{ __('report.submit_report') }}
                                </button>
                                @if(request('startDate') && request('endDate'))
                                    <a href="{{ route('report.time.export', ['startDate' => request('startDate'), 'endDate' => request('endDate')]) }}" class="btn btn-primary btn-block-mobile">
                                        <i class="fa fa-file-excel-o"></i> {{ __('report.export_excel') }}
                                    </a>
                                @endif
                                @if(request()->has('startDate') || request()->has('endDate'))
                                    <a href="{{ route('report.time') }}" class="btn btn-default btn-block-mobile">
                                        <i class="fa fa-refresh"></i> {{ __('report.refresh') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>      
            </div>
        </div>
        <div class="row">
            <!-- Báo cáo Orders -->
            <div class="col-lg-12 mb20">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-shopping-bag"></i> {{ __('report.section_orders_revenue') }}</h5>
                    </div>
                    <div class="ibox-content time">
                        <div class="table-responsive time-table-responsive">
                            <table class="table table-striped table-bordered time-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('report.col_date') }}</th>
                                        <th class="text-center">{{ __('report.col_customer_count') }}</th>
                                        <th class="text-center">{{ __('report.col_order_count') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_goods') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_discount_total') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }}{{ __('report.currency_suffix') }}</strong></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(isset($reports['orders']) && count($reports['orders']))
                                        @php
                                            $td = ['order_date', 'count_customer', 'count_order', 'sum_revenue|format', 'sum_discount|format'];
                                        @endphp
                                        @foreach($reports['orders'] as $key => $val)
                                            <tr class="table">
                                                <td class="text-center">{{ $val['order_date'] ?? '-' }}</td>
                                                <td class="text-center">{{ $val['count_customer'] ?? 0 }}</td>
                                                <td class="text-center">{{ $val['count_order'] ?? 0 }}</td>
                                                <td class="text-right hide-md">{{ convert_price($val['sum_revenue'] ?? 0, true) }}</td>
                                                <td class="text-right hide-md">{{ convert_price($val['sum_discount'] ?? 0, true) }}</td>
                                                <td class="text-right text-danger">
                                                    <strong>{{ convert_price($val['sum_revenue'] - $val['sum_discount'], true) }}</strong>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="6" class="text-center time-empty-colspan">{{ __('report.no_data') }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Báo cáo Bookings -->
            <div class="col-lg-12 mb20">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-calendar"></i> {{ __('report.section_bookings_revenue') }}</h5>
                    </div>
                    <div class="ibox-content time">
                        <div class="table-responsive time-table-responsive">
                            <table class="table table-striped table-bordered time-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('report.col_date') }}</th>
                                        <th class="text-center">{{ __('report.col_customer_count') }}</th>
                                        <th class="text-center">{{ __('report.col_booking_count') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_goods') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_discount_total') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }}{{ __('report.currency_suffix') }}</strong></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(isset($reports['bookings']) && count($reports['bookings']))
                                        @php
                                            $td = ['order_date', 'count_customer', 'count_order', 'sum_revenue|format', 'sum_discount|format'];
                                        @endphp
                                        @foreach($reports['bookings'] as $key => $val)
                                            <tr class="table">
                                                <td class="text-center">{{ $val['order_date'] ?? '-' }}</td>
                                                <td class="text-center">{{ $val['count_customer'] ?? 0 }}</td>
                                                <td class="text-center">{{ $val['count_order'] ?? 0 }}</td>
                                                <td class="text-right hide-md">{{ convert_price($val['sum_revenue'] ?? 0, true) }}</td>
                                                <td class="text-right hide-md">{{ convert_price($val['sum_discount'] ?? 0, true) }}</td>
                                                <td class="text-right text-danger">
                                                    <strong>{{ convert_price($val['sum_revenue'] - $val['sum_discount'], true) }}</strong>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="6" class="text-center time-empty-colspan">{{ __('report.no_data') }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Báo cáo chi tiết đơn hàng -->
            @if(isset($orderDetails) && count($orderDetails) > 0)
            <div class="col-lg-12 mb20">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-list"></i> {{ __('report.section_order_customer_detail') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive time-detail-table-responsive">
                            <table class="table table-striped table-bordered table-hover time-detail-table">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 40px;">{{ __('report.col_stt') }}</th>
                                        <th class="text-center">{{ __('report.col_order_id') }}</th>
                                        <th class="text-center hide-sm">{{ __('report.col_order_date') }}</th>
                                        <th class="text-left hide-md">{{ __('report.col_customer_code') }}</th>
                                        <th class="text-left">{{ __('report.col_customer_name') }}</th>
                                        <th class="text-left hide-sm">{{ __('report.col_customer_type') }}</th>
                                        <th class="text-left hide-md">{{ __('report.col_province') }}</th>
                                        <th class="text-left hide-sm">{{ __('report.col_address') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_goods_short') }} {{ __('report.currency_suffix') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_discount_short') }} {{ __('report.currency_suffix') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }} {{ __('report.currency_suffix') }}</strong></th>
                                        <th class="text-center">{{ __('report.col_payment_status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($orderDetails as $index => $order)
                                        @php
                                            $customerTypeLabels = [
                                                'personal' => __('report.customer_type_personal'),
                                                'company' => __('report.customer_type_company'),
                                                'research_institute' => __('report.customer_type_research'),
                                                'university' => __('report.customer_type_university_full'),
                                            ];
                                            $customerType = $customerTypeLabels[$order->customer_type ?? 'personal'] ?? __('report.customer_type_personal');
                                            $paymentLabels = [
                                                'paid' => __('report.payment_paid'),
                                                'debt' => __('report.payment_debt'),
                                                'fund' => __('report.payment_fund'),
                                                'promotional' => __('report.payment_promotional'),
                                                'unpaid' => __('report.payment_unpaid'),
                                            ];
                                            $paymentStatus = $paymentLabels[$order->payment ?? 'unpaid'] ?? __('report.payment_na');
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $index + 1 }}</td>
                                            <td class="text-center">{{ $order->id }}</td>
                                            <td class="text-center hide-sm">{{ date('d/m/Y', strtotime($order->created_at)) }}</td>
                                            <td class="text-left hide-md">{{ $order->customer_code ?? '-' }}</td>
                                            <td class="text-left"><strong>{{ $order->customer_name ?? $order->fullname ?? '-' }}</strong></td>
                                            <td class="text-left hide-sm">{{ $customerType }}</td>
                                            <td class="text-left hide-md">{{ $order->province_name ?? '-' }}</td>
                                            <td class="text-left hide-sm">{{ $order->address ?? '-' }}</td>
                                            <td class="text-right hide-md">{{ convert_price($order->order_total ?? 0, true) }}</td>
                                            <td class="text-right hide-md">{{ convert_price($order->order_discount ?? 0, true) }}</td>
                                            <td class="text-right text-danger">
                                                <strong>{{ convert_price($order->order_revenue ?? 0, true) }}</strong>
                                            </td>
                                            <td class="text-center">{!! $paymentStatus !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
        {{-- {{  $users->links('pagination::bootstrap-4') }} --}}
    </div>
</form>

<style>
/* Responsive cho báo cáo theo thời gian */
@media (max-width: 991px) {
    .report-time .panel-head {
        margin-bottom: 15px;
    }
    
    .report-time .ibox-title h5 {
        font-size: 14px;
    }
}

@media (max-width: 768px) {
    .time-table-responsive {
        overflow-x: visible;
    }
    
    .time-table {
        font-size: 12px;
    }
    
    .time-table th,
    .time-table td {
        padding: 8px 4px !important;
        font-size: 11px;
    }
    
    .btn-block-mobile {
        width: 100%;
        margin-bottom: 8px;
    }
    
    .btn-block-mobile:last-child {
        margin-bottom: 0;
    }
    
    /* Ẩn các cột không quan trọng trên mobile */
    .hide-md {
        display: none !important;
    }
    
    /* Tối ưu cột doanh thu - luôn hiển thị */
    .time-table th:nth-child(6),
    .time-table td:nth-child(6) {
        min-width: 100px;
        font-weight: bold;
    }
    
    /* Chi tiết đơn hàng */
    .time-detail-table-responsive {
        overflow-x: visible;
    }
    
    .time-detail-table {
        font-size: 11px;
    }
    
    .time-detail-table th,
    .time-detail-table td {
        padding: 6px 3px !important;
        font-size: 10px;
    }
    
    .hide-sm {
        display: none !important;
    }
}

@media (max-width: 576px) {
    .time-table {
        font-size: 10px;
    }
    
    .time-table th,
    .time-table td {
        padding: 6px 3px !important;
        font-size: 10px;
    }
    
    /* Giảm width các cột */
    .time-table th:nth-child(1),
    .time-table td:nth-child(1) {
        width: 70px;
    }
    
    .time-table th:nth-child(2),
    .time-table td:nth-child(2),
    .time-table th:nth-child(3),
    .time-table td:nth-child(3) {
        width: 50px;
    }
    
    .time-table th:nth-child(6),
    .time-table td:nth-child(6) {
        min-width: 90px;
        font-size: 11px;
    }
    
    .time-detail-table {
        font-size: 9px;
    }
    
    .time-detail-table th,
    .time-detail-table td {
        padding: 5px 2px !important;
        font-size: 9px;
    }
    
    .time-detail-table th:nth-child(1),
    .time-detail-table td:nth-child(1) {
        width: 30px;
    }
    
    .time-detail-table th:nth-child(2),
    .time-detail-table td:nth-child(2) {
        width: 50px;
    }
    
    .time-detail-table th:nth-child(5),
    .time-detail-table td:nth-child(5) {
        max-width: 100px;
        word-wrap: break-word;
    }
    
    .time-detail-table th:nth-child(11),
    .time-detail-table td:nth-child(11) {
        min-width: 80px;
        font-size: 10px;
    }
    
    .time-detail-table th:nth-child(12),
    .time-detail-table td:nth-child(12) {
        width: 60px;
    }
    
    .report-time .ibox-title h5 {
        font-size: 13px;
        line-height: 1.3;
    }
}

@media (min-width: 769px) {
    .hide-md {
        display: table-cell !important;
    }
}

@media (min-width: 577px) {
    .hide-sm {
        display: table-cell !important;
    }
}
</style>