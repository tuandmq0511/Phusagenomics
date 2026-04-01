@extends('frontend.homepage.layout')
@section('content')
<style>
    .payment-qr-bank-grid {
        display: flex;
        align-items: stretch;
    }
    
    .payment-qr-bank-grid > div {
        display: flex;
        flex-direction: column;
    }
    
    .payment-qr-bank-grid .checkout-box {
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    
    .payment-qr-bank-grid .checkout-box > div {
        flex: 1;
    }
    
    .qr-code-container {
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    
    .qr-code-image-wrapper {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .qr-code-text {
        margin-top: auto;
        padding-top: 10px;
    }
</style>
<div class="cart-success main-content">
    <div class="panel-head">
        <h2 class="cart-heading"><span>💳 {{ __('messages.cart.payment_order_title') }}</span></h2>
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
        
        <!-- QR Code và Thông tin chuyển khoản -->
        <div class="uk-grid uk-grid-medium payment-qr-bank-grid" style="margin-bottom: 20px;">
            <div class="uk-width-large-1-2">
                <h2 class="cart-heading"><span>📱 {{ __('messages.cart.payment_qr_title') }}</span></h2>
                <div class="checkout-box qr-code-container" style="text-align: center; padding: 20px;">
                        @php
                            // Tính toán tổng thanh toán
                            $cartTotal = $order->cart['cartTotal'] ?? 0;
                            $cartSubtotal = $order->cart['cartSubtotal'] ?? ($cartTotal + ($order->promotion['discount'] ?? 0));
                            $discount = $order->promotion['discount'] ?? 0;
                            $shippingFee = (float) ($order->shipping ?? 0);
                            $vatAmount = (float) ($order->vat_amount ?? 0);
                            
                            if ($vatAmount > 0) {
                                if ($order->vat_rate !== null && $order->vat_rate > 0) {
                                    $vatRate = (float)$order->vat_rate;
                                } elseif ($vatAmount > 0 && $cartTotal > 0) {
                                    $vatRate = round(($vatAmount / ($cartTotal - $vatAmount)) * 100, 2);
                                } else {
                                    $vatRate = 10;
                                }
                                $totalPayment = ($cartTotal - $vatAmount) + $vatAmount + $shippingFee;
                            } else {
                                $vatRate = null;
                                $totalPayment = $cartTotal + $shippingFee;
                            }
                            
                            $qrUrl = null;
                            $transferContent = $order->fullname . ' thanh toan don hang #' . $order->code;
                            
                        if (config('bank_transfer.qr_code.enabled')) {
                            if (config('bank_transfer.qr_code.use_vietqr', false)) {
                                $qrUrl = \App\Helpers\PaymentQrCodeHelper::getDynamicVietQrUrlFromOrderInfo(
                                    ['code' => $order->code, 'created_at' => $order->created_at->format('d/m/Y H:i'), 'method' => $order->method],
                                    $totalPayment,
                                    $transferContent,
                                    300
                                );
                                
                                if (!$qrUrl) {
                                    $vietQrString = config('bank_transfer.qr_code.vietqr_string');
                                    if (!empty($vietQrString)) {
                                        $qrUrl = \App\Helpers\PaymentQrCodeHelper::getQrCodeUrlFromVietQrString($vietQrString, 300, 'svg');
                                    }
                                }
                            }
                            
                            if (!$qrUrl && config('bank_transfer.qr_code.use_api', false)) {
                                $qrContent = config('bank_transfer.bank_name') . "\n" . 
                                             config('bank_transfer.account_number') . "\n" . 
                                             config('bank_transfer.account_holder') . "\n" .
                                             "Số tiền: " . number_format($totalPayment) . "đ\n" .
                                             "Nội dung: " . $transferContent;
                                $qrUrl = config('bank_transfer.qr_code.api_url') . '?size=300x300&data=' . urlencode($qrContent);
                            }
                            
                            if (!$qrUrl) {
                                $qrImagePath = config('bank_transfer.qr_code.image_path', '/images/qr-payment.png');
                                if ($qrImagePath && file_exists(public_path($qrImagePath))) {
                                    $qrUrl = asset($qrImagePath);
                                }
                                }
                            }
                        @endphp
                        
                        @if($qrUrl)
                        <div class="qr-code-image-wrapper">
                            <img src="{{ $qrUrl }}" alt="QR Code" style="max-width: 250px; max-height: 250px; width: 100%; height: auto; border: 2px solid #e0e0e0; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1);">
                        </div>
                        <p class="qr-code-text" style="color: #666; font-size: 12px; margin: 0;">📱 {{ __('messages.cart.scan_qr_with_bank_app') }}</p>
                        @else
                            <div style="padding: 20px; color: #999;">
                                <p>{{ __('messages.cart.qr_not_available') }}</p>
                            </div>
                        @endif
                    </div>
                    </div>
            <div class="uk-width-large-1-2">
                <h2 class="cart-heading"><span>🏦 {{ __('messages.mail_order.bank_transfer_info') }}</span></h2>
                <div class="checkout-box" style="display: flex; flex-direction: column;">
                    <div style="padding: 15px; background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%); border-radius: 8px; flex: 1; display: flex; flex-direction: column;">
                        <div style="background: white; padding: 12px; border-radius: 6px; margin-bottom: 8px; flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid #f0f0f0;">
                                <span style="font-weight: 600; color: #555; font-size: 12px;">{{ __('messages.cart.bank_label') }}</span>
                                <span style="font-weight: 700; color: #2f5acf; font-size: 12px; display: flex; align-items: center; gap: 6px;">
                                <span id="bank-name">{{ config('bank_transfer.bank_name') }}</span>
                                    <button onclick="copyText('{{ config('bank_transfer.bank_name') }}')" style="background: #2f5acf; color: white; border: none; padding: 2px 6px; border-radius: 3px; cursor: pointer; font-size: 9px; font-weight: 600;">Copy</button>
                            </span>
                        </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid #f0f0f0;">
                                <span style="font-weight: 600; color: #555; font-size: 12px;">{{ __('messages.cart.account_number_label') }}</span>
                                <span style="font-weight: 700; color: #2f5acf; font-size: 12px; display: flex; align-items: center; gap: 6px;">
                                <span id="account-number">{{ config('bank_transfer.account_number') }}</span>
                                    <button onclick="copyText('{{ config('bank_transfer.account_number') }}')" style="background: #2f5acf; color: white; border: none; padding: 2px 6px; border-radius: 3px; cursor: pointer; font-size: 9px; font-weight: 600;">Copy</button>
                            </span>
                        </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid #f0f0f0;">
                                <span style="font-weight: 600; color: #555; font-size: 12px;">{{ __('messages.cart.account_holder_label') }}</span>
                                <span style="font-weight: 700; color: #2f5acf; font-size: 12px; display: flex; align-items: center; gap: 6px;">
                                <span id="account-holder">{{ config('bank_transfer.account_holder') }}</span>
                                    <button onclick="copyText('{{ config('bank_transfer.account_holder') }}')" style="background: #2f5acf; color: white; border: none; padding: 2px 6px; border-radius: 3px; cursor: pointer; font-size: 9px; font-weight: 600;">Copy</button>
                            </span>
                        </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid #f0f0f0;">
                                <span style="font-weight: 600; color: #555; font-size: 12px;">{{ __('messages.cart.transfer_content_label') }}</span>
                                <span style="font-weight: 700; color: #2f5acf; font-size: 12px; word-break: break-word; text-align: right; display: flex; align-items: center; gap: 6px; flex-direction: column; align-items: flex-end;">
                                <span id="transfer-content">{{ $transferContent }}</span>
                                    <button onclick="copyText('{{ $transferContent }}')" style="background: #2f5acf; color: white; border: none; padding: 2px 6px; border-radius: 3px; cursor: pointer; font-size: 9px; font-weight: 600; margin-top: 4px;">Copy</button>
                            </span>
                        </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0;">
                                <span style="font-weight: 600; color: #555; font-size: 12px;">{{ __('messages.cart.amount_label') }}</span>
                                <span style="font-weight: 700; color: #e74c3c; font-size: 15px; display: flex; align-items: center; gap: 6px;">
                                    <span id="transfer-amount">{{ number_format($totalPayment) }}đ</span>
                                    <button onclick="copyText('{{ number_format($totalPayment) }}đ')" style="background: #2f5acf; color: white; border: none; padding: 2px 6px; border-radius: 3px; cursor: pointer; font-size: 9px; font-weight: 600;">Copy</button>
                            </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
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
                            <td><strong>{{ $order->promotion['code'] ?? '' }}</strong></td>
                        </tr>
                        @php
                            $cartTotal = $order->cart['cartTotal'] ?? 0;
                            $cartSubtotal = $order->cart['cartSubtotal'] ?? ($cartTotal + ($order->promotion['discount'] ?? 0));
                            $discount = $order->promotion['discount'] ?? 0;
                            $shippingFee = (float) ($order->shipping ?? 0);
                            $vatAmount = (float) ($order->vat_amount ?? 0);
                            
                            if ($vatAmount > 0) {
                                if ($order->vat_rate !== null && $order->vat_rate > 0) {
                                    $vatRate = (float)$order->vat_rate;
                                } elseif ($vatAmount > 0 && $cartTotal > 0) {
                                    $vatRate = round(($vatAmount / ($cartTotal - $vatAmount)) * 100, 2);
                                } else {
                                    $vatRate = 10;
                                }
                                $totalPayment = ($cartTotal - $vatAmount) + $vatAmount + $shippingFee;
                            } else {
                                $vatRate = null;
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
                            $shippingInfo = $notes['shipping_info'] ?? null;
                            $shippingProvince = null;
                            $shippingWard = null;
                            
                            if ($shippingInfo) {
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
                                if ($order->provinces && $order->provinces->first()) {
                                    $shippingProvince = $order->provinces->first()->name;
                                }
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
                    
                    if (isset($notes['ward_name']) && !empty($notes['ward_name'])) {
                        $ward = $notes['ward_name'];
                    } elseif (isset($notes['ward_id']) && !empty($notes['ward_id'])) {
                        $wardObj = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                        $ward = $wardObj ? $wardObj->name : null;
                    } else {
                        $ward = $order->ward_name ?? null;
                    }
                    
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
                    } else {
                        $deliveryBgColor = '#d4edda';
                        $deliveryBorderColor = '#28a745';
                        $deliveryIcon = '🚚';
                        $deliveryText = __('messages.cart.standard_delivery_full');
                    }
                            @endphp
                <div style="padding: 10px; border-radius: 5px; margin-top: 10px; background-color: {{ $deliveryBgColor }}; border-left: 3px solid {{ $deliveryBorderColor }};">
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
                <div style="background-color: #e7f3ff; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #007bff;">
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
                <div style="background-color: #e7f3ff; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #007bff;">
                    <strong>📋 {{ __('messages.cart.po_code_label') }}</strong> {{ $order->po_code }}
                                </div>
                            @endif
            
            <!-- Action Buttons -->
            <div style="text-align: center; padding: 5px 20px; margin-top: 5px; margin-bottom: 5px; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
                <div class="discover-text"><a href="{{route('my-order.index.html') }}">{{ __('messages.mail_order.view_order') }}</a></div>
                <div class="discover-text"><a href="{{ write_url('san-pham') }}">{{ __('messages.mail_order.explore_more_products') }}</a></div>
            </div>
            
            @if($order->vat_invoice)
                <div style="background-color: #d4edda; padding: 10px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #28a745;">
                    <strong>📄 Xuất hóa đơn VAT:</strong> Có
                    @if(isset($order->vat_invoice_deadline))
                        <br><small>Thời hạn xuất hóa đơn: {{ \Carbon\Carbon::parse($order->vat_invoice_deadline)->format('d/m/Y H:i') }}</small>
                    @endif
            </div>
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
        
        <!-- Lưu ý quan trọng -->
        <div class="checkout-box" style="margin-top: 20px; background-color: #fff3cd; border-left: 4px solid #ffc107;">
            <h4 style="color: #856404; margin: 0 0 10px 0; font-size: 14px;">⚠️ {{ __('messages.cart.important_notes_title') }}</h4>
            <ul style="margin: 0; padding-left: 18px; color: #856404;">
                <li style="margin-bottom: 5px; line-height: 1.5; font-size: 12px;">{!! __('messages.cart.important_note_line_1') !!}</li>
                <li style="margin-bottom: 5px; line-height: 1.5; font-size: 12px;">{{ __('messages.cart.important_note_line_2') }}</li>
                <li style="margin-bottom: 5px; line-height: 1.5; font-size: 12px;">{{ __('messages.cart.important_note_line_3') }}</li>
                <li style="margin-bottom: 5px; line-height: 1.5; font-size: 12px;">{{ __('messages.cart.support_contact_label') }} <strong>{{ config('bank_transfer.hotline') }}</strong> | <strong>{{ config('bank_transfer.support_email') }}</strong></li>
            </ul>
            </div>
        </div>
    </div>
    
    <script>
        const paymentI18n = {
            copied: @json(__('messages.cart.copied_prefix')),
            copyFailedManual: @json(__('messages.cart.copy_failed_manual')),
            paymentSuccessTitle: @json(__('messages.cart.payment_success_title')),
            paymentSuccessSub: @json(__('messages.cart.payment_success_sub')),
            redirectingOrderConfirm: @json(__('messages.cart.redirecting_order_confirm')),
        };
        function copyText(text) {
            navigator.clipboard.writeText(text).then(function() {
            alert(paymentI18n.copied + text);
            }).catch(function(err) {
                console.error('Copy failed:', err);
                const textArea = document.createElement("textarea");
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    document.execCommand('copy');
                alert(paymentI18n.copied + text);
                } catch(err) {
                alert(paymentI18n.copyFailedManual);
                }
                document.body.removeChild(textArea);
            });
        }

        // Tự động kiểm tra xem thanh toán đã được xác nhận chưa (SePay webhook)
        (function () {
            var statusUrl = '{{ route("cart.payment.status", $order->id) }}';
            var pollCount = 0;
            var maxPolls = 144; // 12 phút (144 * 5s)
            var pollTimer = null;

            function showConfirmedOverlay(redirectUrl) {
                var style = document.createElement('style');
                style.textContent =
                    '@keyframes psOverlayFadeIn{from{opacity:0}to{opacity:1}}' +
                    '@keyframes psCardSlideUp{from{opacity:0;transform:translateY(30px) scale(0.95)}to{opacity:1;transform:translateY(0) scale(1)}}' +
                    '@keyframes psCheckDraw{0%{stroke-dashoffset:100}100%{stroke-dashoffset:0}}' +
                    '@keyframes psCirclePop{0%{transform:scale(0)}60%{transform:scale(1.15)}100%{transform:scale(1)}}' +
                    '@keyframes psProgressBar{from{width:0}to{width:100%}}' +
                    '.ps-overlay{position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);z-index:99999;display:flex;align-items:center;justify-content:center;animation:psOverlayFadeIn .3s ease}' +
                    '.ps-card{background:#fff;border-radius:20px;padding:44px 40px 36px;text-align:center;max-width:360px;width:90%;box-shadow:0 24px 60px rgba(0,0,0,0.18);animation:psCardSlideUp .4s cubic-bezier(.34,1.56,.64,1) .1s both}' +
                    '.ps-icon-wrap{width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,#22c55e,#16a34a);margin:0 auto 20px;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 24px rgba(34,197,94,.35);animation:psCirclePop .5s cubic-bezier(.34,1.56,.64,1) .2s both}' +
                    '.ps-checkmark{width:40px;height:40px;stroke:#fff;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:100;stroke-dashoffset:100;animation:psCheckDraw .5s ease .55s forwards}' +
                    '.ps-title{font-size:22px;font-weight:700;color:#15803d;margin:0 0 8px}' +
                    '.ps-sub{font-size:14px;color:#64748b;margin:0 0 24px;line-height:1.6}' +
                    '.ps-progress-track{height:4px;background:#e2e8f0;border-radius:99px;overflow:hidden;margin-bottom:10px}' +
                    '.ps-progress-bar{height:100%;background:linear-gradient(90deg,#22c55e,#16a34a);border-radius:99px;animation:psProgressBar 2s linear forwards}' +
                    '.ps-redirect-note{font-size:12px;color:#94a3b8}';
                document.head.appendChild(style);

                var overlay = document.createElement('div');
                overlay.className = 'ps-overlay';
                overlay.innerHTML =
                    '<div class="ps-card">' +
                        '<div class="ps-icon-wrap">' +
                            '<svg class="ps-checkmark" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>' +
                        '</div>' +
                        '<p class="ps-title">' + paymentI18n.paymentSuccessTitle + '</p>' +
                        '<p class="ps-sub">' + paymentI18n.paymentSuccessSub + '</p>' +
                        '<div class="ps-progress-track"><div class="ps-progress-bar"></div></div>' +
                        '<p class="ps-redirect-note">' + paymentI18n.redirectingOrderConfirm + '</p>' +
                    '</div>';
                document.body.appendChild(overlay);

                setTimeout(function () {
                    window.location.href = redirectUrl;
                }, 2200);
            }

            function poll() {
                pollCount++;
                if (pollCount > maxPolls) {
                    clearInterval(pollTimer);
                    return;
                }
                fetch(statusUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.confirmed && data.redirect_url) {
                        clearInterval(pollTimer);
                        showConfirmedOverlay(data.redirect_url);
                    }
                })
                .catch(function () { /* bỏ qua lỗi mạng, thử lại sau */ });
            }

            // Bắt đầu polling sau 10 giây (chờ khách chuyển khoản xong)
            setTimeout(function () {
                pollTimer = setInterval(poll, 5000);
            }, 10000);
        })();
    </script>
    
@endsection
