<style>
    /* Theme cũ không luôn áp dụng mb-3/card-body padding — tách rõ hàng header / form / bảng */
    .location-index-card .card-body {
        padding-top: 18px;
    }

    .location-index-search-form {
        margin-bottom: 18px;
    }
</style>

<div class="card location-index-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ __($config['seo'][$config['method']]['title'] ?? 'lab.backend.location.title') }}</h3>
        <a href="{{ route('location.create') }}" class="btn btn-primary">
            <i class="fa fa-plus"></i> {{ __('lab.backend.location.add_new') }}
        </a>
    </div>

    <div class="card-body">
        <!-- Search form -->
        <form action="{{ route('location.index') }}" method="GET" class="location-index-search-form">
            <div class="row">
                <div class="col-md-4">
                    <input type="text" 
                           name="keyword" 
                           class="form-control" 
                           placeholder="{{ __('lab.backend.location.search_placeholder') }}"
                           value="{{ request('keyword') }}">
                </div>
                <div class="col-md-2">
                    <select name="perpage" class="form-control">
                        <option value="20" {{ request('perpage') == 20 ? 'selected' : '' }}>20</option>
                        <option value="50" {{ request('perpage') == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('perpage') == 100 ? 'selected' : '' }}>100</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-info">
                        <i class="fa fa-search"></i> {{ __('lab.backend.common.search') }}
                    </button>
                </div>
            </div>
        </form>

        <!-- List table -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th>{{ __('lab.backend.location.name') }}</th>
                        @include('backend.dashboard.component.languageTh')
                        <th style="width: 120px;">{{ __('lab.backend.location.lab_rooms_count') }}</th>
                        <th style="width: 150px;">{{ __('lab.backend.common.created_at') }}</th>
                        <th style="width: 150px;">{{ __('lab.backend.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @if($locations->count() > 0)
                        @foreach($locations as $location)
                            <tr>
                                <td>{{ $location->id }}</td>
                                <td>
                                    <strong>{{ $location->translated_name ?? $location->name }}</strong>
                                </td>
                                @include('backend.dashboard.component.languageTd', ['model' => $location, 'modeling' => 'Location'])
                                <td class="text-center">
                                    <span class="badge badge-info">{{ __('lab.backend.location.room_suffix', ['count' => $location->labs_count]) }}</span>
                                </td>
                                <td>{{ $location->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-center">
                                    <a href="{{ route('location.edit', $location->id) }}" 
                                       class="btn btn-sm btn-warning" 
                                       title="{{ __('lab.backend.location.edit') }}">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <a href="{{ route('location.delete', $location->id) }}" 
                                       class="btn btn-sm btn-danger" 
                                       title="{{ __('lab.backend.location.delete') }}"
                                       onclick="return confirm('{{ __('lab.backend.location.confirm_delete') }}')">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6" class="text-center">{{ __('lab.backend.common.no_data') }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-between align-items-center mt-3">
            <div>
                {{ __('lab.backend.location.showing_records', [
                    'from' => $locations->firstItem() ?? 0,
                    'to' => $locations->lastItem() ?? 0,
                    'total' => $locations->total()
                ]) }}
            </div>
            <div>
                {{ $locations->links() }}
            </div>
        </div>
    </div>
</div>

@if(session('success'))
    <script>
        toastr.success('{{ session('success') }}');
    </script>
@endif

@if(session('error'))
    <script>
        toastr.error('{{ session('error') }}');
    </script>
@endif




