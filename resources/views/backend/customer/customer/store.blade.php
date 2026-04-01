@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])
@include('backend.dashboard.component.formError')
@php
    $url = ($config['method'] == 'create') ? route('customer.store') : route('customer.update', $customer->id);
    
    // Helper function: Check nếu user có permission customer.employee_permission
    if (!function_exists('userHasEmployeePermission')) {
        function userHasEmployeePermission() {
            $currentUser = currentAdminUser();
            if (!$currentUser) {
                return false;
            }
            
            // Nếu là admin chính (ID 1), có tất cả quyền
            if ($currentUser->id === 1) {
                return true;
            }
            
            // Load permissions nếu chưa load
            if (!$currentUser->relationLoaded('user_catalogues')) {
                $currentUser->load('user_catalogues.permissions');
            }
            
            // Kiểm tra permissions
            if (get_class($currentUser) === 'App\Models\Customer') {
                // Customer: many-to-many user_catalogues
                foreach ($currentUser->user_catalogues as $catalogue) {
                    foreach ($catalogue->permissions as $permission) {
                        if ($permission->canonical === 'customer.employee_permission') {
                            return true;
                        }
                    }
                }
            } else {
                // User: belongs-to user_catalogues (single)
                if ($currentUser->user_catalogues) {
                    foreach ($currentUser->user_catalogues->permissions as $permission) {
                        if ($permission->canonical === 'customer.employee_permission') {
                            return true;
                        }
                    }
                }
            }
            
            return false;
        }
    }
    
    $hasEmployeePermission = userHasEmployeePermission();
@endphp
<form action="{{ $url }}" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('messages.customer.form.general_title') }}</div>
                    <div class="panel-description">
                        <p>{{ __('messages.customer.form.general_description') }}</p>
                        <p>{{ __('messages.customer.form.required_note') }} <span class="text-danger">(*)</span> {{ __('messages.customer.form.required_suffix') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-5">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">Email <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="email"
                                        value="{{ old('email', ($customer->email) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.customer_code') }}</label>
                                    <div class="code">
                                        <input 
                                            type="text"
                                            name="code"
                                            value="{{ old('code', ($customer->code) ?? '' ) }}"
                                            class="form-control code-input"
                                            placeholder="{{ __('messages.customer.form.customer_code_auto_placeholder') }}"
                                            autocomplete="off"
                                        >
                                        <input 
                                            type="checkbox" 
                                            id="custom-code-toggle"
                                            class="custom-code-checkbox"
                                            title="{{ __('messages.customer.form.customer_code_custom_title') }}"
                                            {{ old('custom_code', false) ? 'checked' : '' }}
                                        >
                                        <input type="hidden" name="custom_code" id="custom-code-hidden" value="{{ old('custom_code', false) ? '1' : '0' }}">
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.full_name') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="name"
                                        value="{{ old('name', ($customer->name) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row customerWrapper">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.customer_group') }} <span class="text-danger">(*)</span></label>
                                    <select name="customer_catalogue_id" class="form-control setupSelect2">
                                        <option value="0">{{ __('messages.customer.form.select_customer_group') }}</option>
                                        @foreach($customerCatalogues as $key => $item)
                                        <option {{ 
                                            $item->id == old('customer_catalogue_id', (isset($customer->customer_catalogue_id)) ? $customer->customer_catalogue_id : '') ? 'selected' : '' 
                                            }}  value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row customerWrapper">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.customer_type') }} <span class="text-danger">(*)</span></label>
                                    <select name="customer_type" class="form-control setupSelect2">
                                        @php
                                            $selectedCustomerType = old('customer_type', isset($customer) ? $customer->customer_type : 'personal');
                                        @endphp
                                        <option value="personal" {{ $selectedCustomerType == 'personal' ? 'selected' : '' }}>{{ __('messages.customer.form.customer_type_personal') }}</option>
                                        <option value="company" {{ $selectedCustomerType == 'company' ? 'selected' : '' }}>{{ __('messages.customer.form.customer_type_company') }}</option>
                                        <option value="university" {{ $selectedCustomerType == 'university' ? 'selected' : '' }}>{{ __('messages.customer.form.customer_type_university') }}</option>
                                        <option value="research_institute" {{ $selectedCustomerType == 'research_institute' ? 'selected' : '' }}>{{ __('messages.customer.form.customer_type_research_institute') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        @if($config['method'] == 'create')
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.password') }} <span class="text-danger">(*)</span></label>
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
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.password_confirm') }} <span class="text-danger">(*)</span></label>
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
                            <div class="col-lg-12">
                                <div class="alert alert-info" style="margin-bottom: 15px;">
                                    <i class="fa fa-info-circle"></i> <strong>{{ __('messages.customer.form.change_password_label') }}</strong> {{ __('messages.customer.form.change_password_note') }}
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.new_password') }}</label>
                                    <input 
                                        type="password"
                                        name="password"
                                        value=""
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.new_password_placeholder') }}"
                                        autocomplete="new-password"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.new_password_confirm') }}</label>
                                    <input 
                                        type="password"
                                        name="re_password"
                                        value=""
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.new_password_confirm_placeholder') }}"
                                        autocomplete="new-password"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.email_verification_status') }}</label>
                                    <div class="d-flex align-items-center">
                                        @if(isset($customer->email_verified_at) && $customer->email_verified_at)
                                            <span class="badge badge-success" style="margin-right: 10px;">
                                                <i class="fa fa-check-circle"></i> {{ __('messages.customer.form.email_verified') }}
                                            </span>
                                            <small class="text-muted">
                                                ({{ __('messages.customer.form.verified_at') }}: {{ $customer->email_verified_at->format('d/m/Y H:i:s') }})
                                            </small>
                                        @else
                                            <span class="badge badge-warning" style="margin-right: 10px;">
                                                <i class="fa fa-exclamation-circle"></i> {{ __('messages.customer.form.email_not_verified') }}
                                            </span>
                                            <button 
                                                type="button" 
                                                class="btn btn-sm btn-primary" 
                                                id="verify-email-btn"
                                                data-customer-id="{{ $customer->id }}"
                                                style="margin-left: 10px;"
                                            >
                                                <i class="fa fa-envelope-check"></i> {{ __('messages.customer.form.verify_email_button') }}
                                            </button>
                                        @endif
                                    </div>
                                    <small class="form-text text-muted">
                                        {{ __('messages.customer.form.verify_email_help') }}
                                    </small>
                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.avatar') }}</label>
                                    <input 
                                        type="text"
                                        name="image"
                                        value="{{ old('image', ($customer->image) ?? '') }}"
                                        class="form-control upload-image"
                                        placeholder=""
                                        autocomplete="off"
                                        data-upload="Images"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.birthday') }}</label>
                                    <input 
                                        type="date"
                                        name="birthday"
                                        value="{{ old('birthday', (isset($customer->birthday)) ? date('Y-m-d', strtotime($customer->birthday)) : '') }}"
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
        <hr>
        @if($hasEmployeePermission)
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('messages.customer.form.employee_permission_title') }}</div>
                    <div class="panel-description">
                        <p>{{ __('messages.customer.form.employee_permission_description_1') }}</p>
                        <p>{{ __('messages.customer.form.employee_permission_description_2') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.select_permission_group') }}</label>
                                    {{-- Hidden input để đảm bảo field luôn được gửi, kể cả khi rỗng --}}
                                    <input type="hidden" name="user_catalogue_ids" value="">
                                    <select name="user_catalogue_ids[]" class="form-control setupSelect2" multiple="multiple">
                                        @if(isset($userCatalogues))
                                            @foreach($userCatalogues as $catalogue)
                                                @php
                                                    $selected = false;
                                                    if(old('user_catalogue_ids')) {
                                                        $selected = in_array($catalogue->id, old('user_catalogue_ids'));
                                                    } elseif(isset($customer) && $customer->user_catalogues) {
                                                        $selected = $customer->user_catalogues->contains('id', $catalogue->id);
                                                    }
                                                @endphp
                                                <option value="{{ $catalogue->id }}" {{ $selected ? 'selected' : '' }}>
                                                    {{ $catalogue->name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.region') }}</label>
                                    {{-- Hidden input để đảm bảo field luôn được gửi, kể cả khi rỗng --}}
                                    <input type="hidden" name="distribution_ids" value="">
                                    <select name="distribution_ids[]" class="form-control setupSelect2" multiple="multiple">
                                        @if(isset($distributions))
                                            @foreach($distributions as $distribution)
                                                @php
                                                    $selected = false;
                                                    if(old('distribution_ids')) {
                                                        $selected = in_array($distribution->id, old('distribution_ids'));
                                                    } elseif(isset($customer) && $customer->distributions) {
                                                        $selected = $customer->distributions->contains('id', $distribution->id);
                                                    }
                                                @endphp
                                                <option value="{{ $distribution->id }}" {{ $selected ? 'selected' : '' }}>
                                                    {{ $distribution->name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.production_assignment') }}</label>
                                    {{-- Hidden input để đảm bảo field luôn được gửi, kể cả khi rỗng --}}
                                    <input type="hidden" name="product_catalogue_ids" value="">
                                    <select name="product_catalogue_ids[]" class="form-control setupSelect2" multiple="multiple">
                                        @if(isset($productCatalogues))
                                            @foreach($productCatalogues as $productCatalogue)
                                                @php
                                                    $selected = false;
                                                    if(old('product_catalogue_ids')) {
                                                        $selected = in_array($productCatalogue->id, old('product_catalogue_ids'));
                                                    } elseif(isset($customer) && $customer->product_catalogues) {
                                                        $selected = $customer->product_catalogues->contains('id', $productCatalogue->id);
                                                    }
                                                    
                                                    // Lấy tên nhóm sản phẩm từ product_catalogue_language
                                                    $name = $productCatalogue->product_catalogue_language->first()->name ?? 'N/A';
                                                @endphp
                                                <option value="{{ $productCatalogue->id }}" {{ $selected ? 'selected' : '' }}>
                                                    {{ $name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <hr>
        @endif
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('messages.customer.form.contact_title') }}</div>
                    <div class="panel-description">{{ __('messages.customer.form.contact_description') }}</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.province_city') }}</label>
                                    <select name="province_id" class="form-control setupSelect2 province location" data-target="wards">
                                        <option value="0">{{ __('messages.customer.form.select_city') }}</option>
                                        @if(isset($provinces))
                                            @foreach($provinces as $province)
                                            <option @if(old('province_id', ($customer->province_id ?? '')) == $province->code) selected @endif value="{{ $province->code }}">{{ $province->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.ward_commune') }}</label>
                                    <select name="ward_id" class="form-control wards setupSelect2">
                                        <option value="0">{{ __('messages.customer.form.select_ward') }}</option>
                                        @if(isset($customer->ward_id) && $customer->ward_id && isset($customer->province_id))
                                            @php
                                                $wards = \App\Models\Ward::where('province_code', $customer->province_id)->get();
                                            @endphp
                                            @foreach($wards as $ward)
                                                <option @if(old('ward_id', $customer->ward_id) == $ward->code) selected @endif value="{{ $ward->code }}">{{ $ward->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.address') }}</label>
                                    <input 
                                        type="text"
                                        name="address"
                                        value="{{ old('address', ($customer->address) ?? '') }}"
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
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.phone') }}</label>
                                    <input 
                                        type="text"
                                        name="phone"
                                        value="{{ old('phone', ($customer->phone) ?? '') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.note') }}</label>
                                    <input 
                                        type="text"
                                        name="description"
                                        value="{{ old('description', ($customer->description) ?? '') }}"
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
        <hr>
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('messages.customer.form.vat_title') }}</div>
                    <div class="panel-description">{{ __('messages.customer.form.vat_description') }}</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.vat_company') }}</label>
                                    <input 
                                        type="text"
                                        name="vat_company"
                                        value="{{ old('vat_company', ($customer->vat_company) ?? '') }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.vat_company_placeholder') }}"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.tax_id') }}</label>
                                    <input 
                                        type="text"
                                        name="tax_id"
                                        value="{{ old('tax_id', ($customer->tax_id) ?? '') }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.tax_id_placeholder') }}"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.tax_address') }}</label>
                                    <input 
                                        type="text"
                                        name="tax_address"
                                        value="{{ old('tax_address', ($customer->tax_address) ?? '') }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.tax_address_placeholder') }}"
                                        autocomplete="off"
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
                    <div class="panel-title">{{ __('messages.customer.form.balance_adjustment_title') }}</div>
                    <div class="panel-description">
                        <p>{{ __('messages.customer.form.balance_adjustment_description') }}</p>
                        @if(isset($customer) && isset($accumulatedFundBalance) && isset($promotionalAccountBalance))
                        <p style="margin-top: 10px;">
                            <strong>{{ __('messages.customer.form.current_balance') }}</strong><br>
                            - {{ __('messages.customer.form.accumulated_fund') }}: <span class="text-primary">{{ number_format($accumulatedFundBalance, 0, ',', '.') }} {{ __('messages.customer.form.currency_vnd') }}</span><br>
                            - {{ __('messages.customer.form.promotion') }}: <span class="text-success">{{ number_format($promotionalAccountBalance, 0, ',', '.') }} {{ __('messages.customer.form.currency_vnd') }}</span>
                        </p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        @if(isset($customer) && isset($accumulatedFundBalance) && isset($promotionalAccountBalance))
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="alert alert-info" style="margin-bottom: 15px;">
                                    <strong>{{ __('messages.customer.form.current_balance') }}</strong><br>
                                    <span style="margin-right: 20px;">
                                        <i class="fa fa-wallet"></i> {{ __('messages.customer.form.accumulated_fund') }}: <strong class="text-primary">{{ number_format($accumulatedFundBalance, 0, ',', '.') }} {{ __('messages.customer.form.currency_vnd') }}</strong>
                                    </span>
                                    <span>
                                        <i class="fa fa-gift"></i> {{ __('messages.customer.form.promotion') }}: <strong class="text-success">{{ number_format($promotionalAccountBalance, 0, ',', '.') }} {{ __('messages.customer.form.currency_vnd') }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.add_accumulated_fund_amount') }}</label>
                                    <input 
                                        type="number"
                                        name="accumulated_fund_amount"
                                        value="{{ old('accumulated_fund_amount', '') }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.balance_amount_placeholder') }}"
                                        autocomplete="off"
                                        min="0"
                                        step="1"
                                    >
                                    <small class="form-text text-muted">
                                        {{ __('messages.customer.form.add_accumulated_fund_help') }}
                                        @if(isset($customer) && isset($accumulatedFundBalance))
                                        <br><span class="text-info">{{ __('messages.customer.form.current_balance') }} {{ number_format($accumulatedFundBalance, 0, ',', '.') }} {{ __('messages.customer.form.currency_vnd') }}</span>
                                        @endif
                                    </small>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.add_promotion_amount') }}</label>
                                    <input 
                                        type="number"
                                        name="promotional_account_amount"
                                        value="{{ old('promotional_account_amount', '') }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.balance_amount_placeholder') }}"
                                        autocomplete="off"
                                        min="0"
                                        step="1000"
                                    >
                                    <small class="form-text text-muted">
                                        {{ __('messages.customer.form.add_promotion_help') }}
                                        @if(isset($customer) && isset($promotionalAccountBalance))
                                        <br><span class="text-success">{{ __('messages.customer.form.current_balance') }} {{ number_format($promotionalAccountBalance, 0, ',', '.') }} {{ __('messages.customer.form.currency_vnd') }}</span>
                                        @endif
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('messages.customer.form.note_optional') }}</label>
                                    <input 
                                        type="text"
                                        name="balance_adjustment_note"
                                        value="{{ old('balance_adjustment_note', '') }}"
                                        class="form-control"
                                        placeholder="{{ __('messages.customer.form.note_optional_placeholder') }}"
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
            <button class="btn btn-primary" type="submit" name="send" value="send">{{ __('messages.customer.form.save') }}</button>
        </div>
    </div>
</form>

<script>
    @if(isset($customer->province_id))
        var province_id = '{{ $customer->province_id }}';
    @else
        var province_id = '{{ old('province_id') }}';
    @endif
    
    @if(isset($customer->ward_id))
        var ward_id = '{{ $customer->ward_id }}';
    @else
        var ward_id = '{{ old('ward_id') }}';
    @endif

        // Custom code checkbox functionality
        $(document).ready(function() {
            // Load wards when province changes
            $(document).on('change', '.province', function() {
                var provinceCode = $(this).val();
                var wardSelect = $('.wards');
                
                // Clear wards
                wardSelect.html('<option value="0">{{ __('messages.customer.form.select_ward') }}</option>');
                
                if (provinceCode && provinceCode != '0') {
                    // Load wards via AJAX
                    $.ajax({
                        url: '/ajax/location/getLocation?target=wards&data[location_id]=' + provinceCode,
                        type: 'GET',
                        dataType: 'json',
                        success: function(res) {
                            wardSelect.html(res.html);
                        },
                        error: function(xhr, status, error) {
                            console.log('Error loading wards:', error);
                        }
                    });
                }
            });

            // No need to load initial wards since they are loaded from PHP
            // Wards will only be loaded when user changes province
            const customCodeToggle = $('#custom-code-toggle');
            const codeInput = $('.code-input');
            const hiddenInput = $('#custom-code-hidden');
            let checkTimeout;
            
            // Initialize state
            updateCodeInputState();
            
            // Handle checkbox change
            customCodeToggle.on('change', function() {
                updateCodeInputState();
            });
            
            // Real-time validation for customer code
            codeInput.on('input', function() {
                clearTimeout(checkTimeout);
                const code = $(this).val().trim();
                
                if (code.length >= 3) {
                    checkTimeout = setTimeout(function() {
                        checkCustomerCodeAvailability(code);
                    }, 500); // Delay 500ms after user stops typing
                } else {
                    clearCodeValidation();
                }
            });
        
        function updateCodeInputState() {
            const isEditMode = {{ isset($customer) ? 'true' : 'false' }};
            
            if (customCodeToggle.is(':checked')) {
                // Custom code mode - Allow editing
                codeInput.prop('placeholder', 'Nhập mã khách hàng tùy chỉnh');
                codeInput.prop('readonly', false);
                hiddenInput.val('1');
                
                if (isEditMode) {
                    // In edit mode, keep current value but allow editing
                    // Don't clear the input
                }
            } else {
                // Auto mode - Read-only in edit mode, auto-generate in create mode
                if (isEditMode) {
                    // Edit mode: Keep current code, make read-only
                    codeInput.prop('placeholder', 'Mã khách hàng hiện tại (không được sửa)');
                    codeInput.prop('readonly', true);
                    hiddenInput.val('0');
                } else {
                    // Create mode: Auto-generate
                    codeInput.prop('placeholder', 'Để trống để tự động tạo theo ID');
                    codeInput.prop('readonly', false);
                    hiddenInput.val('0');
                    
                    // Clear input to allow auto-generation
                    if (codeInput.val() && !codeInput.is(':focus')) {
                        codeInput.val('');
                    }
                }
            }
        }
        
        // Handle form submission
        $('form').on('submit', function(e) {
            const isEditMode = {{ isset($customer) ? 'true' : 'false' }};
            
            // Check if custom code is being used and validate it
            if (customCodeToggle.is(':checked')) {
                const code = codeInput.val().trim();
                if (code.length >= 3) {
                    // Check if there's a validation error
                    const validationMessage = $('.code-validation-message');
                    if (validationMessage.hasClass('text-danger')) {
                        e.preventDefault();
                        alert(@json(__('messages.customer.custom_code_invalid')));
                        return false;
                    }
                }
            }
            
            if (!customCodeToggle.is(':checked') && !isEditMode) {
                // Clear code input to force auto-generation only for new customers
                codeInput.val('');
            }
            // In edit mode, if checkbox is not checked, keep the original code
            // If checkbox is checked, use the custom code from input
        });
        
        // Function to check customer code availability
        function checkCustomerCodeAvailability(code) {
            const customerId = {{ isset($customer) ? $customer->id : 'null' }};
            const url = `/api/check-customer-code/${encodeURIComponent(code)}`;
            const params = customerId ? `?customer_id=${customerId}` : '';
            
            $.ajax({
                url: url + params,
                method: 'GET',
                success: function(response) {
                    if (response.available) {
                        showCodeValidation('success', response.message);
                    } else {
                        showCodeValidation('error', response.message);
                    }
                },
                error: function(xhr) {
                    showCodeValidation('error', @json(__('messages.customer.code_check_error')));
                }
            });
        }
        
        // Function to show validation result
        function showCodeValidation(type, message) {
            // Remove existing validation message
            $('.code-validation-message').remove();
            
            const validationClass = type === 'success' ? 'text-success' : 'text-danger';
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-times-circle';
            
            const validationMessage = `
                <div class="code-validation-message ${validationClass}" style="margin-top: 5px; font-size: 12px;">
                    <i class="fa ${icon}"></i> ${message}
                </div>
            `;
            
            codeInput.closest('.form-row').append(validationMessage);
            
            // Update input border color
            codeInput.removeClass('border-success border-danger');
            codeInput.addClass(type === 'success' ? 'border-success' : 'border-danger');
        }
        
        // Function to clear validation
        function clearCodeValidation() {
            $('.code-validation-message').remove();
            codeInput.removeClass('border-success border-danger');
        }
        
        // Xử lý nút xác nhận email
        $('#verify-email-btn').on('click', function() {
            const btn = $(this);
            const customerId = btn.data('customer-id');
            
            if (!customerId) {
                alert(@json(__('messages.error.not_found')));
                return;
            }
            
            // Xác nhận trước khi xác nhận email
            if (!confirm(@json(__('messages.customer.confirm_verify_email')))) {
                return;
            }
            
            // Disable button và hiển thị loading
            btn.prop('disabled', true);
            const originalHtml = btn.html();
            btn.html('<i class="fa fa-spinner fa-spin"></i> ' + @json(__('messages.common.processing')));
            
            // Gửi AJAX request
            $.ajax({
                url: '{{ route("customer.verify-email.admin", ":id") }}'.replace(':id', customerId),
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        // Hiển thị thông báo thành công
                        alert(@json(__('messages.customer.verify_email_success')));
                        
                        // Reload trang để cập nhật trạng thái
                        location.reload();
                    } else {
                        alert(response.message || @json(__('messages.error.occurred')));
                        btn.prop('disabled', false);
                        btn.html(originalHtml);
                    }
                },
                error: function(xhr) {
                    let errorMessage = @json(__('messages.customer.verify_email_error'));
                    
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.status === 404) {
                        errorMessage = @json(__('messages.error.not_found'));
                    } else if (xhr.status === 403) {
                        errorMessage = @json(__('messages.error.account_not_permission'));
                    }
                    
                    alert(errorMessage);
                    btn.prop('disabled', false);
                    btn.html(originalHtml);
                }
            });
        });
    });
</script>