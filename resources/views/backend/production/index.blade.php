@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['index']['title']])
<script>
    window.productionBackendI18n = @json(trans('production.backend.js'));
</script>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title uk-flex uk-flex-middle uk-flex-space-between">
                <h5>{{ $config['seo']['index']['table'] }}</h5>
                @include('backend.dashboard.component.toolbox', ['model' => $config['model']])
            </div>
            <div class="ibox-content">
                <form action="{{ route('production.index') }}" id="production-filter-form" method="GET">
                    @include('backend.production.component.filter')
                    @include('backend.production.component.table')
                </form>
            </div>
        </div>
    </div>
</div>


