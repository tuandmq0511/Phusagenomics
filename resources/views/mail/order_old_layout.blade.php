<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
        <style type="text/css">
            body {
                margin: 0;
                padding: 0;
                font-family: 'Segoe UI', Arial, sans-serif;
                background: #f5f7fa;
            }
            .cart-success{
                max-width: 800px;
                margin: 0 auto;
                background: #fff;
            }
            
            /* Header */
            .header { 
                padding: 20px; 
                border-bottom: 2px solid #e8ecef; 
            }
            .header-content {
                display: table;
                width: 100%;
            }
            .header-logo {
                display: table-cell;
                width: 200px;
                vertical-align: middle;
            }
            .header-logo img {
                max-width: 180px;
                height: auto;
            }
            .header-info {
                display: table-cell;
                vertical-align: middle;
                text-align: right;
            }
            .header-info h2 {
                margin: 0 0 8px 0;
                font-size: 16px;
                font-weight: 700;
                color: #2c3e50;
            }
            .header-info p {
                margin: 4px 0;
                font-size: 12px;
                color: #555;
            }
            
            /* Title Section */
            .title-section {
                padding: 20px;
                background: #f8f9fa;
                border-bottom: 1px solid #e8ecef;
            }
            .title-section h1 {
                margin: 0 0 10px 0;
                font-size: 18px;
                font-weight: 700;
                color: #2c3e50;
                text-align: center;
            }
            
            /* Footer */
            .footer {
                padding: 20px;
                background: #2c3e50;
                color: #fff;
                font-size: 12px;
            }
            .footer h3 {
                margin: 0 0 10px;
                font-size: 14px;
                font-weight: 700;
            }
            .footer p {
                margin: 4px 0;
                line-height: 1.6;
            }
            .footer a {
                color: #fff;
                text-decoration: none;
            }
            .cart-success .cart-heading{
                text-align: center;
                margin-bottom:30px;
            }
            .cart-success .cart-heading > span{
                text-transform: uppercase;
                font-weight: 700;
            }
            .discover-text{
                text-align: center;
            }
            .checkout-box{
                border:2px solid #2f5acf;
                padding:15px 40px;
                margin-bottom: 20px;
            }
            .status-chip{
                display: inline-block;
                padding: 4px 10px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 500;
                color: #fff;
            }
            .status-chip.status-new{background-color:#3b82f6;}
            .status-chip.status-awaiting_payment{background-color:#9b59b6;}
            .status-chip.status-processing{background-color:#f39c12;}
            .status-chip.status-shipping{background-color:#2ecc71;}
            .status-chip.status-completed{background-color:#27ae60;}
            .status-chip.status-cancelled{background-color:#e74c3c;}
            .cart-success .panel-body{
                margin-bottom:40px;
            }
            .checkout-box-head{
                margin-bottom:30px;
            }
            .checkout-box-head .order-title{
                border:2px solid #000;
                padding:10px 15px;
                font-weight: 700;
                font-size:16px;
                text-align: center;
            }
            .checkout-box-head .order-date{
                font-size:16px;
                font-weight: bold;
                text-align: center;
                padding: 10px 0;
            }
            .cart-success .table{
                width:100%;
                border-collapse: collapse;
                border-spacing: 0;
                background: transparent;
            }
            .cart-success .table thead{
                background-color: #2f5acf !important;
            }
            .cart-success .table thead>tr{
                border-spacing: 0;
                margin: 0;
                padding: 0;
                background-color: #2f5acf !important;
            }
            .cart-success .table thead>tr th{
                color:#fff;
                background-color: #2f5acf !important;
                font-weight: 500;
                font-size:14px;
                vertical-align: middle;
                text-align: center;
                border: none !important;
                padding:12px 15px;
                margin:0;
                border-spacing: 0;
            }
            .cart-success .table tbody{
                background: #d9d9d9;
            }
            .cart-success tbody tr td{
                padding:12px 15px;
                vertical-align: middle;
                font-size: 14px;
                color:#000;
                border-bottom:1px solid #ccc;
            }
            .cart-success tfoot{
                background: #fff;
            }
            .cart-success tfoot tr td{
                padding:8px;
            }
            .cart-success .table td:last-child{
                text-align: right;
            }
            .total_payment{
                font-weight: bold;
                font-size:24px;
            }
            .panel-foot .checkout-box div{
                margin-bottom:10px;
                font-weight: 500;
                font-size: 14px;
            }
            .uk-text-left{
                text-align: left;
            }
            .uk-text-right{
                text-align: right;
            }
            .uk-text-center{
                text-align: center;
            }
            .vat-box {
                border: 2px solid #ffc107;
                background-color: #fff9e6;
                padding: 15px 20px;
                margin-bottom: 20px;
            }
            .vat-note {
                background-color: #fff3cd;
                border-left: 3px solid #ffc107;
                padding: 10px;
                margin-top: 10px;
            }
        </style>
        <!--[if mso]>
        <style type="text/css">
            table {border-collapse: collapse;}
            .checkout-box {border-radius: 0 !important;}
        </style>
        <![endif]-->
    </head>
    <body style="margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; background: #f5f7fa;">
        <div class="cart-success" style="max-width: 800px; margin: 0 auto; background: #fff;">
            {{-- HEADER --}}
            <!--[if mso]>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td style="padding: 20px; border-bottom: 2px solid #e8ecef;">
            <![endif]-->
            <div class="header" style="padding: 20px; border-bottom: 2px solid #e8ecef;">
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td width="200" valign="middle" style="padding-right: 15px;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%;">
                    <tr>
                        <td width="200" valign="middle" style="padding-right: 15px; vertical-align: middle;">
                            @php
                                $logoPath = isset($logoPath) ? $logoPath : null;
                                $logoSrc = isset($logoSrc) ? $logoSrc : null;
                            @endphp
                            @if($logoPath && file_exists($logoPath))
                                <img src="{{ $message->embed($logoPath) }}" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            @elseif($logoSrc && strpos($logoSrc, 'data:') === 0)
                                <img src="{{ $logoSrc }}" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            @else
                                @php
                                    $logoPathConfig = config('apps.general.homepage_logo', '/userfiles/image/logo/PHUSA.png');
                                    $logoUrl = asset($logoPathConfig);
                                @endphp
                                <img src="{{ $logoUrl }}" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            @endif
                        </td>
                        <td valign="middle" align="right" style="vertical-align: middle; text-align: right;">
                            <h2 style="margin: 0 0 8px 0; font-size: 16px; font-weight: 700; color: #2c3e50;">{{ config('apps.general.homepage_company', 'CÔNG TY CỔ PHẦN PHÙ SA GENOMICS') }}</h2>
                            <p style="margin: 4px 0; font-size: 12px; color: #555;">{{ config('apps.general.contact_address', 'K1.15-16, Võ Nguyên Giáp, phường Phú Thứ, quận Cái Răng, TP. Cần Thơ') }}</p>
                            <p style="margin: 4px 0; font-size: 12px; color: #555;"><strong>MST:</strong> 1801727039</p>
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
            </div>
            <!--[if mso]>
                    </td>
                </tr>
            </table>
            <![endif]-->

            {{-- TITLE SECTION --}}
            <div class="title-section" style="padding: 20px; background: #f8f9fa; border-bottom: 1px solid #e8ecef;">
                <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">📧 {{ __('messages.mail_order.order_info') }}</h1>
                <p style="margin: 4px 0; font-size: 14px; color: #555; text-align: center;">{{ __('messages.mail_order.order') }} #{{ $data['order']->code ?? $data['order']->id }} - {{ convertDateTime($data['order']->created_at) }}</p>
            </div>

            <div class="panel-body" style="padding: 20px;">
                <div class="checkout-box">
                    <div class="checkout-box-head">
                        <div class="uk-grid uk-grid-medium uk-flex uk-flex-middle">
                            <div class="uk-width-large-1-3"></div>
                            <div class="uk-width-large-1-3">
                                <div class="order-title uk-text-center">{{ __('messages.mail_order.order') }} #{{ $data['order']->code ?? $data['order']->id }}</div>
                            </div>
                            <div class="uk-width-large-1-3">
                                <div class="order-date">{{ convertDateTime($data['order']->created_at); }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="checkout-box-body">
                        <table class="table" cellpadding="0" cellspacing="0" border="0" style="width:100%; border-collapse: collapse; border-spacing: 0; background: transparent;">
                            <thead style="background-color: #2f5acf !important;">
                                <tr style="background-color: #2f5acf !important; margin: 0; padding: 0;">
                                    <th class="uk-text-left" style="color:#fff !important; background-color: #2f5acf !important; font-weight: 500; font-size:14px; vertical-align: middle; text-align: left; border: none !important; padding:12px 15px; margin:0;">{{ __('messages.mail_order.product_name') }}</th>
                                    <th class="uk-text-center" style="color:#fff !important; background-color: #2f5acf !important; font-weight: 500; font-size:14px; vertical-align: middle; text-align: center; border: none !important; padding:12px 15px; margin:0;">{{ __('messages.mail_order.quantity') }}</th>
                                    <th class="uk-text-right" style="color:#fff !important; background-color: #2f5acf !important; font-weight: 500; font-size:14px; vertical-align: middle; text-align: right; border: none !important; padding:12px 15px; margin:0;">{{ __('messages.mail_order.sale_price') }}</th>
                                    <th class="uk-text-right" style="color:#fff !important; background-color: #2f5acf !important; font-weight: 500; font-size:14px; vertical-align: middle; text-align: right; border: none !important; padding:12px 15px; margin:0;">{{ __('messages.mail_order.subtotal') }}</th>
                                    <th class="uk-text-center" style="color:#fff !important; background-color: #2f5acf !important; font-weight: 500; font-size:14px; vertical-align: middle; text-align: center; border: none !important; padding:12px 15px; margin:0;">{{ __('messages.mail_order.order_file') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['carts'] as $key => $val)
                                @php
                                    $name = $val->name;
                                    $qty = $val->qty;
                                    $price = convert_price($val->price, true);
                                    $priceOriginal = convert_price($val->priceOriginal, true);
                                    $subtotal = convert_price($val->price * $qty, true);
                                @endphp
                                <tr>
                                    <td class="uk-text-left">{{ $name }}</td>
                                    <td class="uk-text-center">{{ $qty }}</td>
                                    <td class="uk-text-right">{{ $price }}đ</td>
                                    <td class="uk-text-right"><strong>{{ $subtotal }}đ</strong></td>
                                    <td class="uk-text-center">
                                        @if(isset($val->options['oligo_sequences']) && is_array($val->options['oligo_sequences']))
                                            @php
                                                $productKey = $val->productKey ?? $key;
                                            @endphp
                                            <a href="{{ route('my-order.oligo-detail', ['code' => $data['order']->code, 'productKey' => $productKey]) }}" 
                                               style="display: inline-block; padding: 6px 12px; background-color: #2f5acf; color: white; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: 500; transition: background-color 0.2s;">
                                                📄 Xem tệp ({{ count($val->options['oligo_sequences']) }})
                                            </a>
                                        @else
                                            <span style="color: #999;">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4">{{ __('messages.mail_order.discount_code') }}</td>
                                    <td><strong>{{ $data['cartPromotion']['selectedPromotion']->code ?? '-' }}</strong></td>
                                    <td></td>
                                </tr>
                                @php
                                    $order = $data['order'];
                                    $cartTotal = $order->cart['cartTotal'] ?? 0; // Tổng sau giảm giá (đã bao gồm VAT)
                                    $cartSubtotal = $order->cart['cartSubtotal'] ?? ($cartTotal + ($order->promotion['discount'] ?? 0)); // Tổng trước giảm giá (đã bao gồm VAT)
                                    $discount = $order->promotion['discount'] ?? 0;
                                    $shippingFee = (float) ($order->shipping ?? 0);
                                    $vatAmount = (float) ($order->vat_amount ?? 0);
                                    
                                    // ✅ Logic mới: Giá sản phẩm đã bao gồm VAT
                                    // Chỉ hiển thị VAT như một dòng riêng nếu đơn hàng cũ có vat_amount > 0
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
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="4">{{ __('messages.mail_order.total_promotion_value') }}</td>
                                    <td><strong>-{{ convert_price($discount, true) }}đ</strong></td>
                                    <td></td>
                                </tr>
                                @if($vatAmount > 0)
                                <tr>
                                    <td colspan="4">VAT ({{ $vatRate }}%):</td>
                                    <td><strong>{{ convert_price($vatAmount, true) }}đ</strong></td>
                                    <td></td>
                                </tr>
                                @endif
                                <tr>
                                    <td colspan="4">{{ __('messages.mail_order.shipping_fee') }}</td>
                                    <td><strong>{{ convert_price($shippingFee, true) }}đ</strong></td>
                                    <td></td>
                                </tr>
                                <tr class="total_payment">
                                    <td colspan="4"><span>{{ __('messages.mail_order.total_payment') }}</span></td>
                                    <td><strong>{{ convert_price($totalPayment, true) }}đ</strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            
            @php
                $notes = is_array($data['order']->notes) ? $data['order']->notes : (is_string($data['order']->notes) ? json_decode($data['order']->notes, true) : []);
                $hasDifferentShipping = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                $paymentInfo = $notes['payment_info'] ?? null;
                // Chỉ hiển thị phần VAT khi người dùng đã check vào checkbox "Tôi cần xuất hóa đơn VAT"
                $hasVatInvoice = !empty($data['order']->vat_invoice);
            @endphp

            {{-- Layout ngang cho thông tin người đặt hàng, người nhận hàng và VAT trong 1 khung --}}
            <div class="panel-foot">
                <h2 class="cart-heading"><span>📋 Thông tin đơn hàng</span></h2>
                
                {{-- 1 khung duy nhất chứa 3 phần nội dung --}}
                <div class="checkout-box" style="border:2px solid #2f5acf; padding: 20px 40px; margin-bottom: 20px;">
                    <!--[if mso]>
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td width="{{ $hasVatInvoice ? '33.33%' : '50%' }}" valign="top" style="padding: 10px;">
                    <![endif]-->
                    <table width="100%" cellpadding="0" cellspacing="15" border="0" style="width: 100%; border-collapse: separate; border-spacing: 15px; table-layout: fixed;">
                        <tr>
                            {{-- Cột 1: Thông tin người đặt hàng --}}
                            <td width="{{ $hasVatInvoice ? '33.33%' : '50%' }}" valign="top" style="width: {{ $hasVatInvoice ? '33.33%' : '50%' }}; padding: 10px; vertical-align: top;">
                                <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #2f5acf; padding: 0; line-height: 1.5;">
                                    👤 Thông tin người đặt hàng
                                </h3>
                                <div style="border-bottom: 2px solid #2f5acf; margin-bottom: 15px; width: 100%;"></div>
                                @php
                                    // Xác định thông tin người đặt hàng
                                        if ($hasDifferentShipping && $paymentInfo) {
                                            $payerFullname = $paymentInfo['fullname'] ?? '';
                                            $payerPhone = $paymentInfo['phone'] ?? '';
                                            $payerEmail = $paymentInfo['email'] ?? '';
                                            $payerAddress = $paymentInfo['address'] ?? '';
                                            $payerCompany = $paymentInfo['company'] ?? '';
                                            
                                            // Lấy ward và province với fallback
                                            $payerWard = $paymentInfo['ward_name'] ?? null;
                                            $payerProvince = $paymentInfo['province_name'] ?? null;
                                            if (!$payerWard && isset($paymentInfo['ward_id']) && !empty($paymentInfo['ward_id'])) {
                                                $wardObj = \App\Models\Ward::where('code', $paymentInfo['ward_id'])->first();
                                                $payerWard = $wardObj ? $wardObj->name : null;
                                            }
                                            if (!$payerProvince && isset($paymentInfo['province_id']) && !empty($paymentInfo['province_id'])) {
                                                $provinceObj = \App\Models\Province::where('code', $paymentInfo['province_id'])->first();
                                                $payerProvince = $provinceObj ? $provinceObj->name : null;
                                            }
                                        } else {
                                            // Nếu không có địa chỉ khác, người đặt = người nhận
                                            $payerFullname = $data['order']->fullname;
                                            $payerPhone = $data['order']->phone;
                                            $payerEmail = $data['order']->email;
                                            $payerAddress = $data['order']->address;
                                            $payerCompany = $data['order']->company ?? '';
                                            
                                            $payerWard = $notes['ward_name'] ?? $data['order']->ward_name ?? null;
                                            $payerProvince = $notes['province_name'] ?? $data['order']->province_name ?? null;
                                            if (!$payerWard && isset($notes['ward_id']) && !empty($notes['ward_id'])) {
                                                $wardObj = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                                                $payerWard = $wardObj ? $wardObj->name : null;
                                            }
                                            if (!$payerProvince && isset($notes['province_id']) && !empty($notes['province_id'])) {
                                                $provinceObj = \App\Models\Province::where('code', $notes['province_id'])->first();
                                                $payerProvince = $provinceObj ? $provinceObj->name : null;
                                            }
                                        }
                                @endphp
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Họ và tên:</strong> {{ $payerFullname }}</div>
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Số điện thoại:</strong> {{ $payerPhone }}</div>
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Email:</strong> {{ $payerEmail }}</div>
                                @php
                                    $payerAddressParts = array_filter([$payerAddress, $payerWard, $payerProvince]);
                                    $payerFullAddress = implode(', ', $payerAddressParts);
                                @endphp
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Địa chỉ:</strong> {{ $payerFullAddress }}</div>
                                @if(!empty($payerCompany))
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Công ty:</strong> {{ $payerCompany }}</div>
                                @else
                                <div style="margin-bottom: 8px; font-size: 13px; visibility: hidden;">&nbsp;</div>
                                @endif
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Hình thức thanh toán:</strong> {{ array_column(__('payment.method'), 'title', 'name')[$data['order']->method] ?? '-' }}</div>
                                
                                {{-- Trạng thái đơn hàng --}}
                                @php
                                    $orderStatusInfo = \App\Helpers\OrderHelper::getOrderStatus($data['order'], 'frontend');
                                    $statusText = $orderStatusInfo['text'] ?? 'Mới đặt';
                                    $orderStatus = $orderStatusInfo['status'] ?? 'new';
                                    if($orderStatus === 'awaiting_payment') {
                                        $statusText = 'Chờ xác nhận thanh toán';
                                    }
                                @endphp
                                @php
                                    $statusClassMap = [
                                        'new' => 'status-new',
                                        'awaiting_payment' => 'status-awaiting_payment',
                                        'processing' => 'status-processing',
                                        'shipping' => 'status-shipping',
                                        'completed' => 'status-completed',
                                        'cancelled' => 'status-cancelled',
                                    ];
                                    $statusClass = $statusClassMap[$orderStatus] ?? 'status-new';
                                @endphp
                                <div style="margin-bottom: 8px; font-size: 13px;">
                                    <strong>Trạng thái:</strong> 
                                    <span class="status-chip {{ $statusClass }}">
                                        {{ $statusText }}
                                    </span>
                                </div>
                                
                                {{-- Thông báo đặc biệt cho đơn hàng online chờ thanh toán --}}
                                @if($data['order']->method === 'online' && $data['order']->payment === 'unpaid' && $data['order']->confirm === 'pending')
                                <div style="margin-top: 12px; padding: 10px; background-color: #fff3cd; border-left: 4px solid #f39c12; font-size: 13px; line-height: 1.6;">
                                    <strong style="color: #856404;">⚠️ Lưu ý:</strong><br>
                                    <span style="color: #856404;">Đơn hàng của bạn đang chờ xác nhận thanh toán. Chúng tôi sẽ xử lý đơn hàng sau khi xác nhận thanh toán thành công.</span>
                                </div>
                                @endif
                                
                                {{-- Spacer để cân bằng chiều cao với cột khác --}}
                                <div style="min-height: 10px;"></div>
                            </td>
                            <!--[if mso]>
                            </td>
                            <td width="{{ $hasVatInvoice ? '33.33%' : '50%' }}" valign="top" style="padding: 10px;">
                            <![endif]-->
                            {{-- Cột 2: Thông tin người nhận hàng --}}
                            <td width="{{ $hasVatInvoice ? '33.33%' : '50%' }}" valign="top" style="width: {{ $hasVatInvoice ? '33.33%' : '50%' }}; padding: 10px; vertical-align: top;">
                                <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #2f5acf; padding: 0; line-height: 1.5;">
                                    📦 Thông tin người nhận hàng
                                </h3>
                                <div style="border-bottom: 2px solid #2f5acf; margin-bottom: 15px; width: 100%;"></div>
                                @php
                                    // Lấy ward_name và province_name cho phần nhận hàng với fallback
                                        $shippingWard = null;
                                        $shippingProvince = null;
                                        
                                        if ($hasDifferentShipping) {
                                            $shippingInfo = $notes['shipping_info'] ?? null;
                                            if ($shippingInfo) {
                                                $shippingWard = $shippingInfo['ward_name'] ?? null;
                                                $shippingProvince = $shippingInfo['province_name'] ?? null;
                                                
                                                // Fallback: lấy từ ward_id nếu ward_name không có
                                                if (!$shippingWard && isset($shippingInfo['ward_id']) && !empty($shippingInfo['ward_id'])) {
                                                    $wardObj = \App\Models\Ward::where('code', $shippingInfo['ward_id'])->first();
                                                    $shippingWard = $wardObj ? $wardObj->name : null;
                                                }
                                                
                                                if (!$shippingProvince && isset($shippingInfo['province_id']) && !empty($shippingInfo['province_id'])) {
                                                    $provinceObj = \App\Models\Province::where('code', $shippingInfo['province_id'])->first();
                                                    $shippingProvince = $provinceObj ? $provinceObj->name : null;
                                                }
                                            }
                                        } else {
                                            // Layout 1 cột: lấy từ notes root hoặc order attribute
                                            $shippingWard = $notes['ward_name'] ?? $data['order']->ward_name ?? null;
                                            $shippingProvince = $notes['province_name'] ?? $data['order']->province_name ?? null;
                                            
                                            // Fallback: lấy từ ward_id trong notes nếu ward_name không có
                                            if (!$shippingWard && isset($notes['ward_id']) && !empty($notes['ward_id'])) {
                                                $wardObj = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                                                $shippingWard = $wardObj ? $wardObj->name : null;
                                            }
                                            
                                            if (!$shippingProvince && isset($notes['province_id']) && !empty($notes['province_id'])) {
                                                $provinceObj = \App\Models\Province::where('code', $notes['province_id'])->first();
                                                $shippingProvince = $provinceObj ? $provinceObj->name : null;
                                            }
                                        }
                                @endphp
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Họ và tên:</strong> {{ $data['order']->fullname }}</div>
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Số điện thoại:</strong> {{ $data['order']->phone }}</div>
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Email:</strong> {{ $data['order']->email }}</div>
                                @php
                                    $shippingAddressParts = array_filter([$data['order']->address, $shippingWard, $shippingProvince]);
                                    $shippingFullAddress = implode(', ', $shippingAddressParts);
                                @endphp
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Địa chỉ:</strong> {{ $shippingFullAddress }}</div>
                                @if(!empty($data['order']->company))
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Công ty:</strong> {{ $data['order']->company }}</div>
                                @endif
                            </td>

                            {{-- Cột 3: Thông tin xuất hóa đơn VAT - Chỉ hiển thị khi người dùng đã check checkbox --}}
                            @if($hasVatInvoice)
                            <!--[if mso]>
                            </td>
                            <td width="33.33%" valign="top" style="padding: 10px;">
                            <![endif]-->
                            <td width="33.33%" valign="top" style="width: 33.33%; padding: 10px; vertical-align: top;">
                                <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #856404; padding: 0; line-height: 1.5;">
                                    🧾 Thông tin xuất hóa đơn VAT
                                </h3>
                                <div style="border-bottom: 2px solid #ffc107; margin-bottom: 15px; width: 100%;"></div>
                                @if(!empty($data['order']->tax_company_name))
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Tên đăng ký thuế:</strong> {{ $data['order']->tax_company_name }}</div>
                                @endif
                                @if(!empty($data['order']->tax_code))
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Mã số thuế:</strong> {{ $data['order']->tax_code }}</div>
                                @endif
                                @if(!empty($data['order']->tax_address))
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Địa chỉ xuất hóa đơn:</strong> {{ $data['order']->tax_address }}</div>
                                @endif
                                @if($data['order']->vat_invoice_deadline)
                                <div style="margin-bottom: 8px; font-size: 13px;"><strong>Hạn xuất hóa đơn:</strong> {{ $data['order']->vat_invoice_deadline->format('d/m/Y') }}</div>
                                @endif
                                <div style="margin-top: 12px; background-color: #fff3cd; border-left: 3px solid #ffc107; padding: 10px;">
                                    <p style="margin: 0; font-size: 12px; color: #856404;">
                                        <strong>📌 Lưu ý:</strong> Hóa đơn VAT sẽ được xuất và gửi đến bạn trong thời hạn trên.
                                    </p>
                                </div>
                                {{-- Spacer để cân bằng chiều cao --}}
                                <div style="min-height: 30px;"></div>
                            </td>
                            <!--[if mso]>
                            </td>
                            <![endif]-->
                            @endif
                        </tr>
                    </table>
                    <!--[if mso]>
                            </td>
                        </tr>
                    </table>
                    <![endif]-->
                </div>
            </div>

            {{-- Chính sách hủy đơn hàng --}}
            <div class="panel-foot">
                <h2 class="cart-heading"><span>⚠️ Chính sách hủy đơn hàng</span></h2>
                <div class="checkout-box" style="border: 2px solid #dc3545; background-color: #fff5f5;">
                    <div style="font-size: 14px; font-weight: 500; color: #721c24; margin-bottom: 15px;">
                        <strong style="font-size: 16px;">📌 LƯU Ý QUAN TRỌNG VỀ HỦY ĐƠN HÀNG:</strong>
                    </div>
                    <div style="font-size: 14px; line-height: 1.8; color: #333;">
                        <ul style="margin: 0; padding-left: 20px;">
                            <li><strong>Bạn CHỈ có thể hủy đơn hàng trong vòng 2 TIẾNG kể từ lúc đặt hàng</strong></li>
                            <li>Sau 2 tiếng, đơn hàng sẽ không thể hủy được</li>
                            <li><strong style="color: #dc3545;">Người đặt hàng sẽ chịu hoàn toàn trách nhiệm với đơn hàng của mình sau 2 tiếng</strong></li>
                            <li>Trường hợp muốn hủy sau 2 tiếng, vui lòng liên hệ với chúng tôi để được hỗ trợ</li>
                        </ul>
                    </div>
                    <div style="margin-top: 15px; padding: 12px; background-color: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px;">
                        <strong style="color: #856404;">⏰ Thời gian hủy đơn còn lại:</strong><br>
                        <span style="font-size: 15px; color: #856404;">
                            Đến <strong>{{ \Carbon\Carbon::parse($data['order']->created_at)->addHours(2)->format('H:i - d/m/Y') }}</strong>
                        </span>
                    </div>
                </div>
            </div>

            {{-- QR Code thanh toán (nếu thanh toán online và chưa thanh toán) --}}
            @if($data['order']->method === 'online' && $data['order']->payment !== 'paid')
            <div class="panel-foot">
                <div class="checkout-box">
                    <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 5px; border: 1px solid #dee2e6;">
                        <h4 style="margin: 0 0 15px 0; color: #333; font-size: 16px;">
                            <i class="fa fa-qrcode" style="margin-right: 8px; color: #007bff;"></i>
                            Mã QR thanh toán
                        </h4>
                        <div style="text-align: center;">
                            @if(isset($hasQrCode) && $hasQrCode && !empty($qrCodeSrc))
                                <div style="display: inline-block; margin-bottom: 15px;">
                                    <img src="{{ $qrCodeSrc }}" 
                                         alt="QR Code thanh toán" 
                                         width="150" 
                                         height="150"
                                         style="width: 150px; height: 150px; display: block; margin: 0 auto; border: 1px solid #ddd; padding: 5px; background: white; max-width: 100%;" />
                                </div>
                                @if(isset($qrCodeDownloadUrl) && !empty($qrCodeDownloadUrl))
                                    <div style="margin-top: 10px; margin-bottom: 15px;">
                                        <p style="margin: 0 0 8px 0; font-size: 13px; color: #666;">
                                            Nếu QR code không hiển thị:
                                        </p>
                                        <p style="margin: 0;">
                                            <a href="{{ $qrCodeDownloadUrl }}" 
                                               target="_blank"
                                               style="display: inline-block; padding: 8px 16px; background-color: #2f5acf; color: white; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: 500;">
                                                📥 Tải/xem QR Code
                                            </a>
                                        </p>
                                        <p style="margin: 8px 0 0 0; font-size: 12px; color: #888;">
                                            Hoặc cho phép hiển thị hình ảnh trong email
                                        </p>
                                    </div>
                                @else
                                    <div style="margin-top: 10px; font-size: 12px; color: #666;">
                                        <p style="margin: 0;">Nếu QR code không hiển thị, vui lòng cho phép hiển thị hình ảnh trong email</p>
                                    </div>
                                @endif
                            @else
                                <div style="width: 150px; height: 150px; border: 1px solid #ddd; border-radius: 5px; display: inline-flex; align-items: center; justify-content: center; background-color: #f8f9fa; color: #666; margin-bottom: 15px;">
                                    <span style="font-size: 12px; text-align: center;">QR Code<br>không khả dụng</span>
                                </div>
                            @endif
                            <div style="font-size: 14px; color: #666;">
                                <p style="margin: 0 0 8px 0;"><strong>Hướng dẫn thanh toán:</strong></p>
                                @php
                                    // Xác định tên người đặt hàng (người thanh toán)
                                    $payerNameForTransfer = '';
                                    if ($hasDifferentShipping && $paymentInfo) {
                                        $payerNameForTransfer = $paymentInfo['fullname'] ?? '';
                                    } else {
                                        // Nếu không có địa chỉ khác, người đặt = người nhận
                                        $payerNameForTransfer = $data['order']->fullname;
                                    }
                                @endphp
                                <ul style="margin: 0; padding-left: 20px; text-align: left;">
                                    <li>Quét mã QR bằng ứng dụng ngân hàng</li>
                                    @php
                                        $order = $data['order'];
                                        $cartTotal = $order->cart['cartTotal'] ?? 0;
                                        $vatAmount = (float) ($order->vat_amount ?? 0);
                                        $shippingFee = (float) ($order->shipping ?? 0);
                                        
                                        // ✅ Logic mới: Giá sản phẩm đã bao gồm VAT
                                        // Đơn hàng mới: vatAmount = 0, tổng = cartTotal + shippingFee
                                        // Đơn hàng cũ: vatAmount > 0, tổng = (cartTotal - vatAmount) + vatAmount + shippingFee
                                        if ($vatAmount > 0) {
                                            $totalAmount = ($cartTotal - $vatAmount) + $vatAmount + $shippingFee;
                                        } else {
                                            $totalAmount = $cartTotal + $shippingFee;
                                        }
                                    @endphp
                                    <li>Nhập số tiền: <strong>{{ number_format($totalAmount) }}đ</strong></li>
                                    <li>Nội dung chuyển khoản: <strong>{{ $payerNameForTransfer }} thanh toan don hang #{{ $data['order']->code ?? $data['order']->id }}</strong></li>
                                    <li>Thanh toán sẽ được xác nhận tự động</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- CLOSING --}}
            <div style="padding: 20px; text-align: center; background: #f8f9fa; border-top: 1px solid #e8ecef;">
                <p style="margin: 8px 0; font-size: 14px; color: #333;"><strong>Chân thành cảm ơn Quý khách đã đặt hàng tại Phù Sa Genomics.</strong></p>
                <p style="margin: 8px 0; font-size: 14px; color: #333;"><strong>Trân trọng!</strong></p>
            </div>

            {{-- FOOTER --}}
            <div class="footer" style="padding: 20px; background: #2c3e50; color: #fff; font-size: 12px;">
                <h3 style="margin: 0 0 10px; font-size: 14px; font-weight: 700;">{{ config('apps.general.homepage_company', 'CÔNG TY CỔ PHẦN PHÙ SA GENOMICS') }}</h3>
                <p style="margin: 4px 0; line-height: 1.6;"><strong>Địa chỉ:</strong> {{ config('apps.general.contact_address', 'K1.15-16, Võ Nguyên Giáp, phường Phú Thứ, quận Cái Răng, TP. Cần Thơ') }}</p>
                <p style="margin: 4px 0; line-height: 1.6;"><strong>CSKH:</strong> {{ config('apps.general.contact_hotline', '02926515678') }} | <strong>Kế toán:</strong> 02926533888</p>
                <p style="margin: 4px 0; line-height: 1.6;"><strong>Email:</strong> <a href="mailto:{{ config('apps.general.contact_email', 'cskh@phusagenomics.com') }}" style="color: #fff; text-decoration: none;">{{ config('apps.general.contact_email', 'cskh@phusagenomics.com') }}</a></p>
                <p style="margin: 4px 0; line-height: 1.6;"><strong>MSDN:</strong> 1801727039</p>
                <p style="margin-top: 10px; font-size: 11px; opacity: 0.9;">Cấp ngày 08/07/2022 tại sở KH-ĐT TP. Cần Thơ</p>
            </div>
        </div>
    </body>
</html>