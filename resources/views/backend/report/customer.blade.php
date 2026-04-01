<form action="{{ route('report.customer') }}" method="get">
    @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('report.seo_default')])
    <div class="wrapper wrapper-content report-product">
        <div class="row mb15">
            <div class="col-lg-5 col-md-12">
                <div class="panel-head">
                    <div class="panel-title">{{ __('report.title_revenue_by_customer_type') }}</div>
                    <div class="panel-description">
                        <p>{{ __('report.desc_customer_intro') }}</p>
                        <p>{{ __('report.desc_customer_filter') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 col-md-12">
                <h2 class="heading-1 panel-title"><span>{{ __('report.filter_search_heading') }}</span></h2>
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="form-row mb15">
                                    <label for="" class="control-label text-left">{{ __('report.start_date') }} @if(!request('search'))<span class="text-danger">{{ __('report.required_mark') }}</span>@endif</label>
                                    <div class="form-date">
                                        <input 
                                            type="text" 
                                            name="startDate" 
                                            value="{{ request('startDate') ?: old('startDate') }}" 
                                            class="form-control datepickerReport" 
                                            placeholder="{{ __('report.optional_placeholder') }}" 
                                            autocomplete="off"
                                        >
                                        <span><i class="fa fa-calendar"></i></span>
                                    </div>
                                </div>       
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="form-row mb15">
                                    <label for="" class="control-label text-left">{{ __('report.end_date') }} @if(!request('search'))<span class="text-danger">{{ __('report.required_mark') }}</span>@endif</label>
                                    <div class="form-date">
                                        <input 
                                            type="text" 
                                            name="endDate" 
                                            value="{{ request('endDate') ?: old('endDate') }}" 
                                            class="form-control datepickerReport" 
                                            placeholder="{{ __('report.optional_placeholder') }}" 
                                            autocomplete="off"
                                        >
                                        <span><i class="fa fa-calendar"></i></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-12 col-md-12 col-sm-12">
                                <div class="form-row mb15">
                                    <label for="search" class="control-label text-left">{{ __('report.search_approx') }}</label>
                                    <input 
                                        type="text" 
                                        name="search" 
                                        id="search"
                                        value="{{ request('search') ?: old('search') }}" 
                                        class="form-control" 
                                        placeholder="{{ __('report.search_placeholder') }}"
                                        autocomplete="off"
                                    >
                                    <small class="form-text text-muted hide-sm">{{ __('report.search_help_small') }}</small>
                                </div>
                            </div>
                            <div class="col-lg-12 col-md-12 col-sm-12">
                                <button class="btn btn-success btn-block-mobile" type="submit" value="name">
                                    <i class="fa fa-search"></i> {{ __('report.submit_report') }}
                                </button>
                                @if(request('search') || (request('startDate') && request('endDate')))
                                    <a href="{{ route('report.customer.export', ['startDate' => request('startDate'), 'endDate' => request('endDate'), 'search' => request('search')]) }}" class="btn btn-primary btn-block-mobile">
                                        <i class="fa fa-file-excel-o"></i> {{ __('report.export_excel') }}
                                    </a>
                                @endif
                                @if(request()->has('search') || request()->has('startDate') || request()->has('endDate'))
                                    <a href="{{ route('report.customer') }}" class="btn btn-default btn-block-mobile">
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
                        <h5><i class="fa fa-shopping-bag"></i> {{ __('report.section_orders_by_customer') }}</h5>
                    </div>
                    <div class="ibox-content time">
                        <div class="table-responsive customer-table-responsive">
                            <table class="table table-striped table-bordered customer-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('report.col_customer_type') }}</th>
                                        <th class="text-center">{{ __('report.col_customer_count_short') }}</th>
                                        <th class="text-center">{{ __('report.col_order_count') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_goods') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_discount_total') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }}{{ __('report.currency_suffix') }}</strong></th>
                                        <th class="text-center hide-sm">{{ __('report.col_rate') }}</th>
                                        <th class="text-left">{{ __('report.col_customer_list') }}</th>
                                        <th class="text-center hide-sm">{{ __('report.col_export_excel') }}</th>
                                        <th class="text-center hide-sm">{{ __('report.col_detail') }}</th>
                                    </tr>
                                </thead>
                            <tbody>
                                @if(isset($reports['orders']) && count($reports['orders']))
                                    @php
                                        $td = ['count_customer','count_order','sum_revenue|format', 'sum_discount|format'];
                                        $customerTypeLabels = [
                                            'personal' => __('report.customer_badge_personal'),
                                            'company' => __('report.customer_badge_company'),
                                            'research_institute' => __('report.customer_badge_research'),
                                            'university' => __('report.customer_badge_university'),
                                        ];
                                    @endphp
                                    @foreach($reports['orders'] as $key => $val)
                                        @php
                                            $customerType = $val['customer_type'] ?? 'personal';
                                            $customers = !empty($val['customers_list']) ? explode(', ', $val['customers_list']) : [];
                                            $customerCount = count($customers);
                                            $revenue = (float)$val['sum_revenue'] - (float)$val['sum_discount'];
                                            $rate = isset($totalOrderRevenue) && $totalOrderRevenue > 0 ? ($revenue / $totalOrderRevenue) * 100 : 0;
                                        @endphp
                                        @if($customerCount > 0)
                                            @foreach($customers as $index => $customer)
                                                @php
                                                    $customerInfo = trim($customer);
                                                    // Parse format: "Tên (Mã)" hoặc chỉ "Tên"
                                                    $customerName = $customerInfo;
                                                    $customerCode = '';
                                                    if (preg_match('/^(.+?)\s*\(([^)]+)\)$/', $customerInfo, $matches)) {
                                                        $customerName = trim($matches[1]);
                                                        $customerCode = trim($matches[2]);
                                                    }
                                                    $isFirstRow = $index === 0;
                                                @endphp
                                                <tr class="table">
                                                    @if($isFirstRow)
                                                        <td class="text-right" rowspan="{{ $customerCount }}">
                                                            {!! $customerTypeLabels[$customerType] ?? $customerTypeLabels['personal'] !!}
                                                        </td>
                                                        @foreach($td as $item)
                                                            @php
                                                                $explode = explode('|', $item);
                                                                $value = (isset($explode[1]) && $explode[1] == 'format' ) ? convert_price($val[$explode[0]], true) : $val[$explode[0]];
                                                            @endphp
                                                            <td class="text-right" rowspan="{{ $customerCount }}">
                                                                {{ $value }}
                                                            </td>
                                                        @endforeach
                                                        <td class="text-right" rowspan="{{ $customerCount }}">{{ convert_price($val['sum_revenue'] - $val['sum_discount'], true) }}</td>
                                                        <td class="text-right" rowspan="{{ $customerCount }}">{{ round($rate, 1).'%' }}</td>
                                                    @endif
                                                    <td class="text-left">
                                                        <span class="text-info" style="font-size: 12px;">
                                                            {{ $customerName }}
                                                            @if($customerCode)
                                                                <span class="text-muted">({{ $customerCode }})</span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        @if($customerCode && (request('startDate') || request('search')))
                                                            <a href="{{ route('report.customer.export.individual', [
                                                                'customer_code' => $customerCode, 
                                                                'startDate' => request('startDate'), 
                                                                'endDate' => request('endDate'),
                                                                'customer_type' => $customerType,
                                                                'search' => request('search')
                                                            ]) }}" 
                                                               class="btn btn-sm btn-success" 
                                                               title="{{ __('report.title_export_customer_excel', ['name' => $customerName]) }}">
                                                                <i class="fa fa-file-excel-o"></i> {{ __('report.btn_excel_short') }}
                                                            </a>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    @if($isFirstRow)
                                                        <td class="text-center" rowspan="{{ $customerCount }}">
                                                            @if(request('startDate') || request('search'))
                                                                <a href="{{ route('report.customer.detail', [
                                                                    'customer_type' => $customerType, 
                                                                    'startDate' => request('startDate'), 
                                                                    'endDate' => request('endDate'),
                                                                    'search' => request('search')
                                                                ]) }}" 
                                                                   class="btn btn-sm btn-info" 
                                                                   title="{{ __('report.title_view_customer_detail') }}">
                                                                    <i class="fa fa-eye"></i> {{ __('report.btn_view_detail') }}
                                                                </a>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr class="table">
                                                <td class="text-right">
                                                    {!! $customerTypeLabels[$customerType] ?? $customerTypeLabels['personal'] !!}
                                                </td>
                                                @foreach($td as $item)
                                                    @php
                                                        $explode = explode('|', $item);
                                                        $value = (isset($explode[1]) && $explode[1] == 'format' ) ? convert_price($val[$explode[0]], true) : $val[$explode[0]];
                                                    @endphp
                                                    <td class="text-right">
                                                        {{ $value }}
                                                    </td>
                                                @endforeach
                                                <td class="text-right">{{ convert_price($val['sum_revenue'] - $val['sum_discount'], true) }}</td>
                                                <td class="text-right">{{ round($rate, 1).'%' }}</td>
                                                <td class="text-left">
                                                    <span class="text-muted">-</span>
                                                </td>
                                                <td class="text-center">
                                                    @if(request('startDate') || request('search'))
                                                        <a href="{{ route('report.customer.detail', [
                                                            'customer_type' => $customerType, 
                                                            'startDate' => request('startDate'), 
                                                            'endDate' => request('endDate'),
                                                            'search' => request('search')
                                                        ]) }}" 
                                                           class="btn btn-sm btn-info" 
                                                           title="{{ __('report.title_view_customer_detail') }}">
                                                            <i class="fa fa-eye"></i> {{ __('report.btn_view_detail') }}
                                                        </a>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="10" class="text-center customer-empty-colspan">{{ __('report.no_data') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Báo cáo TK Nội Bộ -->
            @if(isset($internalReport) && $internalReport)
                <div class="col-lg-12 mb20">
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5><i class="fa fa-building"></i> {{ __('report.section_internal_revenue') }}</h5>
                        </div>
                        <div class="ibox-content time">
                            <div class="table-responsive customer-table-responsive">
                                <table class="table table-striped table-bordered customer-table">
                                    <thead>
                                        <tr>
                                            <th class="text-center">{{ __('report.col_customer_count_short') }}</th>
                                            <th class="text-center">{{ __('report.col_order_count') }}</th>
                                            <th class="text-right hide-md">{{ __('report.col_goods') }}{{ __('report.currency_suffix') }}</th>
                                            <th class="text-right hide-md">{{ __('report.col_discount_total') }}{{ __('report.currency_suffix') }}</th>
                                            <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }}{{ __('report.currency_suffix') }}</strong></th>
                                            <th class="text-left">{{ __('report.col_customer_list') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="table">
                                            <td class="text-center">{{ $internalReport['count_customer'] ?? 0 }}</td>
                                            <td class="text-center">{{ $internalReport['count_order'] ?? 0 }}</td>
                                            <td class="text-right hide-md">{{ convert_price($internalReport['sum_revenue'] ?? 0, true) }}</td>
                                            <td class="text-right hide-md">{{ convert_price($internalReport['sum_discount'] ?? 0, true) }}</td>
                                            <td class="text-right text-danger">
                                                <strong>{{ convert_price(($internalReport['sum_revenue'] ?? 0) - ($internalReport['sum_discount'] ?? 0), true) }}</strong>
                                            </td>
                                            <td class="text-left">
                                                @if(!empty($internalReport['customers_list']))
                                                    @php
                                                        $customers = explode(', ', $internalReport['customers_list']);
                                                    @endphp
                                                    @foreach($customers as $customer)
                                                        @php
                                                            $customerInfo = trim($customer);
                                                            $customerName = $customerInfo;
                                                            $customerCode = '';
                                                            if (preg_match('/^(.+?)\s*\(([^)]+)\)$/', $customerInfo, $matches)) {
                                                                $customerName = trim($matches[1]);
                                                                $customerCode = trim($matches[2]);
                                                            }
                                                        @endphp
                                                        <span class="text-info" style="font-size: 12px; display: block; margin-bottom: 3px;">
                                                            {{ $customerName }}
                                                            @if($customerCode)
                                                                <span class="text-muted">({{ $customerCode }})</span>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Báo cáo Bookings -->
            <div class="col-lg-12 mb20">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-calendar"></i> {{ __('report.section_bookings_by_customer') }}</h5>
                    </div>
                    <div class="ibox-content time">
                        <div class="table-responsive customer-table-responsive">
                            <table class="table table-striped table-bordered customer-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('report.col_customer_type') }}</th>
                                        <th class="text-center">{{ __('report.col_customer_count_short') }}</th>
                                        <th class="text-center">{{ __('report.col_booking_count') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_goods') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_discount_total') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }}{{ __('report.currency_suffix') }}</strong></th>
                                        <th class="text-center hide-sm">{{ __('report.col_rate') }}</th>
                                        <th class="text-left">{{ __('report.col_customer_list') }}</th>
                                        <th class="text-center hide-sm">{{ __('report.col_export_excel') }}</th>
                                    </tr>
                                </thead>
                            <tbody>
                                @if(isset($reports['bookings']) && count($reports['bookings']))
                                    @php
                                        $td = ['count_customer','count_order','sum_revenue|format', 'sum_discount|format'];
                                        $customerTypeLabels = [
                                            'personal' => __('report.customer_badge_personal'),
                                            'company' => __('report.customer_badge_company'),
                                            'research_institute' => __('report.customer_badge_research'),
                                            'university' => __('report.customer_badge_university'),
                                        ];
                                    @endphp
                                    @foreach($reports['bookings'] as $key => $val)
                                        @php
                                            $customerType = $val['customer_type'] ?? 'personal';
                                            $customers = !empty($val['customers_list']) ? explode(', ', $val['customers_list']) : [];
                                            $customerCount = count($customers);
                                            $revenue = (float)$val['sum_revenue'] - (float)$val['sum_discount'];
                                            $rate = isset($totalBookingRevenue) && $totalBookingRevenue > 0 ? ($revenue / $totalBookingRevenue) * 100 : 0;
                                        @endphp
                                        @if($customerCount > 0)
                                            @foreach($customers as $index => $customer)
                                                @php
                                                    $customerInfo = trim($customer);
                                                    // Parse format: "Tên (Mã)" hoặc chỉ "Tên"
                                                    $customerName = $customerInfo;
                                                    $customerCode = '';
                                                    if (preg_match('/^(.+?)\s*\(([^)]+)\)$/', $customerInfo, $matches)) {
                                                        $customerName = trim($matches[1]);
                                                        $customerCode = trim($matches[2]);
                                                    }
                                                    $isFirstRow = $index === 0;
                                                @endphp
                                                <tr class="table">
                                                    @if($isFirstRow)
                                                        <td class="text-right" rowspan="{{ $customerCount }}">
                                                            {!! $customerTypeLabels[$customerType] ?? $customerTypeLabels['personal'] !!}
                                                        </td>
                                                        @foreach($td as $item)
                                                            @php
                                                                $explode = explode('|', $item);
                                                                $value = (isset($explode[1]) && $explode[1] == 'format' ) ? convert_price($val[$explode[0]], true) : $val[$explode[0]];
                                                            @endphp
                                                            <td class="text-right" rowspan="{{ $customerCount }}">
                                                                {{ $value }}
                                                            </td>
                                                        @endforeach
                                                        <td class="text-right" rowspan="{{ $customerCount }}">{{ convert_price($val['sum_revenue'] - $val['sum_discount'], true) }}</td>
                                                        <td class="text-right" rowspan="{{ $customerCount }}">{{ round($rate, 1).'%' }}</td>
                                                    @endif
                                                    <td class="text-left">
                                                        <span class="text-info" style="font-size: 12px;">
                                                            {{ $customerName }}
                                                            @if($customerCode)
                                                                <span class="text-muted">({{ $customerCode }})</span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        @if($customerCode && (request('startDate') || request('search')))
                                                            <a href="{{ route('report.customer.export.individual', [
                                                                'customer_code' => $customerCode, 
                                                                'startDate' => request('startDate'), 
                                                                'endDate' => request('endDate'),
                                                                'customer_type' => $customerType,
                                                                'search' => request('search')
                                                            ]) }}" 
                                                               class="btn btn-sm btn-success" 
                                                               title="{{ __('report.title_export_customer_excel', ['name' => $customerName]) }}">
                                                                <i class="fa fa-file-excel-o"></i> {{ __('report.btn_excel_short') }}
                                                            </a>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr class="table">
                                                <td class="text-right">
                                                    {!! $customerTypeLabels[$customerType] ?? $customerTypeLabels['personal'] !!}
                                                </td>
                                                @foreach($td as $item)
                                                    @php
                                                        $explode = explode('|', $item);
                                                        $value = (isset($explode[1]) && $explode[1] == 'format' ) ? convert_price($val[$explode[0]], true) : $val[$explode[0]];
                                                    @endphp
                                                    <td class="text-right">
                                                        {{ $value }}
                                                    </td>
                                                @endforeach
                                                <td class="text-right">{{ convert_price($val['sum_revenue'] - $val['sum_discount'], true) }}</td>
                                                <td class="text-right">{{ round($rate, 1).'%' }}</td>
                                                <td class="text-left">
                                                    <span class="text-muted">-</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="text-muted">-</span>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="9" class="text-center customer-empty-colspan">{{ __('report.no_data') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- {{  $users->links('pagination::bootstrap-4') }} --}}
    </div>
</form>

<style>
/* Responsive cho báo cáo theo loại khách hàng */
@media (max-width: 991px) {
    .report-product .panel-head {
        margin-bottom: 15px;
    }
    
    .report-product .ibox-title h5 {
        font-size: 14px;
    }
}

@media (max-width: 768px) {
    .customer-table-responsive {
        overflow-x: visible;
    }
    
    .customer-table {
        font-size: 12px;
    }
    
    .customer-table th,
    .customer-table td {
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
    
    .hide-sm {
        display: none !important;
    }
    
    /* Tối ưu cột doanh thu - luôn hiển thị */
    .customer-table th:nth-child(6),
    .customer-table td:nth-child(6) {
        min-width: 100px;
        font-weight: bold;
    }
    
    /* Tối ưu cột danh sách khách hàng */
    .customer-table th:nth-child(8),
    .customer-table td:nth-child(8) {
        max-width: 150px;
        word-wrap: break-word;
    }
    
    /* Badge nhỏ hơn trên mobile */
    .customer-table .badge {
        font-size: 9px;
        padding: 2px 5px;
    }
    
    .customer-table .btn-sm {
        padding: 2px 6px;
        font-size: 10px;
    }
}

@media (max-width: 576px) {
    .customer-table {
        font-size: 10px;
    }
    
    .customer-table th,
    .customer-table td {
        padding: 6px 3px !important;
        font-size: 10px;
    }
    
    /* Giảm width các cột */
    .customer-table th:nth-child(1),
    .customer-table td:nth-child(1) {
        width: 70px;
    }
    
    .customer-table th:nth-child(2),
    .customer-table td:nth-child(2),
    .customer-table th:nth-child(3),
    .customer-table td:nth-child(3) {
        width: 50px;
    }
    
    .customer-table th:nth-child(6),
    .customer-table td:nth-child(6) {
        min-width: 90px;
        font-size: 11px;
    }
    
    .customer-table th:nth-child(8),
    .customer-table td:nth-child(8) {
        max-width: 120px;
        font-size: 9px;
    }
    
    .customer-table .badge {
        font-size: 8px;
        padding: 2px 4px;
    }
    
    .customer-table .badge i {
        font-size: 8px;
    }
    
    .customer-table .btn-sm {
        padding: 2px 4px;
        font-size: 9px;
    }
    
    .customer-table .btn-sm i {
        font-size: 9px;
    }
    
    .report-product .ibox-title h5 {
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

/* Badge styles */
.badge.badge-info {
    background-color: #17a2b8;
    color: white;
    padding: 3px 6px;
    border-radius: 3px;
    font-weight: 500;
    font-size: 10px;
}
.badge.badge-success {
    background-color: #28a745;
    color: white;
    padding: 3px 6px;
    border-radius: 3px;
    font-weight: 500;
    font-size: 10px;
}
.badge.badge-warning {
    background-color: #ffc107;
    color: #212529;
    padding: 3px 6px;
    border-radius: 3px;
    font-weight: 500;
    font-size: 10px;
}
.badge.badge-primary-custom {
    background-color: #6c5ce7;
    color: white;
    padding: 3px 6px;
    border-radius: 3px;
    font-weight: 500;
    font-size: 10px;
}
</style>
