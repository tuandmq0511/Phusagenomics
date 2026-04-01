@extends('frontend.homepage.layout')
@section('content')
<div class="cart-success main-content">
        <div class="panel-head">
            <h2 class="cart-heading"><span>{{ __('messages.mail_order.order_success') }}</span></h2>
        </div>
        <div class="panel-body">
            <!-- Important Notice -->
            <div style="padding: 15px 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; margin-bottom: 20px;">
                <ol style="margin: 0; padding-left: 20px;">
                    <li style="margin: 8px 0; font-size: 13px; line-height: 1.6; color: #333;">{!! __('messages.cart.payment_notice_1') !!}</li>
                    <li style="margin: 8px 0; font-size: 13px; line-height: 1.6; color: #333;">{!! __('messages.cart.payment_notice_2') !!}</li>
                    <li style="margin: 8px 0; font-size: 13px; line-height: 1.6; color: #333;">{!! __('messages.cart.payment_notice_3') !!}</li>
                </ol>
            </div>
            
            <h2 class="cart-heading"><span>{{ __('messages.mail_order.order_info') }}</span></h2>
            <div class="checkout-box">
                <div class="checkout-box-head">
                    <div class="uk-grid uk-grid-medium uk-flex uk-flex-middle">
                        <div class="uk-width-large-1-3"></div>
                        <div class="uk-width-large-1-3">
                            <div class="order-title uk-text-center">{{ __('messages.mail_order.order') }} #{{ $order->code }}</div>
                        </div>
                        <div class="uk-width-large-1-3">
                            <div class="order-date">{{ convertDateTime($order->created_at); }}</div>
                        </div>
                    </div>
                </div>
                <div class="checkout-box-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th class="uk-text-left">{{ __('messages.mail_order.product_name') }}</th>
                                <th class="uk-text-center">{{ __('messages.mail_order.quantity') }}</th>
                                <th class="uk-text-right">{{ __('messages.mail_order.listed_price') }}</th>
                                <th class="uk-text-right">{{ __('messages.mail_order.sale_price') }}</th>
                                <th class="uk-text-right">{{ __('messages.mail_order.subtotal') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $carts = $order->products;
                            @endphp
                            @foreach($carts as $key => $val)
                            @php
                                $currentLocale = strtolower((string) app()->getLocale());
                                $localeCandidates = [$currentLocale];
                                if ($currentLocale === 'vn') $localeCandidates[] = 'vi';
                                if ($currentLocale === 'vi') $localeCandidates[] = 'vn';

                                $currentLanguageId = \App\Models\Language::query()
                                    ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(canonical))'), array_unique($localeCandidates))
                                    ->value('id');

                                $localizedName = null;
                                if (method_exists($val, 'languages')) {
                                    $languageRows = $val->languages()->get();
                                    $localizedRow = $languageRows->first(function ($lang) use ($currentLanguageId) {
                                        return (int) ($lang->pivot->language_id ?? 0) === (int) $currentLanguageId;
                                    });
                                    $localizedName = $localizedRow->pivot->name ?? ($languageRows->first()->pivot->name ?? null);
                                }

                                $name = $localizedName ?: $val->pivot->name;
                                $qty = $val->pivot->qty;
                                $price = convert_price($val->pivot->price, true);
                                $priceOriginal = convert_price($val->pivot->priceOriginal, true);
                                $subtotal = convert_price($val->pivot->price * $qty, true);
                            @endphp
                            <tr>
                                <td class="uk-text-left">
                                    {{ $name }}
                                    {{-- ✅ Hiển thị danh sách variants nếu có --}}
                                    @php
                                        $option = json_decode($val->pivot->option, true) ?? [];
                                    @endphp
                                    @if(isset($option['multiple_variants']) && $option['multiple_variants'] && isset($option['selected_variants']))
                                        <div style="margin-top: 10px; padding: 12px; background-color: #f8f9fa; border-left: 3px solid #007bff; border-radius: 4px; font-size: 12px;">
                                            <div style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                                <i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>
                                                {{ __('messages.product_detail.variants') }} ({{ count($option['selected_variants']) }}):
                                            </div>
                                            <ul style="margin: 0; padding-left: 0; list-style: none;">
                                                @foreach($option['selected_variants'] as $vIndex => $variant)
                                                    @php
                                                        $variantQuantity = isset($variant['quantity']) && $variant['quantity'] > 0 ? (int)$variant['quantity'] : 1;
                                                        $variantPrice = (float)($variant['price'] ?? 0);
                                                        $variantTotalPrice = $variantPrice * $variantQuantity;
                                                    @endphp
                                                    <li style="padding: 8px 0; border-bottom: 1px solid #e9ecef; font-size: 12px; color: #6c757d;">
                                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                                                            <div style="flex: 1; min-width: 200px;">
                                                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                                                                    <span style="font-weight: 600; color: #495057;">{{ $vIndex + 1 }}. {{ $variant['code'] ?? 'N/A' }}</span>
                                                                    <span style="color: #1e5ba8; font-weight: 600; font-size: 11px; background: #e3f2fd; padding: 2px 8px; border-radius: 4px; white-space: nowrap;">
                                                                        <i class="fa fa-shopping-cart" style="margin-right: 4px;"></i>{{ __('messages.mail_order.quantity') }}: {{ $variantQuantity }}
                                                                    </span>
                                                                </div>
                                                                @if(!empty($variant['spec']))
                                                                    <div style="font-size: 11px; color: #6c757d; margin-top: 2px;">
                                                                        <i class="fa fa-info-circle" style="color: #6c757d; margin-right: 4px;"></i>{{ $variant['spec'] }}
                                                                    </div>
                                                                @endif
                                                                @if(!empty($variant['delivery']))
                                                                    <div style="font-size: 11px; color: #6c757d; margin-top: 2px;">
                                                                        <i class="fa fa-clock-o" style="color: #6c757d; margin-right: 4px;"></i>{{ $variant['delivery'] }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div style="text-align: right; min-width: 120px;">
                                                                <div style="font-size: 11px; color: #6c757d; margin-bottom: 2px;">
                                                                    {{ __('messages.mail_order.listed_price') }}: {{ number_format($variantPrice, 0, ',', '.') }}đ
                                                                </div>
                                                                @if($variantQuantity > 1)
                                                                    <div style="font-size: 11px; color: #6c757d;">
                                                                        × {{ $variantQuantity }} = 
                                                                    </div>
                                                                @endif
                                                                <div style="font-weight: 600; color: #28a745; font-size: 13px; margin-top: 2px;">
                                                                    {{ number_format($variantTotalPrice, 0, ',', '.') }}đ
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </td>
                                <td class="uk-text-center">{{ $qty }}</td>
                                <td class="uk-text-right">{{ $priceOriginal }}đ</td>
                                <td class="uk-text-right">{{ $price }}đ</td>
                                <td class="uk-text-right"><strong>{{ $subtotal }}đ</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">{{ __('messages.mail_order.discount_code') }}</td>
                                <td><strong>{{ $order->promotion['code'] }}</strong></td>
                            </tr>
                            @php
                                $cartTotal = $order->cart['cartTotal'] ?? 0; // Tổng sau giảm giá (đã bao gồm VAT)
                                $cartSubtotal = $order->cart['cartSubtotal'] ?? ($cartTotal + ($order->promotion['discount'] ?? 0)); // Tổng trước giảm giá (đã bao gồm VAT)
                                $discount = $order->promotion['discount'] ?? 0;
                                $shippingFee = (float) ($order->shipping ?? 0);
                                $vatAmount = (float) ($order->vat_amount ?? 0);
                                
                                // ✅ Logic mới: Giá sản phẩm đã bao gồm VAT
                                // Chỉ hiển thị VAT như một dòng riêng nếu đơn hàng cũ có vat_amount > 0
                                // Đơn hàng mới sẽ có vat_amount = 0 vì giá đã bao gồm VAT
                                if ($vatAmount > 0) {
                                    // Đơn hàng cũ: Tính vat_rate từ vat_amount đã lưu
                                    if ($order->vat_rate !== null && $order->vat_rate > 0) {
                                        $vatRate = (float)$order->vat_rate;
                                    } elseif ($vatAmount > 0 && $cartTotal > 0) {
                                        // Tính ngược lại từ vat_amount và cartTotal để lấy rate cũ
                                        $vatRate = round(($vatAmount / ($cartTotal - $vatAmount)) * 100, 2);
                                    } else {
                                        $vatRate = 10; // VAT rate mặc định (không dùng system config nữa)
                                    }
                                    // Tổng thanh toán = cartTotal (chưa có VAT) + VAT + Phí giao hàng
                                    $totalPayment = ($cartTotal - $vatAmount) + $vatAmount + $shippingFee;
                                } else {
                                    // Đơn hàng mới: Giá đã bao gồm VAT, không cần hiển thị VAT riêng
                                    $vatRate = null;
                                    // Tổng thanh toán = cartTotal (đã bao gồm VAT) + Phí giao hàng
                                    $totalPayment = $cartTotal + $shippingFee;
                                }
                            @endphp
                            <tr>
                                <td colspan="4">{{ __('messages.mail_order.total_product_value') }}</td>
                                <td><strong>{{ convert_price($cartSubtotal, true) }}đ</strong></td>
                            </tr>
                            <tr>
                                <td colspan="4">{{ __('messages.mail_order.total_promotion_value') }}</td>
                                <td><strong>{{ convert_price($discount, true) }}đ</strong></td>
                            </tr>
                            @if($vatAmount > 0)
                            <tr>
                                <td colspan="4">VAT ({{ $vatRate }}%)</td>
                                <td><strong>{{ convert_price($vatAmount, true) }}đ</strong></td>
                            </tr>
                            @endif
                            <tr>
                                <td colspan="4">{{ __('messages.mail_order.shipping_fee') }}</td>
                                <td><strong>{{ convert_price($shippingFee, true) }}đ</strong></td>
                            </tr>
                            <tr class="total_payment">
                                <td colspan="4"><span>{{ __('messages.mail_order.total_payment') }}</span></td>
                                <td><strong>{{ convert_price($totalPayment, true) }}đ</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div class="panel-foot">
            @php
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : $order->notes;
                $differentShippingAddress = isset($notes['different_shipping_address']) ? $notes['different_shipping_address'] : false;
            @endphp

            @if($differentShippingAddress && isset($notes['payment_info']))
                <!-- Hiển thị thông tin thanh toán và giao hàng riêng biệt -->
                <div class="uk-grid uk-grid-medium">
                    <div class="uk-width-large-1-2">
                        <h2 class="cart-heading"><span>{{ __('messages.mail_order.payment_info') }}</span></h2>
                        <div class="checkout-box">
                            <div>{{ __('messages.mail_order.payment_name') }}: {{ $notes['payment_info']['fullname'] ?? '' }}<span></span></div>
                            @if(!empty($notes['payment_info']['company']))
                                <div>{{ __('messages.mail_order.company_organization') }}: {{ $notes['payment_info']['company'] }}<span></span></div>
                            @endif
                            <div>{{ __('messages.mail_order.address') }}: {{ $notes['payment_info']['address'] ?? '' }}<span></span></div>
                            @php
                                // Ưu tiên lấy từ ward_name/province_name đã lưu trong notes
                                $paymentProvince = null;
                                $paymentWard = null;
                                
                                if (isset($notes['payment_info']['province_name']) && !empty($notes['payment_info']['province_name'])) {
                                    $paymentProvince = $notes['payment_info']['province_name'];
                                } elseif (isset($notes['payment_info']['province_id']) && !empty($notes['payment_info']['province_id'])) {
                                    $provinceObj = \App\Models\Province::where('code', $notes['payment_info']['province_id'])->first();
                                    $paymentProvince = $provinceObj ? $provinceObj->name : null;
                                }
                                
                                if (isset($notes['payment_info']['ward_name']) && !empty($notes['payment_info']['ward_name'])) {
                                    $paymentWard = $notes['payment_info']['ward_name'];
                                } elseif (isset($notes['payment_info']['ward_id']) && !empty($notes['payment_info']['ward_id'])) {
                                    $wardObj = \App\Models\Ward::where('code', $notes['payment_info']['ward_id'])->first();
                                    $paymentWard = $wardObj ? $wardObj->name : null;
                                }
                            @endphp
                            @if($paymentWard)
                                <div>{{ __('messages.cart.ward_district_label') }} <span>{{ $paymentWard }}</span></div>
                            @endif
                            @if($paymentProvince)
                                <div>{{ __('messages.cart.province_city_label') }} <span>{{ $paymentProvince }}</span></div>
                            @endif
                            <div>Email: {{ $notes['payment_info']['email'] ?? '' }}<span></span></div>
                            <div>{{ __('messages.cart.phone_label') }} {{ $notes['payment_info']['phone'] ?? '' }}<span></span></div>
                        </div>
                    </div>
                    <div class="uk-width-large-1-2">
                        <h2 class="cart-heading"><span>{{ __('messages.mail_order.delivery_info') }}</span></h2>
                        <div class="checkout-box">
                            <div>{{ __('messages.cart.recipient_name_label') }} {{ $order->fullname }}<span></span></div>
                            @if($order->company)
                                <div>{{ __('messages.mail_order.company_organization') }}: {{ $order->company }}<span></span></div>
                            @endif
                            <div>{{ __('messages.cart.address_label') }} {{ $order->address }}<span></span></div>
                            @php
                                // Lấy thông tin từ shipping_info trong notes
                                $shippingInfo = $notes['shipping_info'] ?? null;
                                $shippingProvince = null;
                                $shippingWard = null;
                                
                                if ($shippingInfo) {
                                    // Ưu tiên lấy từ ward_name/province_name đã lưu trong notes
                                    if (isset($shippingInfo['province_name']) && !empty($shippingInfo['province_name'])) {
                                        $shippingProvince = $shippingInfo['province_name'];
                                    } elseif (isset($shippingInfo['province_id']) && !empty($shippingInfo['province_id'])) {
                                        $provinceObj = \App\Models\Province::where('code', $shippingInfo['province_id'])->first();
                                        $shippingProvince = $provinceObj ? $provinceObj->name : null;
                                    }
                                    
                                    if (isset($shippingInfo['ward_name']) && !empty($shippingInfo['ward_name'])) {
                                        $shippingWard = $shippingInfo['ward_name'];
                                    } elseif (isset($shippingInfo['ward_id']) && !empty($shippingInfo['ward_id'])) {
                                        $wardObj = \App\Models\Ward::where('code', $shippingInfo['ward_id'])->first();
                                        $shippingWard = $wardObj ? $wardObj->name : null;
                                    }
                                } else {
                                    // Fallback: lấy từ order nếu không có shipping_info
                                    if ($order->provinces && $order->provinces->first()) {
                                        $shippingProvince = $order->provinces->first()->name;
                                    }
                                    // Lấy ward_name từ order attribute (đã được set trong repository)
                                    $shippingWard = $order->ward_name ?? null;
                                }
                            @endphp
                            @if($shippingWard)
                                <div>{{ __('messages.cart.ward_district_label') }} <span>{{ $shippingWard }}</span></div>
                            @endif
                            @if($shippingProvince)
                                <div>{{ __('messages.cart.province_city_label') }} <span>{{ $shippingProvince }}</span></div>
                            @endif
                            <div>Email: {{ $order->email }}<span></span></div>
                            <div>{{ __('messages.cart.phone_label') }} {{ $order->phone }}<span></span></div>
                        </div>
                    </div>
                </div>
            @else
                <!-- Hiển thị thông tin chung (layout cũ) -->
                <h2 class="cart-heading"><span>{{ __('messages.cart.delivery_info_title') }}</span></h2>
                <div class="checkout-box">
                    <div>{{ __('messages.cart.recipient_name_label') }} {{ $order->fullname }}<span></span></div>
                    @if($order->company)
                        <div>Công ty/Cơ quan: {{ $order->company }}<span></span></div>
                    @endif
                    <div>Email: {{ $order->email }}<span></span></div>
                    <div>{{ __('messages.cart.address_label') }} {{ $order->address }}<span></span></div>
                    @php
                        $province = null;
                        $ward = null;
                        
                        // Lấy từ notes nếu có (cho order mới)
                        if (isset($notes['ward_name']) && !empty($notes['ward_name'])) {
                            $ward = $notes['ward_name'];
                        } elseif (isset($notes['ward_id']) && !empty($notes['ward_id'])) {
                            $wardObj = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                            $ward = $wardObj ? $wardObj->name : null;
                        } else {
                            // Fallback: lấy từ order attribute (đã được set trong repository)
                            $ward = $order->ward_name ?? null;
                        }
                        
                        // Lấy tỉnh từ order
                        if (isset($notes['province_name']) && !empty($notes['province_name'])) {
                            $province = $notes['province_name'];
                        } elseif ($order->provinces && $order->provinces->first()) {
                            $province = $order->provinces->first()->name;
                        } else {
                            $province = $order->province_name ?? null;
                        }
                    @endphp
                    @if($ward)
                        <div>{{ __('messages.cart.ward_district_label') }} <span>{{ $ward }}</span></div>
                    @endif
                    @if($province)
                        <div>{{ __('messages.cart.province_city_label') }} <span>{{ $province }}</span></div>
                    @endif
                    <div>{{ __('messages.cart.phone_label') }} {{ $order->phone }}<span></span></div>
                </div>
            @endif
            
            <div class="checkout-box" style="margin-top: 20px;">
                <div class="payment-method-info" style="background-color: #e7f3ff; padding: 10px; border-radius: 5px; border-left: 4px solid #007bff;">
                    <strong>💳 {{ __('messages.cart.payment_method_label') }}</strong> {{ array_column(__('payment.method'), 'title', 'name')[$order->method] ?? '-' }}
                </div>
                
                @if(!empty($order->description))
                    <div class="order-note-info" style="background-color: #fff3cd; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #ffc107;">
                        <strong>📝 Ghi chú thêm:</strong> <em>{{ $order->description }}</em>
                    </div>
                @endif
                
                @if($order->delivery_type)
                    @php
                        if ($order->delivery_type === 'express') {
                            $deliveryBgColor = '#fff3cd';
                            $deliveryBorderColor = '#ffc107';
                            $deliveryIcon = '🚀';
                            $deliveryText = __('messages.cart.express_delivery_full');
                            $deliveryClass = 'delivery-express';
                        } else {
                            $deliveryBgColor = '#d4edda';
                            $deliveryBorderColor = '#28a745';
                            $deliveryIcon = '🚚';
                            $deliveryText = __('messages.cart.standard_delivery_full');
                            $deliveryClass = 'delivery-standard';
                        }
                    @endphp
                    <div class="delivery-type-info {{ $deliveryClass }}" style="padding: 10px; border-radius: 5px; margin-top: 10px; background-color: {{ $deliveryBgColor }}; border-left: 3px solid {{ $deliveryBorderColor }};">
                        <strong>{{ $deliveryIcon }} {{ __('messages.cart.delivery_method_label') }}</strong> 
                        {{ $deliveryText }}
                        @if($order->delivery_type === 'express')
                            <br><small>{{ __('messages.cart.shipping_fee_label') }} +{{ number_format($order->shipping) }}đ</small>
                        @elseif($order->shipping > 0)
                            <br><small>{{ __('messages.cart.shipping_fee_label') }} +{{ number_format($order->shipping) }}đ</small>
                        @else
                            <br><small>{{ __('messages.cart.shipping_fee_free') }}</small>
                        @endif
                    </div>
                @endif
                
                @if($order->po_codes && is_array($order->po_codes) && count($order->po_codes) > 0)
                    <div class="po-codes-info" style="background-color: #e7f3ff; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #007bff;">
                        <strong>📋 {{ __('messages.cart.po_code_label') }}</strong>
                        <div style="margin-top: 8px;">
                            @foreach($order->po_codes as $poData)
                                <div style="display: inline-block; background: #fff; padding: 4px 8px; margin: 2px; border-radius: 4px; border: 1px solid #007bff; font-family: monospace; font-size: 12px;">
                                    {{ $poData['po_code'] }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @elseif($order->po_code)
                    <div class="po-code-info" style="background-color: #e7f3ff; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #007bff;">
                        <strong>📋 {{ __('messages.cart.po_code_label') }}</strong> {{ $order->po_code }}
                    </div>
                @endif
                
                <!-- Action Buttons -->
                <div style="text-align: center; padding: 5px 20px; margin-top: 5px; margin-bottom: 5px; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
                    <div class="discover-text"><a href="{{route('my-order.index.html') }}">{{ __('messages.mail_order.view_order') }}</a></div>
                    <div class="discover-text"><a href="{{ write_url('san-pham') }}">{{ __('messages.mail_order.explore_more_products') }}</a></div>
                </div>
                
                @if($order->vat_invoice)
                    <div class="vat-invoice-info" style="background-color: #d4edda; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #28a745;">
                        <strong>📄 {{ __('messages.cart.vat_invoice_label') }}</strong> {{ __('messages.cart.yes_label') }}
                        @if(isset($order->vat_invoice_deadline))
                            <br><small>{{ __('messages.cart.vat_invoice_deadline_label') }} {{ \Carbon\Carbon::parse($order->vat_invoice_deadline)->format('d/m/Y H:i') }}</small>
                        @endif
                    </div>
                @endif

                @if(isset($template))
                    @include($template)
                @endif
        </div>
        
        <!-- Chính sách hủy đơn hàng -->
        <div class="checkout-box" style="margin-top: 20px; border: 2px solid #dc3545; background-color: #fff5f5;">
            <h3 style="margin: 0 0 15px 0; color: #721c24; font-size: 16px; border-bottom: 2px solid #dc3545; padding-bottom: 8px;">
                ⚠️ {{ __('messages.cart.cancel_policy_title') }}
            </h3>
            <div style="font-size: 14px; line-height: 1.8; color: #333;">
                <p style="margin: 0 0 10px 0; font-weight: bold; color: #721c24;">📌 {{ __('messages.cart.cancel_policy_important_note') }}</p>
                <ul style="margin: 0 0 15px 0; padding-left: 20px;">
                    <li><strong>{{ __('messages.cart.cancel_policy_rule_1') }}</strong></li>
                    <li>{{ __('messages.cart.cancel_policy_rule_2') }}</li>
                    <li><strong style="color: #dc3545;">{{ __('messages.cart.cancel_policy_rule_3') }}</strong></li>
                    <li>{{ __('messages.cart.cancel_policy_rule_4') }}</li>
                </ul>
                <div style="margin-top: 15px; padding: 12px; background-color: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px;">
                    <strong style="color: #856404;">⏰ {{ __('messages.cart.cancel_policy_remaining_time') }}</strong><br>
                    <span style="font-size: 15px; color: #856404;">
                        {{ __('messages.cart.until_label') }} <strong>{{ \Carbon\Carbon::parse($order->created_at)->addHours(2)->format('H:i - d/m/Y') }}</strong>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.delivery-express {
    background-color: #fff3cd !important;
    border-left: 4px solid #ffc107 !important;
}

.delivery-standard {
    background-color: #d4edda !important;
    border-left: 4px solid #28a745 !important;
}
</style>

@endsection


