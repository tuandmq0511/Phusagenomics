<form action="{{ route('report.debt') }}" method="get">
    @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('report.seo_default')])
    <div class="wrapper wrapper-content report-debt">
        <div class="row mb15">
            <div class="col-lg-5 col-md-12">
                <div class="panel-head">
                    <div class="panel-title">{{ __('report.title_debt') }}</div>
                    <div class="panel-description">
                        <p>{{ __('report.desc_debt_1') }}</p>
                        <p>{{ __('report.desc_debt_2') }}</p>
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
                                    <label for="" class="control-label text-left">{{ __('report.start_date') }}</label>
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
                                    <label for="" class="control-label text-left">{{ __('report.end_date') }}</label>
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
                                @if(request()->has('search') || request()->has('startDate') || request()->has('endDate'))
                                    <a 
                                        href="{{ route('report.debt.export', ['startDate' => request('startDate'), 'endDate' => request('endDate'), 'search' => request('search')]) }}" 
                                        class="btn btn-primary btn-block-mobile"
                                        title="{{ __('report.title_export_debt_report') }}"
                                    >
                                        <i class="fa fa-file-excel-o"></i> {{ __('report.export_excel') }}
                                    </a>
                                    <a href="{{ route('report.debt') }}" class="btn btn-default btn-block-mobile">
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
            <div class="col-lg-12 mb20">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-money"></i> {{ __('report.section_debt_list') }}</h5>
                        @if($customers->count() > 0)
                        <div class="ibox-tools">
                            <span class="label label-primary">{{ __('report.label_total_customers', ['count' => number_format($totalCustomers)]) }}</span>
                            <span class="label label-danger">{{ __('report.label_total_debt', ['amount' => number_format($totalOutstandingDebt)]) }}</span>
                        </div>
                        @endif
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive debt-table-responsive">
                            <table class="table table-striped table-bordered table-hover debt-table">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 50px;">{{ __('report.col_stt') }}</th>
                                        <th class="text-center">{{ __('report.col_customer_code') }}</th>
                                        <th class="text-left">{{ __('report.col_customer_name') }}</th>
                                        <th class="text-left hide-sm">{{ __('report.col_company') }}</th>
                                        <th class="text-center">{{ __('report.col_orders_count') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_total_payable') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_total_paid') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_outstanding_debt') }}</strong></th>
                                        <th class="text-center">{{ __('report.col_export_excel') }}</th>
                                        <th class="text-left hide-sm">{{ __('report.col_email') }}</th>
                                        <th class="text-center hide-md">{{ __('report.col_phone') }}</th>
                                        <th class="text-center hide-sm">{{ __('report.col_customer_type') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if($customers->count() > 0)
                                        @php
                                            $customerTypeLabels = [
                                                'personal' => __('report.customer_badge_personal'),
                                                'company' => __('report.customer_badge_company'),
                                                'research_institute' => __('report.customer_badge_research'),
                                                'university' => __('report.customer_badge_university_full'),
                                            ];
                                        @endphp
                                        @foreach($customers as $index => $customer)
                                            <tr>
                                                <td class="text-center">{{ $customers->firstItem() + $index }}</td>
                                                <td class="text-center">{{ $customer->code ?? __('report.not_available') }}</td>
                                                <td class="text-left"><strong>{{ $customer->name ?? __('report.not_available') }}</strong></td>
                                                <td class="text-left hide-sm">{{ $customer->company ?? '-' }}</td>
                                                <td class="text-center">{{ number_format($customer->total_orders ?? 0) }}</td>
                                                <td class="text-right hide-md">{{ number_format($customer->total_payable ?? 0) }}</td>
                                                <td class="text-right hide-md">{{ number_format($customer->total_paid ?? 0) }}</td>
                                                <td class="text-right text-danger">
                                                    <strong>{{ number_format($customer->outstanding_debt ?? 0) }}</strong>
                                                </td>
                                                <td class="text-center">
                                                    <a
                                                        href="{{ route('report.debt.export.customer', ['customer' => $customer->id, 'startDate' => request('startDate'), 'endDate' => request('endDate'), 'search' => request('search')]) }}"
                                                        class="btn btn-xs btn-primary"
                                                        title="{{ __('report.title_export_customer_debt') }}"
                                                    >
                                                        <i class="fa fa-file-excel-o"></i>
                                                    </a>
                                                </td>
                                                <td class="text-left hide-sm">{{ $customer->email ?? '-' }}</td>
                                                <td class="text-center hide-md">{{ $customer->phone ?? '-' }}</td>
                                                <td class="text-center hide-sm">
                                                    {!! $customerTypeLabels[$customer->customer_type] ?? $customer->customer_type !!}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="12" class="text-center debt-empty-colspan">
                                                @if(request()->has('search') || request()->has('startDate') || request()->has('endDate'))
                                                    {{ __('report.debt_empty_no_match') }}
                                                @else
                                                    {{ __('report.debt_empty_prompt') }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                                @if($customers->count() > 0)
                                <!-- Desktop footer -->
                                <tfoot class="hide-sm">
                                    <tr class="info">
                                        <th colspan="4" class="text-right"><strong>{{ __('report.footer_grand_total') }}</strong></th>
                                        <th class="text-center"><strong>{{ number_format($customers->sum('total_orders')) }}</strong></th>
                                        <th class="text-right"><strong>{{ number_format($customers->sum('total_payable')) }}</strong></th>
                                        <th class="text-right"><strong>{{ number_format($customers->sum('total_paid')) }}</strong></th>
                                        <th class="text-right text-danger">
                                            <strong>{{ number_format($totalOutstandingDebt) }}</strong>
                                        </th>
                                        <th class="text-center"></th>
                                        <th colspan="3"></th>
                                    </tr>
                                </tfoot>
                                <!-- Mobile footer -->
                                <tfoot class="show-sm" style="display: none;">
                                    <tr class="info">
                                        <th colspan="3" class="text-right"><strong>{{ __('report.footer_grand_total') }}</strong></th>
                                        <th class="text-center"><strong>{{ number_format($customers->sum('total_orders')) }}</strong></th>
                                        <th class="text-right text-danger">
                                            <strong>{{ number_format($totalOutstandingDebt) }}</strong>
                                        </th>
                                        <th class="text-center"></th>
                                    </tr>
                                </tfoot>
                                @endif
                            </table>
                        </div>
                        
                        @if($customers->count() > 0)
                        <!-- Pagination -->
                        <div class="row">
                            <div class="col-lg-12">
                                {{ $customers->appends(request()->query())->links() }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<style>
/* Responsive cho báo cáo công nợ */
@media (max-width: 991px) {
    .report-debt .panel-head {
        margin-bottom: 15px;
    }
    
    .report-debt .ibox-title h5 {
        font-size: 14px;
    }
    
    .report-debt .ibox-tools {
        margin-top: 10px;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    
    .report-debt .ibox-tools .label {
        font-size: 11px;
        padding: 4px 8px;
    }
}

@media (max-width: 768px) {
    .debt-table-responsive {
        overflow-x: visible;
    }
    
    .debt-table {
        font-size: 12px;
    }
    
    .debt-table th,
    .debt-table td {
        padding: 8px 4px !important;
        font-size: 11px;
    }
    
    .debt-table th.text-right,
    .debt-table td.text-right {
        text-align: right;
    }
    
    .debt-table .btn-xs {
        padding: 2px 6px;
        font-size: 10px;
    }
    
    .btn-block-mobile {
        width: 100%;
        margin-bottom: 8px;
    }
    
    .btn-block-mobile:last-child {
        margin-bottom: 0;
    }
    
    /* Ẩn các cột không quan trọng trên mobile */
    .hide-sm {
        display: none !important;
    }
    
    .hide-md {
        display: none !important;
    }
    
    /* Tối ưu cột công nợ - luôn hiển thị */
    .debt-table th:nth-child(8),
    .debt-table td:nth-child(8) {
        min-width: 100px;
        font-weight: bold;
    }
    
    /* Tối ưu cột tên khách hàng */
    .debt-table th:nth-child(3),
    .debt-table td:nth-child(3) {
        max-width: 150px;
        word-wrap: break-word;
    }
}

@media (max-width: 576px) {
    .debt-table {
        font-size: 10px;
    }
    
    .debt-table th,
    .debt-table td {
        padding: 6px 3px !important;
        font-size: 10px;
    }
    
    .debt-table th.text-center,
    .debt-table td.text-center {
        text-align: center;
    }
    
    .debt-table .btn-xs {
        padding: 2px 4px;
        font-size: 9px;
    }
    
    .debt-table .btn-xs i {
        font-size: 9px;
    }
    
    /* Giảm width các cột */
    .debt-table th:nth-child(1),
    .debt-table td:nth-child(1) {
        width: 35px;
    }
    
    .debt-table th:nth-child(2),
    .debt-table td:nth-child(2) {
        width: 60px;
    }
    
    .debt-table th:nth-child(3),
    .debt-table td:nth-child(3) {
        max-width: 120px;
        font-size: 10px;
    }
    
    .debt-table th:nth-child(5),
    .debt-table td:nth-child(5) {
        width: 50px;
    }
    
    .debt-table th:nth-child(8),
    .debt-table td:nth-child(8) {
        min-width: 90px;
        font-size: 11px;
    }
    
    .debt-table th:nth-child(9),
    .debt-table td:nth-child(9) {
        width: 40px;
    }
    
    /* Tối ưu footer */
    .debt-table tfoot th {
        font-size: 10px;
        padding: 6px 3px !important;
    }
    
    .report-debt .ibox-title h5 {
        font-size: 13px;
        line-height: 1.3;
    }
    
    .report-debt .ibox-tools {
        flex-direction: column;
        width: 100%;
    }
    
    .report-debt .ibox-tools .label {
        width: 100%;
        text-align: center;
        margin-bottom: 5px;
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

@media (min-width: 769px) {
    .hide-md {
        display: table-cell !important;
    }
}

@media (min-width: 577px) {
    .hide-sm {
        display: table-cell !important;
    }
    
    .show-sm {
        display: none !important;
    }
}

/* Hiển thị/ẩn footer theo màn hình */
@media (max-width: 768px) {
    .debt-table tfoot.hide-sm {
        display: none !important;
    }
    
    .debt-table tfoot.show-sm {
        display: table-footer-group !important;
    }
}

@media (min-width: 769px) {
    .debt-table tfoot.hide-sm {
        display: table-footer-group !important;
    }
    
    .debt-table tfoot.show-sm {
        display: none !important;
    }
}
</style>


