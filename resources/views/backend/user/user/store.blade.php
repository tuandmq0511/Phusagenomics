@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])
@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@php
    $url = ($config['method'] == 'create') ? route('user.store') : route('user.update', $user->id);
@endphp
<form action="{{ $url }}" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('account.general_info') }}</div>
                    <div class="panel-description">
                        <p>{{ __('account.general_info_desc') }}</p>
                        <p>{{ __('account.required_note') }} <span class="text-danger">(*)</span> {{ __('account.required_suffix') }}</p>
                    </div>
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
                                        value="{{ old('email', ($user->email) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.full_name') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="name"
                                        value="{{ old('name', ($user->name) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.member_group') }} <span class="text-danger">(*)</span></label>
                                    <select name="user_catalogue_id" class="form-control setupSelect2">
                                        <option value="">{{ __('account.select_member_group') }}</option>
                                        @foreach($userCatalogues as $catalogue)
                                            <option value="{{ $catalogue->id }}" {{ old('user_catalogue_id', $user->user_catalogue_id ?? '') == $catalogue->id ? 'selected' : '' }}>{{ $catalogue->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.region') }}</label>
                                    <select name="distribution_id" class="form-control setupSelect2">
                                        <option value="">{{ __('account.all_regions_admin') }}</option>
                                        @if(isset($distributions))
                                            @foreach($distributions as $distribution)
                                                <option value="{{ $distribution->id }}" {{ old('distribution_id', $user->distribution_id ?? '') == $distribution->id ? 'selected' : '' }}>{{ $distribution->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted">{{ __('account.region_help') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.production_assignment') }}</label>
                                    <select name="product_catalogue_ids[]" class="form-control setupSelect2" multiple="multiple">
                                        @if(isset($productCatalogues))
                                            @foreach($productCatalogues as $catalogue)
                                                @php
                                                    $catalogueName = $catalogue->languages->first()->pivot->name ?? 'N/A';
                                                    $isSelected = false;
                                                    if(isset($user) && $user->productCatalogues) {
                                                        $isSelected = $user->productCatalogues->contains('id', $catalogue->id);
                                                    }
                                                @endphp
                                                <option value="{{ $catalogue->id }}" {{ $isSelected ? 'selected' : '' }}>{{ $catalogueName }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted">
                                        {{ __('account.production_assignment_help_1') }}<br>
                                        <strong>{{ __('account.production_assignment_help_2') }}</strong><br>
                                        <strong>{{ __('account.production_assignment_help_3') }}</strong>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.birthday') }}</label>
                                    <input 
                                        type="date"
                                        name="birthday"
                                        value="{{ old('birthday', (isset($user->birthday)) ? date('Y-m-d', strtotime($user->birthday)) : '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        @if($config['method'] == 'create')
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.password') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="password"
                                        name="password"
                                        value=""
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.password_confirm') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="password"
                                        name="re_password"
                                        value=""
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        @endif
                        @if($config['method'] == 'edit')
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.new_password_optional') }}</label>
                                    <input 
                                        type="password"
                                        name="new_password"
                                        value=""
                                        class="form-control"
                                        placeholder="{{ __('account.new_password_placeholder') }}"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.new_password_confirm') }}</label>
                                    <input 
                                        type="password"
                                        name="re_new_password"
                                        value=""
                                        class="form-control"
                                        placeholder="{{ __('account.new_password_confirm_placeholder') }}"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.avatar') }}</label>
                                    <input 
                                        type="text"
                                        name="image"
                                        value="{{ old('image', ($user->image) ?? '') }}"
                                        class="form-control upload-image"
                                        placeholder=""
                                        autocomplete="off"
                                        data-upload="Images"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('account.contact_info') }}</div>
                    <div class="panel-description">{{ __('account.contact_info_desc') }}</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.city') }}</label>
                                    <select name="province_id" class="form-control setupSelect2 province location" data-target="wards">
                                        <option value="0">{{ __('account.select_city') }}</option>
                                        @if(isset($provinces))
                                            @foreach($provinces as $province)
                                            <option @if(old('province_id') == $province->code) selected @endif value="{{ $province->code }}">{{ $province->name }}</option>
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
                                    <label for="" class="control-label text-left">{{ __('account.address') }}</label>
                                    <input 
                                        type="text"
                                        name="address"
                                        value="{{ old('addresss', ($user->address) ?? '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.phone') }}</label>
                                    <input 
                                        type="text"
                                        name="phone"
                                        value="{{ old('phone', ($user->phone) ?? '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('account.note') }}</label>
                                    <input 
                                        type="text"
                                        name="description"
                                        value="{{ old('description', ($user->description) ?? '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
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
    var province_id = '{{ (isset($user->province_id)) ? $user->province_id : old('province_id') }}'
    var ward_id = '{{ (isset($user->ward_id)) ? $user->ward_id : old('ward_id') }}'
</script>