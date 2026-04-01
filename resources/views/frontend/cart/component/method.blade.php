<div class="panel-foot">
    <!-- VAT Invoice Options (Radio buttons - bắt buộc chọn 1 trong 2) -->
    <div class="vat-invoice-section mb20">
        <h4 style="margin: 0 0 12px 0; color: #333; font-size: 14px; font-weight: 600;">
            <i class="fa fa-file-text" style="margin-right: 6px; color: #007bff;"></i>
            {{ __('messages.cart.vat_invoice') }} <span class="required">*</span>
        </h4>
        @if($errors->has('vat_invoice'))
            <span class="error-message" style="display: block; margin-bottom: 10px; color: #e74c3c; font-size: 12px;">{{ $errors->first('vat_invoice') }}</span>
        @endif
        {{-- Hidden input luôn được gửi: khi radio bị disabled (TK khuyến mãi/nội bộ) trình duyệt không gửi radio nên dùng hidden --}}
        <input type="hidden" name="vat_invoice" id="vat_invoice_hidden" value="{{ old('vat_invoice', '0') }}">
        
        <div class="vat-invoice-options">
            <label class="vat-invoice-option">
                <input 
                    type="radio" 
                    name="vat_invoice_option"
                    value="1"
                    @if (old('vat_invoice') == '1') checked @endif
                    id="vat_invoice_yes"
                    class="vat-invoice-radio"
                >
                <span class="vat-label">{{ __('payment.vat_invoice.label') }}</span>
                <span class="vat-note">({{ __('payment.vat_invoice.note') }})</span>
            </label>
            
            <label class="vat-invoice-option">
                <input 
                    type="radio" 
                    name="vat_invoice_option"
                    value="0"
                    @if (old('vat_invoice', '0') == '0') checked @endif
                    id="vat_invoice_no"
                    class="vat-invoice-radio"
                >
                <span class="vat-label">{{ __('messages.cart.no_vat_invoice') }}</span>
            </label>
        </div>
        
        <!-- Tax Information Form (hidden by default) -->
        <div class="tax-info-form" id="tax-info-form" style="display: none; margin-top: 15px; padding: 15px; background-color: #fff; border: 1px solid #dee2e6; border-radius: 5px;">
            <h4 style="margin: 0 0 15px 0; color: #333; font-size: 14px; font-weight: 600;">
                <i class="fa fa-file-text" style="margin-right: 6px; color: #007bff;"></i>
                {{ __('messages.cart.vat_invoice_information') }}
            </h4>
            <div class="form-row mb15">
                <label class="form-label">{{ __('messages.cart.tax_registration_name') }} <span class="required">*</span></label>
                <input 
                    type="text"
                    name="tax_company_name"
                    value="{{ old('tax_company_name', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->vat_company : '') }}"
                    placeholder="{{ __('messages.cart.tax_registration_name_placeholder') }}"
                    class="input-text {{ $errors->has('tax_company_name') ? 'error' : '' }}"
                >
                @if($errors->has('tax_company_name'))
                    <span class="error-message">{{ $errors->first('tax_company_name') }}</span>
                @endif
            </div>
            <div class="form-row mb15">
                <label class="form-label">{{ __('messages.cart.tax_id') }} <span class="required">*</span></label>
                <input 
                    type="text"
                    name="tax_code"
                    value="{{ old('tax_code', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->tax_id : '') }}"
                    placeholder="{{ __('messages.cart.tax_id_placeholder') }}"
                    class="input-text {{ $errors->has('tax_code') ? 'error' : '' }}"
                >
                @if($errors->has('tax_code'))
                    <span class="error-message">{{ $errors->first('tax_code') }}</span>
                @endif
            </div>
            <div class="form-row">
                <label class="form-label">{{ __('messages.cart.tax_registration_address') }} <span class="required">*</span></label>
                <textarea 
                    name="tax_address"
                    placeholder="{{ __('messages.cart.tax_registration_address_placeholder') }}"
                    class="input-text {{ $errors->has('tax_address') ? 'error' : '' }}"
                    rows="3"
                    style="resize: vertical; min-height: 80px;"
                >{{ old('tax_address', auth()->guard('customer')->check() ? auth()->guard('customer')->user()->tax_address : '') }}</textarea>
                @if($errors->has('tax_address'))
                    <span class="error-message">{{ $errors->first('tax_address') }}</span>
                @endif
            </div>
        </div>
    </div>

    <h2 class="cart-heading"><span>{{ __('messages.cart.payment_method') }} <span class="required">*</span></span></h2>
    @if($errors->has('method'))
        <span class="error-message" style="display: block; margin-bottom: 10px; color: #e74c3c; font-size: 12px;">{{ $errors->first('method') }}</span>
    @endif
    <div class="cart-method mb30">
        @php
            // Xác định method mặc định trước khi loop
            $defaultMethod = '';
            $oldMethod = old('method', '');
            
            if ($oldMethod) {
                // Nếu có old value, dùng old value
                $defaultMethod = $oldMethod;
            } else {
                // Nếu không có old value, xác định mặc định theo thứ tự ưu tiên
                $isInternalGroup = isset($isInternalGroup) ? $isInternalGroup : false;
                
                if ($isInternalGroup) {
                    // Ưu tiên 1: Nếu có quyền thanh toán nội bộ, mặc định chọn nội bộ
                    $defaultMethod = 'internal';
                } elseif ($debtPaymentDays > 0) {
                    // Ưu tiên 2: Nếu có quyền công nợ, mặc định chọn công nợ
                    $defaultMethod = 'debt';
                } else {
                    // Ưu tiên 3: Nếu không có quyền đặc biệt, tìm option đầu tiên được hiển thị
                    foreach(__('payment.method') as $firstKey => $firstVal) {
                        // Kiểm tra xem option này có được hiển thị không
                        $willShow = true;
                        if($firstVal['name'] == 'debt' && $debtPaymentDays <= 0) {
                            $willShow = false;
                        }
                        if($firstVal['name'] == 'internal' && (!$isInternalGroup)) {
                            $willShow = false;
                        }
                        if ($willShow) {
                            $defaultMethod = $firstVal['name'];
                            break;
                        }
                    }
                }
            }
        @endphp
        @foreach(__('payment.method') as $key => $val)
            @php
                $showMethod = true;
                $customDescription = $val['description'];
                $displayBalance = $val['balance'] ?? 0;
                
                // Kiểm tra phương thức công nợ
                if($val['name'] == 'debt') {
                    if($debtPaymentDays <= 0) {
                        $showMethod = false; // Ẩn phương thức công nợ nếu không được phép
                    } else {
                        // Tùy chỉnh mô tả theo thời gian thanh toán của nhóm khách hàng
                        $customDescription = __('messages.cart.debt_payment_description', ['days' => $debtPaymentDays]);
                        if($customerGroup) {
                            $customDescription .= ' ' . __('messages.cart.for_customer_group', ['group' => $customerGroup->name]);
                        }
                    }
                }
                
                // Kiểm tra phương thức thanh toán nội bộ
                if($val['name'] == 'internal') {
                    if(!isset($isInternalGroup) || !$isInternalGroup) {
                        $showMethod = false; // Ẩn phương thức nội bộ nếu không thuộc nhóm TK Nội Bộ
                    } else {
                        // Tùy chỉnh mô tả cho thanh toán nội bộ
                        $customDescription = __('messages.cart.internal_payment_description');
                        if($customerGroup) {
                            $customDescription .= ' ' . __('messages.cart.for_customer_group', ['group' => $customerGroup->name]);
                        }
                    }
                }
                
                // Lấy số dư thực tế cho quỹ tích lũy
                if($val['name'] == 'accumulated_fund' && isset($accumulatedFundBalance)) {
                    $displayBalance = $accumulatedFundBalance;
                }
                
                // Lấy số dư thực tế cho TK Khuyến mãi
                if($val['name'] == 'promotional_account' && isset($promotionalAccountBalance)) {
                    $displayBalance = $promotionalAccountBalance;
                }
            @endphp
            
            @if($showMethod)
            @php
                // Xác định option nào được checked
                $isChecked = ($defaultMethod == $val['name']);
            @endphp
            <div class="method-item-wrapper {{ $errors->has('method') ? 'error' : '' }}" style="{{ $errors->has('method') ? 'border-color: #e74c3c;' : '' }}">
                <label for="{{ $val['name'] }}" class="uk-flex uk-flex-middle method-item">
                    <input 
                        type="radio"
                        name="method"
                        value="{{ $val['name'] }}"
                        @if ($isChecked) checked @endif
                        id="{{ $val['name'] }}"
                        class="method-radio"
                    >
                    <span class="image"><img src="{{ $val['image'] }}" alt=""></span>
                    <div class="method-content">
                        <span class="title">{{ $val['title'] }}</span>
                        @if(isset($val['description']) || $val['name'] == 'debt')
                            <p class="description">{{ $customDescription }}</p>
                        @endif
                        @if(isset($val['balance']))
                            <div class="balance-info">
                                <span class="balance-label">{{ __('messages.payment.current_balance') }}</span>
                                <span class="balance-amount">{{ number_format($displayBalance) }}₫</span>
                                @if($val['name'] == 'accumulated_fund')
                                    <a href="{{ route('accumulated-fund.index.html') }}" class="top-up-link" target="_blank">{{ __('messages.payment.click_to_top_up') }}</a>
                                @endif
                            </div>
                        @endif
                        @if(isset($val['note']))
                            <div class="method-note">
                                <strong>{{ $val['note'] }}</strong>
                            </div>
                        @endif
                    </div>
                </label>
            </div>
            @endif
        @endforeach
    </div>
    
</div>

<style>
/* Global style cho tất cả dấu * (required) - màu đỏ */
.required {
    color: #e74c3c !important;
    font-weight: 700;
    margin-left: 2px;
}

.vat-invoice-section {
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 5px;
    border: 1px solid #dee2e6;
}

.vat-invoice-options {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.vat-invoice-option {
    display: flex;
    align-items: center;
    cursor: pointer;
    font-size: 14px;
    padding: 10px;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    background-color: #fff;
    transition: all 0.3s ease;
}

.vat-invoice-option:hover {
    border-color: #007bff;
    background-color: #f8f9ff;
}

.vat-invoice-option.selected {
    border-color: #007bff;
    background-color: #e7f3ff;
}

.vat-invoice-option input[type="radio"] {
    margin-right: 8px;
    transform: scale(1.2);
    cursor: pointer;
}

.vat-label {
    font-weight: 600;
    color: #333;
}

.vat-note {
    color: #dc3545;
    font-weight: 500;
    margin-left: 5px;
}

.method-item-wrapper {
    margin-bottom: 15px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.method-item-wrapper:hover {
    border-color: #007bff;
    box-shadow: 0 2px 4px rgba(0,123,255,0.1);
}

.method-item {
    padding: 15px;
    cursor: pointer;
    display: flex;
    align-items: flex-start;
    width: 100%;
    margin: 0;
}

.method-item .image {
    margin-right: 15px;
    flex-shrink: 0;
}

.method-item .image img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.method-content {
    flex: 1;
}

.method-content .title {
    font-weight: 600;
    font-size: 16px;
    color: #333;
    display: block;
    margin-bottom: 5px;
}

.method-content .description {
    font-size: 13px;
    color: #666;
    margin: 5px 0;
    line-height: 1.4;
}

.balance-info {
    margin: 8px 0;
    font-size: 13px;
}

.balance-label {
    color: #666;
}

.balance-amount {
    font-weight: 600;
    color: #28a745;
    margin-left: 5px;
}

.top-up-link {
    color: #007bff;
    text-decoration: none;
    margin-left: 10px;
    font-size: 12px;
}

.top-up-link:hover {
    text-decoration: underline;
}

.method-note {
    margin-top: 8px;
    padding: 8px;
    background-color: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
    font-size: 12px;
}

.method-note strong {
    color: #856404;
}

.method-radio {
    margin-right: 10px;
    transform: scale(1.1);
}

.method-item-wrapper:has(.method-radio:checked) {
    border-color: #007bff;
    background-color: #f8f9ff;
}

@media (max-width: 768px) {
    .method-item {
        padding: 12px;
    }
    
    .method-item .image img {
        width: 30px;
        height: 30px;
    }
    
    .method-content .title {
        font-size: 14px;
    }
    
    .method-content .description {
        font-size: 12px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const taxInfoForm = document.getElementById('tax-info-form');
    const promotionalAccountRadio = document.getElementById('promotional_account');
    const vatInvoiceHidden = document.getElementById('vat_invoice_hidden');
    
    // Xử lý hiển thị/ẩn form thông tin thuế và highlight option được chọn
    const vatInvoiceYes = document.getElementById('vat_invoice_yes');
    const vatInvoiceNo = document.getElementById('vat_invoice_no');
    const vatInvoiceOptions = document.querySelectorAll('.vat-invoice-option');
    
    // Đồng bộ giá trị lên hidden (form luôn gửi hidden; khi radio disabled thì chỉ hidden được gửi)
    function syncVatInvoiceHidden() {
        if (!vatInvoiceHidden) return;
        const checked = document.querySelector('.vat-invoice-radio:checked');
        if (checked) vatInvoiceHidden.value = checked.value;
    }
    
    // Function để cập nhật highlight cho option được chọn
    function updateVatInvoiceSelection() {
        vatInvoiceOptions.forEach(function(option) {
            option.classList.remove('selected');
        });
        
        const checkedRadio = document.querySelector('.vat-invoice-radio:checked');
        if (checkedRadio) {
            checkedRadio.closest('.vat-invoice-option').classList.add('selected');
        }
    }
    
    if (vatInvoiceYes && taxInfoForm) {
        vatInvoiceYes.addEventListener('change', function() {
            if (this.checked) {
                taxInfoForm.style.display = 'block';
                updateVatInvoiceSelection();
                syncVatInvoiceHidden();
            }
        });
    }
    
    if (vatInvoiceNo && taxInfoForm) {
        vatInvoiceNo.addEventListener('change', function() {
            if (this.checked) {
                taxInfoForm.style.display = 'none';
                updateVatInvoiceSelection();
                syncVatInvoiceHidden();
            }
        });
    }
    
    // Kiểm tra trạng thái ban đầu
    if (vatInvoiceYes && vatInvoiceYes.checked && taxInfoForm) {
        taxInfoForm.style.display = 'block';
    }
    
    // Cập nhật highlight ban đầu
    updateVatInvoiceSelection();
    
    // Xử lý khi chọn TK khuyến mãi
    if (promotionalAccountRadio) {
        promotionalAccountRadio.addEventListener('change', function() {
            if (this.checked) {
                // Khi chọn TK khuyến mãi, tự động chọn "KHÔNG cần xuất hóa đơn VAT"
                if (vatInvoiceNo) {
                    vatInvoiceNo.checked = true;
                    if (taxInfoForm) taxInfoForm.style.display = 'none';
                }
                // Disable cả 2 radio buttons (disabled field không được gửi → dùng hidden)
                if (vatInvoiceYes) {
                    vatInvoiceYes.disabled = true;
                    vatInvoiceYes.parentElement.classList.add('disabled');
                }
                if (vatInvoiceNo) {
                    vatInvoiceNo.disabled = true;
                    vatInvoiceNo.parentElement.classList.add('disabled');
                }
                if (vatInvoiceHidden) vatInvoiceHidden.value = '0';
            }
        });
    }
    
    // Xử lý khi chọn Thanh toán nội bộ
    const internalRadio = document.getElementById('internal');
    const vatInvoiceYesOption = vatInvoiceYes ? vatInvoiceYes.closest('.vat-invoice-option') : null;
    
    if (internalRadio) {
        internalRadio.addEventListener('change', function() {
            if (this.checked) {
                // Khi chọn Thanh toán nội bộ, tự động chọn "KHÔNG cần xuất hóa đơn VAT"
                if (vatInvoiceNo) {
                    vatInvoiceNo.checked = true;
                    if (taxInfoForm) taxInfoForm.style.display = 'none';
                    updateVatInvoiceSelection();
                }
                if (vatInvoiceHidden) vatInvoiceHidden.value = '0';
                // Ẩn option "Tôi cần xuất hóa đơn VAT"
                if (vatInvoiceYesOption) {
                    vatInvoiceYesOption.style.display = 'none';
                }
            }
        });
    }
    
    // Xử lý khi chọn các phương thức khác (không phải TK khuyến mãi và không phải nội bộ)
    const otherPaymentMethods = document.querySelectorAll('input[name="method"]:not(#promotional_account):not(#internal)');
    otherPaymentMethods.forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.checked) {
                // Enable lại cả 2 radio buttons
                if (vatInvoiceYes) {
                    vatInvoiceYes.disabled = false;
                    vatInvoiceYes.parentElement.classList.remove('disabled');
                }
                if (vatInvoiceNo) {
                    vatInvoiceNo.disabled = false;
                    vatInvoiceNo.parentElement.classList.remove('disabled');
                }
                // Hiển thị lại option "Tôi cần xuất hóa đơn VAT" nếu đã bị ẩn
                if (vatInvoiceYesOption) {
                    vatInvoiceYesOption.style.display = 'flex';
                }
                syncVatInvoiceHidden();
            }
        });
    });
    
    // Kiểm tra trạng thái ban đầu
    if (promotionalAccountRadio && promotionalAccountRadio.checked) {
        if (vatInvoiceNo) {
            vatInvoiceNo.checked = true;
            if (taxInfoForm) taxInfoForm.style.display = 'none';
        }
        if (vatInvoiceYes) {
            vatInvoiceYes.disabled = true;
            vatInvoiceYes.parentElement.classList.add('disabled');
        }
        if (vatInvoiceNo) {
            vatInvoiceNo.disabled = true;
            vatInvoiceNo.parentElement.classList.add('disabled');
        }
        if (vatInvoiceHidden) vatInvoiceHidden.value = '0';
    }
    
    // Kiểm tra trạng thái ban đầu cho Thanh toán nội bộ
    if (internalRadio && internalRadio.checked) {
        if (vatInvoiceNo) {
            vatInvoiceNo.checked = true;
            if (taxInfoForm) taxInfoForm.style.display = 'none';
            updateVatInvoiceSelection();
        }
        if (vatInvoiceHidden) vatInvoiceHidden.value = '0';
        // Ẩn option "Tôi cần xuất hóa đơn VAT"
        if (vatInvoiceYesOption) {
            vatInvoiceYesOption.style.display = 'none';
        }
    }
    
    // Đồng bộ hidden với radio được chọn (trường hợp không bị disable)
    syncVatInvoiceHidden();
});
</script>

<style>
.vat-invoice-option.disabled {
    opacity: 0.6;
    cursor: not-allowed;
    background-color: #f5f5f5;
}

.vat-invoice-option.disabled .vat-label,
.vat-invoice-option.disabled .vat-note {
    color: #999;
}

.vat-invoice-option.disabled input[type="radio"] {
    cursor: not-allowed;
}

.form-label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.form-label .required {
    color: #e74c3c;
    margin-left: 2px;
}

.form-row {
    margin-bottom: 15px;
}

.form-row label {
    margin-bottom: 8px;
}
</style>