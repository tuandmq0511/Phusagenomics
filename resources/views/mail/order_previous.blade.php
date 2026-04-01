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
            .email-container{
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
            .email-body {
                padding: 0;
            }
            .section {
                padding: 25px;
                border-bottom: 1px solid #e0e0e0;
            }
            .section:last-child {
                border-bottom: none;
            }
            .section-title {
                font-size: 18px;
                font-weight: 700;
                margin: 0 0 15px 0;
                color: #333;
                display: flex;
                align-items: center;
            }
            /* Status Badge */
            .status-badge {
                display: inline-block;
                padding: 10px 20px;
                border-radius: 6px;
                font-size: 16px;
                font-weight: 700;
                color: white;
                margin: 10px 0;
            }
            .status-badge.status-new { background-color: #3b82f6; }
            .status-badge.status-awaiting_payment { background-color: #9b59b6; }
            .status-badge.status-processing { background-color: #f39c12; }
            .status-badge.status-shipping { background-color: #2ecc71; }
            .status-badge.status-completed { background-color: #27ae60; }
            .status-badge.status-cancelled { background-color: #e74c3c; }
            .status-warning {
                background-color: #fff3cd;
                border-left: 4px solid #f39c12;
                padding: 15px;
                margin-top: 15px;
                border-radius: 4px;
            }
            .status-warning strong {
                color: #856404;
            }
            .status-warning span {
                color: #856404;
                line-height: 1.6;
            }
            /* QR Code Section */
            .qr-section {
                background-color: #f8f9fa;
                border: 2px solid #2f5acf;
                border-radius: 8px;
                padding: 20px;
                text-align: center;
            }
            .qr-code-img {
                width: 200px;
                height: 200px;
                border: 4px solid white;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                border-radius: 8px;
                margin: 15px auto;
                display: block;
            }
            .qr-placeholder {
                width: 200px;
                height: 200px;
                border: 2px dashed #ddd;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background-color: #f8f9fa;
                color: #999;
                margin: 15px auto;
            }
            .qr-download-btn {
                display: inline-block;
                padding: 12px 24px;
                background-color: #2f5acf;
                color: white;
                text-decoration: none;
                border-radius: 6px;
                font-weight: 600;
                margin-top: 10px;
            }
            .qr-instructions {
                margin-top: 20px;
                padding: 15px;
                background-color: white;
                border-radius: 6px;
                text-align: left;
            }
            .qr-instructions ul {
                margin: 10px 0;
                padding-left: 25px;
            }
            .qr-instructions li {
                margin-bottom: 8px;
                line-height: 1.6;
            }
            /* Product Table */
            .product-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 15px;
            }
            .product-table thead {
                background-color: #2f5acf;
            }
            .product-table th {
                color: white;
                padding: 12px 10px;
                text-align: left;
                font-weight: 600;
                font-size: 14px;
            }
            .product-table tbody td {
                padding: 12px 10px;
                border-bottom: 1px solid #e0e0e0;
                font-size: 14px;
            }
            .product-table tfoot {
                background-color: #f8f9fa;
            }
            .product-table tfoot td {
                padding: 10px;
                font-size: 14px;
            }
            .product-table .total-row {
                font-weight: 700;
                font-size: 18px;
                color: #2f5acf;
            }
            /* Info Grid */
            .info-grid {
                width: 100%;
                border-collapse: separate;
                border-spacing: 15px;
            }
            .info-col {
                width: 50%;
                vertical-align: top;
                background-color: #f8f9fa;
                padding: 15px;
                border-radius: 6px;
            }
            .info-col-full {
                width: 100%;
                vertical-align: top;
                background-color: #fff9e6;
                padding: 15px;
                border-radius: 6px;
                border: 2px solid #ffc107;
            }
            .info-col h4 {
                margin: 0 0 12px 0;
                font-size: 16px;
                color: #2f5acf;
                border-bottom: 2px solid #2f5acf;
                padding-bottom: 8px;
            }
            .info-col-full h4 {
                color: #856404;
                border-bottom-color: #ffc107;
            }
            .info-row {
                margin-bottom: 8px;
                font-size: 13px;
                line-height: 1.6;
            }
            .info-row strong {
                display: inline-block;
                min-width: 120px;
                color: #555;
            }
            /* Warning Box */
            .warning-box {
                background-color: #fff5f5;
                border: 2px solid #dc3545;
                border-radius: 8px;
                padding: 20px;
            }
            .warning-box h4 {
                color: #721c24;
                margin: 0 0 15px 0;
                font-size: 16px;
            }
            .warning-box ul {
                margin: 0;
                padding-left: 20px;
            }
            .warning-box li {
                margin-bottom: 10px;
                line-height: 1.6;
                color: #333;
            }
            .countdown-box {
                background-color: #fff3cd;
                border-left: 4px solid #ffc107;
                border-radius: 4px;
                padding: 12px;
                margin-top: 15px;
            }
            .countdown-box strong {
                color: #856404;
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
            
            /* Utilities */
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .mb-0 { margin-bottom: 0; }
            .mt-0 { margin-top: 0; }
        </style>
        <!--[if mso]>
        <style type="text/css">
            table {border-collapse: collapse;}
        </style>
        <![endif]-->
    </head>
    <body style="margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; background: #f5f7fa;">
        <div class="email-container" style="max-width: 800px; margin: 0 auto; background: #fff;">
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
                <p style="margin: 4px 0; font-size: 14px; color: #555; text-align: center;">{{ __('messages.mail_order.order') }} <strong>#{{ $data['order']->code ?? $data['order']->id }}</strong> - {{ convertDateTime($data['order']->created_at) }}</p>
            </div>

            <div class="email-body">
                {{-- SECTION 1: TRẠNG THÁI ĐƠN HÀNG --}}
                <div class="section" style="background-color: #f8f9fa; text-align: center;">
                    @php
                        $orderStatusInfo = \App\Helpers\OrderHelper::getOrderStatus($data['order'], 'frontend');
                        $statusText = $orderStatusInfo['text'] ?? 'Mới đặt';
                        $orderStatus = $orderStatusInfo['status'] ?? 'new';
                        $statusColor = '#3b82f6';
                        
                        switch($orderStatus) {
                            case 'new': $statusColor = '#3b82f6'; break;
                            case 'awaiting_payment': $statusColor = '#9b59b6'; $statusText = 'Chờ xác nhận thanh toán'; break;
                            case 'processing': $statusColor = '#f39c12'; break;
                            case 'shipping': $statusColor = '#2ecc71'; break;
                            case 'completed': $statusColor = '#27ae60'; break;
                            case 'cancelled': $statusColor = '#e74c3c'; break;
                        }
                        $statusClass = 'status-new';
                        switch($orderStatus) {
                            case 'awaiting_payment':
                                $statusColor = '#9b59b6';
                                $statusText = 'Chờ xác nhận thanh toán';
                                $statusClass = 'status-awaiting_payment';
                                break;
                            case 'processing':
                                $statusClass = 'status-processing';
                                break;
                            case 'shipping':
                                $statusClass = 'status-shipping';
                                break;
                            case 'completed':
                                $statusClass = 'status-completed';
                                break;
                            case 'cancelled':
                                $statusClass = 'status-cancelled';
                                break;
                            default:
                                $statusClass = 'status-new';
                        }
                    @endphp
                    <p style="margin: 0 0 10px 0; font-size: 14px; color: #666;">Trạng thái đơn hàng:</p>
                    <span class="status-badge {{ $statusClass }}">
                        {{ $statusText }}
                    </span>
                    
                    @if($data['order']->method === 'online' && $data['order']->payment === 'unpaid' && $data['order']->confirm === 'pending')
                    <div class="status-warning">
                        <strong>⚠️ Lưu ý:</strong><br>
                        <span>Đơn hàng của bạn đang chờ xác nhận thanh toán. Chúng tôi sẽ xử lý đơn hàng sau khi xác nhận thanh toán thành công.</span>
                    </div>
                    @endif
                </div>

                {{-- SECTION 2: MÃ QR THANH TOÁN (ưu tiên cao cho online payment) --}}
                @if($data['order']->method === 'online' && $data['order']->payment !== 'paid')
                <div class="section">
                    <h3 class="section-title">🔳 Mã QR thanh toán</h3>
                    <div class="qr-section">
                        @if(isset($data['hasQrCode']) && $data['hasQrCode'] && !empty($data['qrCodeSrc']))
                            <p style="margin: 10px 0; font-size: 14px; color: #666;">Quét mã QR để thanh toán nhanh chóng</p>
                            <img src="{{ $data['qrCodeSrc'] }}" 
                                 alt="QR Code thanh toán" 
                                 class="qr-code-img" />
                            
                        @else
                            <div class="qr-placeholder">
                                <span style="font-size: 13px; text-align: center;">QR Code<br>không khả dụng</span>
                            </div>
                        @endif
                        
                        {{-- Hướng dẫn thanh toán --}}
                        <div class="qr-instructions">
                            <strong style="font-size: 15px; color: #333;">📋 Hướng dẫn thanh toán:</strong>
                            @php
                                $notes = is_array($data['order']->notes) ? $data['order']->notes : (is_string($data['order']->notes) ? json_decode($data['order']->notes, true) : []);
                                $hasDifferentShipping = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                                $paymentInfo = $notes['payment_info'] ?? null;
                                
                                $payerNameForTransfer = '';
                                if ($hasDifferentShipping && $paymentInfo) {
                                    $payerNameForTransfer = $paymentInfo['fullname'] ?? '';
                                } else {
                                    $payerNameForTransfer = $data['order']->fullname;
                                }
                            @endphp
                            <ul>
                                <li>🏦 <strong>Ngân hàng:</strong> {{ config('bank_transfer.bank_name') }}</li>
                                <li>💳 <strong>Số TK:</strong> {{ config('bank_transfer.account_number') }}</li>
                                <li>👤 <strong>Chủ TK:</strong> {{ config('bank_transfer.account_holder') }}</li>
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
                                <li>💰 <strong>Số tiền:</strong> <span style="color: #e74c3c; font-weight: 700;">{{ number_format($totalAmount) }}đ</span></li>
                                <li>📝 <strong>Nội dung:</strong> <span style="color: #2f5acf; font-weight: 700;">{{ $payerNameForTransfer }} thanh toan don hang #{{ $data['order']->code ?? $data['order']->id }}</span></li>
                            </ul>
                            <p style="margin: 10px 0 0 0; font-size: 12px; color: #666; font-style: italic;">
                                ⚡ Thanh toán sẽ được xác nhận tự động sau khi chúng tôi nhận được tiền
                            </p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- SECTION 3: CHI TIẾT SẢN PHẨM --}}
                <div class="section">
                    <h3 class="section-title">📦 Chi tiết sản phẩm</h3>
                    <table class="product-table" cellpadding="0" cellspacing="0">
                        <thead>
                            <tr>
                                <th style="text-align: left;">{{ __('messages.mail_order.product_name') }}</th>
                                <th style="text-align: center; width: 80px;">{{ __('messages.mail_order.quantity') }}</th>
                                <th style="text-align: right; width: 120px;">{{ __('messages.mail_order.sale_price') }}</th>
                                <th style="text-align: right; width: 130px;">{{ __('messages.mail_order.subtotal') }}</th>
                                <th style="text-align: center; width: 100px;">{{ __('messages.mail_order.order_file') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['carts'] as $key => $val)
                            @php
                                $name = $val->name;
                                $qty = $val->qty;
                                $price = convert_price($val->price, true);
                                $subtotal = convert_price($val->price * $qty, true);
                            @endphp
                            <tr>
                                <td>{{ $name }}</td>
                                <td style="text-align: center;">{{ $qty }}</td>
                                <td style="text-align: right;">{{ $price }}đ</td>
                                <td style="text-align: right;"><strong>{{ $subtotal }}đ</strong></td>
                                <td style="text-align: center;">
                                    @if(isset($val->options['oligo_sequences']) && is_array($val->options['oligo_sequences']))
                                        <a href="{{ route('my-order.detail', ['code' => $data['order']->code]) }}" 
                                           style="display: inline-block; padding: 6px 12px; background-color: #2f5acf; color: white; text-decoration: none; border-radius: 4px; font-size: 12px;">
                                            📄 Xem ({{ count($val->options['oligo_sequences']) }})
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
                                <td colspan="4" style="text-align: right;">{{ __('messages.mail_order.discount_code') }}</td>
                                <td style="text-align: right;"><strong>{{ $data['cartPromotion']['selectedPromotion']->code ?? '-' }}</strong></td>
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
                                <td colspan="4" style="text-align: right;">{{ __('messages.mail_order.total_product_value') }}</td>
                                <td style="text-align: right;"><strong>{{ convert_price($cartSubtotal, true) }}đ</strong></td>
                            </tr>
                            <tr>
                                <td colspan="4" style="text-align: right;">{{ __('messages.mail_order.total_promotion_value') }}</td>
                                <td style="text-align: right;"><strong>-{{ convert_price($discount, true) }}đ</strong></td>
                            </tr>
                            @if($vatAmount > 0)
                            <tr>
                                <td colspan="4" style="text-align: right;">VAT ({{ $vatRate }}%):</td>
                                <td style="text-align: right;"><strong>{{ convert_price($vatAmount, true) }}đ</strong></td>
                            </tr>
                            @endif
                            <tr>
                                <td colspan="4" style="text-align: right;">{{ __('messages.mail_order.shipping_fee') }}</td>
                                <td style="text-align: right;"><strong>{{ convert_price($shippingFee, true) }}đ</strong></td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="4" style="text-align: right; font-weight: 700; font-size: 16px;">{{ __('messages.mail_order.total_payment') }}</td>
                                <td style="text-align: right; font-weight: 700; font-size: 18px; color: #e74c3c;">{{ convert_price($totalPayment, true) }}đ</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- SECTION 4: THÔNG TIN KHÁCH HÀNG --}}
                <div class="section">
                    <h3 class="section-title">👤 Thông tin đơn hàng</h3>
                    @php
                        $notes = is_array($data['order']->notes) ? $data['order']->notes : (is_string($data['order']->notes) ? json_decode($data['order']->notes, true) : []);
                        $hasDifferentShipping = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                        $paymentInfo = $notes['payment_info'] ?? null;
                        $hasVatInvoice = !empty($data['order']->vat_invoice);
                    @endphp
                    
                    <!--[if mso]>
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td width="50%" valign="top" style="padding: 10px;">
                    <![endif]-->
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: separate; border-spacing: 15px;">
                        <tr>
                            {{-- Người đặt hàng --}}
                            <td width="50%" valign="top" style="width: 50%; padding: 15px; vertical-align: top; background-color: #f8f9fa; border-radius: 6px;">
                                <div class="info-col" style="width: 100%; vertical-align: top; background-color: #f8f9fa; padding: 15px; border-radius: 6px;">
                                    <h4>📝 Người đặt hàng</h4>
                                    @php
                                        if ($hasDifferentShipping && $paymentInfo) {
                                            $payerFullname = $paymentInfo['fullname'] ?? '';
                                            $payerPhone = $paymentInfo['phone'] ?? '';
                                            $payerEmail = $paymentInfo['email'] ?? '';
                                            $payerAddress = $paymentInfo['address'] ?? '';
                                        } else {
                                            $payerFullname = $data['order']->fullname;
                                            $payerPhone = $data['order']->phone;
                                            $payerEmail = $data['order']->email;
                                            $payerAddress = $data['order']->address;
                                        }
                                        $payerWard = null;
                                        $payerProvince = null;
                                        if ($hasDifferentShipping && $paymentInfo) {
                                            $payerWard = $paymentInfo['ward_name'] ?? null;
                                            $payerProvince = $paymentInfo['province_name'] ?? null;
                                            if (!$payerWard && !empty($paymentInfo['ward_id'])) {
                                                $wardObj = \App\Models\Ward::where('code', $paymentInfo['ward_id'])->first();
                                                $payerWard = $wardObj->name ?? null;
                                            }
                                            if (!$payerProvince && !empty($paymentInfo['province_id'])) {
                                                $provinceObj = \App\Models\Province::where('code', $paymentInfo['province_id'])->first();
                                                $payerProvince = $provinceObj->name ?? null;
                                            }
                                        } else {
                                            $payerWard = $notes['ward_name'] ?? $data['order']->ward_name ?? null;
                                            $payerProvince = $notes['province_name'] ?? $data['order']->province_name ?? null;
                                            if (!$payerWard && !empty($notes['ward_id'])) {
                                                $wardObj = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                                                $payerWard = $wardObj->name ?? null;
                                            }
                                            if (!$payerProvince && !empty($notes['province_id'])) {
                                                $provinceObj = \App\Models\Province::where('code', $notes['province_id'])->first();
                                                $payerProvince = $provinceObj->name ?? null;
                                            }
                                        }
                                        $payerFullAddress = implode(', ', array_filter([$payerAddress, $payerWard, $payerProvince]));
                                    @endphp
                                    <div class="info-row"><strong>Họ tên:</strong> {{ $payerFullname }}</div>
                                    <div class="info-row"><strong>SĐT:</strong> {{ $payerPhone }}</div>
                                    <div class="info-row"><strong>Email:</strong> {{ $payerEmail }}</div>
                                    <div class="info-row"><strong>Địa chỉ:</strong> {{ $payerFullAddress }}</div>
                                    <div class="info-row"><strong>Thanh toán:</strong> {{ array_column(__('payment.method'), 'title', 'name')[$data['order']->method] ?? '-' }}</div>
                                </div>
                            </td>
                            <!--[if mso]>
                            </td>
                            <td width="50%" valign="top" style="padding: 10px;">
                            <![endif]-->
                            {{-- Người nhận hàng --}}
                            <td width="50%" valign="top" style="width: 50%; padding: 15px; vertical-align: top; background-color: #f8f9fa; border-radius: 6px;">
                                <div class="info-col" style="width: 100%; vertical-align: top; background-color: #f8f9fa; padding: 15px; border-radius: 6px;">
                                    <h4>📦 Người nhận hàng</h4>
                                @php
                                    $shippingWard = null;
                                    $shippingProvince = null;
                                    $shippingName = $data['order']->fullname;
                                    $shippingPhone = $data['order']->phone;
                                    $shippingEmail = $data['order']->email;
                                    $shippingAddress = $data['order']->address;

                                    if ($hasDifferentShipping && isset($notes['shipping_info'])) {
                                        $shippingInfo = $notes['shipping_info'];
                                        $shippingName = $shippingInfo['fullname'] ?? $shippingName;
                                        $shippingPhone = $shippingInfo['phone'] ?? $shippingPhone;
                                        $shippingEmail = $shippingInfo['email'] ?? $shippingEmail;
                                        $shippingAddress = $shippingInfo['address'] ?? $shippingAddress;
                                        $shippingWard = $shippingInfo['ward_name'] ?? null;
                                        $shippingProvince = $shippingInfo['province_name'] ?? null;
                                        if (!$shippingWard && !empty($shippingInfo['ward_id'])) {
                                            $wardObj = \App\Models\Ward::where('code', $shippingInfo['ward_id'])->first();
                                            $shippingWard = $wardObj->name ?? null;
                                        }
                                        if (!$shippingProvince && !empty($shippingInfo['province_id'])) {
                                            $provinceObj = \App\Models\Province::where('code', $shippingInfo['province_id'])->first();
                                            $shippingProvince = $provinceObj->name ?? null;
                                        }
                                    } else {
                                        $shippingWard = $notes['ward_name'] ?? $data['order']->ward_name ?? null;
                                        $shippingProvince = $notes['province_name'] ?? $data['order']->province_name ?? null;
                                        if (!$shippingWard && !empty($notes['ward_id'])) {
                                            $wardObj = \App\Models\Ward::where('code', $notes['ward_id'])->first();
                                            $shippingWard = $wardObj->name ?? null;
                                        }
                                        if (!$shippingProvince && !empty($notes['province_id'])) {
                                            $provinceObj = \App\Models\Province::where('code', $notes['province_id'])->first();
                                            $shippingProvince = $provinceObj->name ?? null;
                                        }
                                    }
                                    $shippingFullAddress = implode(', ', array_filter([$shippingAddress, $shippingWard, $shippingProvince]));
                                @endphp
                                <div class="info-row"><strong>Họ tên:</strong> {{ $shippingName }}</div>
                                <div class="info-row"><strong>SĐT:</strong> {{ $shippingPhone }}</div>
                                <div class="info-row"><strong>Email:</strong> {{ $shippingEmail }}</div>
                                <div class="info-row"><strong>Địa chỉ:</strong> {{ $shippingFullAddress }}</div>
                                </div>
                            </td>
                        </tr>
                        <!--[if mso]>
                        </tr>
                    </table>
                    <![endif]-->
                        
                        {{-- VAT Invoice (nếu có) --}}
                        @if($hasVatInvoice)
                        <!--[if mso]>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td colspan="2" style="padding: 10px;">
                        <![endif]-->
                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-top: 15px;">
                            <tr>
                                <td colspan="2" style="padding: 15px; vertical-align: top; background-color: #fff9e6; border-radius: 6px; border: 2px solid #ffc107;">
                                    <div class="info-col-full" style="width: 100%; vertical-align: top; background-color: #fff9e6; padding: 15px; border-radius: 6px; border: 2px solid #ffc107;">
                                    <h4>🧾 Thông tin xuất hóa đơn VAT</h4>
                                    @if(!empty($data['order']->tax_company_name))
                                    <div class="info-row"><strong>Tên đăng ký thuế:</strong> {{ $data['order']->tax_company_name }}</div>
                                    @endif
                                    @if(!empty($data['order']->tax_code))
                                    <div class="info-row"><strong>Mã số thuế:</strong> {{ $data['order']->tax_code }}</div>
                                    @endif
                                    @if(!empty($data['order']->tax_address))
                                    <div class="info-row"><strong>Địa chỉ xuất HĐ:</strong> {{ $data['order']->tax_address }}</div>
                                    @endif
                                    @if($data['order']->vat_invoice_deadline)
                                    <div class="info-row"><strong>Hạn xuất HĐ:</strong> {{ $data['order']->vat_invoice_deadline->format('d/m/Y') }}</div>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        </table>
                        <!--[if mso]>
                                </td>
                            </tr>
                        </table>
                        <![endif]-->
                        @endif
                </div>

                {{-- SECTION 5: CHÍNH SÁCH HỦY ĐƠN --}}
                <div class="section">
                    <h3 class="section-title">⚠️ Chính sách hủy đơn hàng</h3>
                    <div class="warning-box">
                        <h4>📌 LƯU Ý QUAN TRỌNG:</h4>
                        <ul>
                            <li><strong>Bạn CHỈ có thể hủy đơn hàng trong vòng 2 TIẾNG kể từ lúc đặt hàng</strong></li>
                            <li>Sau 2 tiếng, đơn hàng sẽ không thể hủy được</li>
                            <li><strong style="color: #dc3545;">Người đặt hàng sẽ chịu hoàn toàn trách nhiệm với đơn hàng của mình sau 2 tiếng</strong></li>
                            <li>Trường hợp muốn hủy sau 2 tiếng, vui lòng liên hệ với chúng tôi để được hỗ trợ</li>
                        </ul>
                        <div class="countdown-box">
                            <strong>⏰ Thời gian hủy đơn còn lại:</strong><br>
                            <span style="font-size: 15px; color: #856404;">
                                Đến <strong>{{ \Carbon\Carbon::parse($data['order']->created_at)->addHours(2)->format('H:i - d/m/Y') }}</strong>
                            </span>
                        </div>
                    </div>
                </div>

            </div>

            {{-- CLOSING --}}
            <div class="section" style="padding: 20px; text-align: center; background: #f8f9fa; border-bottom: 1px solid #e8ecef;">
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

