@include('backend.dashboard.component.breadcrumb', ['title' => __($config['seo'][$config['method']]['title'] ?? 'lab.backend.lab.list_title')])

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
       <h2>{{ __('lab.backend.lab.title') }}</h2>
       <ol class="breadcrumb" style="margin-bottom:10px;">
          <li>
             <a href="{{ route('dashboard.index') }}">{{ __('lab.backend.common.dashboard') }}</a>
          </li>
          <li class="active"><strong>{{ __('lab.backend.lab.breadcrumb') }}</strong></li>
       </ol>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('lab.backend.lab.list_title') }}</h5>
                <div class="ibox-tools">
                    <a class="collapse-link">
                        <i class="fa fa-chevron-up"></i>
                    </a>
                    <a class="close-link">
                        <i class="fa fa-times"></i>
                    </a>
                </div>
            </div>
            <div class="ibox-content lab-room-ibox-content">
                <form action="{{ route('lab.index') }}" method="GET">
                    <div class="filter-wrapper lab-room-filter-bar">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between uk-flex-wrap">
                            <div class="perpage">
                                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                    <select name="perpage" class="form-control input-sm selectpicker show-tick" style="width: 80px;" onchange="this.form.submit()">
                                        @for($i = 20; $i <= 200; $i+=20)
                                        <option {{ request('perpage') == $i ? 'selected' : '' }} value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="search uk-flex uk-flex-middle uk-flex-wrap lab-room-filter-actions">
                                <div class="uk-search uk-flex uk-flex-middle mr10">
                                    <div class="input-group">
                                        <input 
                                            type="text" 
                                            name="keyword" 
                                            value="{{ request('keyword') }}" 
                                            placeholder="{{ __('lab.backend.common.search_placeholder') }}" 
                                            class="form-control keyword-input"
                                        >
                                        <span class="input-group-btn">
                                            <button type="submit" name="search" value="search" class="btn btn-primary mb0 btn-sm search-btn">{{ __('lab.backend.common.search') }}</button>
                                        </span>
                                    </div>
                                </div>
                                <div class="uk-search uk-flex uk-flex-middle mr10 lab-room-location-wrap">
                                    <select name="location_id" class="form-control lab-room-location-select" onchange="this.form.submit()">
                                        <option value="">{{ __('lab.backend.common.select_location') }}</option>
                                        @foreach($locations as $location)
                                        <option {{ request('location_id') == $location->id ? 'selected' : '' }} value="{{ $location->id }}">{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <a href="{{ route('lab.create') }}" class="btn btn-danger lab-room-add-btn">
                                    <i class="fa fa-plus mr5"></i>{{ __('lab.backend.lab.add_room') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
                
                <table class="table table-striped table-bordered">
                    <thead>
                    <tr>
                        <th style="width:50px;">
                            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
                        </th>
                        <th>{{ __('lab.backend.lab.room_name') }}</th>
                        <th>{{ __('lab.backend.common.description') }}</th>
                        <th class="text-center" style="width:200px;">{{ __('lab.backend.lab.location') }}</th>
                        @include('backend.dashboard.component.languageTh')
                        <th class="text-center" style="width:120px;">{{ __('lab.backend.lab.device_count') }}</th>
                        <th class="text-center" style="width:150px;">{{ __('lab.backend.common.created_at') }}</th>
                        <th class="text-center" style="width:100px;">{{ __('lab.backend.common.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @if(isset($labs) && $labs->count() > 0)
                        @foreach($labs as $lab)
                        <tr>
                            <td>
                                <input type="checkbox" value="{{ $lab->id }}" class="input-checkbox checkBoxItem">
                            </td>
                            <td>
                                <div class="uk-flex uk-flex-middle">
                                    
                                    <div class="main-info">
                                        <div class="name">
                                            <span class="maintitle">{{ $lab->translated_name ?? $lab->name }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $lab->translated_description ?? $lab->description }}</td>
                            <td class="text-center">
                                <span class="label label-info">{{ $lab->location->name }}</span>
                            </td>
                            @include('backend.dashboard.component.languageTd', ['model' => $lab, 'modeling' => 'Lab'])
                            <td class="text-center">
                                <span class="badge badge-primary">{{ __('lab.backend.lab.device_count_suffix', ['count' => $lab->devices->count()]) }}</span>
                            </td>
                            <td class="text-center">
                                {{ $lab->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-center"> 
                                <a href="{{ route('lab.edit', $lab->id) }}" class="btn btn-success btn-sm">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <a href="{{ route('lab.delete', $lab->id) }}" 
                                   class="btn btn-danger btn-sm" 
                                   onclick="return confirm('{{ __('lab.backend.lab.confirm_delete') }}')">
                                    <i class="fa fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="8" class="text-center">{{ __('lab.backend.common.no_data') }}</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
                
                @if(isset($labs))
                {{ $labs->links('pagination::bootstrap-4') }}
                @endif
            </div>
        </div>
    </div>
</div>

<style>
/* Tách hàng tiêu đề LAB ROOM LIST và thanh lọc; tránh đè nút Search / dropdown địa điểm */
.lab-room-ibox-content {
    padding-top: 16px;
}

.lab-room-filter-bar {
    margin-bottom: 16px;
}

.lab-room-filter-actions {
    gap: 10px;
}

.lab-room-location-select {
    min-width: 200px;
}

.lab-room-location-wrap {
    flex: 0 1 auto;
}

.lab-room-add-btn {
    white-space: nowrap;
}

.image-lab {
    width: 40px;
    height: 40px;
    background: #1ab394;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
}

.maintitle {
    font-weight: 600;
    color: #333;
}

.alert {
    margin-bottom: 20px;
}
</style>