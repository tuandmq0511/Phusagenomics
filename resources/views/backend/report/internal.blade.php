<form action="{{ route('report.internal') }}" method="get">
    @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('report.seo_default')])
    <div class="wrapper wrapper-content report-product">
        <div class="row mb15">
            <div class="col-lg-5 col-md-12">
                <div class="panel-head">
                    <div class="panel-title">{{ __('report.title_internal') }}</div>
                    <div class="panel-description">
                        <p>{{ __('report.desc_internal_1') }}</p>
                        <p>{{ __('report.desc_internal_2') }}</p>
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
                                    <label for="" class="control-label text-left">{{ __('report.start_date') }}<span class="text-danger">{{ __('report.required_mark') }}</span></label>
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
                                    <label for="" class="control-label text-left">{{ __('report.end_date') }}<span class="text-danger">{{ __('report.required_mark') }}</span></label>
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
                                <button class="btn btn-success btn-block-mobile" type="submit" value="name">
                                    <i class="fa fa-search"></i> {{ __('report.submit_report') }}
                                </button>
                                @if(request('startDate') && request('endDate'))
                                    <a href="{{ route('report.internal.export', ['startDate' => request('startDate'), 'endDate' => request('endDate')]) }}" class="btn btn-primary btn-block-mobile">
                                        <i class="fa fa-file-excel-o"></i> {{ __('report.export_excel') }}
                                    </a>
                                @endif
                                @if(request()->has('startDate') || request()->has('endDate'))
                                    <a href="{{ route('report.internal') }}" class="btn btn-default btn-block-mobile">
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
            <!-- Báo cáo TK Nội Bộ -->
            <div class="col-lg-12 mb20">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-building"></i> {{ __('report.title_internal') }}</h5>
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
                                    @if(isset($internalReport) && $internalReport)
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
                                    @else
                                        <tr>
                                            <td colspan="6" class="text-center customer-empty-colspan">{{ __('report.internal_no_data') }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<style>
/* Responsive cho báo cáo TK nội bộ */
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
}

@media (min-width: 769px) {
    .hide-md {
        display: table-cell !important;
    }
}
</style>

