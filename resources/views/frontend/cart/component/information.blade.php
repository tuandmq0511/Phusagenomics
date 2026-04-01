<div class="panel-head" id="cart-panel-head">
    <div class="uk-flex uk-flex-middle uk-flex-space-between">
        <h2 class="cart-heading">
            <span>{{ __('messages.cart.payment_delivery_info') }}</span>
        </h2>
    </div>
</div>
<div class="panel-body mb30">
    @if(auth()->guard('customer')->check())
        <!-- Hidden inputs for disabled fields to ensure values are submitted -->
        <input type="hidden" name="fullname" value="{{ old('fullname', auth()->guard('customer')->user()->name) }}">
        <input type="hidden" name="address" value="{{ old('address', auth()->guard('customer')->user()->address) }}">
        <input type="hidden" name="email" value="{{ old('email', auth()->guard('customer')->user()->email) }}">
        <input type="hidden" name="phone" value="{{ old('phone', auth()->guard('customer')->user()->phone) }}">
        <input type="hidden" name="company" value="{{ old('company', auth()->guard('customer')->user()->vat_company) }}">
        <input type="hidden" name="province_id" value="{{ old('province_id', auth()->guard('customer')->user()->province_id) }}">
        <input type="hidden" name="ward_id" value="{{ old('ward_id', auth()->guard('customer')->user()->ward_id) }}">
        
        <div class="cart-information" id="cart-information-container">
            <!-- 1. Người thanh toán -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.full_name') }}</label>
                <input 
                    type="text"
                    value="{{ old('fullname', auth()->guard('customer')->user()->name) }}"
                    placeholder="{{ __('messages.cart.full_name_placeholder') }}"
                    class="input-text"
                    disabled
                >
            </div>
            
            <!-- 2. Địa chỉ -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.address') }}</label>
                <input 
                    type="text"
                    value="{{ old('address', auth()->guard('customer')->user()->address) }}"
                    placeholder="{{ __('messages.cart.address_placeholder') }}"
                    class="input-text"
                    disabled
                >
            </div>
            
            <!-- 3. Cơ quan, tổ chức -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.company_organization') }}</label>
                <input 
                    type="text"
                    value="{{ old('company', auth()->guard('customer')->user()->vat_company) }}"
                    placeholder="{{ __('messages.cart.company_placeholder') }}"
                    class="input-text"
                    disabled
                >
            </div>
            
            <!-- 4. Tỉnh / Thành phố -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.province_city') }}</label>
                <select id="cart-province-select" class="province location" data-target="wards" disabled>
                    <option value="">{{ __('messages.cart.select_city') }}</option>
                    @foreach($provinces as $key => $val)
                        @php
                            $selected = false;
                            if (old('province_id')) {
                                $selected = (old('province_id') == $val->code);
                            } elseif (Auth::guard('customer')->check() && Auth::guard('customer')->user()->province_id) {
                                $selected = (Auth::guard('customer')->user()->province_id == $val->code);
                            }
                        @endphp
                        <option value="{{ $val->code }}" {{ $selected ? 'selected' : '' }}>{{ $val->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <!-- 5. Phường / Xã -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.ward_district') }}</label>
                <select id="cart-ward-select" class="wards location" disabled>
                    <option value="">{{ __('messages.cart.select_ward') }}</option>
                    @if(isset($wards) && count($wards) > 0)
                        @foreach($wards as $ward)
                            @php
                                $wardSelected = false;
                                if (old('ward_id')) {
                                    $wardSelected = (old('ward_id') == $ward->code);
                                } elseif (Auth::guard('customer')->check() && Auth::guard('customer')->user()->ward_id) {
                                    $wardSelected = (Auth::guard('customer')->user()->ward_id == $ward->code);
                                }
                            @endphp
                            <option @if($wardSelected) selected @endif value="{{ $ward->code }}">{{ $ward->name }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
            
            <!-- 6. Email -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.email') }}</label>
                <input 
                    type="text"
                    value="{{ old('email', auth()->guard('customer')->user()->email) }}"
                    placeholder="{{ __('messages.cart.email_placeholder') }}"
                    class="input-text"
                    disabled
                >
            </div>
            
            <!-- 7. Điện thoại -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.phone') }}</label>
                <input 
                    type="text"
                    value="{{ old('phone', auth()->guard('customer')->user()->phone) }}"
                    placeholder="{{ __('messages.cart.phone_placeholder') }}"
                    class="input-text"
                    disabled
                >
            </div>
        </div>
    
    <!-- Common Fields: Shared between 1-column and 2-column layouts -->
    <div class="form-row mb20">
        <label class="form-label">{{ __('messages.cart.additional_note') }}</label>
        <input 
            type="text"
            name="description"
            value="{{ old('description') }}"
            placeholder="{{ __('messages.cart.additional_note_placeholder') }}"
            class="input-text additional-note-input"
        >
    </div>
    
    <!-- Checkbox for different shipping address -->
    <div class="shipping-address-checkbox mb20" style="margin-bottom: 20px;">
        <label class="checkbox-label" style="display: flex; align-items: center; cursor: pointer; padding: 10px; background-color: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
            <input 
                type="checkbox" 
                id="different_shipping_address"
                name="different_shipping_address"
                value="1"
                {{ old('different_shipping_address') ? 'checked' : '' }}
                style="margin-right: 10px; transform: scale(1.2);"
            >
            <span style="font-weight: 700; color: #333;">{{ __('messages.cart.different_shipping_address') }}</span>
        </label>
    </div>
    
    <!-- Delivery Type Selection -->
    <div class="delivery-type-section" style="margin-top: 15px; padding: 15px; background-color: #f8f9fa; border-radius: 6px; border-left: 3px solid #007bff;">
        <h4 style="margin: 0 0 12px 0; color: #333; font-size: 14px; font-weight: 600;">
            <i class="fa fa-truck" style="margin-right: 6px; color: #007bff;"></i>
            {{ __('messages.cart.select_delivery_method') }} <span class="required">*</span>
        </h4>
        <div class="delivery-options" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            {{-- Luôn render option "standard" để JavaScript có thể điều khiển --}}
            <label class="delivery-option delivery-option-standard {{ $errors->has('delivery_type') ? 'error' : '' }}" style="display: flex; align-items: center; cursor: pointer; padding: 8px 12px; border: 1px solid {{ $errors->has('delivery_type') ? '#e74c3c' : '#ddd' }}; border-radius: 6px; background: white; transition: all 0.3s ease; flex: 1; min-width: 150px; {{ (isset($requireExpressDelivery) && $requireExpressDelivery) ? 'display: none;' : '' }}">
                <input 
                    type="radio" 
                    name="delivery_type" 
                    value="standard" 
                    {{ (isset($requireExpressDelivery) && $requireExpressDelivery) ? '' : (old('delivery_type', 'standard') == 'standard' ? 'checked' : '') }}
                    style="margin-right: 8px; transform: scale(1.1);"
                >
                <div style="display: flex; align-items: center;">
                    <i class="fa fa-truck" style="margin-right: 6px; color: #28a745; font-size: 16px;"></i>
                    <div>
                        <div style="font-weight: 600; color: #333; margin-bottom: 1px; font-size: 13px;">{{ __('messages.cart.standard_delivery') }}</div>
                        <small style="color: #666; font-size: 11px;">{{ $standardDeliveryDesc ?? __('messages.cart.standard_delivery_desc') }}</small>
                    </div>
                </div>
            </label>
            <label class="delivery-option {{ $errors->has('delivery_type') ? 'error' : '' }}" style="display: flex; align-items: center; cursor: pointer; padding: 8px 12px; border: 1px solid {{ $errors->has('delivery_type') ? '#e74c3c' : ((isset($requireExpressDelivery) && $requireExpressDelivery) ? '#ffc107' : '#ddd') }}; border-radius: 6px; background: {{ (isset($requireExpressDelivery) && $requireExpressDelivery) ? '#fff3cd' : 'white' }}; transition: all 0.3s ease; flex: 1; min-width: 150px;">
                <input 
                    type="radio" 
                    name="delivery_type" 
                    value="express" 
                    {{ (isset($requireExpressDelivery) && $requireExpressDelivery) || old('delivery_type') == 'express' ? 'checked' : '' }}
                    {{ (isset($requireExpressDelivery) && $requireExpressDelivery) ? 'required' : '' }}
                    style="margin-right: 8px; transform: scale(1.1);"
                >
                <div style="display: flex; align-items: center;">
                    <i class="fa fa-rocket" style="margin-right: 6px; color: #ffc107; font-size: 16px;"></i>
                    <div>
                        <div style="font-weight: 600; color: #333; margin-bottom: 1px; font-size: 13px;">{{ __('messages.cart.express_delivery') }}</div>
                        <small style="color: #666; font-size: 11px;">{{ $expressDeliveryDesc ?? __('messages.cart.express_delivery_desc') }}</small>
                    </div>
                </div>
            </label>
        </div>
        @if($errors->has('delivery_type'))
            <span class="error-message" style="display: block; margin-top: 8px;">{{ $errors->first('delivery_type') }}</span>
        @endif
    </div>

    @else

        <div class="cart-information">
            <!-- 1. Người thanh toán -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.full_name') }} <span class="required">*</span></label>
                <input 
                    type="text"
                    name="fullname"
                    value="{{ old('fullname') }}"
                    placeholder="{{ __('messages.cart.full_name_placeholder') }}"
                    class="input-text {{ $errors->has('fullname') ? 'error' : '' }}"
                >
                @if($errors->has('fullname'))
                    <span class="error-message">{{ $errors->first('fullname') }}</span>
                @endif
            </div>
            
            <!-- 2. Địa chỉ -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.address') }} <span class="required">*</span></label>
                <input 
                    type="text"
                    name="address"
                    value="{{ old('address') }}"
                    placeholder="{{ __('messages.cart.address_placeholder') }}"
                    class="input-text {{ $errors->has('address') ? 'error' : '' }}"
                >
                @if($errors->has('address'))
                    <span class="error-message">{{ $errors->first('address') }}</span>
                @endif
            </div>
            
            <!-- 3. Cơ quan, tổ chức -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.company_name') }}</label>
                <input 
                    type="text"
                    name="company"
                    value="{{ old('company') }}"
                    placeholder="{{ __('messages.cart.company_placeholder') }}"
                    class="input-text {{ $errors->has('company') ? 'error' : '' }}"
                >
                @if($errors->has('company'))
                    <span class="error-message">{{ $errors->first('company') }}</span>
                @endif
            </div>
            
            <!-- 4. Tỉnh / Thành phố -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.province_city') }} <span class="required">*</span></label>
                <select name="province_id" id="cart-province-select-guest" class="province location {{ $errors->has('province_id') ? 'error' : '' }}" data-target="wards">
                    <option value="">{{ __('messages.cart.select_city') }}</option>
                    @foreach($provinces as $key => $val)
                        @php
                            $selected = false;
                            if (old('province_id')) {
                                $selected = (old('province_id') == $val->code);
                            }
                        @endphp
                        <option value="{{ $val->code }}" {{ $selected ? 'selected' : '' }}>{{ $val->name }}</option>
                    @endforeach
                </select>
                @if($errors->has('province_id'))
                    <span class="error-message">{{ $errors->first('province_id') }}</span>
                @endif
            </div>
            
            <!-- 5. Phường / Xã -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.ward_district') }} <span class="required">*</span></label>
                <select name="ward_id" id="cart-ward-select-guest" class="wards location {{ $errors->has('ward_id') ? 'error' : '' }}">
                    <option value="">{{ __('messages.cart.select_ward') }}</option>
                    @if(old('ward_id') && old('province_id'))
                        @php
                            $wards = \App\Models\Ward::where('province_code', old('province_id'))->get();
                        @endphp
                        @foreach($wards as $ward)
                            <option @if(old('ward_id') == $ward->code) selected @endif value="{{ $ward->code }}">{{ $ward->name }}</option>
                        @endforeach
                    @endif
                </select>
                @if($errors->has('ward_id'))
                    <span class="error-message">{{ $errors->first('ward_id') }}</span>
                @endif
            </div>
            
            <!-- 6. Email -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.email') }} <span class="required">*</span></label>
                <input 
                    type="text"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="{{ __('messages.cart.email_placeholder') }}"
                    class="input-text {{ $errors->has('email') ? 'error' : '' }}"
                >
                @if($errors->has('email'))
                    <span class="error-message">{{ $errors->first('email') }}</span>
                @endif
            </div>
            
            <!-- 7. Điện thoại -->
            <div class="form-row mb20">
                <label class="form-label">{{ __('messages.cart.phone') }} <span class="required">*</span></label>
                <input 
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    placeholder="{{ __('messages.cart.phone_placeholder') }}"
                    class="input-text {{ $errors->has('phone') ? 'error' : '' }}"
                >
                @if($errors->has('phone'))
                    <span class="error-message">{{ $errors->first('phone') }}</span>
                @endif
            </div>
        </div>
        
        <!-- Common Fields: Shared between 1-column and 2-column layouts -->
        <div class="form-row mb20">
            <label class="form-label">{{ __('messages.cart.additional_note') }}</label>
            <input 
                type="text"
                name="description"
                value="{{ old('description') }}"
                placeholder="{{ __('messages.cart.additional_note_placeholder') }}"
                class="input-text additional-note-input"
            >
        </div>
        
        <!-- Checkbox for different shipping address -->
        <div class="shipping-address-checkbox mb20" style="margin-bottom: 20px;">
            <label class="checkbox-label" style="display: flex; align-items: center; cursor: pointer; padding: 10px; background-color: #f8f9fa; border-radius: 6px; border: 1px solid #dee2e6;">
                <input 
                    type="checkbox" 
                    id="different_shipping_address"
                    name="different_shipping_address"
                    value="1"
                    {{ old('different_shipping_address') ? 'checked' : '' }}
                    style="margin-right: 10px; transform: scale(1.2);"
                >
                <span style="font-weight: 700; color: #333;">{{ __('messages.cart.different_shipping_address') }}</span>
            </label>
        </div>
        
        <!-- Delivery Type Selection -->
        <div class="delivery-type-section" style="margin-top: 15px; padding: 15px; background-color: #f8f9fa; border-radius: 6px; border-left: 3px solid #007bff;">
            <h4 style="margin: 0 0 12px 0; color: #333; font-size: 14px; font-weight: 600;">
                <i class="fa fa-truck" style="margin-right: 6px; color: #007bff;"></i>
                {{ __('messages.cart.select_delivery_method') }}
            </h4>
            <div class="delivery-options" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                @if(!isset($requireExpressDelivery) || !$requireExpressDelivery)
                <label class="delivery-option" style="display: flex; align-items: center; cursor: pointer; padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; background: white; transition: all 0.3s ease; flex: 1; min-width: 150px;">
                    <input 
                        type="radio" 
                        name="delivery_type" 
                        value="standard" 
                        {{ old('delivery_type', 'standard') == 'standard' ? 'checked' : '' }}
                        style="margin-right: 8px; transform: scale(1.1);"
                    >
                    <div style="display: flex; align-items: center;">
                        <i class="fa fa-truck" style="margin-right: 6px; color: #28a745; font-size: 16px;"></i>
                        <div>
                            <div style="font-weight: 600; color: #333; margin-bottom: 1px; font-size: 13px;">{{ __('messages.cart.standard_delivery') }}</div>
                            <small style="color: #666; font-size: 11px;">{{ $standardDeliveryDesc ?? __('messages.cart.standard_delivery_desc') }}</small>
                        </div>
                    </div>
                </label>
                @endif
                <label class="delivery-option" style="display: flex; align-items: center; cursor: pointer; padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; background: white; transition: all 0.3s ease; flex: 1; min-width: 150px; {{ (isset($requireExpressDelivery) && $requireExpressDelivery) ? 'border-color: #ffc107; background-color: #fff3cd;' : '' }}">
                    <input 
                        type="radio" 
                        name="delivery_type" 
                        value="express" 
                        {{ (isset($requireExpressDelivery) && $requireExpressDelivery) || old('delivery_type') == 'express' ? 'checked' : '' }}
                        {{ (isset($requireExpressDelivery) && $requireExpressDelivery) ? 'required' : '' }}
                        style="margin-right: 8px; transform: scale(1.1);"
                    >
                    <div style="display: flex; align-items: center;">
                        <i class="fa fa-rocket" style="margin-right: 6px; color: #ffc107; font-size: 16px;"></i>
                        <div>
                            <div style="font-weight: 600; color: #333; margin-bottom: 1px; font-size: 13px;">{{ __('messages.cart.express_delivery') }}</div>
                            <small style="color: #666; font-size: 11px;">{{ $expressDeliveryDesc ?? __('messages.cart.express_delivery_desc') }}</small>
                        </div>
                    </div>
                </label>
            </div>
        </div>
        
    @endif
    
</div>

<style>
/* Global style cho tất cả dấu * (required) - màu đỏ */
.required {
    color: #e74c3c !important;
    font-weight: 700;
    margin-left: 2px;
}

.form-label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

/* Ensure form labels in 2-column layout match 1-column layout */
.uk-grid .form-label,
#cart-information-container .form-label {
    color: #333 !important;
    font-size: 14px !important;
    font-weight: 600 !important;
}

.form-row {
    margin-bottom: 15px;
}

.input-text,
select.location,
.province.location,
.wards.location {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px !important;
    color: #333 !important;
    transition: border-color 0.3s;
    box-sizing: border-box;
    min-height: 42px;
    display: block;
}

.input-text {
    background-color: white;
}

select.location,
.province.location,
.wards.location {
    background-color: white;
    height: auto;
    line-height: normal;
    cursor: pointer;
}

.input-text:focus,
select.location:focus,
.province.location:focus,
.wards.location:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.1);
}

/* Style cho các trường disabled - làm mờ */
.input-text:disabled,
select.location:disabled,
.province.location:disabled,
.wards.location:disabled {
    background-color: #f5f5f5 !important;
    color: #000 !important;
    cursor: not-allowed !important;
    opacity: 0.7;
    border-color: #e0e0e0 !important;
}

.input-text:disabled::placeholder {
    color: #999 !important;
}

.two-column-layout {
    display: none;
}

.two-column-layout.active {
    display: block;
}

.single-column-layout.hidden {
    display: none;
}

.section-title {
    text-transform: uppercase;
    font-size: 16px;
    line-height: 25px;
    font-weight: bold;
    color: #333;
    margin-bottom: 0;
}

.section-title i {
    display: none;
}

.mb20 {
    margin-bottom: 20px;
}

.panel-head {
    padding-bottom: 10px;
    border-bottom: 1px solid #e8e8e8;
}

/* Style for 2-column layout titles */
.two-column-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin: 0;
    text-transform: none;
    border: none;
    padding: 0;
}

/* Style for cart-heading in 2-column layout */
.two-column-head .cart-heading {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin: 0;
    text-transform: none;
    border: none;
    padding: 0;
}

/* Two column panel head */
.two-column-head {
    display: flex;
    gap: 20px;
    padding: 0;
    margin: 0;
}

.two-column-head .uk-width-large-1-2 {
    flex: 1;
    padding: 0;
}

/* Override panel-head styling when two-column */
#cart-panel-head .two-column-head {
    width: 100%;
}

/* Reset panel-head default styles when using two-column */
.panel-head .two-column-head .two-column-title {
    font-size: 16px;
    font-weight: 600;
    line-height: normal;
}

/* Error styling for form fields */
.input-text.error,
select.location.error {
    border-color: #e74c3c !important;
    box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.1) !important;
}

.form-label.error {
    color: #e74c3c !important;
}

/* Error message styling */
.error-message {
    color: #e74c3c;
    font-size: 12px;
    margin-top: 5px;
    display: block;
}

/* Style cho placeholder của ô ghi chú thêm - làm mờ */
.additional-note-input::placeholder {
    color: #888 !important;
    opacity: 0.9;
}

/* Select2 Simple Styles */
.select2-container {
    width: 100% !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkbox = document.getElementById('different_shipping_address');
    const container = document.getElementById('cart-information-container');
    const panelHead = document.getElementById('cart-panel-head');
    
    // Lấy dữ liệu customer từ PHP
    @php
        $customerProvinceId = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->province_id : '';
        $customerWardId = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->ward_id : '';
        
        // Lấy giá trị payment fields cho hidden inputs
        $paymentFullname = old('payment_fullname', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->name : '');
        $paymentAddress = old('payment_address', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->address : '');
        $paymentCompany = old('payment_company', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->vat_company : '');
        $paymentEmail = old('payment_email', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->email : '');
        $paymentPhone = old('payment_phone', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->phone : '');
        $paymentProvinceId = old('payment_province_id', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->province_id : '');
        $paymentWardId = old('payment_ward_id', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->ward_id : '');
    @endphp
    
    const customerProvinceId = @json($customerProvinceId ?: '');
    const customerWardId = @json($customerWardId ?: '');
    
    // Payment field values for hidden inputs
    const paymentFullname = @json($paymentFullname ?: '');
    const paymentAddress = @json($paymentAddress ?: '');
    const paymentCompany = @json($paymentCompany ?: '');
    const paymentEmail = @json($paymentEmail ?: '');
    const paymentPhone = @json($paymentPhone ?: '');
    const paymentProvinceId = @json($paymentProvinceId ?: '');
    const paymentWardId = @json($paymentWardId ?: '');
    
    // Lưu nội dung gốc
    const originalContent = container.innerHTML;
    const originalHeadContent = panelHead.innerHTML;
    
    // Build provinces options HTML from PHP data
    const provinces = @json($provinces);
    
    // Provinces cho payment (có selected theo customer)
    let provincesOptionsHtml = '<option value="">{{ __('messages.cart.select_city') }}</option>';
    provinces.forEach(province => {
        const isSelected = (customerProvinceId == province.code) ? 'selected' : '';
        provincesOptionsHtml += `<option value="${province.code}" ${isSelected}>${province.name}</option>`;
    });
    
    // Provinces cho shipping (không selected, để user tự chọn hoặc restore từ old())
    let shippingProvincesOptionsHtml = '<option value="">{{ __('messages.cart.select_city') }}</option>';
    @php
        $oldShippingProvinceId = old('shipping_province_id');
    @endphp
    const oldShippingProvinceId = @json($oldShippingProvinceId ?: '');
    provinces.forEach(province => {
        // Chỉ selected nếu có old value, không dùng customer value
        const isSelected = (oldShippingProvinceId == province.code) ? 'selected' : '';
        shippingProvincesOptionsHtml += `<option value="${province.code}" ${isSelected}>${province.name}</option>`;
    });
    
    // Build wards options if available from PHP
    const wards = @json($wards ?? []);
    let wardsOptionsHtml = '<option value="">{{ __('messages.cart.select_ward') }}</option>';
    if (wards.length > 0) {
        wards.forEach(ward => {
            const isSelected = (customerWardId == ward.code) ? 'selected' : '';
            wardsOptionsHtml += `<option value="${ward.code}" ${isSelected}>${ward.name}</option>`;
        });
    }
    
    // Lấy error messages từ PHP cho shipping và payment fields
    @php
        // Đảm bảo $errors tồn tại (có thể không có nếu chưa submit form)
        $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
        $shippingFullnameError = $errors->has('shipping_fullname') ? $errors->first('shipping_fullname') : '';
        $shippingAddressError = $errors->has('shipping_address') ? $errors->first('shipping_address') : '';
        $shippingEmailError = $errors->has('shipping_email') ? $errors->first('shipping_email') : '';
        $shippingPhoneError = $errors->has('shipping_phone') ? $errors->first('shipping_phone') : '';
        $shippingProvinceError = $errors->has('shipping_province_id') ? $errors->first('shipping_province_id') : '';
        $shippingWardError = $errors->has('shipping_ward_id') ? $errors->first('shipping_ward_id') : '';
        
        $paymentFullnameError = $errors->has('payment_fullname') ? $errors->first('payment_fullname') : '';
        $paymentAddressError = $errors->has('payment_address') ? $errors->first('payment_address') : '';
        $paymentEmailError = $errors->has('payment_email') ? $errors->first('payment_email') : '';
        $paymentPhoneError = $errors->has('payment_phone') ? $errors->first('payment_phone') : '';
        $paymentProvinceError = $errors->has('payment_province_id') ? $errors->first('payment_province_id') : '';
        $paymentWardError = $errors->has('payment_ward_id') ? $errors->first('payment_ward_id') : '';
    @endphp
    const shippingFullnameError = @json($shippingFullnameError ?: '');
    const shippingAddressError = @json($shippingAddressError ?: '');
    const shippingEmailError = @json($shippingEmailError ?: '');
    const shippingPhoneError = @json($shippingPhoneError ?: '');
    const shippingProvinceError = @json($shippingProvinceError ?: '');
    const shippingWardError = @json($shippingWardError ?: '');
    
    const paymentFullnameError = @json($paymentFullnameError ?: '');
    const paymentAddressError = @json($paymentAddressError ?: '');
    const paymentEmailError = @json($paymentEmailError ?: '');
    const paymentPhoneError = @json($paymentPhoneError ?: '');
    const paymentProvinceError = @json($paymentProvinceError ?: '');
    const paymentWardError = @json($paymentWardError ?: '');
    
    
    function toggleLayout() {
        if (checkbox.checked) {
            // Đảm bảo errors được định nghĩa trước khi sử dụng trong template string
            const hasShippingFullnameError = shippingFullnameError && shippingFullnameError.length > 0;
            const hasShippingAddressError = shippingAddressError && shippingAddressError.length > 0;
            const hasShippingEmailError = shippingEmailError && shippingEmailError.length > 0;
            const hasShippingPhoneError = shippingPhoneError && shippingPhoneError.length > 0;
            const hasShippingProvinceError = shippingProvinceError && shippingProvinceError.length > 0;
            const hasShippingWardError = shippingWardError && shippingWardError.length > 0;
            
            const hasPaymentFullnameError = paymentFullnameError && paymentFullnameError.length > 0;
            const hasPaymentAddressError = paymentAddressError && paymentAddressError.length > 0;
            const hasPaymentEmailError = paymentEmailError && paymentEmailError.length > 0;
            const hasPaymentPhoneError = paymentPhoneError && paymentPhoneError.length > 0;
            const hasPaymentProvinceError = paymentProvinceError && paymentProvinceError.length > 0;
            const hasPaymentWardError = paymentWardError && paymentWardError.length > 0;
            // Update panel head with two columns
            panelHead.innerHTML = `
                <div class="two-column-head uk-grid uk-grid-medium">
                    <div class="uk-width-large-1-2">
                        <h2 class="cart-heading">
                            <span>{{ __('messages.cart.payment_information_title') }}</span>
                        </h2>
                    </div>
                    <div class="uk-width-large-1-2">
                        <h2 class="cart-heading">
                            <span>{{ __('messages.cart.shipping_information_title') }}</span>
                        </h2>
                    </div>
                </div>
            `;
            
            // Show two-column layout
            container.innerHTML = `
                <div class="uk-grid uk-grid-medium">
                    <!-- Payment Information Column -->
                    <div class="uk-width-large-1-2">
                        <!-- Hidden inputs for disabled payment fields to ensure values are submitted -->
                        <input type="hidden" name="payment_fullname" value="${paymentFullname}">
                        <input type="hidden" name="payment_address" value="${paymentAddress}">
                        <input type="hidden" name="payment_company" value="${paymentCompany}">
                        <input type="hidden" name="payment_email" value="${paymentEmail}">
                        <input type="hidden" name="payment_phone" value="${paymentPhone}">
                        <input type="hidden" name="payment_province_id" value="${paymentProvinceId}">
                        <input type="hidden" name="payment_ward_id" value="${paymentWardId}">
                        
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.payer_label') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                value="{{ old('payment_fullname', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->name : '') }}"
                                placeholder="{{ __('messages.cart.full_name_placeholder') }}"
                                class="input-text ${hasPaymentFullnameError ? 'error' : ''}"
                                disabled
                            >
                            ${hasPaymentFullnameError ? '<span class="error-message">' + paymentFullnameError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.address') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                value="{{ old('payment_address', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->address : '') }}"
                                placeholder="{{ __('messages.cart.address_placeholder') }}"
                                class="input-text ${hasPaymentAddressError ? 'error' : ''}"
                                disabled
                            >
                            ${hasPaymentAddressError ? '<span class="error-message">' + paymentAddressError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.company_organization') }}</label>
                            <input 
                                type="text"
                                value="{{ old('payment_company', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->vat_company : '') }}"
                                placeholder="{{ __('messages.cart.company_placeholder') }}"
                                class="input-text"
                                disabled
                            >
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.province_city') }} <span class="required">*</span></label>
                            <select class="province location ${hasPaymentProvinceError ? 'error' : ''}" data-target="payment_wards" disabled>
                                ${provincesOptionsHtml}
                            </select>
                            ${hasPaymentProvinceError ? '<span class="error-message">' + paymentProvinceError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.ward_district') }} <span class="required">*</span></label>
                            <select class="payment_wards location ${hasPaymentWardError ? 'error' : ''}" disabled>
                                <option value="">{{ __('messages.cart.select_ward') }}</option>
                            </select>
                            ${hasPaymentWardError ? '<span class="error-message">' + paymentWardError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.email') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                value="{{ old('payment_email', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->email : '') }}"
                                placeholder="{{ __('messages.cart.email_placeholder') }}"
                                class="input-text ${hasPaymentEmailError ? 'error' : ''}"
                                disabled
                            >
                            ${hasPaymentEmailError ? '<span class="error-message">' + paymentEmailError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.phone') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                value="{{ old('payment_phone', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->phone : '') }}"
                                placeholder="{{ __('messages.cart.phone_placeholder') }}"
                                class="input-text ${hasPaymentPhoneError ? 'error' : ''}"
                                disabled
                            >
                            ${hasPaymentPhoneError ? '<span class="error-message">' + paymentPhoneError + '</span>' : ''}
                        </div>
                    </div>

                    <!-- Shipping Information Column -->
                    <div class="uk-width-large-1-2">
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.recipient_label') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                name="shipping_fullname"
                                value="{{ old('shipping_fullname', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->name : '') }}"
                                placeholder="{{ __('messages.cart.full_name_placeholder') }}"
                                class="input-text ${hasShippingFullnameError ? 'error' : ''}"
                            >
                            ${hasShippingFullnameError ? '<span class="error-message">' + shippingFullnameError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.address') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                name="shipping_address"
                                value="{{ old('shipping_address', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->address : '') }}"
                                placeholder="{{ __('messages.cart.address_placeholder') }}"
                                class="input-text ${hasShippingAddressError ? 'error' : ''}"
                            >
                            ${hasShippingAddressError ? '<span class="error-message">' + shippingAddressError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.company_organization') }}</label>
                            <input 
                                type="text"
                                name="shipping_company"
                                value="{{ old('shipping_company', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->vat_company : '') }}"
                                placeholder="{{ __('messages.cart.company_placeholder') }}"
                                class="input-text"
                            >
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.province_city') }} <span class="required">*</span></label>
                            <select name="shipping_province_id" class="province location setupSelect2 ${hasShippingProvinceError ? 'error' : ''}" data-target="shipping_wards">
                                ${shippingProvincesOptionsHtml}
                            </select>
                            <span class="shipping-province-error-container"></span>
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.ward_district') }} <span class="required">*</span></label>
                            <select name="shipping_ward_id" class="shipping_wards location setupSelect2 ${hasShippingWardError ? 'error' : ''}">
                                <option value="">{{ __('messages.cart.select_ward') }}</option>
                            </select>
                            <span class="shipping-ward-error-container"></span>
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.email') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                name="shipping_email"
                                value="{{ old('shipping_email', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->email : '') }}"
                                placeholder="{{ __('messages.cart.email_placeholder') }}"
                                class="input-text ${hasShippingEmailError ? 'error' : ''}"
                            >
                            ${hasShippingEmailError ? '<span class="error-message">' + shippingEmailError + '</span>' : ''}
                        </div>
                        <div class="form-row mb20">
                            <label class="form-label">{{ __('messages.cart.phone') }} <span class="required">*</span></label>
                            <input 
                                type="text"
                                name="shipping_phone"
                                value="{{ old('shipping_phone', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->phone : '') }}"
                                placeholder="{{ __('messages.cart.phone_placeholder') }}"
                                class="input-text ${hasShippingPhoneError ? 'error' : ''}"
                            >
                            ${hasShippingPhoneError ? '<span class="error-message">' + shippingPhoneError + '</span>' : ''}
                        </div>
                    </div>
                </div>
            `;
            
            // Re-initialize location functionality for new selects
            if (typeof HT !== 'undefined' && HT.getLocation) {
                HT.getLocation();
            }
            
            // Initialize Select2 for shipping province and ward selects
            setTimeout(function() {
                const $shippingProvince = $('select[name="shipping_province_id"]');
                const $shippingWard = $('select[name="shipping_ward_id"]');
                
                // Initialize Select2 for shipping province
                if ($shippingProvince.length && !$shippingProvince.hasClass('select2-hidden-accessible')) {
                    $shippingProvince.select2({
                        placeholder: '{{ __('messages.cart.select_city') }}',
                        allowClear: false,
                        width: '100%'
                    });
                    
                    // ✅ Lắng nghe event Select2 để cập nhật phí giao hàng khi chọn tỉnh/thành phố
                    $shippingProvince.on('select2:select select2:change', function(e) {
                        // Chỉ cập nhật nếu đang dùng địa chỉ giao hàng riêng
                        const checkbox = document.getElementById('different_shipping_address');
                        if (checkbox && checkbox.checked) {
                            // Gọi updateShippingCost sau một chút để đảm bảo giá trị đã được cập nhật
                            setTimeout(function() {
                                if (typeof window.updateShippingCost === 'function') {
                                    window.updateShippingCost();
                                }
                            }, 100);
                        }
                    });
                }
                
                // Function to initialize Select2 for shipping ward
                function initShippingWardSelect2() {
                    if ($shippingWard.length) {
                        // Destroy existing Select2 if it exists
                        if ($shippingWard.hasClass('select2-hidden-accessible')) {
                            try {
                                $shippingWard.select2('destroy');
                            } catch (e) {
                                // Ignore errors if Select2 is not initialized
                            }
                        }
                        
                        // Initialize Select2
                        $shippingWard.select2({
                            placeholder: '{{ __('messages.cart.select_ward') }}',
                            allowClear: false,
                            width: '100%'
                        });
                    }
                }
                
                // Initialize Select2 for shipping ward (initial state)
                initShippingWardSelect2();
                
                // Override HT.sendDataTogetLocation to re-initialize Select2 after wards are loaded
                if (typeof HT !== 'undefined' && HT.sendDataTogetLocation) {
                    const originalSendData = HT.sendDataTogetLocation;
                    HT.sendDataTogetLocation = function(option) {
                        const result = originalSendData.call(HT, option);
                        
                        // Re-initialize Select2 for shipping ward after wards are loaded
                        setTimeout(function() {
                            if ($('select[name="shipping_ward_id"]').length) {
                                initShippingWardSelect2();
                            }
                        }, 100);
                        
                        return result;
                    };
                }
                
                // ✅ Thêm error messages sau khi Select2 đã khởi tạo xong
                if (hasShippingProvinceError) {
                    const $shippingProvince = $('select[name="shipping_province_id"]');
                    $shippingProvince.addClass('error');
                    // Xóa tất cả error messages cũ để tránh duplicate
                    $('.shipping-province-error-container').html('');
                    // Thêm error message vào container đã tạo sẵn
                    $('.shipping-province-error-container').html('<span class="error-message">' + shippingProvinceError + '</span>');
                }
                if (hasShippingWardError) {
                    const $shippingWard = $('select[name="shipping_ward_id"]');
                    $shippingWard.addClass('error');
                    // Xóa tất cả error messages cũ để tránh duplicate
                    $('.shipping-ward-error-container').html('');
                    // Thêm error message vào container đã tạo sẵn
                    $('.shipping-ward-error-container').html('<span class="error-message">' + shippingWardError + '</span>');
                }
            }, 100);
            
            // Disable tất cả các trường trong phần Payment Information
            const $paymentColumn = $(container).find('.uk-width-large-1-2').first();
            $paymentColumn.find('input.input-text').prop('disabled', true);
            $paymentColumn.find('select.location').prop('disabled', true);
            
            // Load wards cho payment (chỉ phần thanh toán, dùng dữ liệu tài khoản)
            if (customerProvinceId) {
                const $paymentProvince = $('select.province.location').first(); // Payment province select (không có name vì đã disabled)
                const $paymentWard = $('select.payment_wards.location'); // Payment ward select
                const $hiddenPaymentProvince = $('input[name="payment_province_id"]');
                const $hiddenPaymentWard = $('input[name="payment_ward_id"]');
                
                // Set province cho payment (cả visible select và hidden input)
                $paymentProvince.val(customerProvinceId);
                $hiddenPaymentProvince.val(customerProvinceId);
                
                // Nếu đã có wards từ PHP, dùng trực tiếp
                if (wards.length > 0) {
                    $paymentWard.html(wardsOptionsHtml);
                    if (customerWardId) {
                        $paymentWard.val(customerWardId);
                        $hiddenPaymentWard.val(customerWardId);
                    }
                    $paymentWard.prop('disabled', true);
                } else {
                    // Load wards qua AJAX cho payment
                    $paymentProvince.trigger('change');
                    setTimeout(function() {
                        if (customerWardId) {
                            $paymentWard.val(customerWardId);
                            $hiddenPaymentWard.val(customerWardId);
                        }
                        $paymentWard.prop('disabled', true);
                    }, 400);
                }
                
                // Sync giá trị từ select vào hidden input khi thay đổi
                $paymentProvince.on('change', function() {
                    $hiddenPaymentProvince.val($(this).val());
                });
                $paymentWard.on('change', function() {
                    $hiddenPaymentWard.val($(this).val());
                });
            }
            
            // Restore giá trị shipping từ old() nếu có validation error
            @php
                $oldShippingWardId = old('shipping_ward_id');
            @endphp
            const oldShippingWardId = @json($oldShippingWardId ?: '');
            
            // Đảm bảo errors được hiển thị sau khi DOM đã được tạo
            setTimeout(function() {
                // Thêm class error cho các shipping field có error (backup nếu template string không render đúng)
                if (hasShippingFullnameError) {
                    $('input[name="shipping_fullname"]').addClass('error');
                    // Xóa error message cũ trước khi thêm mới để tránh duplicate
                    $('input[name="shipping_fullname"]').nextAll('.error-message').remove();
                    if ($('input[name="shipping_fullname"]').next('.error-message').length === 0) {
                        $('input[name="shipping_fullname"]').after('<span class="error-message">' + shippingFullnameError + '</span>');
                    }
                }
                if (hasShippingAddressError) {
                    $('input[name="shipping_address"]').addClass('error');
                    // Xóa error message cũ trước khi thêm mới để tránh duplicate
                    $('input[name="shipping_address"]').nextAll('.error-message').remove();
                    if ($('input[name="shipping_address"]').next('.error-message').length === 0) {
                        $('input[name="shipping_address"]').after('<span class="error-message">' + shippingAddressError + '</span>');
                    }
                }
                if (hasShippingEmailError) {
                    $('input[name="shipping_email"]').addClass('error');
                    // Xóa error message cũ trước khi thêm mới để tránh duplicate
                    $('input[name="shipping_email"]').nextAll('.error-message').remove();
                    if ($('input[name="shipping_email"]').next('.error-message').length === 0) {
                        $('input[name="shipping_email"]').after('<span class="error-message">' + shippingEmailError + '</span>');
                    }
                }
                if (hasShippingPhoneError) {
                    $('input[name="shipping_phone"]').addClass('error');
                    // Xóa error message cũ trước khi thêm mới để tránh duplicate
                    $('input[name="shipping_phone"]').nextAll('.error-message').remove();
                    if ($('input[name="shipping_phone"]').next('.error-message').length === 0) {
                        $('input[name="shipping_phone"]').after('<span class="error-message">' + shippingPhoneError + '</span>');
                    }
                }
                // ✅ Error messages cho shipping_province_id và shipping_ward_id đã được xử lý trong phần khởi tạo Select2
                // để đảm bảo chúng được thêm sau khi Select2 đã khởi tạo xong
                
                // Thêm class error cho các payment field có error (backup nếu template string không render đúng)
                if (hasPaymentFullnameError) {
                    $('input[name="payment_fullname"]').addClass('error');
                    if ($('input[name="payment_fullname"]').next('.error-message').length === 0) {
                        $('input[name="payment_fullname"]').after('<span class="error-message">' + paymentFullnameError + '</span>');
                    }
                }
                if (hasPaymentAddressError) {
                    $('input[name="payment_address"]').addClass('error');
                    if ($('input[name="payment_address"]').next('.error-message').length === 0) {
                        $('input[name="payment_address"]').after('<span class="error-message">' + paymentAddressError + '</span>');
                    }
                }
                if (hasPaymentEmailError) {
                    $('input[name="payment_email"]').addClass('error');
                    if ($('input[name="payment_email"]').next('.error-message').length === 0) {
                        $('input[name="payment_email"]').after('<span class="error-message">' + paymentEmailError + '</span>');
                    }
                }
                if (hasPaymentPhoneError) {
                    $('input[name="payment_phone"]').addClass('error');
                    if ($('input[name="payment_phone"]').next('.error-message').length === 0) {
                        $('input[name="payment_phone"]').after('<span class="error-message">' + paymentPhoneError + '</span>');
                    }
                }
                if (hasPaymentProvinceError) {
                    $('select[name="payment_province_id"]').addClass('error');
                    if ($('select[name="payment_province_id"]').next('.error-message').length === 0) {
                        $('select[name="payment_province_id"]').after('<span class="error-message">' + paymentProvinceError + '</span>');
                    }
                }
                if (hasPaymentWardError) {
                    $('select[name="payment_ward_id"]').addClass('error');
                    if ($('select[name="payment_ward_id"]').next('.error-message').length === 0) {
                        $('select[name="payment_ward_id"]').after('<span class="error-message">' + paymentWardError + '</span>');
                    }
                }
            }, 200);
            
            // ✅ Đảm bảo event listener cho Select2 được thêm lại sau khi khởi tạo
            // (Phòng trường hợp Select2 được khởi tạo lại)
            const $shippingProvinceCheck = $('select[name="shipping_province_id"]');
            if ($shippingProvinceCheck.length) {
                // Remove existing listeners để tránh duplicate
                $shippingProvinceCheck.off('select2:select select2:change');
                // Thêm lại event listener
                $shippingProvinceCheck.on('select2:select select2:change', function(e) {
                    // Chỉ cập nhật nếu đang dùng địa chỉ giao hàng riêng
                    const checkbox = document.getElementById('different_shipping_address');
                    if (checkbox && checkbox.checked) {
                        // Gọi updateShippingCost sau một chút để đảm bảo giá trị đã được cập nhật
                        setTimeout(function() {
                            if (typeof window.updateShippingCost === 'function') {
                                window.updateShippingCost();
                            }
                        }, 100);
                    }
                });
            }
            
            if (oldShippingProvinceId) {
                const $shippingProvince = $('select[name="shipping_province_id"]');
                const $shippingWard = $('select[name="shipping_ward_id"]');
                
                // Đảm bảo province đã được set (nếu chưa có trong HTML)
                if (!$shippingProvince.val() || $shippingProvince.val() !== oldShippingProvinceId) {
                    $shippingProvince.val(oldShippingProvinceId).trigger('change.select2');
                }
                
                // Load wards nếu có province
                if ($shippingProvince.val()) {
                    try {
                        $shippingProvince.trigger('change');
                        
                        // Nếu có old ward, đợi wards load xong rồi set value
                        if (oldShippingWardId) {
                            let attempts = 0;
                            const maxAttempts = 20;
                            const checkWard = setInterval(function() {
                                attempts++;
                                const wardOption = $shippingWard.find('option[value="' + oldShippingWardId + '"]');
                                if (wardOption.length > 0) {
                                    $shippingWard.val(oldShippingWardId).trigger('change.select2');
                                    clearInterval(checkWard);
                                } else if (attempts >= maxAttempts) {
                                    // Timeout: ward không tồn tại hoặc không load được
                                    console.warn('Không thể restore shipping ward:', oldShippingWardId);
                                    clearInterval(checkWard);
                                }
                            }, 100);
                        }
                    } catch (error) {
                        console.error('Lỗi khi restore shipping location:', error);
                    }
                }
            }
        } else {
            // Show single column layout (restore original content)
            panelHead.innerHTML = originalHeadContent;
            container.innerHTML = originalContent;
            
            // Disable tất cả các trường trong layout 1 cột
            $(container).find('input.input-text').prop('disabled', true);
            $(container).find('select.location').prop('disabled', true);
            
            // Re-initialize location functionality
            if (typeof HT !== 'undefined' && HT.getLocation) {
                HT.getLocation();
            }
        }
    }
    
    if (checkbox) {
        checkbox.addEventListener('change', toggleLayout);
        
        // Initialize layout based on checkbox state
        // Đợi một chút để đảm bảo errors đã được load từ PHP
        setTimeout(function() {
            if (checkbox.checked) {
                toggleLayout();
            } else {
                // Disable các trường trong layout 1 cột khi trang load
                $(document).ready(function() {
                    $(container).find('input.input-text').prop('disabled', true);
                    $(container).find('select.location').prop('disabled', true);
                });
            }
        }, 100);
    }
    
    // Khởi tạo location functionality
    if (typeof HT !== 'undefined' && HT.getLocation) {
        HT.getLocation();
    }
    
    // Hook vào location.js để đảm bảo các trường payment luôn bị disabled và sync hidden inputs
    if (typeof HT !== 'undefined' && HT.sendDataTogetLocation) {
        const originalSendData = HT.sendDataTogetLocation;
        HT.sendDataTogetLocation = function(option) {
            // Gọi hàm gốc
            originalSendData.call(HT, option);
            
            // Sau khi wards được load, đảm bảo các trường payment vẫn bị disabled và sync hidden inputs
            setTimeout(function() {
                if (checkbox && checkbox.checked) {
                    const $paymentColumn = $(container).find('.uk-width-large-1-2').first();
                    $paymentColumn.find('input.input-text').prop('disabled', true);
                    $paymentColumn.find('select.location').prop('disabled', true);
                    
                    // Sync giá trị từ disabled selects vào hidden inputs
                    const $paymentProvince = $paymentColumn.find('select.province.location').first();
                    const $paymentWard = $paymentColumn.find('select.payment_wards.location');
                    const $hiddenPaymentProvince = $('input[name="payment_province_id"]');
                    const $hiddenPaymentWard = $('input[name="payment_ward_id"]');
                    
                    if ($paymentProvince.length && $hiddenPaymentProvince.length) {
                        $hiddenPaymentProvince.val($paymentProvince.val());
                    }
                    if ($paymentWard.length && $hiddenPaymentWard.length) {
                        $hiddenPaymentWard.val($paymentWard.val());
                    }
                }
            }, 100);
        };
    }
    
    // Sync payment fields vào hidden inputs trước khi form submit
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            if (checkbox && checkbox.checked) {
                // Sync giá trị từ disabled payment fields vào hidden inputs
                const $paymentProvince = $('select.province.location').first();
                const $paymentWard = $('select.payment_wards.location');
                const $hiddenPaymentProvince = $('input[name="payment_province_id"]');
                const $hiddenPaymentWard = $('input[name="payment_ward_id"]');
                
                if ($paymentProvince.length && $hiddenPaymentProvince.length) {
                    $hiddenPaymentProvince.val($paymentProvince.val());
                }
                if ($paymentWard.length && $hiddenPaymentWard.length) {
                    $hiddenPaymentWard.val($paymentWard.val());
                }
            }
            
            // ✅ Đảm bảo selected_cart_items được set (backup)
            const selectedCheckboxes = document.querySelectorAll('.cart-item-checkbox:checked');
            const selectedRowIds = [];
            selectedCheckboxes.forEach(function(checkbox) {
                const rowId = checkbox.getAttribute('data-row-id');
                if (rowId) {
                    selectedRowIds.push(rowId);
                }
            });
            
            const selectedCartItemsInput = document.getElementById('selected-cart-items-input');
            if (selectedCartItemsInput && (!selectedCartItemsInput.value || selectedCartItemsInput.value === '')) {
                selectedCartItemsInput.value = JSON.stringify(selectedRowIds);
                console.log('✅ Set selected_cart_items (from information.blade.php):', selectedRowIds);
            }
        });
    }
    
    // Load wards khi trang load nếu customer có province_id nhưng wards chưa được load từ PHP
    $(document).ready(function() {
        if (!checkbox || !checkbox.checked) {
            const $provinceSelect = $('select[name="province_id"]:not([name*="payment"]):not([name*="shipping"])');
            const $wardSelect = $('select[name="ward_id"]:not([name*="payment"]):not([name*="shipping"])');
            
            if ($provinceSelect.length && $wardSelect.length && customerProvinceId) {
                const currentProvinceValue = $provinceSelect.val();
                const wardOptionsCount = $wardSelect.find('option').length;
                
                // Nếu province đã được selected nhưng wards chưa được load (chỉ có option mặc định)
                if (currentProvinceValue === customerProvinceId && wardOptionsCount <= 1) {
                    // Trigger change để load wards qua location.js
                    $provinceSelect.trigger('change');
                    
                    // Sau khi wards được load, set ward_id nếu customer có
                    setTimeout(function() {
                        if (customerWardId) {
                            $wardSelect.val(customerWardId);
                        }
                    }, 300);
                }
            }
        }
    });
});
</script>
