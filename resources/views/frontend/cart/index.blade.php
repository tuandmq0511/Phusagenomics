@extends('frontend.cart.layout')
@section('content')
<div class="cart-container main-content">
    <div class="page-breadcrumb background">      
        <div class="uk-container uk-container-center">
            <ul class="uk-list uk-clearfix">
                <li><a href="/"><i class="fi-rs-home mr5"></i>{{ __('messages.cart.homepage') }}</a></li>
                <li><a href="{{ url('/thanh-toan.html') }}" title="Hệ thống phân phối">{{ __('messages.cart.payment') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="uk-container uk-container-center">

        @if ($errors->any())
        <div class="uk-alert uk-alert-danger" style="margin-top: 20px; background-color: #fee; border-left: 4px solid #dc3545; padding: 15px;">
            <h4 style="margin-top: 0; color: #dc3545;">
                <i class="fa fa-exclamation-circle"></i> {{ __('messages.cart.please_check_info') }}
            </h4>
            <ul style="margin-bottom: 0;">
                @foreach ($errors->all() as $error)
                    <li style="margin-bottom: 5px;">{{ $error }}</li>
                @endforeach
            </ul>
            <p style="margin-top: 10px; margin-bottom: 0; font-style: italic; color: #666;">
                <strong>{{ __('messages.cart.note') }}</strong> {{ __('messages.cart.cart_kept_intact') }}
            </p>
        </div>
        @endif
        
        @if (session('error'))
        <div class="uk-alert uk-alert-danger" style="margin-top: 20px; background-color: #fee; border-left: 4px solid #dc3545; padding: 15px;">
            <h4 style="margin-top: 0; color: #dc3545;">
                <i class="fa fa-exclamation-circle"></i> {{ __('messages.error.order') }}
            </h4>
            <p style="margin-bottom: 0; font-size: 14px;">{{ session('error') }}</p>
            <p style="margin-top: 10px; margin-bottom: 0; font-style: italic; color: #666; font-size: 12px;">
                <strong>{{ __('messages.cart.note') }}</strong> {{ __('messages.error.validation_failed') }} {{ __('messages.lab_booking_success.contact_support') }}
            </p>
        </div>
        @endif
        
        @if (session('csrf_error'))
        <div class="uk-alert uk-alert-warning" style="margin-top: 20px">
            <p><strong>{{ __('messages.cart.session_expired') }}</strong></p>
            <p>{{ __('messages.cart.please_refresh_page') }}</p>
            <button type="button" class="uk-button uk-button-primary" onclick="window.location.reload()">
                <i class="fa fa-refresh"></i> {{ __('messages.cart.refresh_page') }}
            </button>
        </div>
        @endif
        <form action="{{ route('cart.store') }}" class="uk-form form" method="post" id="checkout-form">
            @csrf

            @if (Auth::guard('customer')->check())
                <input type="hidden" name="customer_id" value="{{ Auth::guard('customer')->id() }}">
            @endif
            
            <!-- Hidden field for custom PO codes -->
            <input type="hidden" name="po_codes" id="po-codes-input" value="">
            <!-- Hidden field for selected cart items -->
            <input type="hidden" name="selected_cart_items" id="selected-cart-items-input" value="">

            <h2 class="heading-1"><span>{{ __('messages.cart.order_information') }}</span></h2>
            <div class="cart-wrapper">
                <div class="uk-grid uk-grid-medium">
                    <div class="uk-width-large-3-5">
                        <div class="panel-cart cart-left">
                            @include('frontend.cart.component.information')
                            @include('frontend.cart.component.method')
                        </div>
                    </div>
                    <div class="uk-width-large-2-5">
                        <div class="panel-cart">
                            <div class="panel-head">
                                <h2 class="cart-heading"><span>{{ __('messages.cart.order') }}</span></h2>
                            </div>
                            @include('frontend.cart.component.item')
                            @include('frontend.cart.component.voucher')
                            @include('frontend.cart.component.summary')
                            <button type="submit" class="cart-checkout" value="create" name="create">{{ __('messages.cart.checkout') }}</button>
                            <div class="box-info mt-3">
                                <div class="box-title">{{ __('messages.cart.additional_information') }}</div>
                                <div class="info">
                                    <div class="content-style">
                                        <h3><strong>{{ __('messages.cart.return_exchange_policy') }}</strong></h3>
                                        <p>{{ __('messages.cart.return_exchange_policy_text') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

<script>
    const cartPageI18n = {
        systemTitle: @json(__('messages.cart.system_title')),
        selectAtLeastOneProduct: @json(__('messages.cart.select_at_least_one_product_checkout')),
        selectedItemsInputMissing: @json(__('messages.cart.selected_items_input_missing')),
        selectedItemsInputSetFailed: @json(__('messages.cart.selected_items_input_set_failed')),
        productIdNotFound: @json(__('messages.cart.product_id_not_found_try_again')),
        selectedItemsCountTemplate: @json(__('messages.cart.selected_items_count_template')),
        shippingFree: @json(__('messages.cart.shipping_free')),
        calculateByShippingAddress: @json(__('messages.cart.calculate_by_shipping_address')),
        enterPoCodeToSave: @json(__('messages.cart.enter_po_code_to_save')),
        poCodeSavedPrefix: @json(__('messages.cart.po_code_saved_prefix')),
        poCodeEditableNotice: @json(__('messages.cart.po_code_editable_notice')),
    };
    
    // Collect PO codes before form submission
    const form = document.getElementById('checkout-form');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            // Kiểm tra xem có item nào được chọn không
            const selectedCheckboxes = document.querySelectorAll('.cart-item-checkbox:checked');
            if (selectedCheckboxes.length === 0) {
                e.preventDefault();
                toastr.error(cartPageI18n.selectAtLeastOneProduct, cartPageI18n.systemTitle);
                return false;
            }

            // Chỉ lấy PO codes từ các item được chọn
            const selectedRowIds = [];
            selectedCheckboxes.forEach(function(checkbox) {
                const rowId = checkbox.getAttribute('data-row-id');
                if (rowId) {
                    selectedRowIds.push(rowId);
                }
            });

            const poInputs = document.querySelectorAll('.po-code-input');
            const poCodes = [];
            
            // Chỉ lấy PO codes từ các item được chọn
            poInputs.forEach(function(input, index) {
                const rowId = input.getAttribute('data-row-id');
                // Chỉ xử lý PO code nếu item này được chọn
                if (rowId && selectedRowIds.includes(rowId)) {
                    let currentValue = input.value.trim();
                    
                    // Force clear XXX codes before submission
                    if (currentValue.includes('XXX')) {
                        currentValue = '';
                        input.value = '';
                        console.log('Force cleared XXX code before submission');
                    }
                    
                    // Simply use the current value from input field
                    // If empty, backend will auto-generate
                    poCodes.push(currentValue);
                }
            });
            
            // Set the collected PO codes to hidden input
            document.getElementById('po-codes-input').value = JSON.stringify(poCodes);
            
            // Cập nhật danh sách selected items
            const selectedCartItemsInput = document.getElementById('selected-cart-items-input');
            if (selectedCartItemsInput) {
                selectedCartItemsInput.value = JSON.stringify(selectedRowIds);
                console.log('✅ Set selected_cart_items:', selectedRowIds);
                console.log('✅ Input value after set:', selectedCartItemsInput.value);
            } else {
                console.error('❌ selected-cart-items-input not found!');
                e.preventDefault();
                toastr.error(cartPageI18n.selectedItemsInputMissing, cartPageI18n.systemTitle);
                return false;
            }
            
            // Debug: Log PO codes and selected items being sent
            console.log('PO codes being sent:', poCodes);
            console.log('Selected cart items being sent:', selectedRowIds);
            
            // ✅ Đảm bảo giá trị đã được set trước khi submit
            if (!selectedCartItemsInput.value || selectedCartItemsInput.value === '') {
                console.error('❌ selected_cart_items is empty after setting!');
                e.preventDefault();
                toastr.error(cartPageI18n.selectedItemsInputSetFailed, cartPageI18n.systemTitle);
                return false;
            }
            
            // Note: PO codes sẽ được xóa trên trang success sau khi đặt hàng thành công
            // Không xóa ở đây để tránh mất PO codes nếu submit thất bại
            
            // Optional: Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <?php echo json_encode(__('messages.cart.processing')); ?>';
            }
        });
    }
    
    var province_id = {{ Auth::guard('customer')->check() ? (old('province_id', Auth::guard('customer')->user()->province_id) ?? 0) : (old('province_id') ?? 0) }};
    var ward_id = {{ Auth::guard('customer')->check() ? (old('ward_id', Auth::guard('customer')->user()->ward_id) ?? 0) : (old('ward_id') ?? 0) }};
    
    // Load address data from user account
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize location functionality first
        if (typeof HT !== 'undefined' && HT.getLocation) {
            HT.getLocation();
        }
        
        // No need to load initial wards since they are loaded from PHP
        // Wards will only be loaded when user changes province
        console.log('Cart page loaded with province_id:', province_id, 'ward_id:', ward_id);
        
        // ✅ FIX: Re-enable submit button if validation failed (page reloaded with errors)
        const hasValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
        if (hasValidationErrors) {
            const submitBtn = document.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = <?php echo json_encode(__('messages.cart.pay_order')); ?>;
                console.log('Submit button re-enabled after validation error');
            }
        }
    });
    
    // CSS cho cart item selection
    const style = document.createElement('style');
    style.textContent = `
        /* ✅ Vô hiệu hóa tương tác cho quantity khi không được chọn */
        .cart-item:not(.item-selected) .cart-item-action {
            pointer-events: none;
        }
        .cart-item:not(.item-selected) .cart-item-qty {
            pointer-events: none;
            opacity: 0.5;
        }
        /* ✅ Nút xóa vẫn hiển thị và có thể click được */
        .cart-item:not(.item-selected) .cart-item-remove {
            pointer-events: auto !important;
            opacity: 1 !important;
        }
        /* ✅ Checkbox luôn có thể click được để check lại */
        .cart-item:not(.item-selected) .cart-item-checkbox,
        .cart-item:not(.item-selected) label[for*="checkbox"] {
            pointer-events: auto !important;
        }
        /* ✅ Style checkbox: Khi checked - nền xanh, tích trắng */
        input[type="checkbox"].cart-item-checkbox,
        input[type="checkbox"]#select-all-items {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            width: 18px;
            height: 18px;
            border: 2px solid #ddd;
            border-radius: 3px;
            background-color: #fff;
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
        }
        input[type="checkbox"].cart-item-checkbox:checked,
        input[type="checkbox"]#select-all-items:checked {
            background-color: #007bff;
            border-color: #007bff;
        }
        input[type="checkbox"].cart-item-checkbox:checked::after,
        input[type="checkbox"]#select-all-items:checked::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 50%;
            width: 5px;
            height: 9px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: translate(-50%, -60%) rotate(45deg);
        }
        input[type="checkbox"].cart-item-checkbox:hover,
        input[type="checkbox"]#select-all-items:hover {
            border-color: #007bff;
        }
        input[type="checkbox"].cart-item-checkbox:focus,
        input[type="checkbox"]#select-all-items:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }
    `;
    document.head.appendChild(style);
    
    // ============================================
    // CART ITEM SELECTION LOGIC
    // ============================================
    
    // Hàm tính tổng tiền chỉ cho các items được chọn
    function calculateSelectedItemsTotal() {
        const selectedCheckboxes = document.querySelectorAll('.cart-item-checkbox:checked');
        let total = 0;
        let totalItems = 0;
        
        selectedCheckboxes.forEach(function(checkbox) {
            const rowId = checkbox.getAttribute('data-row-id');
            const cartItem = checkbox.closest('.cart-item');
            
            if (cartItem) {
                // Lấy giá từ cart-price-sale (được cập nhật bởi cart.js khi thay đổi số lượng)
                let itemTotal = 0;
                const priceElement = cartItem.querySelector('.cart-price-sale');
                if (priceElement) {
                    const priceText = priceElement.textContent.replace(/[^\d]/g, '');
                    itemTotal = parseInt(priceText) || 0;
                } else {
                    // Fallback: lấy từ data attribute (giá trị ban đầu)
                    itemTotal = parseFloat(cartItem.getAttribute('data-item-total')) || 0;
                }
                
                total += itemTotal;
                
                // Đếm số lượng items
                const qtyElement = cartItem.querySelector('.input-qty');
                if (qtyElement) {
                    const qty = parseInt(qtyElement.value) || 1;
                    totalItems += qty;
                } else {
                    // Nếu không có input qty, kiểm tra số lượng từ cart-item-number
                    const qtyNumberElement = cartItem.querySelector('.cart-item-number');
                    if (qtyNumberElement) {
                        const qty = parseInt(qtyNumberElement.textContent) || 1;
                        totalItems += qty;
                    } else {
                        totalItems += 1;
                    }
                }
            }
        });
        
        return { total: total, totalItems: totalItems };
    }
    
    // Hàm cập nhật summary dựa trên các items được chọn
    function updateSummaryForSelectedItems() {
        const selectedData = calculateSelectedItemsTotal();
        const subtotalElement = document.getElementById('cart-subtotal');
        const cartTotalElement = document.querySelector('.cart-total');
        
        if (subtotalElement) {
            subtotalElement.textContent = addCommas(selectedData.total) + 'đ';
        }
        
        // Tính discount dựa trên subtotal mới
        const discountElement = document.querySelector('.discount-value');
        let discount = 0;
        if (discountElement) {
            const discountText = discountElement.textContent.replace(/[^\d]/g, '');
            discount = parseInt(discountText) || 0;
        }
        
        // Tính subtotal sau giảm giá
        const subtotalAfterDiscount = Math.max(selectedData.total - discount, 0);
        
        // Cập nhật tổng tiền (sẽ được cập nhật lại bởi updateTotalCost để bao gồm phí ship)
        if (cartTotalElement) {
            cartTotalElement.textContent = addCommas(subtotalAfterDiscount) + 'đ';
        }
        
        // Cập nhật lại phí giao hàng và tổng tiền
        if (typeof window.updateShippingCost === 'function') {
            window.updateShippingCost();
        } else if (typeof updateShippingCost === 'function') {
            updateShippingCost();
        }
    }
    
    // Hàm cập nhật trạng thái item khi checkbox thay đổi
    function updateItemSelectionState(checkbox) {
        const cartItem = checkbox.closest('.cart-item');
        if (cartItem) {
            if (checkbox.checked) {
                cartItem.classList.add('item-selected');
            } else {
                cartItem.classList.remove('item-selected');
            }
        }
    }
    
    // Hàm cập nhật số lượng sản phẩm đã chọn
    function updateSelectedItemsCount() {
        const selectedCheckboxes = document.querySelectorAll('.cart-item-checkbox:checked');
        const count = selectedCheckboxes.length;
        const countElement = document.getElementById('selected-items-count');
        if (countElement) {
            const totalItems = document.querySelectorAll('.cart-item-checkbox').length;
            countElement.innerHTML = cartPageI18n.selectedItemsCountTemplate
                .replace(':count', count)
                .replace(':total', totalItems);
        }
    }
    
    // Hàm kiểm tra xem có sản phẩm nào được chọn yêu cầu express delivery không
    function checkSelectedItemsRequireExpress() {
        const selectedCheckboxes = document.querySelectorAll('.cart-item-checkbox:checked');
        let hasExpressRequirement = false;
        
        selectedCheckboxes.forEach(function(checkbox) {
            const cartItem = checkbox.closest('.cart-item');
            if (cartItem) {
                const requireExpress = cartItem.getAttribute('data-require-express-delivery');
                if (requireExpress === '1') {
                    hasExpressRequirement = true;
                }
            }
        });
        
        return hasExpressRequirement;
    }
    
    // Hàm cập nhật hình thức giao hàng dựa trên các sản phẩm được chọn
    function updateDeliveryTypeBasedOnSelection() {
        const hasExpressRequirement = checkSelectedItemsRequireExpress();
        const expressRadio = document.querySelector('input[name="delivery_type"][value="express"]');
        const standardRadio = document.querySelector('input[name="delivery_type"][value="standard"]');
        
        if (hasExpressRequirement) {
            // Có sản phẩm yêu cầu express → chỉ cho phép express
            if (expressRadio) {
                expressRadio.checked = true;
                expressRadio.required = true;
                expressRadio.disabled = false;
                
                // Highlight express option
                const expressOption = expressRadio.closest('.delivery-option');
                if (expressOption) {
                    expressOption.style.borderColor = '#ffc107';
                    expressOption.style.backgroundColor = '#fff3cd';
                    expressOption.style.boxShadow = '0 1px 4px rgba(255, 193, 7, 0.2)';
                }
            }
            
            // Disable standard option
            if (standardRadio) {
                standardRadio.disabled = true;
                standardRadio.checked = false;
                const standardOption = standardRadio.closest('.delivery-option-standard');
                if (standardOption) {
                    standardOption.style.display = 'none';
                }
            }
        } else {
            // Không có sản phẩm yêu cầu express → cho phép cả 2 option
            if (standardRadio) {
                standardRadio.disabled = false;
                const standardOption = standardRadio.closest('.delivery-option-standard');
                if (standardOption) {
                    standardOption.style.display = 'flex';
                    standardOption.style.opacity = '1';
                    standardOption.style.cursor = 'pointer';
                    standardOption.style.pointerEvents = 'auto';
                }
            }
            
            if (expressRadio) {
                expressRadio.disabled = false;
                expressRadio.required = false;
                const expressOption = expressRadio.closest('.delivery-option');
                if (expressOption) {
                    expressOption.style.borderColor = '#ddd';
                    expressOption.style.backgroundColor = 'white';
                    expressOption.style.boxShadow = 'none';
                }
            }
            
            // ✅ Mặc định chọn "Giao thường" khi không có sản phẩm yêu cầu express
            if (standardRadio && !standardRadio.disabled) {
                standardRadio.checked = true;
                // Highlight option "Giao thường" khi được chọn
                const standardOption = standardRadio.closest('.delivery-option-standard');
                if (standardOption) {
                    standardOption.style.borderColor = '#28a745';
                    standardOption.style.backgroundColor = '#d4edda';
                    standardOption.style.boxShadow = '0 1px 4px rgba(40, 167, 69, 0.2)';
                }
            }
            if (expressRadio) {
                expressRadio.checked = false;
            }
        }
        
        // Cập nhật phí giao hàng
        if (typeof window.updateShippingCost === 'function') {
            window.updateShippingCost();
        }
    }
    
    // ============================================
    // CHECKBOX SELECTION HANDLERS
    // ============================================
    
    // Xử lý checkbox "Chọn tất cả"
    document.addEventListener('DOMContentLoaded', function() {
        const selectAllCheckbox = document.getElementById('select-all-items');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.cart-item-checkbox');
                const isChecked = this.checked;
                allCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = isChecked;
                    updateItemSelectionState(checkbox);
                });
                
                // Cập nhật số lượng sản phẩm đã chọn
                updateSelectedItemsCount();
                
                // Cập nhật hình thức giao hàng dựa trên các sản phẩm được chọn
                updateDeliveryTypeBasedOnSelection();
                
                // Cập nhật summary
                updateSummaryForSelectedItems();
            });
        }
        
        // Xử lý checkbox từng item
        document.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('cart-item-checkbox')) {
                const checkbox = e.target;
                updateItemSelectionState(checkbox);
                
                // Cập nhật checkbox "Chọn tất cả"
                const selectAll = document.getElementById('select-all-items');
                if (selectAll) {
                    const allCheckboxes = document.querySelectorAll('.cart-item-checkbox');
                    const checkedCount = document.querySelectorAll('.cart-item-checkbox:checked').length;
                    
                    if (checkedCount === allCheckboxes.length && allCheckboxes.length > 0) {
                        selectAll.checked = true;
                    } else {
                        selectAll.checked = false;
                    }
                }
                
                // Cập nhật số lượng sản phẩm đã chọn
                updateSelectedItemsCount();
                
                // Cập nhật hình thức giao hàng dựa trên các sản phẩm được chọn
                updateDeliveryTypeBasedOnSelection();
                
                // Cập nhật summary
                updateSummaryForSelectedItems();
            }
        });
        
        // Khởi tạo trạng thái ban đầu
        setTimeout(function() {
            // Khởi tạo trạng thái checkbox cho tất cả items
            const allCheckboxes = document.querySelectorAll('.cart-item-checkbox');
            allCheckboxes.forEach(function(checkbox) {
                updateItemSelectionState(checkbox);
            });
            
            // Khởi tạo trạng thái checkbox "Chọn tất cả"
            const selectAll = document.getElementById('select-all-items');
            if (selectAll) {
                const checkedCount = document.querySelectorAll('.cart-item-checkbox:checked').length;
                if (checkedCount === allCheckboxes.length && allCheckboxes.length > 0) {
                    selectAll.checked = true;
                } else {
                    selectAll.checked = false;
                }
            }
            
            // Cập nhật số lượng sản phẩm đã chọn ban đầu
            updateSelectedItemsCount();
            
            // Cập nhật hình thức giao hàng dựa trên các sản phẩm được chọn ban đầu
            updateDeliveryTypeBasedOnSelection();
            
            // Cập nhật summary ban đầu
            updateSummaryForSelectedItems();
        }, 100);
    });

    // Thêm hiệu ứng hover cho nút "Xem chi tiết"
    document.addEventListener('DOMContentLoaded', function() {
        const viewDetailsButtons = document.querySelectorAll('.btn-view-details');
        viewDetailsButtons.forEach(function(button) {
            button.addEventListener('mouseenter', function() {
                this.style.color = '#0056b3';
                this.style.textDecoration = 'none';
                this.style.fontWeight = '500';
                this.style.transform = 'translateY(-1px)';
                this.style.boxShadow = '0 2px 4px rgba(0, 123, 255, 0.2)';
            });
            
            button.addEventListener('mouseleave', function() {
                this.style.color = '#007bff';
                this.style.textDecoration = 'underline';
                this.style.fontWeight = 'normal';
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = 'none';
            });
            
            // Thêm xử lý click
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const cartItemId = this.getAttribute('data-row-id');
                console.log('View details button clicked from cart page, cart item ID:', cartItemId);
                
                // Kiểm tra cartItemId trước khi chuyển hướng
                if (!cartItemId) {
                    console.error('Cart item ID not found');
                    alert(cartPageI18n.productIdNotFound);
                    return;
                }
                
                // Chuyển hướng đến trang chi tiết với cart item ID
                // Sử dụng placeholder để tránh lỗi route generation
                const url = '{{ route("oligo.cart-details", ":cartItemId") }}'.replace(':cartItemId', encodeURIComponent(cartItemId));
                console.log('Navigating to:', url);
                window.location.href = url;
            });
        });
        
        // ============================================
        // PO CODE LOGIC - ĐƠN GIẢN, RÕ RÀNG
        // ============================================
        const poCodeGroups = document.querySelectorAll('.po-code-group');
        
        poCodeGroups.forEach(function(group) {
            const input = group.querySelector('.po-code-input');
            const saveBtn = group.querySelector('.po-code-save-btn');
            const rowId = group.getAttribute('data-row-id');
            const originalPlaceholder = input.getAttribute('placeholder') || '';
            
            // ✅ XÓA PLACEHOLDER KHI FOCUS VÀO INPUT
            input.addEventListener('focus', function() {
                if (this.placeholder) {
                    this.setAttribute('data-placeholder-backup', this.placeholder);
                    this.placeholder = '';
                }
            });
            
            // ✅ KHÔI PHỤC PLACEHOLDER KHI BLUR (NẾU INPUT TRỐNG)
            input.addEventListener('blur', function() {
                if (!this.value.trim() && this.getAttribute('data-placeholder-backup')) {
                    this.placeholder = this.getAttribute('data-placeholder-backup');
                }
            });
            
            // Xử lý khi người dùng nhập liệu
            input.addEventListener('input', function() {
                const value = this.value.trim();
                const savedCode = this.getAttribute('data-saved-code') || '';
                
                // ✅ BỎ VALIDATION - Cho phép nhập bất kỳ ký tự gì
                if (value && value !== savedCode) {
                    // Có giá trị và khác với mã đã lưu → enable nút
                    saveBtn.disabled = false;
                    saveBtn.style.backgroundColor = '#007bff';
                    saveBtn.style.cursor = 'pointer';
                    saveBtn.title = 'Click để lưu mã PO: ' + value;
                    this.style.borderColor = '#007bff';
                    this.style.backgroundColor = 'white';
                } else if (value === savedCode) {
                    // Giá trị giống mã đã lưu → disable nút
                    saveBtn.disabled = true;
                    saveBtn.style.backgroundColor = '#28a745';
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtn.title = 'Mã PO này đã được lưu';
                    this.style.borderColor = '#28a745';
                    this.style.backgroundColor = '#d4edda';
                } else {
                    // Rỗng → disable nút
                    saveBtn.disabled = true;
                    saveBtn.style.backgroundColor = '#6c757d';
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtn.title = 'Nhập mã PO để lưu';
                    this.style.borderColor = '#ced4da';
                    this.style.backgroundColor = 'white';
                }
            });
            
            // Xử lý khi click nút Lưu
            saveBtn.addEventListener('click', function() {
                savePOCode(this);
            });
            
            // Validate ban đầu
            input.dispatchEvent(new Event('input'));
        });
        
        
        // ✅ Kiểm tra nếu có sản phẩm yêu cầu express delivery (chỉ từ các sản phẩm được chọn)
        // Khởi tạo hình thức giao hàng dựa trên các sản phẩm được chọn ban đầu
        setTimeout(function() {
            updateDeliveryTypeBasedOnSelection();
        }, 150);
        
        // Xử lý delivery type selection
        const deliveryTypeRadios = document.querySelectorAll('input[name="delivery_type"]');
        deliveryTypeRadios.forEach(function(radio) {
            radio.addEventListener('change', function() {
                // Bỏ qua nếu đang disabled (require express)
                if (this.disabled) {
                    return;
                }
                
                // Reset all labels
                document.querySelectorAll('.delivery-option').forEach(function(option) {
                    option.style.borderColor = '#ddd';
                    option.style.backgroundColor = 'white';
                    option.style.boxShadow = 'none';
                });
                
                // Highlight selected option
                const selectedOption = this.closest('.delivery-option');
                if (selectedOption) {
                    if (this.value === 'express') {
                        selectedOption.style.borderColor = '#ffc107';
                        selectedOption.style.backgroundColor = '#fff3cd';
                        selectedOption.style.boxShadow = '0 1px 4px rgba(255, 193, 7, 0.2)';
                    } else if (this.value === 'standard') {
                        selectedOption.style.borderColor = '#28a745';
                        selectedOption.style.backgroundColor = '#d4edda';
                        selectedOption.style.boxShadow = '0 1px 4px rgba(40, 167, 69, 0.2)';
                    }
                }
                
                // Update shipping cost in summary if needed
                updateShippingCost();
            });
        });
        
        // Highlight option được chọn ban đầu
        setTimeout(function() {
            const checkedDelivery = document.querySelector('input[name="delivery_type"]:checked');
            if (checkedDelivery && !checkedDelivery.disabled) {
                const selectedOption = checkedDelivery.closest('.delivery-option');
                if (selectedOption) {
                    if (checkedDelivery.value === 'express') {
                        selectedOption.style.borderColor = '#ffc107';
                        selectedOption.style.backgroundColor = '#fff3cd';
                        selectedOption.style.boxShadow = '0 1px 4px rgba(255, 193, 7, 0.2)';
                    } else if (checkedDelivery.value === 'standard') {
                        selectedOption.style.borderColor = '#28a745';
                        selectedOption.style.backgroundColor = '#d4edda';
                        selectedOption.style.boxShadow = '0 1px 4px rgba(40, 167, 69, 0.2)';
                    }
                }
            }
        }, 300);
        
        // Initialize delivery type selection on page load
        const checkedDelivery = document.querySelector('input[name="delivery_type"]:checked');
        if (checkedDelivery) {
            checkedDelivery.dispatchEvent(new Event('change'));
        }
        
        // Cập nhật phí giao hàng khi page load (sau khi DOM ready)
        setTimeout(function() {
            updateShippingCost();
        }, 100);
        
        // Lắng nghe thay đổi checkbox "Giao hàng tới địa chỉ khác"
        const differentShippingCheckbox = document.getElementById('different_shipping_address');
        if (differentShippingCheckbox) {
            differentShippingCheckbox.addEventListener('change', function() {
                // Đợi một chút để DOM được cập nhật xong (toggleLayout có thể đang chạy)
                setTimeout(function() {
                    updateShippingCost();
                }, 100);
            });
        }
        
        // Lắng nghe thay đổi province thanh toán để cập nhật phí giao hàng
        const provinceSelect = document.querySelector('select[name="province_id"]');
        if (provinceSelect) {
            provinceSelect.addEventListener('change', function() {
                // Cập nhật hidden input nếu có
                const provinceInput = document.querySelector('input[name="province_id"]');
                if (provinceInput) {
                    provinceInput.value = this.value;
                }
                // Chỉ cập nhật nếu không dùng địa chỉ giao hàng riêng
                if (!differentShippingCheckbox || !differentShippingCheckbox.checked) {
                    updateShippingCost();
                }
            });
        }
        
        // Lắng nghe thay đổi province giao hàng để cập nhật phí giao hàng
        // Sử dụng event delegation vì select này được tạo động
        // Lưu ý: Select2 sử dụng event riêng (select2:select), nhưng giữ lại event này như backup
        document.addEventListener('change', function(e) {
            if (e.target && e.target.name === 'shipping_province_id') {
                // Chỉ cập nhật nếu đang dùng địa chỉ giao hàng riêng
                const checkbox = document.getElementById('different_shipping_address');
                if (checkbox && checkbox.checked) {
                    // Kiểm tra xem có phải Select2 không, nếu có thì không cần xử lý ở đây
                    // (Select2 sẽ trigger event riêng và được xử lý trong information.blade.php)
                    const $select = $(e.target);
                    if (!$select.hasClass('select2-hidden-accessible')) {
                        // Chỉ xử lý nếu không phải Select2
                        updateShippingCost();
                    }
                }
            }
        });
        
        // Cập nhật phí giao hàng khi hidden input province_id thay đổi (nếu có script nào update)
        const provinceInput = document.querySelector('input[name="province_id"]');
        if (provinceInput) {
            // Sử dụng MutationObserver để theo dõi thay đổi giá trị
            const observer = new MutationObserver(function(mutations) {
                // Chỉ cập nhật nếu không dùng địa chỉ giao hàng riêng
                if (!differentShippingCheckbox || !differentShippingCheckbox.checked) {
                    updateShippingCost();
                }
            });
            observer.observe(provinceInput, { attributes: true, attributeFilter: ['value'] });
        }
        
        /**
         * Tính phí ship theo vùng và loại giao hàng
         * Quy tắc:
         * - Vùng Bắc (01-18): standard 50k, express 100k
         * - Vùng Trung/Nam (còn lại): standard 30k, express 50k
         * - Áp dụng ngưỡng miễn phí nếu đủ điều kiện
         */
        function calculateShippingFee(deliveryType, provinceId, subtotalAfterDiscount) {
            if (!deliveryType) deliveryType = 'standard';
            
            // ✅ Kiểm tra ngưỡng miễn phí
            const shippingFreeThreshold = {{ $shippingFreeThreshold ?? 0 }};
            if (shippingFreeThreshold > 0 && subtotalAfterDiscount >= shippingFreeThreshold) {
                return 0; // Miễn phí ship
            }
            
            // Lấy phí ship từ system config (nếu chưa có cấu hình thì = 0)
            const shippingMienBacStandard = {{ $shippingMienBacStandard ?? 0 }};
            const shippingMienBacExpress = {{ $shippingMienBacExpress ?? 0 }};
            const shippingMienTrungNamStandard = {{ $shippingMienTrungNamStandard ?? 0 }};
            const shippingMienTrungNamExpress = {{ $shippingMienTrungNamExpress ?? 0 }};
            
            // Danh sách tỉnh miền Bắc (theo mã province_id dạng 2 chữ số)
            const mienBac = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18'];
            
            // Chuẩn hóa province code
            let provinceCode = provinceId ? String(provinceId).padStart(2, '0') : null;
            const isMienBac = provinceCode && mienBac.includes(provinceCode);
            
            if (isMienBac) {
                // Miền Bắc
                return (deliveryType === 'express') ? shippingMienBacExpress : shippingMienBacStandard;
            }
            
            // Miền Trung/Nam
            return (deliveryType === 'express') ? shippingMienTrungNamExpress : shippingMienTrungNamStandard;
        }

        // Helper function to format number with commas
        function addCommas(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }

        // ✅ Định nghĩa function global để có thể gọi từ cart.js
        // Phải định nghĩa trước updateShippingCost() vì updateShippingCost() gọi hàm này
        window.updateTotalCost = function updateTotalCost() {
            // Lấy các giá trị hiện tại
            const cartTotalElement = document.querySelector('.cart-total');
            if (!cartTotalElement) return;
            
            // Lấy subtotal sau giảm giá (từ cartSubtotal - discount)
            const cartSubtotalElement = document.getElementById('cart-subtotal');
            const discountElement = document.querySelector('.discount-value');
            
            let subtotal = 0;
            if (cartSubtotalElement) {
                let subtotalText = cartSubtotalElement.textContent.replace(/[^\d]/g, '');
                subtotal = parseInt(subtotalText) || 0;
            }
            
            // Lấy discount
            let discount = 0;
            if (discountElement) {
                let discountText = discountElement.textContent.replace(/[^\d]/g, '');
                discount = parseInt(discountText) || 0;
            }
            
            // Tính subtotal sau giảm giá
            const subtotalAfterDiscount = Math.max(subtotal - discount, 0);
            
            // ✅ Giá sản phẩm đã bao gồm VAT, không cần tính VAT thêm
            const vatAmount = 0;
            
            // Tính phí giao hàng (có kiểm tra ngưỡng miễn phí)
            const selectedDelivery = document.querySelector('input[name="delivery_type"]:checked');
            const deliveryType = selectedDelivery ? selectedDelivery.value : 'standard';
            
            // Kiểm tra xem có checkbox "Giao hàng tới địa chỉ khác" được check không
            const differentShippingCheckbox = document.getElementById('different_shipping_address');
            const useShippingAddress = differentShippingCheckbox && differentShippingCheckbox.checked;
            
            let provinceId = null;
            
            if (useShippingAddress) {
                // Layout 2 cột: ưu tiên lấy từ địa chỉ giao hàng
                const shippingProvinceSelect = document.querySelector('select[name="shipping_province_id"]');
                if (shippingProvinceSelect && shippingProvinceSelect.value) {
                    provinceId = shippingProvinceSelect.value;
                }
            } else {
                // Layout 1 cột hoặc chưa check: lấy từ địa chỉ thanh toán
                const provinceInput = document.querySelector('input[name="province_id"]');
                const provinceSelect = document.querySelector('select[name="province_id"]');
                
                if (provinceInput && provinceInput.value) {
                    provinceId = provinceInput.value;
                } else if (provinceSelect && provinceSelect.value) {
                    provinceId = provinceSelect.value;
                }
            }
            
            // Nếu vẫn không có, thử lấy từ biến global (fallback)
            if (!provinceId && typeof province_id !== 'undefined' && province_id) {
                provinceId = province_id;
            }
            
            const shippingFee = calculateShippingFee(deliveryType, provinceId, subtotalAfterDiscount);
            
            // ✅ Tính tổng mới = subtotal sau giảm giá + phí giao hàng (giá đã bao gồm VAT)
            const newTotal = subtotalAfterDiscount + shippingFee;
            
            // ✅ Cập nhật tổng tiền vào DOM
            cartTotalElement.textContent = addCommas(newTotal) + 'đ';
            
            console.log('Total cost updated:', {
                subtotal: subtotal,
                discount: discount,
                subtotalAfterDiscount: subtotalAfterDiscount,
                vatAmount: vatAmount,
                shippingFee: shippingFee,
                newTotal: newTotal
            });
        }

        function updateShippingCost() {
            const selectedDelivery = document.querySelector('input[name="delivery_type"]:checked');
            const shippingCostElement = document.getElementById('shipping-cost');
            
            if (!shippingCostElement) return;
            
            const deliveryType = selectedDelivery ? selectedDelivery.value : 'standard';
            
            // Kiểm tra xem có checkbox "Giao hàng tới địa chỉ khác" được check không
            const differentShippingCheckbox = document.getElementById('different_shipping_address');
            const useShippingAddress = differentShippingCheckbox && differentShippingCheckbox.checked;
            
            let provinceId = null;
            
            if (useShippingAddress) {
                // Layout 2 cột: ưu tiên lấy từ địa chỉ giao hàng
                const shippingProvinceSelect = document.querySelector('select[name="shipping_province_id"]');
                if (shippingProvinceSelect && shippingProvinceSelect.value) {
                    provinceId = shippingProvinceSelect.value;
                }
            } else {
                // Layout 1 cột hoặc chưa check: lấy từ địa chỉ thanh toán
                const provinceInput = document.querySelector('input[name="province_id"]');
                const provinceSelect = document.querySelector('select[name="province_id"]');
                
                if (provinceInput && provinceInput.value) {
                    provinceId = provinceInput.value;
                } else if (provinceSelect && provinceSelect.value) {
                    provinceId = provinceSelect.value;
                }
            }
            
            // Nếu vẫn không có, thử lấy từ biến global (fallback)
            if (!provinceId && typeof province_id !== 'undefined' && province_id) {
                provinceId = province_id;
            }
            
            // ✅ Tính subtotal sau giảm giá để kiểm tra ngưỡng miễn phí
            const cartSubtotalElement = document.getElementById('cart-subtotal');
            const discountElement = document.querySelector('.discount-value');
            
            let subtotal = 0;
            if (cartSubtotalElement) {
                let subtotalText = cartSubtotalElement.textContent.replace(/[^\d]/g, '');
                subtotal = parseInt(subtotalText) || 0;
            }
            
            let discount = 0;
            if (discountElement) {
                let discountText = discountElement.textContent.replace(/[^\d]/g, '');
                discount = parseInt(discountText) || 0;
            }
            
            const subtotalAfterDiscount = Math.max(subtotal - discount, 0);
            
            // Tính phí giao hàng (có kiểm tra ngưỡng miễn phí)
            const shippingFee = calculateShippingFee(deliveryType, provinceId, subtotalAfterDiscount);
            
            // Hiển thị phí giao hàng
            if (provinceId) {
                if (shippingFee === 0) {
                    shippingCostElement.textContent = cartPageI18n.shippingFree;
                    shippingCostElement.style.color = '#28a745';
                } else {
                    shippingCostElement.textContent = addCommas(shippingFee) + 'đ';
                    shippingCostElement.style.color = '#333';
                }
                shippingCostElement.style.fontWeight = 'bold';
            } else {
                shippingCostElement.textContent = cartPageI18n.calculateByShippingAddress;
                shippingCostElement.style.color = '#555';
                shippingCostElement.style.fontWeight = 'normal';
            }
            
            // Update total cost
            updateTotalCost();
        }
        
        // Expose updateShippingCost to window for access from other scripts (e.g. cart.js)
        window.updateShippingCost = updateShippingCost;
        
        // Refresh CSRF token định kỳ để tránh hết hạn
        refreshCSRFToken();
        
        // Refresh CSRF token mỗi 10 phút
        setInterval(refreshCSRFToken, 10 * 60 * 1000);
        
        // Hàm refresh CSRF token
        function refreshCSRFToken() {
            fetch('/api/csrf-token')
                .then(response => response.json())
                .then(data => {
                    // Cập nhật CSRF token trong form
                    const csrfInput = document.querySelector('input[name="_token"]');
                    if (csrfInput) {
                        csrfInput.value = data.csrf_token;
                    }
                    
                    // Cập nhật CSRF token trong meta tag
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if (csrfMeta) {
                        csrfMeta.setAttribute('content', data.csrf_token);
                    }
                    
                    console.log('CSRF token refreshed');
                })
                .catch(error => {
                    console.error('Failed to refresh CSRF token:', error);
                });
        }
    });
    
    // PO Code validation and confirmation functions
    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    
    // Hiển thị thông báo
    function showNotification(type, message) {
        const bgColor = type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#ffc107';
        const notification = document.createElement('div');
        notification.style.cssText = `position: fixed; top: 20px; right: 20px; background: ${bgColor}; color: white; padding: 10px 16px; border-radius: 4px; z-index: 9999; font-size: 13px; box-shadow: 0 3px 10px rgba(0,0,0,0.2);`;
        notification.innerHTML = message;
        document.body.appendChild(notification);
        setTimeout(function() { notification.remove(); }, 3000);
    }
    
    // ============================================
    // PO CODE - LƯU & SỬA
    // ============================================
    
    // Hàm lưu PO code
    function savePOCode(button) {
        const group = button.closest('.po-code-group');
        const input = group.querySelector('.po-code-input');
        const saveBtn = group.querySelector('.po-code-save-btn');
        const editBtn = group.querySelector('.po-code-edit-btn');
        const poCode = input.value.trim();
        const rowId = input.getAttribute('data-row-id');
        
        // ✅ Chỉ check không rỗng, bỏ validation format
        if (!poCode) {
            showNotification('error', cartPageI18n.enterPoCodeToSave);
            return;
        }
        
        // Lưu vào localStorage
        if (rowId) {
            try {
                localStorage.setItem('po_code_' + rowId, poCode);
            } catch (e) {
                console.warn('Cannot save to localStorage:', e);
            }
        }
        
        // Cập nhật UI - KHÓA input và làm MỜ text
        input.setAttribute('data-saved-code', poCode);
        input.readOnly = true;
        input.style.backgroundColor = '#d4edda';
        input.style.borderColor = '#28a745';
        input.style.color = '#6c757d';
        input.style.cursor = 'not-allowed';
        input.style.opacity = '0.7';
        
        // Ẩn nút LƯU, hiện nút SỬA
        saveBtn.style.display = 'none';
        editBtn.style.display = 'inline-flex';
        
        showNotification('success', cartPageI18n.poCodeSavedPrefix + poCode);
        updatePOCodesHiddenInput();
    }
    
    // Hàm sửa PO code
    function editPOCode(button) {
        const group = button.closest('.po-code-group');
        const input = group.querySelector('.po-code-input');
        const saveBtn = group.querySelector('.po-code-save-btn');
        const editBtn = group.querySelector('.po-code-edit-btn');
        
        // ✅ MỞ KHÓA input HOÀN TOÀN
        input.readOnly = false;
        input.disabled = false;
        input.removeAttribute('readonly');
        input.removeAttribute('disabled');
        
        // ✅ Reset styles để có thể nhập
        input.style.backgroundColor = 'white';
        input.style.borderColor = '#007bff';
        input.style.color = '#212529';
        input.style.cursor = 'text';
        input.style.opacity = '1';
        input.style.pointerEvents = 'auto';
        input.style.userSelect = 'text';
        
        // ✅ XÓA PLACEHOLDER KHI EDIT
        if (input.placeholder) {
            input.setAttribute('data-placeholder-backup', input.placeholder);
            input.placeholder = '';
        }
        
        // ✅ Focus vào input
        setTimeout(function() {
            input.focus();
            input.select();
        }, 50);
        
        // Hiện nút LƯU, ẩn nút SỬA
        saveBtn.style.display = 'inline-flex';
        saveBtn.disabled = false;
        editBtn.style.display = 'none';
        
        showNotification('info', cartPageI18n.poCodeEditableNotice);
    }
    
    // Function to reset PO code to original
    function resetPOCode(button) {
        const input = button.closest('.po-code-section').querySelector('.po-code-input');
        const originalCode = input.getAttribute('data-original-code');
        
        // Reset input value
        input.value = originalCode;
        input.readOnly = false;
        input.style.backgroundColor = 'white';
        input.style.borderColor = '#007bff';
        
        // Reset confirm button
        const confirmButton = input.parentElement.querySelector('.po-code-confirm');
        confirmButton.disabled = true;
        confirmButton.style.backgroundColor = '#6c757d';
        confirmButton.style.cursor = 'not-allowed';
        confirmButton.title = 'Đây là mã PO gốc, không cần xác nhận';
        confirmButton.innerHTML = '<i class="fa fa-check"></i>';
        
        // Remove confirmed attributes
        input.removeAttribute('data-confirmed');
        input.removeAttribute('data-confirmed-code');
        
        // Show notification
        const notification = document.createElement('div');
        notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #17a2b8; color: white; padding: 8px 16px; border-radius: 4px; z-index: 9999; font-size: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);';
        notification.innerHTML = '↻ Đã reset về mã PO gốc: ' + originalCode;
        document.body.appendChild(notification);

        setTimeout(function() {
            notification.remove();
        }, 3000);
        
        // Update hidden input
        updatePOCodesInput();
    }
    
    // Cập nhật hidden input với PO codes
    function updatePOCodesHiddenInput() {
        const poCodeInputs = document.querySelectorAll('.po-code-input');
        const poCodes = [];
        
        poCodeInputs.forEach(function(input, index) {
            const savedCode = input.getAttribute('data-saved-code') || '';
            const currentValue = input.value.trim();
            const originalCode = input.getAttribute('data-original-code') || '';
            
            // Ưu tiên: saved code → current value → original code
            if (savedCode) {
                poCodes[index] = savedCode;
            } else if (currentValue) {
                poCodes[index] = currentValue;
            } else if (originalCode && !originalCode.includes('XXX')) {
                poCodes[index] = originalCode;
            } else {
                poCodes[index] = '';
            }
        });
        
        const hiddenInput = document.getElementById('po-codes-input');
        if (hiddenInput) {
            hiddenInput.value = JSON.stringify(poCodes);
            console.log('PO codes updated:', poCodes);
        }
    }
    
    // Khôi phục PO codes từ localStorage khi trang load
    document.addEventListener('DOMContentLoaded', function() {
        const poCodeGroups = document.querySelectorAll('.po-code-group');
        
        poCodeGroups.forEach(function(group) {
            const input = group.querySelector('.po-code-input');
            const saveBtn = group.querySelector('.po-code-save-btn');
            const editBtn = group.querySelector('.po-code-edit-btn');
            const rowId = group.getAttribute('data-row-id');
            const currentValue = input.value.trim();
            const savedCodeAttr = input.getAttribute('data-saved-code') || '';
            
            // ✅ GÁN EVENT LISTENER CHO NÚT SỬA (QUAN TRỌNG!)
            if (editBtn) {
                editBtn.addEventListener('click', function() {
                    editPOCode(this);
                });
            }
            
            // Khôi phục từ localStorage nếu chưa có giá trị
            if (rowId && !currentValue && !savedCodeAttr) {
                try {
                    const savedPOCode = localStorage.getItem('po_code_' + rowId);
                    if (savedPOCode) {
                        input.value = savedPOCode;
                        input.setAttribute('data-saved-code', savedPOCode);
                        input.readOnly = true;
                        input.style.backgroundColor = '#d4edda';
                        input.style.borderColor = '#28a745';
                        input.style.color = '#6c757d';
                        input.style.cursor = 'not-allowed';
                        input.style.opacity = '0.7';
                        
                        // Hiện nút SỬA, ẩn nút LƯU
                        saveBtn.style.display = 'none';
                        editBtn.style.display = 'inline-flex';
                        
                        console.log('Restored PO code from localStorage:', savedPOCode);
                    }
                } catch (e) {
                    console.warn('Cannot read localStorage:', e);
                }
            } else if (savedCodeAttr) {
                // Nếu đã có saved code từ session (data-saved-code), đảm bảo UI đúng
                input.readOnly = true;
                input.style.backgroundColor = '#d4edda';
                input.style.borderColor = '#28a745';
                input.style.color = '#6c757d';
                input.style.cursor = 'not-allowed';
                input.style.opacity = '0.7';
                saveBtn.style.display = 'none';
                editBtn.style.display = 'inline-flex';
                console.log('Found saved PO code from session:', savedCodeAttr);
            }
        });
        
        // Cập nhật hidden input khi submit form
        const checkoutForm = document.querySelector('form[action*="checkout"]');
        if (checkoutForm) {
            checkoutForm.addEventListener('submit', function(e) {
                // ✅ Cập nhật PO codes
                updatePOCodesHiddenInput();
                
                // ✅ Cập nhật selected_cart_items (nếu chưa được set bởi event listener chính)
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
                    console.log('✅ Set selected_cart_items (from backup listener):', selectedRowIds);
                }
            });
        }
        
        // Initialize
        updatePOCodesHiddenInput();
    });
</script>