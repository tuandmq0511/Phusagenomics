<form action="{{ route('report.customer.detail') }}" method="get">
    @include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('report.seo_default')])
    <div class="wrapper wrapper-content report-customer-detail">
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="panel-head">
                    <div class="panel-title">
                        {{ __('report.detail_title_prefix') }}
                        @php
                            $customerTypeBadges = [
                                'personal' => __('report.customer_badge_personal'),
                                'company' => __('report.customer_badge_company'),
                                'research_institute' => __('report.customer_badge_research'),
                                'university' => __('report.customer_badge_university'),
                            ];
                        @endphp
                        {!! $customerTypeBadges[$customerType] ?? $customerType !!}
                    </div>
                    <div class="panel-description">
                        @if(request('startDate') && request('endDate'))
                            <p>{!! __('report.detail_date_range', ['start' => e(request('startDate')), 'end' => e(request('endDate'))]) !!}</p>
                        @elseif(request('search'))
                            <p>{!! __('report.detail_search_label', ['term' => e(request('search'))]) !!}</p>
                        @endif
                        <p>
                            <a href="{{ route('report.customer', ['startDate' => request('startDate'), 'endDate' => request('endDate'), 'search' => request('search')]) }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> {{ __('report.back_to_customer_report') }}
                            </a>
                            @if(request('startDate') || request('search'))
                                <a href="{{ route('report.customer.detail.export', ['customer_type' => $customerType, 'startDate' => request('startDate'), 'endDate' => request('endDate'), 'search' => request('search')]) }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-file-excel-o"></i> {{ __('report.export_excel') }}
                                </a>
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb15">
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-content text-center">
                        <h1 class="no-margins">{{ number_format($summary['total_customers']) }}</h1>
                        <div class="stat-percent font-bold text-info">
                            <i class="fa fa-users"></i>
                        </div>
                        <small>{{ __('report.summary_total_customers') }}</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-content text-center">
                        <h1 class="no-margins">{{ number_format($summary['total_orders']) }}</h1>
                        <div class="stat-percent font-bold text-navy">
                            <i class="fa fa-shopping-cart"></i>
                        </div>
                        <small>{{ __('report.summary_total_orders') }}</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-content text-center">
                        <h1 class="no-margins">{{ convert_price($summary['total_revenue'], true) }}</h1>
                        <div class="stat-percent font-bold text-success">
                            <i class="fa fa-money"></i>
                        </div>
                        <small>{{ __('report.summary_total_revenue') }}</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter and Pagination -->
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="filter-wrapper">
                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                <div class="perpage">
                                    @php
                                        $perpage = request('perpage') ?: 20;
                                    @endphp
                                    <div class="uk-flex uk-flex-middle">
                                        <select name="perpage" class="form-control input-sm perpage filter mr10">
                                            @for($i = 20; $i<= 200; $i+=20)
                                            <option {{ ($perpage == $i)  ? 'selected' : '' }}  value="{{ $i }}">{{ __('report.per_page_option', ['count' => $i]) }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                                <div class="action">
                                    <span class="text-muted">{{ __('report.pagination_customers', ['from' => $customers->firstItem() ?? 0, 'to' => $customers->lastItem() ?? 0, 'total' => $customers->total()]) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer List Table -->
        <div class="row">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-content">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th class="text-center">{{ __('report.col_customer_code') }}</th>
                                    <th>{{ __('report.col_customer_name') }}</th>
                                    <th>{{ __('report.col_email') }}</th>
                                    <th class="text-center">{{ __('report.col_phone') }}</th>
                                    <th>{{ __('report.col_company_org') }}</th>
                                    <th class="text-right">{{ __('report.col_orders_count') }}</th>
                                    <th class="text-right">{{ __('report.col_revenue') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($customers->count() > 0)
                                    @foreach($customers as $customer)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge badge-primary">{{ $customer->code }}</span>
                                        </td>
                                        <td>
                                            <strong>{{ $customer->name }}</strong>
                                        </td>
                                        <td>{{ $customer->email }}</td>
                                        <td class="text-center">{{ $customer->phone }}</td>
                                        <td>
                                            @if($customer->vat_company)
                                                <i class="fa fa-building text-success"></i> {{ $customer->vat_company }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <span class="badge badge-info">{{ number_format($customer->total_orders) }}</span>
                                        </td>
                                        <td class="text-right">
                                            <strong class="text-success">{{ convert_price($customer->total_revenue, true) }}</strong>
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">{{ __('report.no_data') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>

                        <!-- Pagination -->
                        <div class="mt15">
                            {{ $customers->appends(request()->query())->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden inputs to preserve filter state -->
    <input type="hidden" name="customer_type" value="{{ $customerType }}">
    @if(request('startDate'))
        <input type="hidden" name="startDate" value="{{ request('startDate') }}">
    @endif
    @if(request('endDate'))
        <input type="hidden" name="endDate" value="{{ request('endDate') }}">
    @endif
    @if(request('search'))
        <input type="hidden" name="search" value="{{ request('search') }}">
    @endif
</form>

<style>
.badge.badge-primary {
    background-color: #007bff;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-info {
    background-color: #17a2b8;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-success {
    background-color: #28a745;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-warning {
    background-color: #ffc107;
    color: #212529;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.badge.badge-primary-custom {
    background-color: #6c5ce7;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 12px;
}
.stat-percent {
    font-size: 30px;
    margin-top: 10px;
}
.no-margins {
    margin: 10px 0;
    font-size: 36px;
    font-weight: 600;
}
</style>

<script>
$(document).ready(function() {
    // Auto submit when changing perpage
    $('.perpage').on('change', function() {
        $(this).closest('form').submit();
    });
});
</script>

