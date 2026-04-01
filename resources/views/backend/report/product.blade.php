<form action="{{ route('report.product') }}" method="get">
    @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('report.seo_default')])
    <div class="wrapper wrapper-content report-product">
        <div class="row mb15">
            <div class="col-lg-5 col-md-12">
                <div class="panel-head">
                    <div class="panel-title">{{ __('report.title_revenue_by_product') }}</div>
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
                                    <a href="{{ route('report.product.export', ['startDate' => request('startDate'), 'endDate' => request('endDate')]) }}" class="btn btn-primary btn-block-mobile">
                                        <i class="fa fa-file-excel-o"></i> {{ __('report.export_excel') }}
                                    </a>
                                @endif
                                @if(request()->has('startDate') || request()->has('endDate'))
                                    <a href="{{ route('report.product') }}" class="btn btn-default btn-block-mobile">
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
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5><i class="fa fa-cube"></i> {{ __('report.title_revenue_by_product') }}</h5>
                    </div>
                    <div class="ibox-content time">
                        <div class="table-responsive product-table-responsive">
                            <table class="table table-striped table-bordered product-table">
                                <thead>
                                    <tr>
                                        <th class="text-right">{{ __('report.col_sku') }}</th>
                                        <th class="text-left">{{ __('report.col_product_name') }}</th>
                                        <th class="text-center">{{ __('report.col_customer_count_short') }}</th>
                                        <th class="text-center">{{ __('report.col_qty_sold') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_goods') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right hide-md">{{ __('report.col_discount_total') }}{{ __('report.currency_suffix') }}</th>
                                        <th class="text-right text-danger"><strong>{{ __('report.col_revenue') }}{{ __('report.currency_suffix') }}</strong></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($reports))
                                    @php
                                        $td = ['sku', 'product_name', 'count_customer','count_order','sum_revenue|format', 'sum_discount|format'];
                                    @endphp
                                    @foreach($reports as $key => $val)
                                        <tr class="table">
                                            <td class="text-right">{{ $val['sku'] ?? '-' }}</td>
                                            <td class="text-left"><strong>{{ $val['product_name'] ?? '-' }}</strong></td>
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
                                        <td colspan="7" class="text-center product-empty-colspan">{{ __('report.no_data') }}</td>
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
/* Responsive cho báo cáo sản phẩm */
@media (max-width: 991px) {
    .report-product .panel-head {
        margin-bottom: 15px;
    }
    
    .report-product .ibox-title h5 {
        font-size: 14px;
    }
}

@media (max-width: 768px) {
    .product-table-responsive {
        overflow-x: visible;
    }
    
    .product-table {
        font-size: 12px;
    }
    
    .product-table th,
    .product-table td {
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
    
    /* Tối ưu cột tên sản phẩm */
    .product-table th:nth-child(2),
    .product-table td:nth-child(2) {
        max-width: 150px;
        word-wrap: break-word;
    }
    
    /* Tối ưu cột doanh thu - luôn hiển thị */
    .product-table th:nth-child(7),
    .product-table td:nth-child(7) {
        min-width: 100px;
        font-weight: bold;
    }
}

@media (max-width: 576px) {
    .product-table {
        font-size: 10px;
    }
    
    .product-table th,
    .product-table td {
        padding: 6px 3px !important;
        font-size: 10px;
    }
    
    /* Giảm width các cột */
    .product-table th:nth-child(1),
    .product-table td:nth-child(1) {
        width: 60px;
    }
    
    .product-table th:nth-child(2),
    .product-table td:nth-child(2) {
        max-width: 120px;
        font-size: 10px;
    }
    
    .product-table th:nth-child(3),
    .product-table td:nth-child(3),
    .product-table th:nth-child(4),
    .product-table td:nth-child(4) {
        width: 50px;
    }
    
    .product-table th:nth-child(7),
    .product-table td:nth-child(7) {
        min-width: 90px;
        font-size: 11px;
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
</style>
