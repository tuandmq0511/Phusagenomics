<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { 
            margin: 0; 
            padding: 0; 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f5f7fa; 
        }
        .container { 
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
        
        /* Instructions */
        .instructions {
            padding: 15px 20px;
            background: #fff;
            border-bottom: 1px solid #e8ecef;
        }
        .instructions ol {
            margin: 0;
            padding-left: 20px;
        }
        .instructions li {
            margin: 8px 0;
            font-size: 13px;
            line-height: 1.6;
            color: #333;
        }
        .tracking-section {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e8ecef;
        }
        .tracking-row {
            margin: 8px 0;
            font-size: 13px;
        }
        .tracking-label {
            display: inline-block;
            width: 120px;
            font-weight: 600;
            color: #555;
        }
        .tracking-value {
            color: #2f5acf;
            font-weight: 600;
        }
        
        /* Content Sections */
        .section {
            padding: 20px;
            border-bottom: 1px solid #e8ecef;
        }
        .section-title {
            margin: 0 0 15px;
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
            padding-bottom: 8px;
            border-bottom: 2px solid #2f5acf;
        }
        
        /* Grid Layout */
        .grid-2 {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 15px 0;
            table-layout: fixed;
        }
        .col-2 {
            display: table-cell;
            width: 50%;
            min-width: 50%;
            max-width: 50%;
            vertical-align: top;
            padding: 0;
        }
        
        /* QR and Payment Info */
        .qr-payment-grid {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 15px 0;
        }
        .qr-col {
            display: table-cell;
            width: 40%;
            vertical-align: top;
        }
        .payment-col {
            display: table-cell;
            width: 60%;
            vertical-align: top;
        }
        .qr-box {
            background: #f8f9fa;
            border: 2px solid #2f5acf;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        .qr-img {
            width: 100%;
            max-width: 200px;
            height: auto;
            margin: 10px auto;
            display: block;
            border: 3px solid #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .payment-info {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 15px;
        }
        .payment-row {
            padding: 8px 0;
            font-size: 13px;
            border-bottom: 1px solid #e0e0e0;
        }
        .payment-row:last-child {
            border: none;
        }
        .payment-row strong {
            color: #555;
            min-width: 100px;
            display: inline-block;
        }
        .highlight {
            color: #e74c3c;
            font-weight: 700;
        }
        .highlight-blue {
            color: #2f5acf;
            font-weight: 700;
        }
        
        /* Info Boxes */
        .info-box {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            width: 100%;
            box-sizing: border-box;
            min-height: 200px;
        }
        .info-box h4 {
            margin: 0 0 12px;
            font-size: 14px;
            color: #2f5acf;
            padding-bottom: 8px;
            border-bottom: 2px solid #e0e0e0;
        }
        .info-line {
            margin: 8px 0;
            font-size: 13px;
            line-height: 1.6;
        }
        .info-line strong {
            color: #555;
            min-width: 100px;
            display: inline-block;
        }
        
        /* Table */
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 13px;
        }
        .table th {
            background: #2f5acf;
            color: #fff;
            padding: 10px 8px;
            text-align: left;
            font-weight: 600;
        }
        .table td {
            padding: 10px 8px;
            border-bottom: 1px solid #e8ecef;
        }
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        .table tfoot td {
            padding: 8px;
            background: #f8f9fa;
            font-weight: 600;
        }
        .total-row {
            font-size: 16px;
            color: #e74c3c;
        }
        
        /* Invoice and Notes */
        .invoice-notes-grid {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 15px 0;
        }
        .invoice-col, .notes-col {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        
        /* Closing */
        .closing {
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            border-bottom: 1px solid #e8ecef;
        }
        .closing p {
            margin: 8px 0;
            font-size: 14px;
            color: #333;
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
    </style>
</head>
<body>
    <div class="container">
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
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">🚚 ĐƠN HÀNG ĐÃ ĐƯỢC GIAO</h1>
        </div>

        {{-- INSTRUCTIONS --}}
        <div class="instructions" style="padding: 15px 20px; background: #fff; border-bottom: 1px solid #e8ecef;">
            @php
                // Tính toán tên người đặt hàng (người thanh toán)
                $notes = is_array($order->notes) ? $order->notes : (is_string($order->notes) ? json_decode($order->notes, true) : []);
                $hasDiff = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                $paymentInfo = $notes['payment_info'] ?? null;
                $payerName = ($hasDiff && $paymentInfo) ? ($paymentInfo['fullname'] ?? $order->fullname) : $order->fullname;
            @endphp
            <p style="margin: 0 0 15px 0; font-size: 14px; line-height: 1.6; color: #333;">
                Xin chào Anh(chị) <strong>{{ $payerName }}</strong>,
            </p>
            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #333;">
                Chúng tôi xin thông báo rằng đơn hàng #<strong>{{ $order->code ?? $order->id }}</strong> của bạn đã được giao vào ngày <strong>{{ $shippedAt->format('d/m/Y H:i') }}</strong>.
            </p>
            <div class="tracking-section" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e8ecef;">
                @php
                    $notes = is_array($order->notes) ? $order->notes : (is_string($order->notes) ? json_decode($order->notes, true) : []);
                    
                    // Mapping đơn vị vận chuyển với link tracking
                    $shippingCompanyLinks = [
                        // 247 Express
                        '247 Express' => 'https://247express.vn/',
                        '247express' => 'https://247express.vn/',
                        '247 EXPRESS' => 'https://247express.vn/',
                        
                        // VN Post / Vietnam Post / EMS
                        'VN Post' => 'https://vietnampost.vn/vi/ca-nhan/chuyen-phat/chuyen-phat-trong-nuoc#!?tab=tra-cuu-hanh-trinh',
                        'Vietnam Post' => 'https://vietnampost.vn/vi/ca-nhan/chuyen-phat/chuyen-phat-trong-nuoc#!?tab=tra-cuu-hanh-trinh',
                        'Bưu điện Việt Nam' => 'https://vietnampost.vn/vi/ca-nhan/chuyen-phat/chuyen-phat-trong-nuoc#!?tab=tra-cuu-hanh-trinh',
                        'VietnamPost' => 'https://vietnampost.vn/vi/ca-nhan/chuyen-phat/chuyen-phat-trong-nuoc#!?tab=tra-cuu-hanh-trinh',
                        'EMS' => 'https://vietnampost.vn/vi/ca-nhan/chuyen-phat/chuyen-phat-trong-nuoc#!?tab=tra-cuu-hanh-trinh',
                        
                        // Giao Hàng Nhanh (GHN)
                        'Giao Hàng Nhanh' => 'https://donhang.ghn.vn/',
                        'GHN' => 'https://donhang.ghn.vn/',
                        'Giao Hang Nhanh' => 'https://donhang.ghn.vn/',
                        
                        // J&T Express
                        'J&T Express' => 'https://www.jtexpress.vn/vi/tracking',
                        'J&T' => 'https://www.jtexpress.vn/vi/tracking',
                        'J and T' => 'https://www.jtexpress.vn/vi/tracking',
                        'JandT' => 'https://www.jtexpress.vn/vi/tracking',
                        
                        // Viettel Post
                        'Viettel Post' => 'https://viettelpost.vn/vi-vn/tra-cuu-van-don',
                        'ViettelPost' => 'https://viettelpost.vn/vi-vn/tra-cuu-van-don',
                        'Viettel' => 'https://viettelpost.vn/vi-vn/tra-cuu-van-don',
                        
                        // DHL
                        'DHL' => 'https://www.dhl.com/vn-vi/home/tracking.html',
                        'DHL Express' => 'https://www.dhl.com/vn-vi/home/tracking.html',
                        
                        // FedEx
                        'FedEx' => 'https://www.fedex.com/fedextrack/',
                        'FedEx Express' => 'https://www.fedex.com/fedextrack/',
                    ];
                    
                    // Lấy link tracking dựa trên đơn vị vận chuyển
                    $trackingLink = null;
                    if (isset($shippingCompany) && !empty($shippingCompany)) {
                        // Tìm kiếm không phân biệt hoa thường
                        foreach ($shippingCompanyLinks as $company => $link) {
                            if (stripos($shippingCompany, $company) !== false || stripos($company, $shippingCompany) !== false) {
                                $trackingLink = $link;
                                break;
                            }
                        }
                    }
                    
                    // Nếu không tìm thấy, sử dụng link mặc định
                    if (!$trackingLink) {
                        $trackingLink = route('my-order.detail', ['code' => $order->code]);
                    }
                @endphp
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%;">
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Code TRACKING:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">{{ $trackingCode }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Link tracking:</td>
                                    <td style="vertical-align: top;">
                                        <a href="{{ $trackingLink }}" style="color: #2f5acf; font-weight: 600; text-decoration: none;" target="_blank">{{ $trackingLink }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Mã đơn hàng:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">#{{ $order->code ?? $order->id }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Trạng thái:</td>
                                    <td style="color: #ffc107; font-weight: 700; vertical-align: top;">🚚 Đang giao hàng</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Công ty vận chuyển:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">{{ $shippingCompany }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @if(isset($poCode) && $poCode)
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">PO Code:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">{{ $poCode }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Thời gian giao:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">{{ $shippedAt->format('H:i:s - d/m/Y') }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @if($shippingNote)
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">Ghi chú vận chuyển:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">{{ $shippingNote }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @endif
                </table>
                @php
                    // Thu thập tất cả các ghi chú có thể có
                    $allNotes = [];
                    
                    // 1. Ghi chú từ description (ghi chú thêm từ admin)
                    if (!empty($order->description)) {
                        $allNotes[] = $order->description;
                    }
                    
                    // 2. Ghi chú vận chuyển (đã có ở trên, không thêm lại)
                    // if (!empty($order->shipping_note)) {
                    //     $allNotes[] = $order->shipping_note;
                    // }
                    
                    // 3. Ghi chú từ notes JSON
                    if (!empty($notes['other_notes'])) {
                        $allNotes[] = $notes['other_notes'];
                    }
                    if (!empty($notes['note'])) {
                        $allNotes[] = $notes['note'];
                    }
                    if (!empty($notes['admin_note'])) {
                        $allNotes[] = $notes['admin_note'];
                    }
                @endphp
                @if(!empty($allNotes))
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-top: 15px; padding-top: 15px; border-top: 1px solid #e8ecef;">
                    <tr>
                        <td style="padding: 8px 0; font-size: 13px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="120" style="font-weight: 600; color: #555; vertical-align: top;">CÁC GHI CHÚ KHÁC:</td>
                                    <td style="color: #2f5acf; font-weight: 600; vertical-align: top;">{{ implode('; ', $allNotes) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                @endif
            </div>
        </div>

        {{-- ORDERER & RECIPIENT INFO --}}
        <!--[if mso]>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="padding: 20px; border-bottom: 1px solid #e8ecef;">
        <![endif]-->
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <!--[if mso]>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td width="50%" valign="top" style="padding-right: 15px;">
            <![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%;">
                <tr>
                    <td width="50%" valign="top" style="padding-right: 15px; vertical-align: top;">
                        <div style="background: #f8f9fa; padding: 15px; border: 1px solid #e0e0e0; width: 100%; min-height: 200px;">
                            <h4 style="margin: 0 0 12px; font-size: 14px; color: #2f5acf; padding-bottom: 8px; border-bottom: 2px solid #e0e0e0;">NGƯỜI ĐẶT HÀNG</h4>
                        @php
                            $notes = is_array($order->notes) ? $order->notes : (is_string($order->notes) ? json_decode($order->notes, true) : []);
                            $hasDiff = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
                            $paymentInfo = $notes['payment_info'] ?? null;

                            $payer = $hasDiff && $paymentInfo ? $paymentInfo : [
                                'fullname' => $order->fullname,
                                'phone' => $order->phone,
                                'email' => $order->email,
                                'address' => $order->address,
                                'company' => $order->company ?? null,
                            ];
                            $payerCompany = $hasDiff && $paymentInfo ? ($paymentInfo['company'] ?? null) : ($order->company ?? null);

                            $payerWard = $paymentInfo['ward_name'] ?? null;
                            $payerProvince = $paymentInfo['province_name'] ?? null;
                            if ($hasDiff && $paymentInfo) {
                                if (!$payerWard && !empty($paymentInfo['ward_id'])) {
                                    $wardObj = \App\Models\Ward::where('code', $paymentInfo['ward_id'])->first();
                                    $payerWard = $wardObj->name ?? null;
                                }
                                if (!$payerProvince && !empty($paymentInfo['province_id'])) {
                                    $provinceObj = \App\Models\Province::where('code', $paymentInfo['province_id'])->first();
                                    $payerProvince = $provinceObj->name ?? null;
                                }
                            } else {
                                $payerWard = $notes['ward_name'] ?? $order->ward_name ?? null;
                                $payerProvince = $notes['province_name'] ?? $order->province_name ?? null;
                            }
                            $payerFullAddress = implode(', ', array_filter([
                                $payer['address'] ?? '',
                                $payerWard ?? '',
                                $payerProvince ?? ''
                            ]));
                        @endphp
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Họ tên:</strong> {{ $payer['fullname'] }}</div>
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">SĐT:</strong> {{ $payer['phone'] }}</div>
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Email:</strong> {{ $payer['email'] }}</div>
                            @if(!empty($payerCompany))
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Công ty:</strong> {{ $payerCompany }}</div>
                            @endif
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Địa chỉ:</strong> {{ $payerFullAddress }}</div>
                        </div>
                    </td>
                    <td width="50%" valign="top" style="padding-left: 15px; vertical-align: top;">
                        <div style="background: #f8f9fa; padding: 15px; border: 1px solid #e0e0e0; width: 100%; min-height: 200px;">
                            <h4 style="margin: 0 0 12px; font-size: 14px; color: #2f5acf; padding-bottom: 8px; border-bottom: 2px solid #e0e0e0;">NGƯỜI NHẬN HÀNG</h4>
                        @php
                            $shippingName = $order->fullname;
                            $shippingPhone = $order->phone;
                            $shippingEmail = $order->email;
                            $shippingAddress = $order->address;
                            $shippingWard = $notes['ward_name'] ?? $order->ward_name ?? null;
                            $shippingProvince = $notes['province_name'] ?? $order->province_name ?? null;
                            $shippingCompany = $order->company ?? null;
                            $shippingInfo = $notes['shipping_info'] ?? null;

                            if ($hasDiff && $shippingInfo) {
                                $shippingName = $shippingInfo['fullname'] ?? $shippingName;
                                $shippingPhone = $shippingInfo['phone'] ?? $shippingPhone;
                                $shippingEmail = $shippingInfo['email'] ?? $shippingEmail;
                                $shippingAddress = $shippingInfo['address'] ?? $shippingAddress;
                                $shippingWard = $shippingInfo['ward_name'] ?? $shippingWard;
                                $shippingProvince = $shippingInfo['province_name'] ?? $shippingProvince;
                                $shippingCompany = $shippingInfo['company'] ?? $shippingCompany;

                                if (!$shippingWard && !empty($shippingInfo['ward_id'])) {
                                    $wardObj = \App\Models\Ward::where('code', $shippingInfo['ward_id'])->first();
                                    $shippingWard = $wardObj->name ?? null;
                                }
                                if (!$shippingProvince && !empty($shippingInfo['province_id'])) {
                                    $provinceObj = \App\Models\Province::where('code', $shippingInfo['province_id'])->first();
                                    $shippingProvince = $provinceObj->name ?? null;
                                }
                            }
                            $shippingFullAddress = implode(', ', array_filter([
                                $shippingAddress,
                                $shippingWard ?? '',
                                $shippingProvince ?? ''
                            ]));
                        @endphp
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Họ tên:</strong> {{ $shippingName }}</div>
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">SĐT:</strong> {{ $shippingPhone }}</div>
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Email:</strong> {{ $shippingEmail }}</div>
                            @if(!empty($shippingCompany))
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Công ty:</strong> {{ $shippingCompany }}</div>
                            @endif
                            <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Địa chỉ:</strong> {{ $shippingFullAddress }}</div>
                        </div>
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

        {{-- ORDER INFORMATION --}}
        @if($order->products && $order->products->count() > 0)
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <h3 class="section-title" style="margin: 0 0 15px; font-size: 16px; font-weight: 700; color: #2c3e50; padding-bottom: 8px; border-bottom: 2px solid #2f5acf;">THÔNG TIN ĐƠN HÀNG</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('messages.mail_order.product_name') }}</th>
                        <th style="width:60px;text-align:center;">{{ __('messages.mail_order.quantity') }}</th>
                        <th style="width:100px;text-align:right;">{{ __('messages.mail_order.sale_price') }}</th>
                        <th style="width:110px;text-align:right;">{{ __('messages.mail_order.subtotal') }}</th>
                        <th style="width:70px;text-align:center;">File</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $productsToShow = $order->products;
                        if (isset($poCode) && $poCode) {
                            $poProductId = null;
                            if ($order->po_codes && is_array($order->po_codes)) {
                                foreach ($order->po_codes as $po) {
                                    if (isset($po['po_code']) && $po['po_code'] === $poCode) {
                                        $poProductId = $po['product_id'] ?? null;
                                        break;
                                    }
                                }
                            }
                            if ($poProductId) {
                                $productsToShow = $order->products->filter(function($product) use ($poProductId) {
                                    return $product->id == $poProductId;
                                });
                                if ($productsToShow->isEmpty()) {
                                    $productsToShow = $order->products;
                                }
                            }
                        }
                    @endphp
                    @foreach($productsToShow as $product)
                    <tr>
                        <td>
                            <div style="font-weight: 600; margin-bottom: 4px;">{{ $product->pivot->name }}</div>
                            
                            @php
                                $options = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : $product->pivot->option;
                            @endphp
                            
                            @if(isset($options['multiple_variants']) && $options['multiple_variants'] && isset($options['selected_variants']))
                                <div style="margin-top: 8px; padding: 10px; background: #f8f9fa; border-radius: 4px; font-size: 11px; border: 1px solid #e0e0e0;">
                                    <div style="font-weight: 600; color: #2f5acf; margin-bottom: 8px;">
                                        📦 Danh sách thuộc tính ({{ count($options['selected_variants']) }}):
                                    </div>
                                    @foreach($options['selected_variants'] as $index => $variant)
                                        @php
                                            $variantQuantity = isset($variant['quantity']) && $variant['quantity'] > 0 ? (int)$variant['quantity'] : 1;
                                            $variantPrice = (float)($variant['price'] ?? 0);
                                            $variantTotalPrice = $variantPrice * $variantQuantity;
                                        @endphp
                                        <div style="padding: 6px 0; border-bottom: 1px solid #e9ecef;">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 6px;">
                                                <div style="flex: 1; min-width: 150px;">
                                                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 3px; flex-wrap: wrap;">
                                                        <span style="color: #2f5acf; font-weight: 600;">{{ $index + 1 }}. {{ $variant['code'] ?? '' }}</span>
                                                        <span style="color: #1e5ba8; font-weight: 600; font-size: 10px; background: #e3f2fd; padding: 2px 6px; border-radius: 3px; white-space: nowrap;">
                                                            🛒 SL: {{ $variantQuantity }}
                                                        </span>
                                                    </div>
                                                    @if(!empty($variant['spec']))
                                                        <div style="color: #666; font-size: 10px; margin-top: 2px;">
                                                            ℹ️ {{ $variant['spec'] }}
                                                        </div>
                                                    @endif
                                                    @if(!empty($variant['delivery']))
                                                        <div style="color: #28a745; font-size: 10px; margin-top: 2px;">
                                                            ⏰ {{ $variant['delivery'] }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div style="text-align: right; min-width: 100px;">
                                                    <div style="font-size: 10px; color: #666; margin-bottom: 2px;">
                                                        Đơn giá: {{ number_format($variantPrice) }}đ
                                                    </div>
                                                    @if($variantQuantity > 1)
                                                        <div style="font-size: 10px; color: #666;">
                                                            × {{ $variantQuantity }} = 
                                                        </div>
                                                    @endif
                                                    <div style="color: #e74c3c; font-weight: 600; font-size: 11px; margin-top: 2px;">
                                                        {{ number_format($variantTotalPrice) }}đ
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif(isset($options['variant_code']) && $options['variant_code'])
                                <div style="margin-top: 3px; font-size: 11px; color: #666;">
                                    <span style="color: #2f5acf; font-weight: 600;">{{ $options['variant_code'] }}</span>
                                    @if(!empty($options['variant_spec']))
                                        <span> • {{ $options['variant_spec'] }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-center">{{ $product->pivot->qty }}</td>
                        <td class="text-right">{{ number_format($product->pivot->price) }}đ</td>
                        <td class="text-right"><strong>{{ number_format($product->pivot->price * $product->pivot->qty) }}đ</strong></td>
                        <td class="text-center">
                            @if(isset($options['oligo_sequences']) && is_array($options['oligo_sequences']))
                                @php
                                    // Tìm index của product trong order->products
                                    $productKey = $order->products->search(function($p) use ($product) {
                                        return $p->id === $product->id && $p->pivot->uuid === $product->pivot->uuid;
                                    });
                                    $productKey = $productKey !== false ? $productKey : $loop->index;
                                @endphp
                                <a href="{{ route('my-order.oligo-detail', ['code' => $order->code, 'productKey' => $productKey]) }}" style="color:#2f5acf;text-decoration:none;font-size:11px;">📄({{ count($options['oligo_sequences']) }})</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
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
                    <tr><td colspan="4" class="text-right">Mã giảm giá:</td><td class="text-right">{{ $order->promotion['code'] ?? '-' }}</td></tr>
                    <tr><td colspan="4" class="text-right">Tổng giá trị sản phẩm:</td><td class="text-right">{{ number_format($cartSubtotal) }}đ</td></tr>
                    <tr><td colspan="4" class="text-right">Giảm giá:</td><td class="text-right">-{{ number_format($discount) }}đ</td></tr>
                    @if($vatAmount > 0)
                    <tr><td colspan="4" class="text-right">VAT ({{ $vatRate }}%):</td><td class="text-right">{{ number_format($vatAmount) }}đ</td></tr>
                    @endif
                    <tr><td colspan="4" class="text-right">Phí vận chuyển:</td><td class="text-right">{{ number_format($shippingFee) }}đ</td></tr>
                    <tr class="total-row"><td colspan="4" class="text-right"><strong>TỔNG THANH TOÁN:</strong></td><td class="text-right"><strong>{{ number_format($totalPayment) }}đ</strong></td></tr>
                </tfoot>
            </table>
        </div>
        @endif

        {{-- INVOICE INFO --}}
        @if(!empty($order->vat_invoice))
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <div style="background: #f8f9fa; padding: 15px; border: 1px solid #e0e0e0; width: 100%;">
                <h4 style="margin: 0 0 12px; font-size: 14px; color: #2f5acf; padding-bottom: 8px; border-bottom: 2px solid #e0e0e0;">THÔNG TIN XUẤT HÓA ĐƠN</h4>
                @if(!empty($order->tax_company_name))
                <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Tên ĐK thuế:</strong> {{ $order->tax_company_name }}</div>
                @endif
                @if(!empty($order->tax_code))
                <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">MST:</strong> {{ $order->tax_code }}</div>
                @endif
                @if(!empty($order->tax_address))
                <div style="margin: 8px 0; font-size: 13px; line-height: 1.6;"><strong style="color: #555; min-width: 100px; display: inline-block;">Địa chỉ:</strong> {{ $order->tax_address }}</div>
                @endif
            </div>
        </div>
        @endif

        {{-- CLOSING --}}
        <div class="closing" style="padding: 20px; text-align: center; background: #f8f9fa; border-bottom: 1px solid #e8ecef;">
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
