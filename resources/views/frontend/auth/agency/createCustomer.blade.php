@extends('frontend.homepage.layout')
@section('content')
<div class="profile-container pt20 pb20" main-content>
    <div class="uk-container uk-container-center">
        <div class="uk-grid uk-grid-medium">
            <div class="uk-width-large-1-5">
                @include('frontend.auth.agency.components.sidebar')
            </div>
            <div class="uk-width-large-4-5">
                <div class="panel-head">
                    <h2 class="heading-2">{{ app()->getLocale() === 'en' ? 'Add new customer' : 'Thêm mới khách hàng' }}</h2>
                    <div class="description">
                        {{ app()->getLocale() === 'en' ? 'Manage detailed information for project lists at Omega Deco' : 'Quản lý thông tin chi tiết danh sách các công trình tại Omega Deco' }}
                    </div>
                </div>
                <div class="panel-profile">
                    @include('backend.dashboard.component.formError')
                    <form action="{{ route('agency.customer.store') }}" method="post" class="box">
                        @csrf
                        <div class="panel-wrapper">
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="ibox w">
                                        <div class="ibox-title">
                                            <h5>{{ app()->getLocale() === 'en' ? 'General information' : 'Thông tin chung' }}</h5>
                                        </div>
                                        <div class="ibox-content">
                                            <div class="row">
                                                <div class="col-lg-12 mb10">
                                                    <input type="hidden" name="agency_id" value="{{ $agency->id }}">
                                                    <div class="form-row customerWrapper">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Customer group' : 'Nhóm khách hàng' }} <span class="text-danger">(*)</span></label>
                                                        <select name="customer_catalogue_id" class="input-text setupSelect2">
                                                            <option value="0">{{ app()->getLocale() === 'en' ? '[Select Customer Group]' : '[Chọn Nhóm Khách Hàng]' }}</option>
                                                            @foreach($customerCatalogues as $key => $item)
                                                            <option {{ 
                                                                $item->id == old('customer_catalogue_id', (isset($customer->customer_catalogue_id)) ? $customer->customer_catalogue_id : '') ? 'selected' : '' 
                                                                }}  value="{{ $item->id }}">{{ $item->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-row customerWrapper">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Customer source' : 'Nguồn khách' }} <span class="text-danger">(*)</span></label>
                                                        <select name="source_id" class="input-text setupSelect2">
                                                            <option value="0">{{ app()->getLocale() === 'en' ? '[Select Customer Source]' : '[Chọn Nguồn khách]' }}</option>
                                                            @foreach($sources as $key => $val)
                                                            <option {{ 
                                                                $val->id == old('source_id', (isset($customer->source_id)) ? $customer->source_id : '') ? 'selected' : '' 
                                                                }}  value="{{ $val->id }}">{{ $val->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-8">
                                    <div class="ibox">
                                        <div class="ibox-title">
                                            <h5>{{ app()->getLocale() === 'en' ? 'Customer information' : 'Thông tin khách hàng' }}</h5>
                                        </div>
                                        <div class="ibox-content">
                                            <div class="row mb15">
                                                <div class="col-lg-5">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">Email <span class="text-danger">(*)</span></label>
                                                        <input 
                                                            type="text"
                                                            name="email"
                                                            value="{{ old('email' ) }}"
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                                <div class="col-lg-3">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Customer code' : 'Mã khách hàng' }}</label>
                                                        <div class="code">
                                                            <input 
                                                                type="text"
                                                                name="code"
                                                                value="{{ old('code', ($customer->code) ?? '' ) }}"
                                                                class="input-text code-input"
                                                                placeholder="{{ app()->getLocale() === 'en' ? 'Leave empty to auto-generate by ID' : 'Để trống để tự động tạo theo ID' }}"
                                                                autocomplete="off"
                                                            >
                                                            <input 
                                                                type="checkbox" 
                                                                id="custom-code-toggle-agency"
                                                                class="custom-code-checkbox"
                                                                title="Đánh dấu để nhập mã tùy chỉnh"
                                                                {{ old('custom_code', false) ? 'checked' : '' }}
                                                            >
                                                            <input type="hidden" name="custom_code" id="custom-code-hidden-agency" value="{{ old('custom_code', false) ? '1' : '0' }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Full name' : 'Họ Tên' }} <span class="text-danger">(*)</span></label>
                                                        <input 
                                                            type="text"
                                                            name="name"
                                                            value="{{ old('name') }}"
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mb15">
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Password' : 'Mật khẩu' }} <span class="text-danger">(*)</span></label>
                                                        <input 
                                                            type="password"
                                                            name="password"
                                                            value=""
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Confirm password' : 'Nhập lại mật khẩu' }} <span class="text-danger">(*)</span></label>
                                                        <input 
                                                            type="password"
                                                            name="re_password"
                                                            value=""
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mb15">
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Avatar' : 'Ảnh đại diện' }} </label>
                                                        <input 
                                                            type="text"
                                                            name="image"
                                                            value="{{ old('image') }}"
                                                            class="input-text upload-image"
                                                            placeholder=""
                                                            autocomplete="off"
                                                            data-upload="Images"
                                                        >
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Date of birth' : 'Ngày sinh' }} </label>
                                                        <input 
                                                            type="date"
                                                            name="birthday"
                                                            value="{{ old('birthday', (isset($customer->birthday)) ? date('Y-m-d', strtotime($customer->birthday)) : '') }}"
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mb15">
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Province/City' : 'Thành Phố' }}</label>
                                                        <select name="province_id" class="input-text setupSelect2 province location" data-target="wards">
                                                            <option value="0">{{ app()->getLocale() === 'en' ? '[Select Province/City]' : '[Chọn Thành Phố]' }}</option>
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
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Ward/Commune' : 'Phường/Xã' }} </label>
                                                        <select name="ward_id" class="input-text wards setupSelect2">
                                                            <option value="0">{{ app()->getLocale() === 'en' ? '[Select Ward/Commune]' : '[Chọn Phường/Xã]' }}</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mb15">
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Ward/Commune' : 'Phường/Xã' }} </label>
                                                        <select name="ward_id" class="input-text setupSelect2 wards">
                                                            <option value="0">{{ app()->getLocale() === 'en' ? '[Select Ward/Commune]' : '[Chọn Phường/Xã]' }}</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Address' : 'Địa chỉ' }} </label>
                                                        <input 
                                                            type="text"
                                                            name="address"
                                                            value="{{ old('address') }}"
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mb15">
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Phone number' : 'Số điện thoại' }}</label>
                                                        <input 
                                                            type="text"
                                                            name="phone"
                                                            value="{{ old('phone') }}"
                                                            class="input-text"
                                                            placeholder=""
                                                            autocomplete="off"
                                                        >
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Note' : 'Ghi chú' }}</label>
                                                        <input 
                                                            type="text"
                                                            name="description"
                                                            value="{{ old('description') }}"
                                                            class="input-text"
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
                        </div>
                        <div class="text-right mb15">
                            <button class="btn-create" type="submit" name="send" value="send">{{ app()->getLocale() === 'en' ? 'Add new customer' : 'Thêm mới khách hàng' }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const customCodeToggle = $('#custom-code-toggle-agency');
    const codeInput = $('.code-input');
    const hiddenInput = $('#custom-code-hidden-agency');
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
                    alert(@json(__('messages.error.custom_code_invalid')));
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
                showCodeValidation('error', 'Lỗi kiểm tra mã khách hàng');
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
});
</script>

@endsection