@include('backend.dashboard.component.breadcrumb', ['title' => __($config['seo'][$config['method']]['title'] ?? 'lab.backend.device.list_title')])

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>{{ __('lab.backend.device.title') }}</h2>
        <ol class="breadcrumb" style="margin-bottom:10px;">
            <li>
                <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
            </li>
            <li class="active"><strong>{{ __('lab.backend.device.breadcrumb') }}</strong></li>
        </ol>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('lab.backend.device.list_title') }}</h5>
                <div class="ibox-tools">
                    <a class="collapse-link">
                        <i class="fa fa-chevron-up"></i>
                    </a>
                    <a class="close-link">
                        <i class="fa fa-times"></i>
                    </a>
                </div>
            </div>
            <div class="ibox-content device-list-ibox-content">
                <form action="{{ route('device.index') }}" method="GET">
                    <div class="filter-wrapper device-filter-bar">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between uk-flex-wrap">
                            <div class="perpage">
                                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                    <select name="perpage" class="form-control input-sm selectpicker show-tick"
                                        style="width: 80px;" onchange="this.form.submit()">
                                        @for ($i = 20; $i <= 200; $i += 20)
                                            <option {{ request('perpage') == $i ? 'selected' : '' }}
                                                value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="search uk-flex uk-flex-middle uk-flex-wrap device-filter-actions">
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <div class="input-group">
                                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                                            placeholder="{{ __('lab.backend.common.search_placeholder') }}" class="form-control keyword-input">
                                        <span class="input-group-btn">
                                            <button type="submit" name="search" value="search"
                                                class="btn btn-primary mb0 btn-sm search-btn">{{ __('lab.backend.common.search') }}</button>
                                        </span>
                                    </div>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10 device-filter-select-wrap">
                                    <select name="lab_id" class="form-control device-filter-select-lab" onchange="this.form.submit()">
                                        <option value="">{{ __('lab.backend.device.select_lab') }}</option>
                                        @foreach ($labs as $lab)
                                            <option {{ request('lab_id') == $lab->id ? 'selected' : '' }}
                                                value="{{ $lab->id }}">{{ $lab->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10 device-filter-select-wrap">
                                    <select name="status" class="form-control device-filter-select-status" onchange="this.form.submit()">
                                        <option value="">{{ __('lab.backend.device.select_status') }}</option>
                                        <option {{ request('status') == 'active' ? 'selected' : '' }} value="active">
                                            {{ __('lab.backend.device.status_active') }}</option>
                                        <option {{ request('status') == 'inactive' ? 'selected' : '' }}
                                            value="inactive">{{ __('lab.backend.device.status_inactive') }}</option>
                                        <option {{ request('status') == 'maintenance' ? 'selected' : '' }}
                                            value="maintenance">{{ __('lab.backend.device.status_maintenance') }}</option>
                                    </select>
                                </div>
                                <a href="{{ route('device.create') }}" class="btn btn-danger device-add-btn">
                                    <i class="fa fa-plus mr5"></i>{{ __('lab.backend.device.add_device') }}
                                </a>
                            </div>
                        </div>
                    </div>
</form>

@if(isset($devices) && count($devices) > 0)
    <div class="table-responsive device-list-table-wrap">
        <table class="table table-striped device-list-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('lab.backend.device.name') }}</th>
                    <th class="text-center">{{ __('lab.backend.device.price') }}</th>
                    <th>{{ __('lab.backend.device.lab_room') }}</th>
                    <th>{{ __('lab.backend.common.description') }}</th>
                    @include('backend.dashboard.component.languageTh')
                    <th>{{ __('lab.backend.common.status') }}</th>
                    <th>{{ __('lab.backend.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($devices as $device)
                    <tr>
                        <td>{{ $device->id }}</td>
                        <td>{{ $device->translated_name ?? $device->name }}</td>
                        <td class="text-center">
                            <span class="text-success">{{ $device->formatted_price }}</span>
                        </td>
                        <td>
                            @if($device->labs->count() > 0)
                                @foreach($device->labs as $lab)
                                    <span class="label label-info" style="display: inline-block; margin: 2px;">{{ $lab->name }}</span>
                                @endforeach
                            @else
                                <span class="text-muted">{{ __('lab.backend.device.unassigned') }}</span>
                            @endif
                        </td>
                        <td>{{ $device->translated_description ?? $device->description }}</td>
                        @include('backend.dashboard.component.languageTd', ['model' => $device, 'modeling' => 'Device'])

                        <td>
                            @if($device->status == 'active')
                                <span class="label label-primary">{{ __('lab.backend.device.status_active') }}</span>
                            @elseif($device->status == 'inactive')
                                <span class="label label-danger">{{ __('lab.backend.device.status_inactive') }}</span>
                            @else
                                <span class="label label-warning">{{ __('lab.backend.device.status_maintenance') }}</span>
                            @endif
                        </td>
                        <td>
                            {{-- <a href="{{ route('device.edit', $device->id) }}" class="btn btn-sm btn-info">Sửa</a> --}}
                            <a href="{{ route('device.edit', $device->id) }}" class="btn btn-success btn-sm">
                                <i class="fa fa-edit"></i>
                            </a>

                            <a href="{{ route('device.delete', $device->id) }}" 
                                class="btn btn-danger btn-sm" 
                                onclick="return confirm('{{ __('lab.backend.device.confirm_delete') }}')">
                                 <i class="fa fa-trash"></i>
                             </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    {{ $devices->links() }}
@else
    <div class="alert alert-info device-list-empty">
        {{ __('lab.backend.device.empty') }}
    </div>
@endif
            </div>
        </div>
    </div>
</div>

<style>
    .device-list-ibox-content {
        padding-top: 16px;
    }

    .device-filter-bar {
        margin-bottom: 18px;
    }

    .device-filter-actions {
        gap: 10px;
    }

    .device-filter-select-lab {
        min-width: 200px;
    }

    .device-filter-select-status {
        min-width: 160px;
    }

    .device-add-btn {
        white-space: nowrap;
    }

    .device-list-table-wrap {
        margin-top: 4px;
    }

    .device-list-table td,
    .device-list-table th {
        padding: 10px 12px;
        vertical-align: middle;
    }

    .device-list-empty {
        margin-top: 8px;
    }
</style>
