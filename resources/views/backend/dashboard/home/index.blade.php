@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'] ?? __('dashboard.page_title')])
<div class="wrapper wrapper-content">
    @include('backend.dashboard.component.statistic')
    @include('backend.dashboard.component.chart')
    <div class="row">
        <div class="col-lg-6">
            @include('backend.dashboard.component.order')
        </div>
        <div class="col-lg-6">
            @include('backend.dashboard.booking.component.booking')
        </div>
    </div>
</div>

