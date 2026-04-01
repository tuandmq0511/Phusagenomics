@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])
@include('backend.dashboard.component.formError')
@php
    $url = ($config['method'] == 'create') ? route('distribution.store') : route('distribution.update', $distribution->id);
@endphp
<form action="{{ $url }}" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('account.distribution_info') }}</div>
                    <div class="panel-description">{{ __('account.distribution_info_desc') }}</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">Email <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="email"
                                        value="{{ old('email', ($distribution->email) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.distribution_name_required') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="name"
                                        value="{{ old('name', ($distribution->name) ?? '' ) }}"
                                        class="form-control"
                                        placeholder="{{ __('account.distribution_name_placeholder') }}"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.city_distribution_address') }}</label>
                                    <select name="province_id" class="form-control setupSelect2 province location" data-target="wards">
                                        <option value="0">{{ __('account.select_city') }}</option>
                                        @if(isset($provinces))
                                            @foreach($provinces as $province)
                                            <option @if((isset($distribution) && $distribution->province_id == $province->code) || old('province_id') == $province->code) selected @endif value="{{ $province->code }}">{{ $province->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.ward') }}</label>
                                    <select name="ward_id" class="form-control wards setupSelect2">
                                        <option value="0">{{ __('account.select_ward') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="province_ids" class="control-label text-left">{{ __('account.managed_provinces') }} <span class="text-info">{{ __('account.select_multiple') }}</span></label>
                                    <select name="province_ids[]" id="province_ids" class="form-control setupSelect2" multiple="multiple" style="width: 100%;">
                                        @if(isset($provinces))
                                            @php
                                                $selectedProvinceIds = [];
                                                if (isset($distribution) && $distribution->province_ids) {
                                                    $selectedProvinceIds = is_array($distribution->province_ids) ? $distribution->province_ids : json_decode($distribution->province_ids, true);
                                                } elseif (old('province_ids')) {
                                                    $selectedProvinceIds = old('province_ids');
                                                }
                                                
                                                // Chuẩn hóa selected province IDs để so sánh
                                                $normalizedSelectedIds = array_map(function($id) {
                                                    return str_pad($id, 2, '0', STR_PAD_LEFT);
                                                }, $selectedProvinceIds ?? []);
                                                
                                                // Chuẩn hóa assigned province IDs
                                                $normalizedAssignedIds = isset($assignedProvinceIds) ? array_map(function($id) {
                                                    return str_pad($id, 2, '0', STR_PAD_LEFT);
                                                }, $assignedProvinceIds) : [];
                                            @endphp
                                            @foreach($provinces as $province)
                                                @php
                                                    $provinceCode = str_pad($province->code, 2, '0', STR_PAD_LEFT);
                                                    $isSelected = in_array($provinceCode, $normalizedSelectedIds);
                                                    $isAssigned = in_array($provinceCode, $normalizedAssignedIds);
                                                    $isDisabled = $isAssigned && !$isSelected; // Disable nếu đã được gán và không phải là tỉnh của Vùng KV hiện tại
                                                @endphp
                                                <option value="{{ $province->code }}" 
                                                    @if($isSelected) selected @endif
                                                    @if($isDisabled) disabled data-disabled-reason="{{ __('account.assigned_other_region') }}" @endif>
                                                    {{ $province->name }}
                                                    @if($isDisabled) {{ __('account.assigned') }} @endif
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="form-text text-muted">{{ __('account.managed_provinces_help') }} <span class="text-warning">{{ __('account.managed_provinces_help_warning') }}</span></small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.address') }}</label>
                                    <input 
                                        type="text"
                                        name="address"
                                        value="{{ old('addresss', ($distribution->address) ?? '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12 mb15">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.phone') }}</label>
                                    <input 
                                        type="text"
                                        name="phone"
                                        value="{{ old('phone', ($distribution->phone) ?? '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.map') }}</label>
                                    <textarea 
                                        name="map"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                        style="height:168px;"
                                    >{{ old('map', ($distribution->map) ?? '') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-right mb15">
            <button class="btn btn-primary" type="submit" name="send" value="send">{{ __('account.save') }}</button>
        </div>
    </div>
</form>

<script>
    var province_id = '{{ (isset($distribution->province_id)) ? $distribution->province_id : old('province_id') }}'
    var ward_id = '{{ (isset($distribution->ward_id)) ? $distribution->ward_id : old('ward_id') }}'
    
    // Khởi tạo Select2 cho multi-select province_ids
    $(document).ready(function() {
        $('#province_ids').select2({
            placeholder: @json(__('account.select_managed_provinces')),
            allowClear: true,
            width: '100%'
        });
    });
</script>