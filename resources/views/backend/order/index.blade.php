<script>
    window.orderBackendI18n = @json(trans('order.backend.js'));
</script>
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']])
<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title uk-flex uk-flex-middle uk-flex-space-between">
                <div class="uk-flex uk-flex-middle">
                    <h5>{{ __('messages.order.index.table') }}</h5>
                    @can('modules', 'order.index')
                        <a href="{{ route('order.create') }}" class="btn btn-primary btn-sm ml10" style="margin-left: 15px;">
                            <i class="fa fa-plus"></i> {{ __('messages.order.index.create_button') }}
                        </a>
                    @endcan
                </div>
                @include('backend.dashboard.component.toolbox', ['model' => $config['model']])
            </div>
            <div class="ibox-content">
                <form action="{{ route('order.index') }}" id="order-filter-form" method="GET">
                    @include('backend.order.component.filter')
                    @include('backend.order.component.table')
                </form>
            </div>
        </div>
    </div>
</div>

@include('backend.order.component.po-modal')
@include('backend.order.component.shipping-modal')
@include('backend.order.component.document-modal')

