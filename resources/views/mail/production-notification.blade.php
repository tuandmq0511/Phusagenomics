<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo đơn hàng sản xuất</title>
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
        
        /* Content Sections */
        .section {
            padding: 20px;
            border-bottom: 1px solid #e8ecef;
        }
        .content {
            background: #fff;
            padding: 20px;
        }
        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        .info-box h3 {
            margin-top: 0;
            color: #667eea;
            font-size: 16px;
        }
        .info-row {
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: bold;
            min-width: 150px;
            color: #666;
        }
        .info-value {
            color: #333;
        }
        .productions-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .productions-table th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }
        .productions-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }
        .productions-table tr:hover {
            background: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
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
        .button {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .button:hover {
            background: #764ba2;
        }
    </style>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4;">
    <!--[if mso]>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4;">
        <tr>
            <td style="padding: 20px 0;">
    <![endif]-->
    <div class="container" style="max-width: 800px; margin: 20px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <!--[if mso]>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 20px; border-radius: 8px 8px 0 0; margin: -30px -30px 30px -30px;">
        <![endif]-->
        <div class="header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 20px; border-radius: 8px 8px 0 0; margin: -30px -30px 30px -30px;">
            <h1 style="margin: 0; font-size: 24px;">🔔 Thông báo đơn hàng sản xuất mới</h1>
            <p style="margin: 5px 0 0 0; opacity: 0.9;">Vùng KV {{ $distribution->name }}</p>
            @if($productType)
                <p style="font-size: 18px; font-weight: bold; margin-top: 10px; background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 4px; display: inline-block;">
                    📦 Loại: {{ $productType }}
                </p>
            @endif
        </div>
        <!--[if mso]>
                </td>
            </tr>
        </table>
        <![endif]-->

        @php
            $notes = is_array($order->notes) ? $order->notes : (is_string($order->notes) ? json_decode($order->notes, true) : []);
            $hasDifferentShipping = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
            $shippingInfo = $notes['shipping_info'] ?? null;

            $shippingName = $order->fullname;
            $shippingPhone = $order->phone;
            $shippingAddress = $order->address;
            $shippingWard = $notes['ward_name'] ?? $order->ward_name ?? null;
            $shippingProvince = $notes['province_name'] ?? $order->province_name ?? null;

            if ($hasDifferentShipping && $shippingInfo) {
                $shippingName = $shippingInfo['fullname'] ?? $shippingName;
                $shippingPhone = $shippingInfo['phone'] ?? $shippingPhone;
                $shippingAddress = $shippingInfo['address'] ?? $shippingAddress;
                $shippingWard = $shippingInfo['ward_name'] ?? $shippingWard;
                $shippingProvince = $shippingInfo['province_name'] ?? $shippingProvince;

                if (!$shippingWard && !empty($shippingInfo['ward_id'])) {
                    $wardObj = \App\Models\Ward::where('code', $shippingInfo['ward_id'])->first();
                    $shippingWard = $wardObj->name ?? null;
                }
                if (!$shippingProvince && !empty($shippingInfo['province_id'])) {
                    $provinceObj = \App\Models\Province::where('code', $shippingInfo['province_id'])->first();
                    $shippingProvince = $provinceObj->name ?? null;
                }
            }
            $shippingFullAddress = implode(', ', array_filter([$shippingAddress, $shippingWard, $shippingProvince]));
        @endphp

        <div class="info-box" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #667eea;">
            <h3 style="margin-top: 0; color: #667eea; font-size: 16px;">📦 Thông tin đơn hàng</h3>
            <!--[if mso]>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td style="padding: 8px 0; border-bottom: 1px solid #e9ecef;">
            <![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 0;">
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: 1px solid #e9ecef; font-weight: bold; color: #666; vertical-align: top;">Mã đơn hàng:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: 1px solid #e9ecef; color: #333; vertical-align: top;"><strong>#{{ $order->code ?? $order->id }}</strong></td>
                </tr>
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: 1px solid #e9ecef; font-weight: bold; color: #666; vertical-align: top;">Ngày đặt:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: 1px solid #e9ecef; color: #333; vertical-align: top;">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: 1px solid #e9ecef; font-weight: bold; color: #666; vertical-align: top;">Người nhận:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: 1px solid #e9ecef; color: #333; vertical-align: top;">{{ $shippingName }} - {{ $shippingPhone }}</td>
                </tr>
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: none; font-weight: bold; color: #666; vertical-align: top;">Địa chỉ giao hàng:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: none; color: #333; vertical-align: top;">{{ $shippingFullAddress }}</td>
                </tr>
            </table>
            <!--[if mso]>
                    </td>
                </tr>
            </table>
            <![endif]-->
        </div>

        <div class="info-box" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #667eea;">
            <h3 style="margin-top: 0; color: #667eea; font-size: 16px;">👤 Thông tin khách hàng</h3>
            <!--[if mso]>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td style="padding: 8px 0; border-bottom: 1px solid #e9ecef;">
            <![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 0;">
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: 1px solid #e9ecef; font-weight: bold; color: #666; vertical-align: top;">Tên:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: 1px solid #e9ecef; color: #333; vertical-align: top;">{{ $customer->name }}</td>
                </tr>
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: 1px solid #e9ecef; font-weight: bold; color: #666; vertical-align: top;">Email:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: 1px solid #e9ecef; color: #333; vertical-align: top;">{{ $customer->email }}</td>
                </tr>
                <tr>
                    <td width="150" valign="top" style="width: 150px; padding: 8px 0; border-bottom: none; font-weight: bold; color: #666; vertical-align: top;">Số điện thoại:</td>
                    <td valign="top" style="padding: 8px 0; border-bottom: none; color: #333; vertical-align: top;">{{ $customer->phone }}</td>
                </tr>
            </table>
            <!--[if mso]>
                    </td>
                </tr>
            </table>
            <![endif]-->
        </div>

        <h3 style="color: #667eea; margin-top: 30px;">📋 Danh sách sản phẩm cần sản xuất</h3>
        
        <table class="productions-table" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
            <thead>
                <tr>
                    <th style="background: #667eea; color: white; padding: 12px; text-align: left; font-weight: 600;">PO Code</th>
                    <th style="background: #667eea; color: white; padding: 12px; text-align: left; font-weight: 600;">Sản phẩm</th>
                    <th style="background: #667eea; color: white; padding: 12px; text-align: left; font-weight: 600;">Số lượng</th>
                    <th style="background: #667eea; color: white; padding: 12px; text-align: left; font-weight: 600;">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                @foreach($productions as $production)
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #e9ecef;"><strong>{{ $production->po_code }}</strong></td>
                        <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">
                            @php
                                $productName = 'N/A';
                                if($production->product && $production->product->languages) {
                                    $vnProduct = $production->product->languages->where('canonical', 'vn')->first();
                                    if($vnProduct) {
                                        $productName = $vnProduct->pivot->name;
                                    } else {
                                        $productName = $production->product->languages->first()->pivot->name ?? 'N/A';
                                    }
                                }
                            @endphp
                            {{ $productName }}
                            @if($production->product && $production->product->code)
                                <br><small style="color: #666;">{{ $production->product->code }}</small>
                            @endif
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #e9ecef;"><span class="badge badge-info" style="display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #d1ecf1; color: #0c5460;">{{ $production->quantity }}</span></td>
                        <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">
                            @php
                                $statusText = 'Chờ xử lý';
                                $statusClass = 'badge-warning';
                                $statusStyle = 'background: #fff3cd; color: #856404;';
                                if($production->status == 'processing') {
                                    $statusText = 'Đang xử lý';
                                    $statusClass = 'badge-info';
                                    $statusStyle = 'background: #d1ecf1; color: #0c5460;';
                                } elseif($production->status == 'completed') {
                                    $statusText = 'Hoàn thành';
                                    $statusClass = 'badge-success';
                                    $statusStyle = 'background: #d4edda; color: #155724;';
                                }
                            @endphp
                            <span class="badge {{ $statusClass }}" style="display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; {{ $statusStyle }}">{{ $statusText }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="text-align: center;">
            <a href="{{ url('/admin/production/index') }}" class="button">
                📊 Xem chi tiết trong hệ thống
            </a>
        </div>

        <!--[if mso]>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #e9ecef; color: #666; font-size: 14px;">
        <![endif]-->
            </div>
        </div>

        {{-- FOOTER --}}
        <div class="footer" style="padding: 20px; background: #2c3e50; color: #fff; font-size: 12px;">
            <h3 style="margin: 0 0 10px; font-size: 14px; font-weight: 700;">{{ config('apps.general.homepage_company', 'CÔNG TY CỔ PHẦN PHÙ SA GENOMICS') }}</h3>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>Địa chỉ:</strong> {{ config('apps.general.contact_address', 'K1.15-16, Võ Nguyên Giáp, phường Phú Thứ, quận Cái Răng, TP. Cần Thơ') }}</p>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>CSKH:</strong> {{ config('apps.general.contact_hotline', '02926515678') }} | <strong>Kế toán:</strong> 02926533888</p>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>Email:</strong> <a href="mailto:{{ config('apps.general.contact_email', 'cskh@phusagenomics.com') }}" style="color: #fff; text-decoration: none;">{{ config('apps.general.contact_email', 'cskh@phusagenomics.com') }}</a></p>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>MSDN:</strong> 1801727039</p>
            <p style="margin-top: 10px; font-size: 11px; opacity: 0.9;">Cấp ngày 08/07/2022 tại sở KH-ĐT TP. Cần Thơ</p>
            @if(isset($distribution) && $distribution)
            <p style="margin-top: 10px; font-size: 11px; opacity: 0.8;">Email này được gửi tới bạn vì bạn là nhân viên Vùng KV {{ $distribution->name }}.</p>
            @endif
        </div>
    </div>
</body>
</html>

