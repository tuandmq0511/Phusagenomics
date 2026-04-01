
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['index']['title']])

<!-- Voucher statistics -->
@if(isset($promotions) && $promotions->count() > 0)
<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox">
            <div class="ibox-title">
                <h5>{{ __('messages.promotion.index.voucher_stats') }}</h5>
            </div>
            <div class="ibox-content">
                <div class="row">
                    <div class="col-lg-3">
                        <div class="stat-box">
                            <div class="stat-icon bg-primary">
                                <i class="fa fa-ticket"></i>
                            </div>
                            <div class="stat-content">
                                <h3>{{ $promotions->where('method', 'voucher')->count() }}</h3>
                                <p>{{ __('messages.promotion.index.total_vouchers') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="stat-box">
                            <div class="stat-icon bg-success">
                                <i class="fa fa-check-circle"></i>
                            </div>
                            <div class="stat-content">
                                <h3>{{ $promotions->where('method', 'voucher')->where('publish', 2)->count() }}</h3>
                                <p>{{ __('messages.promotion.index.active_vouchers') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="stat-box">
                            <div class="stat-icon bg-warning">
                                <i class="fa fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-content">
                                <h3>{{ $promotions->where('method', 'voucher')->where('usage_limit', '>', 0)->filter(function($item) { return $item->used_count >= $item->usage_limit; })->count() }}</h3>
                                <p>{{ __('messages.promotion.index.exhausted_vouchers') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="stat-box">
                            <div class="stat-icon bg-info">
                                <i class="fa fa-chart-line"></i>
                            </div>
                            <div class="stat-content">
                                <h3>{{ $promotions->where('method', 'voucher')->sum('used_count') }}</h3>
                                <p>{{ __('messages.promotion.index.total_usage') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ $config['seo']['index']['table']; }} </h5>
                @include('backend.dashboard.component.toolbox', ['model' => $config['model']])
            </div>
            <div class="ibox-content">
                @include('backend.promotion.promotion.component.filter')
                @include('backend.promotion.promotion.component.table')
            </div>
        </div>
    </div>
</div>

<style>
.stat-box {
    display: flex;
    align-items: center;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    color: white;
    font-size: 24px;
}

.stat-icon.bg-primary { background: #007bff; }
.stat-icon.bg-success { background: #28a745; }
.stat-icon.bg-warning { background: #ffc107; }
.stat-icon.bg-info { background: #17a2b8; }

.stat-content h3 {
    margin: 0;
    font-size: 28px;
    font-weight: bold;
    color: #333;
}

.stat-content p {
    margin: 5px 0 0 0;
    color: #666;
    font-size: 14px;
}
</style>

