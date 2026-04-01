@include('backend.dashboard.component.breadcrumb', ['title' => __($config['seo'][$config['method']]['title'] ?? 'lab.backend.lab.title')])

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ isset($model) ? route('lab.update', $model->id) : route('lab.store') }}" method="post" class="box">
    @csrf
    @if(isset($model))
        @method('PUT')
    @endif
    
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-9">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ isset($model) ? __('lab.backend.lab.form.title_edit') : __('lab.backend.lab.form.title_create') }}</h5>
                    </div>
                    <div class="ibox-content">
                        
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.name') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="name"
                                        value="{{ old('name', ($model->name ?? '')) }}"
                                        class="form-control"
                                        placeholder="{{ __('lab.backend.lab.form.name_placeholder') }}"
                                        autocomplete="off"
                                        {{ (isset($disabled)) ? 'disabled' : '' }}
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.staff_name') }}</label>
                                    <input 
                                        type="text"
                                        name="staff_name"
                                        value="{{ old('staff_name', ($model->staff_name ?? '')) }}"
                                        class="form-control"
                                        placeholder="{{ __('lab.backend.lab.form.staff_name_placeholder') }}"
                                        autocomplete="off"
                                        {{ (isset($disabled)) ? 'disabled' : '' }}
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.staff_phone') }}</label>
                                    <input 
                                        type="text"
                                        name="staff_phone"
                                        value="{{ old('staff_phone', ($model->staff_phone ?? '')) }}"
                                        class="form-control"
                                        placeholder="{{ __('lab.backend.lab.form.staff_phone_placeholder') }}"
                                        autocomplete="off"
                                        {{ (isset($disabled)) ? 'disabled' : '' }}
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.staff_email') }}</label>
                                    <input 
                                        type="email"
                                        name="staff_email"
                                        value="{{ old('staff_email', ($model->staff_email ?? '')) }}"
                                        class="form-control"
                                        placeholder="{{ __('lab.backend.lab.form.staff_email_placeholder') }}"
                                        autocomplete="off"
                                        {{ (isset($disabled)) ? 'disabled' : '' }}
                                    >
                                </div>
                            </div>
                        </div>
                           
                        <div class="row mb30">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.location') }} <span class="text-danger">(*)</span></label>
                                    <select name="location_id" class="form-control selectpicker" {{ (isset($disabled)) ? 'disabled' : '' }}>
                                        <option value="">{{ __('lab.backend.common.select_location') }}</option>
                                        @foreach($locations as $location)
                                        <option 
                                            value="{{ $location->id }}" 
                                            {{ old('location_id', ($model->location_id ?? '')) == $location->id ? 'selected' : '' }}
                                        >
                                            {{ $location->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Thông tin địa chỉ và Google Maps -->
                        <div class="row mb30">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.address') }}</label>
                                    <input 
                                        type="text"
                                        name="address"
                                        value="{{ old('address', ($model->address ?? '')) }}"
                                        class="form-control"
                                        placeholder="{{ __('lab.backend.lab.form.address_placeholder') }}"
                                        autocomplete="off"
                                        {{ (isset($disabled)) ? 'disabled' : '' }}
                                    >
                                    <small class="form-text text-muted">{{ __('lab.backend.lab.form.address_example') }}</small>
                                </div>
                            </div>
                        </div>

                        <div class="row mb30">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.google_maps_url') }}</label>
                                    <textarea name="google_maps_url" class="form-control" rows="3" placeholder="{{ __('lab.backend.lab.form.google_maps_placeholder') }}">{{ old('google_maps_url', ($model->google_maps_url ?? '')) }}</textarea>
                                    <small class="form-text text-muted">{{ __('lab.backend.lab.form.google_maps_note') }}</small>
                                </div>
                            </div>
                        </div>

                        @if(isset($model) && $model->devices->count() > 0)
                        <div class="row mb30">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label class="control-label text-left">{{ __('lab.backend.lab.form.devices_in_room') }}</label>
                                    <div class="devices-list">
                                        @foreach($model->devices as $device)
                                        <div class="device-item alert alert-info" style="margin-bottom: 10px;">
                                            <i class="fa fa-desktop"></i> {{ $device->name }}
                                            <span class="pull-right">
                                                <small>ID: #{{ $device->id }}</small>
                                            </span>
                                        </div>
                                        @endforeach
                                    </div>
                                    <small class="form-text text-muted">
                                        {{ __('lab.backend.lab.form.devices_auto_note') }}
                                    </small>
                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="row mb30">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.lab.form.description') }}</label>
                                    <textarea name="description" class="form-control" rows="4" placeholder="{{ __('lab.backend.lab.form.description_placeholder') }}"
                                        {{ isset($disabled) ? 'disabled' : '' }}>{{ old('description', $model->description ?? '') }}</textarea>
                                    <small class="form-text text-muted">{{ __('lab.backend.lab.form.description_note') }}</small>
                                </div>
                            </div>
                        </div>
                            
                    </div>
                </div>
                
                <div class="text-right mb15">
                    <a href="{{ route('lab.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> {{ __('lab.backend.common.back') }}
                    </a>
                    <button class="btn btn-primary" type="submit">
                        <i class="fa fa-save"></i> {{ isset($model) ? __('lab.backend.common.update') : __('lab.backend.common.save') }}
                    </button>
                </div>
            </div>
            
            <div class="col-lg-3">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('lab.backend.common.supplementary_info') }}</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="form-group">
                            <label>{{ __('lab.backend.common.guide') }}</label>
                            <ul class="list-unstyled">
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.lab.form.guide_room_name_unique') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.lab.form.guide_price_hourly') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.lab.form.guide_room_has_devices') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.lab.form.guide_location_required') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.lab.form.guide_add_coordinates') }}</li>
                            </ul>
                        </div>
                        
                        @if(isset($model))
                        <div class="form-group">
                            <label>{{ __('lab.backend.common.stats') }}</label>
                            <div class="stat-panel">
                                <div class="stat-item">
                                    <span class="stat-number">{{ $model->devices->count() }}</span>
                                    <span class="stat-label">{{ __('lab.backend.device.breadcrumb') }}</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number">{{ $model->created_at->format('d/m/Y') }}</span>
                                    <span class="stat-label">{{ __('lab.backend.common.created_at') }}</span>
                                </div>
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
.devices-list .device-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 15px;
}

.stat-panel {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-bottom: 10px;
}

.stat-number {
    font-size: 18px;
    font-weight: bold;
    color: #1ab394;
}

.stat-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
}

.form-text {
    font-size: 12px;
    margin-top: 5px;
}

.list-unstyled li {
    margin-bottom: 5px;
    font-size: 13px;
}
</style>