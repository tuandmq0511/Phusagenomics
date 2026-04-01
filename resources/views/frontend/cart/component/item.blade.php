<div class="panel-body">
    @if(count($carts) && !is_null($carts) )
    <div class="cart-list">
        {{-- Nút chọn tất cả / Bỏ chọn tất cả --}}
        <div class="cart-select-all" style="padding: 12px 0; margin-bottom: 10px; border-bottom: 1px solid #e9ecef;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; cursor: pointer; font-size: 14px; font-weight: 500; color: #495057;">
                    <input type="checkbox" id="select-all-items" style="margin-right: 12px; width: 18px; height: 18px; cursor: pointer; margin-left: 0;" checked>
                    <span>{{ __('messages.cart.select_all_products') }}</span>
                </label>
                <span id="selected-items-count" style="font-size: 13px; color: #007bff; font-weight: 500;">
                    {{ __('messages.cart.selected_items_prefix') }} <strong>0</strong> {{ __('messages.cart.products_count_suffix') }}
                </span>
            </div>
        </div>
        @foreach($carts as $keyCart => $cart)
            @php
                // Lấy thông tin require_express_delivery từ cart options (đã được lưu trong remakeCart)
                $requireExpressDelivery = isset($cart->options['require_express_delivery']) 
                    ? (bool)$cart->options['require_express_delivery'] 
                    : false;
                
                // Nếu không có trong cart options, thử lấy từ product model
                if (!$requireExpressDelivery && isset($cart->id)) {
                    try {
                        $product = \App\Models\Product::find($cart->id);
                        if ($product && isset($product->require_express_delivery)) {
                            $requireExpressDelivery = (bool)$product->require_express_delivery;
                        }
                    } catch (\Exception $e) {
                        // Ignore error, giữ giá trị mặc định
                    }
                }
            @endphp
            @php
                // Tính tổng tiền cho cart item
                $itemTotal = $cart->price * $cart->qty;
                // Nếu có multiple variants, tính tổng từ variants
                if (isset($cart->options['multiple_variants']) && $cart->options['multiple_variants'] && isset($cart->options['selected_variants'])) {
                    $itemTotal = 0;
                    foreach ($cart->options['selected_variants'] as $variant) {
                        $variantPrice = (float)($variant['price'] ?? 0);
                        $variantQuantity = isset($variant['quantity']) && $variant['quantity'] > 0 ? (int)$variant['quantity'] : 1;
                        $itemTotal += $variantPrice * $variantQuantity;
                    }
                }
            @endphp
            <div class="cart-item" data-product-id="{{ $cart->id }}" data-row-id="{{ $cart->rowId }}" data-require-express-delivery="{{ $requireExpressDelivery ? '1' : '0' }}" data-item-total="{{ $itemTotal }}">
                <div class="uk-grid uk-grid-medium">
                    <div class="uk-width-small-1-1 uk-width-medium-1-5" style="position: relative;">
                        {{-- Checkbox để chọn sản phẩm --}}
                        <div style="position: absolute; top: 14px; left: 14px; z-index: 10;">
                            <label style="display: flex; align-items: center; cursor: pointer;">
                                <input type="checkbox" class="cart-item-checkbox" data-row-id="{{ $cart->rowId }}" style="width: 18px; height: 18px; cursor: pointer; margin: 0;" checked>
                            </label>
                        </div>
                        <div class="cart-item-image">
                            @php
                                $cartImage = $cart->options['image'] ?? $cart->image ?? null;
                            @endphp
                            <span class="image img-scaledown">
                                <img src="{{ image($cartImage) }}" alt="">
                            </span>
                            @if(isset($cart->options['type']) && $cart->options['type'] === 'oligo')
                                <span class="cart-item-number">{{ $cart->options['oligo_count'] ?? 1 }}</span>
                            @elseif(isset($cart->options['multiple_variants']) && $cart->options['multiple_variants'])
                                {{-- Hiển thị tổng số lượng của tất cả variants --}}
                                @php
                                    $totalVariantQty = 0;
                                    if (isset($cart->options['selected_variants'])) {
                                        foreach ($cart->options['selected_variants'] as $variant) {
                                            $totalVariantQty += isset($variant['quantity']) ? (int)$variant['quantity'] : 1;
                                        }
                                    }
                                @endphp
                                <span class="cart-item-number">{{ $totalVariantQty > 0 ? $totalVariantQty : 1 }}</span>
                            @else
                            <span class="cart-item-number">{{ $cart->qty }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="uk-width-small-1-1 uk-width-medium-4-5">
                        <div class="cart-item-info">
                            <h3 class="title">
                                <span>{{ $cart->options['real_name'] ?? $cart->name }}</span>
                                
                                {{-- Nút xem chi tiết cho Oligo --}}
                                @if(isset($cart->options['type']) && $cart->options['type'] === 'oligo')
                                    <a href="#" class="btn-view-details" data-row-id="{{ $cart->rowId }}" style="margin-left: 12px; font-size: 12px; color: #007bff; text-decoration: underline; font-weight: normal; cursor: pointer; transition: all 0.2s;" title="{{ __('messages.cart.view_details') }} oligo sequences">
                                        <i class="fa fa-eye" style="margin-right: 4px;"></i>{{ __('messages.cart.view_details') }} ({{ $cart->options['oligo_count'] ?? 0 }} {{ __('messages.product_detail.sequences') }})
                                    </a>
                                @endif
                            </h3>
                            
                            {{-- Hiển thị danh sách variants nếu có (gộp nhiều variants vào 1 item) --}}
                            @if(isset($cart->options['multiple_variants']) && $cart->options['multiple_variants'] && isset($cart->options['selected_variants']))
                                <div class="variants-details" style="margin-top: 10px; padding: 12px; background-color: #f8f9fa; border-radius: 6px; border-left: 3px solid #007bff;">
                                    <div style="font-size: 13px; font-weight: 500; color: #495057; margin-bottom: 8px;">
                                        <i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>
                                        {{ __('messages.product_detail.variants') }} ({{ count($cart->options['selected_variants']) }}):
                                    </div>
                                    <ul style="margin: 0; padding-left: 20px; list-style: none;">
                                        @foreach($cart->options['selected_variants'] as $index => $variant)
                                            @php
                                                $variantQuantity = isset($variant['quantity']) && $variant['quantity'] > 0 ? (int)$variant['quantity'] : 1;
                                                $variantPrice = (float)($variant['price'] ?? 0);
                                                $variantTotalPrice = $variantPrice * $variantQuantity;
                                            @endphp
                                            <li style="padding: 8px 0; border-bottom: 1px solid #e9ecef; font-size: 13px; color: #6c757d;">
                                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                                                    <div style="flex: 1; min-width: 200px;">
                                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                                            <span style="font-weight: 600; color: #495057;">{{ $index + 1 }}. {{ $variant['code'] ?? 'N/A' }}</span>
                                                            <span style="color: #1e5ba8; font-weight: 600; font-size: 12px; background: #e3f2fd; padding: 2px 8px; border-radius: 4px;">
                                                                <i class="fa fa-shopping-cart" style="margin-right: 4px;"></i>{{ __('messages.mail_order.quantity') }}: {{ $variantQuantity }}
                                                            </span>
                                                        </div>
                                                        @if(!empty($variant['spec']))
                                                            <div style="font-size: 12px; color: #6c757d; margin-top: 4px;">
                                                                <i class="fa fa-info-circle" style="color: #6c757d; margin-right: 4px;"></i>{{ $variant['spec'] }}
                                                            </div>
                                                        @endif
                                                        @if(!empty($variant['delivery']))
                                                            <div style="font-size: 12px; color: #6c757d; margin-top: 2px;">
                                                                <i class="fa fa-clock-o" style="color: #6c757d; margin-right: 4px;"></i>{{ $variant['delivery'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div style="text-align: right; min-width: 120px;">
                                                        <div style="font-size: 12px; color: #6c757d; margin-bottom: 2px;">
                                                            {{ __('messages.mail_order.listed_price') }}: {{ number_format($variantPrice, 0, ',', '.') }}đ
                                                        </div>
                                                        @if($variantQuantity > 1)
                                                            <div style="font-size: 12px; color: #6c757d;">
                                                                × {{ $variantQuantity }} = 
                                                            </div>
                                                        @endif
                                                        <div style="font-weight: 600; color: #28a745; font-size: 14px; margin-top: 2px;">
                                                            {{ number_format($variantTotalPrice, 0, ',', '.') }}đ
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            
                            @php
                                // Generate PO code preview for this cart item
                                $customerId = auth('customer')->check() ? auth('customer')->id() : null;
                                
                                // Build product array for PO code generation
                                $productForPO = [
                                    'id' => $cart->options['product_id'] ?? $cart->id,
                                    'name' => $cart->options['real_name'] ?? $cart->name,
                                    'product_type' => $cart->options['product_type'] ?? null,
                                    'product_catalogue_id' => $cart->options['product_catalogue_id'] ?? null,
                                    'options' => $cart->options ?? []
                                ];
                                
                                // Add oligo_sequences if available
                                if (isset($cart->options['oligo_sequences'])) {
                                    $productForPO['oligo_sequences'] = $cart->options['oligo_sequences'];
                                }
                                
                                // Generate PO code preview
                                $generatedPOCode = generatePOCodePreview([$productForPO], $customerId);
                                
                                // ✅ FIX: Lấy PO code đã lưu từ session (nếu có)
                                $productKey = 'po_code_' . $cart->rowId;
                                $savedPOCode = session($productKey, '');
                                $hasSavedPOCode = !empty($savedPOCode);
                            @endphp
                            
                            <div style="margin-top: 10px; margin-bottom: 5px;">
                                <div style="margin-bottom: 5px;">
                                    <span style="font-size: 12px; font-weight: 500; color: #495057;">{{ __('messages.cart.po_code') }}</span>
                                </div>
                                
                                <div class="po-code-group" data-row-id="{{ $cart->rowId }}" style="display: flex; align-items: center; gap: 8px;">
                                    @php
                                        $inputReadonly = $hasSavedPOCode ? 'readonly' : '';
                                        $saveBtnDisplay = $hasSavedPOCode ? 'none' : 'inline-flex';
                                        $editBtnDisplay = $hasSavedPOCode ? 'inline-flex' : 'none';
                                        $inputColor = $hasSavedPOCode ? '#6c757d' : '#212529';
                                        $inputCursor = $hasSavedPOCode ? 'not-allowed' : 'text';
                                    @endphp
                                    <input 
                                        type="text" 
                                        class="form-control po-code-input" 
                                        placeholder="{{ $generatedPOCode }}"
                                        value="{{ $hasSavedPOCode ? $savedPOCode : '' }}"
                                        style="width: 200px; padding: 8px 12px; border: 1px solid {{ $hasSavedPOCode ? '#28a745' : '#007bff' }}; border-radius: 4px; font-size: 13px; height: 36px; background-color: {{ $hasSavedPOCode ? '#d4edda' : 'white' }}; font-family: monospace; color: {{ $inputColor }}; cursor: {{ $inputCursor }}; opacity: {{ $hasSavedPOCode ? '0.7' : '1' }};"
                                        data-original-code="{{ $generatedPOCode }}"
                                        data-saved-code="{{ $hasSavedPOCode ? $savedPOCode : '' }}"
                                        data-row-id="{{ $cart->rowId }}"
                                        {{ $inputReadonly }}
                                    >
                                    <button type="button" class="btn po-code-save-btn" style="padding: 8px 16px; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; height: 36px; min-width: 70px; background-color: #28a745; display: {{ $saveBtnDisplay }}; align-items: center; justify-content: center;" title="{{ __('messages.cart.save_po_code') }}">
                                        <i class="fa fa-save"></i> {{ __('messages.cart.save') }}
                                    </button>
                                    <button type="button" class="btn po-code-edit-btn" style="padding: 8px 16px; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; height: 36px; min-width: 70px; background-color: #ffc107; display: {{ $editBtnDisplay }}; align-items: center; justify-content: center;" title="{{ __('messages.cart.edit_po_code') }}">
                                        <i class="fa fa-edit"></i> {{ __('messages.cart.edit') }}
                                    </button>
                                </div>
                            </div>


                            <div class="cart-item-action uk-flex uk-flex-middle uk-flex-space-between">
                                @if(isset($cart->options['type']) && $cart->options['type'] === 'oligo')
                                    <div class="cart-item-qty" style="opacity: 0.5; pointer-events: none;">
                                        <button type="button" class="btn-qty minus" disabled>-</button>
                                        <input 
                                            type="text" 
                                            class="input-qty" 
                                            value="1"
                                            readonly
                                        >
                                        <input type="hidden" class="rowId" value="{{ $cart->rowId }}">
                                        <button type="button" class="btn-qty plus" disabled>+</button>
                                    </div>
                                @elseif(isset($cart->options['multiple_variants']) && $cart->options['multiple_variants'])
                                    {{-- Multiple variants: không cho phép thay đổi số lượng ở đây (phải chỉnh từng variant) --}}
                                    <div class="cart-item-qty" style="opacity: 0.5; pointer-events: none;" title="{{ __('messages.product_detail.variant_note') }}">
                                        <button type="button" class="btn-qty minus" disabled>-</button>
                                        <input 
                                            type="text" 
                                            class="input-qty" 
                                            value="1"
                                            readonly
                                        >
                                        <input type="hidden" class="rowId" value="{{ $cart->rowId }}">
                                        <button type="button" class="btn-qty plus" disabled>+</button>
                                    </div>
                                @else
                                <div class="cart-item-qty">
                                    <button type="button" class="btn-qty minus">-</button>
                                    <input 
                                        type="text" 
                                        class="input-qty" 
                                        value="{{ $cart->qty }}"
                                    >
                                    <input type="hidden" class="rowId" value="{{ $cart->rowId }}">
                                    <button type="button" class="btn-qty plus">+</button>
                                </div>
                                @endif
                                <div class="cart-item-price">
                                    <div class="uk-flex uk-flex-bottom">
                                        {{-- @if($cart->price  != $cart->priceOriginal)
                                        <span class="cart-price-old mr10">{{ convert_price($cart->priceOriginal, true) }}đ</span>
                                        @endif --}}
                                        @if(isset($cart->options['multiple_variants']) && $cart->options['multiple_variants'])
                                            <span class="cart-price-sale">{{ convert_price($cart->price, true) }}đ</span>
                                        @else
                                            <span class="cart-price-sale">{{ convert_price($cart->price * $cart->qty, true) }}đ</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="cart-item-remove" data-row-id="{{ $cart->rowId }}">
                                    <span>✕</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif
</div>