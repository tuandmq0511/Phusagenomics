@include('backend.dashboard.component.breadcrumb', ['title' => __($config['seo'][$config['method']]['title'] ?? 'lab.backend.device.title')])

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ isset($model) ? route('device.update', $model->id) : route('device.store') }}" method="post"
    class="box">
    @csrf
    @if (isset($model))
        @method('PUT')
    @endif

    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-9">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ isset($model) ? __('lab.backend.device.form.title_edit') : __('lab.backend.device.form.title_create') }}</h5>
                    </div>
                    <div class="ibox-content">

                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.device.form.name') }} <span
                                            class="text-danger">(*)</span></label>
                                    <input type="text" name="name" value="{{ old('name', $model->name ?? '') }}"
                                        class="form-control" placeholder="{{ __('lab.backend.device.form.name_placeholder') }}" autocomplete="off"
                                        {{ isset($disabled) ? 'disabled' : '' }}>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.device.form.price') }} <span class="text-danger">(*)</span></label>
                                    <div class="input-group">
                                        <input 
                                            type="number"
                                            name="price"
                                            value="{{ old('price', ($model->price ?? '')) }}"
                                            class="form-control"
                                            placeholder="{{ __('lab.backend.device.form.price_placeholder') }}"
                                            min="0"
                                            autocomplete="off"
                                            {{ (isset($disabled)) ? 'disabled' : '' }}
                                        >
                                        <span class="input-group-addon">{{ __('lab.backend.device.form.currency') }}</span>
                                    </div>
                                    <small class="form-text text-muted">{{ __('lab.backend.device.form.price_note') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.device.form.lab_room') }} <span
                                            class="text-danger">(*)</span></label>
                                    <select name="lab_ids[]" class="form-control selectpicker" multiple data-live-search="true"
                                        {{ isset($disabled) ? 'disabled' : '' }}>
                                        @foreach ($labs as $lab)
                                            @php
                                                $isSelected = false;
                                                if (isset($model)) {
                                                    $isSelected = $model->labs->pluck('id')->contains($lab->id);
                                                }
                                                $isSelected = $isSelected || (is_array(old('lab_ids')) && in_array($lab->id, old('lab_ids')));
                                            @endphp
                                            <option value="{{ $lab->id }}" {{ $isSelected ? 'selected' : '' }}>
                                                {{ $lab->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">{{ __('lab.backend.device.form.lab_multi_note') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.device.form.status') }} <span
                                            class="text-danger">(*)</span></label>
                                    <select name="status" class="form-control selectpicker"
                                        {{ isset($disabled) ? 'disabled' : '' }}>
                                        <option value="">{{ __('lab.backend.device.select_status') }}</option>
                                        <option value="active"
                                            {{ old('status', $model->status ?? '') == 'active' ? 'selected' : '' }}>
                                            {{ __('lab.backend.device.status_active') }}
                                        </option>
                                        <option value="inactive"
                                            {{ old('status', $model->status ?? '') == 'inactive' ? 'selected' : '' }}>
                                            {{ __('lab.backend.device.status_inactive') }}
                                        </option>
                                        <option value="maintenance"
                                            {{ old('status', $model->status ?? '') == 'maintenance' ? 'selected' : '' }}>
                                            {{ __('lab.backend.device.status_maintenance') }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row mb30">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('lab.backend.device.form.description') }}</label>
                                    <textarea name="description" class="form-control" rows="4" placeholder="{{ __('lab.backend.device.form.description_placeholder') }}"
                                        {{ isset($disabled) ? 'disabled' : '' }}>{{ old('description', $model->description ?? '') }}</textarea>
                                    <small class="form-text text-muted">{{ __('lab.backend.device.form.description_note') }}</small>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="text-right mb15">
                    <a href="{{ route('device.index') }}" class="btn btn-default">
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
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.device.form.guide_name_unique') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.device.form.guide_pick_lab') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.device.form.guide_multi_lab') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.device.form.guide_status_required') }}</li>
                                <li><i class="fa fa-check text-success"></i> {{ __('lab.backend.device.form.guide_description_optional') }}</li>
                            </ul>
                        </div>

                        <div class="form-group">
                            <label>{{ __('lab.backend.device.form.status_info') }}</label>
                            <div class="status-info">
                                <div class="status-item">
                                    <span class="label label-success">{{ __('lab.backend.device.status_active') }}</span>
                                    <span class="status-desc">{{ __('lab.backend.device.form.status_active_desc') }}</span>
                                </div>
                                <div class="status-item">
                                    <span class="label label-danger">{{ __('lab.backend.device.status_inactive') }}</span>
                                    <span class="status-desc">{{ __('lab.backend.device.form.status_inactive_desc') }}</span>
                                </div>
                                <div class="status-item">
                                    <span class="label label-warning">{{ __('lab.backend.device.status_maintenance') }}</span>
                                    <span class="status-desc">{{ __('lab.backend.device.form.status_maintenance_desc') }}</span>
                                </div>
                            </div>
                        </div>

                        @if (isset($model))
                            <div class="form-group">
                                <label>{{ __('lab.backend.common.stats') }}</label>
                                <div class="stat-panel">
                                    <div class="stat-item">
                                        <span class="stat-number">{{ $model->labs->count() }}</span>
                                        <span class="stat-label">{{ __('lab.backend.device.form.lab_count') }}</span>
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
    .status-info {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 4px;
    }

    .status-item {
        display: flex;
        flex-direction: column;
        margin-bottom: 10px;
    }

    .status-desc {
        font-size: 11px;
        color: #666;
        margin-top: 3px;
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
        font-size: 14px;
        font-weight: bold;
        color: #1ab394;
        text-align: center;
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
