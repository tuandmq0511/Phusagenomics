@php
    $variants = $product->product_variants ?? collect();
    $activeVariant = $variants->first();
    $contactText = __('messages.product_detail.contact');
@endphp

@if($variants->count() && $activeVariant)
    <div class="product-variants mt15">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
            <h3 class="heading-4" style="margin: 0; font-size: 14px; font-weight: normal;">
                <span>{{ __('messages.product_detail.select_attribute') }} ({{ __('messages.product_detail.multi_select_hint') }})</span>
            </h3>
            <span id="selected-variants-count" style="font-size: 12px; color: #1e5ba8; font-weight: 500; display: none;">
                {{ __('messages.product_detail.selected') }}: <strong>0</strong>
            </span>
        </div>

        {{-- Dòng các checkbox chọn biến thể --}}
        <div class="variant-checkboxes-container mb10">
            @php
                // ✅ Lấy VAT rate từ sản phẩm
                $vatRate = (float)($product->vat_rate ?? 10);
            @endphp
            @foreach($variants as $index => $variant)
                @php 
                    $isActive = $index === 0;
                    $basePrice = (float) ($variant->price ?? 0);
                    // ✅ Tính giá bao gồm VAT
                    $priceWithVat = $basePrice > 0 ? round($basePrice * (1 + $vatRate / 100)) : 0;
                    // Lấy bản dịch variant theo ngôn ngữ hiện tại (nếu có)
                    $variantLang = $variant->languages->first();
                    $variantCode = ($variantLang && !empty($variantLang->pivot->code)) ? $variantLang->pivot->code : $variant->code;
                    $variantSpec = ($variantLang && !empty($variantLang->pivot->specification)) ? $variantLang->pivot->specification : $variant->specification;
                    $variantDelivery = ($variantLang && !empty($variantLang->pivot->delivery_time)) ? $variantLang->pivot->delivery_time : $variant->delivery_time;
                @endphp
                <div class="variant-item-wrapper" data-variant-uuid="{{ $variant->uuid }}">
                    <label class="variant-checkbox-label {{ $isActive ? 'variant-checkbox-active' : '' }}">
                        <input
                            type="checkbox"
                            class="variant-checkbox"
                            data-uuid="{{ $variant->uuid }}"
                            data-code="{{ $variantCode }}"
                            data-spec="{{ $variantSpec }}"
                            data-delivery="{{ $variantDelivery }}"
                            data-price="{{ $priceWithVat }}"
                            data-vat-rate="{{ $vatRate }}"
                            {{ $isActive ? 'checked' : '' }}
                        >
                        <span class="variant-checkbox-text">{{ $variantCode }}</span>
                        @if($priceWithVat > 0)
                            <span class="variant-checkbox-price">{{ number_format($priceWithVat, 0, ',', '.') }} đ</span>
                        @else
                            <span class="variant-checkbox-price contact">{{ $contactText }}</span>
                        @endif
                    </label>
                    {{-- Input số lượng cho variant này --}}
                    <div class="variant-quantity-input-wrapper" style="display: {{ $isActive ? 'flex' : 'none' }};">
                        <label class="variant-quantity-label">{{ __('messages.product_detail.quantity') }}:</label>
                        <div class="quantity-control">
                            <button type="button" class="quantity-decrease">−</button>
                            <input 
                                type="number" 
                                class="variant-quantity-input" 
                                data-variant-uuid="{{ $variant->uuid }}"
                                value="1" 
                                min="1" 
                                max="999"
                            >
                            <button type="button" class="quantity-increase">+</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        (function($){
            var contactText = '<?php echo addslashes($contactText); ?>';
            $(document).ready(function () {
                // Khởi tạo: Lưu danh sách variants được chọn vào window
                window.selectedVariants = [];
                
                // Hàm cập nhật danh sách variants được chọn
                function updateSelectedVariants() {
                    window.selectedVariants = [];
                    $('.variant-checkbox:checked').each(function() {
                        var $checkbox = $(this);
                        var variantUuid = $checkbox.data('uuid');
                        // Lấy số lượng từ input riêng của variant này
                        var quantity = parseInt($('.variant-quantity-input[data-variant-uuid="' + variantUuid + '"]').val()) || 1;
                        if (quantity < 1) quantity = 1;
                        if (quantity > 999) quantity = 999;
                        
                        window.selectedVariants.push({
                            uuid: variantUuid,
                            code: $checkbox.data('code'),
                            spec: $checkbox.data('spec'),
                            delivery: $checkbox.data('delivery'),
                            price: parseFloat($checkbox.data('price') || 0),
                            vatRate: parseFloat($checkbox.data('vat-rate') || 10),
                            quantity: quantity // ✅ Thêm số lượng riêng cho từng variant
                        });
                    });
                    console.log('Selected variants updated:', window.selectedVariants);
                    
                    // Cập nhật hiển thị số lượng variants đã chọn
                    var count = window.selectedVariants.length;
                    var $countDisplay = $('#selected-variants-count');
                    if (count > 0) {
                        $countDisplay.find('strong').text(count);
                        $countDisplay.show();
                    } else {
                        $countDisplay.hide();
                    }
                }
                
                // Khởi tạo: Thêm class active cho tất cả checkbox đã checked khi page load
                function initializeActiveStates() {
                    $('.variant-checkbox').each(function() {
                        var $checkbox = $(this);
                        var $label = $checkbox.closest('.variant-checkbox-label');
                        
                        if ($checkbox.is(':checked')) {
                            $label.addClass('variant-checkbox-active');
                        } else {
                            $label.removeClass('variant-checkbox-active');
                        }
                    });
                }
                
                // Khởi tạo trạng thái active khi page load
                initializeActiveStates();
                
                // Khởi tạo danh sách variants được chọn
                updateSelectedVariants();
                
                // Xử lý khi checkbox thay đổi
                $(document).on('change', '.variant-checkbox', function () {
                    var $checkbox = $(this);
                    var $label = $checkbox.closest('.variant-checkbox-label');
                    var $wrapper = $checkbox.closest('.variant-item-wrapper');
                    var $quantityWrapper = $wrapper.find('.variant-quantity-input-wrapper');
                    
                    // Cập nhật style - đảm bảo luôn đổi màu khi check/uncheck
                    if ($checkbox.is(':checked')) {
                        $label.addClass('variant-checkbox-active');
                        $quantityWrapper.show(); // Hiển thị input số lượng
                    } else {
                        $label.removeClass('variant-checkbox-active');
                        $quantityWrapper.hide(); // Ẩn input số lượng
                    }
                    
                    // Cập nhật danh sách variants được chọn
                    updateSelectedVariants();
                    
                    // Cập nhật hiển thị giá tổng
                    updateTotalPrice();
                });
                
                // Xử lý tăng/giảm số lượng cho variant
                $(document).on('click', '.quantity-increase', function() {
                    var $input = $(this).siblings('.variant-quantity-input');
                    var currentVal = parseInt($input.val()) || 1;
                    if (currentVal < 999) {
                        $input.val(currentVal + 1).trigger('change');
                    }
                });
                
                $(document).on('click', '.quantity-decrease', function() {
                    var $input = $(this).siblings('.variant-quantity-input');
                    var currentVal = parseInt($input.val()) || 1;
                    if (currentVal > 1) {
                        $input.val(currentVal - 1).trigger('change');
                    }
                });
                
                // Xử lý khi số lượng variant thay đổi
                $(document).on('change input', '.variant-quantity-input', function() {
                    var val = parseInt($(this).val()) || 1;
                    if (val < 1) {
                        $(this).val(1);
                    } else if (val > 999) {
                        $(this).val(999);
                    }
                    updateSelectedVariants();
                    updateTotalPrice();
                });
                
                // Hàm cập nhật hiển thị giá tổng của tất cả variants được chọn
                function updateTotalPrice() {
                    var $priceText = $('#variant-price-text');
                    var $priceWrapper = $priceText.closest('.variant-price');
                    
                    if (window.selectedVariants.length === 0) {
                        // Không có variant nào được chọn
                        $priceText.text(@json(__('messages.product_detail.please_select_at_least_one_attribute')));
                        $priceWrapper.addClass('contact-price').css({
                            'font-size': '28px',
                            'font-weight': '750',
                            'color': '#00319a'
                        });
                        return;
                    }
                    
                    // ✅ Tính tổng giá của tất cả variants được chọn (đã nhân với số lượng riêng của từng variant)
                    var totalPrice = 0;
                    window.selectedVariants.forEach(function(variant) {
                        var variantTotal = variant.price * (variant.quantity || 1);
                        totalPrice += variantTotal;
                    });
                    
                    // Cập nhật hiển thị
                    if (totalPrice > 0) {
                        $priceText.text(totalPrice.toLocaleString('vi-VN') + ' đ');
                        $priceWrapper.removeClass('text-muted contact-price').css({
                            'font-size': '28px',
                            'font-weight': '900',
                            'color': '#00319a'
                        });
                        // Lưu tổng giá vào data-base-price để tính toán sau
                        $priceWrapper.attr('data-base-price', totalPrice);
                    } else {
                        $priceText.text(contactText);
                        $priceWrapper.addClass('contact-price').css({
                            'font-size': '28px',
                            'font-weight': '750',
                            'color': '#00319a'
                        });
                    }
                }
                
                // Khởi tạo giá ban đầu
                updateTotalPrice();
            });
        })(jQuery);
    </script>

    <style>
        .product-variants {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            overflow: visible;
            margin-left: 0;
            margin-right: 0;
        }
        
        .product-variants .variant-checkboxes-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            margin-left: 0;
            margin-right: 0;
        }
        
        .variant-item-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0;
            padding: 0;
            margin: 0;
        }
        
        .variant-checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex: 0 0 auto;
            min-width: fit-content;
            border-radius: 8px;
            padding: 10px 16px;
            font-size: 14px;
            border: 2px solid #d1d5db;
            background: #ffffff;
            color: #333;
            cursor: pointer;
            margin: 0;
            transition: all 0.2s ease;
            white-space: nowrap;
            position: relative;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        
        .variant-checkbox-label:hover:not(.variant-checkbox-active) {
            background: #f8f9fa !important;
            background-color: #f8f9fa !important;
            border-color: #1e5ba8;
            box-shadow: 0 2px 6px rgba(30, 91, 168, 0.1);
            transform: translateY(-1px);
        }
        
        .variant-checkbox-label.variant-checkbox-active {
            background: #1e5ba8 !important;
            background-color: #1e5ba8 !important;
            color: #fff !important;
            border-color: #1e5ba8 !important;
            box-shadow: 0 2px 8px rgba(30, 91, 168, 0.3);
        }
        
        .variant-checkbox-label.variant-checkbox-active:hover {
            background: #1a4d8f !important;
            background-color: #1a4d8f !important;
            border-color: #1a4d8f !important;
            box-shadow: 0 3px 10px rgba(30, 91, 168, 0.4);
        }
        
        .variant-checkbox-label.variant-checkbox-active .variant-checkbox-text {
            color: #fff !important;
            font-weight: 600;
        }
        
        .variant-checkbox-label.variant-checkbox-active .variant-checkbox-price {
            color: #fff !important;
        }
        
        .variant-checkbox {
            margin: 0;
            cursor: pointer;
            width: 18px;
            height: 18px;
            accent-color: #1e5ba8;
            flex-shrink: 0;
        }
        
        .variant-checkbox-label.variant-checkbox-active .variant-checkbox {
            accent-color: #fff;
        }
        
        .variant-checkbox-text {
            font-weight: 500;
            user-select: none;
            flex: 1;
        }
        
        .variant-checkbox-price {
            font-size: 13px;
            color: #666;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .variant-checkbox-price.contact {
            font-style: italic;
            color: #999;
        }
        
        .variant-checkbox-label.variant-checkbox-active .variant-checkbox-price.contact {
            color: rgba(255, 255, 255, 0.9);
        }
        
        /* Input số lượng */
        .variant-quantity-input-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            margin-left: 28px;
            padding: 8px 0;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .variant-quantity-label {
            font-size: 13px;
            color: #555;
            white-space: nowrap;
            font-weight: 500;
            min-width: 70px;
        }
        
        .variant-item-wrapper .variant-checkbox-label.variant-checkbox-active ~ .variant-quantity-input-wrapper .variant-quantity-label {
            color: #1e5ba8;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }
        
        .quantity-control:hover {
            border-color: #1e5ba8;
            box-shadow: 0 2px 6px rgba(30, 91, 168, 0.1);
        }
        
        .quantity-control button {
            border: none;
            background: #f8f9fa;
            padding: 6px 12px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #333;
            transition: all 0.2s ease;
            min-width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
        }
        
        .quantity-control button:hover {
            background: #e9ecef;
            color: #1e5ba8;
        }
        
        .quantity-control button:active {
            background: #dee2e6;
            transform: scale(0.95);
        }
        
        .quantity-control .quantity-decrease {
            border-right: 1px solid #e9ecef;
        }
        
        .quantity-control .quantity-increase {
            border-left: 1px solid #e9ecef;
        }
        
        .variant-quantity-input {
            width: 70px;
            text-align: center;
            border: none;
            padding: 8px 4px;
            font-size: 14px;
            font-weight: 600;
            outline: none;
            background: transparent;
            color: #333;
        }
        
        .variant-quantity-input:focus {
            background: #f8f9fa;
        }
        
        .variant-quantity-input::-webkit-inner-spin-button,
        .variant-quantity-input::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        .variant-quantity-input[type=number] {
            -moz-appearance: textfield;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .variant-checkbox-label {
                padding: 8px 12px;
                font-size: 13px;
            }
            
            .variant-quantity-input-wrapper {
                margin-left: 20px;
                flex-wrap: wrap;
            }
            
            .variant-quantity-label {
                min-width: auto;
                width: 100%;
            }
            
            .quantity-control {
                width: 100%;
                max-width: 200px;
            }
        }
    </style>
@endif