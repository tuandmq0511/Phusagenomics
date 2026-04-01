<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đã nhận yêu cầu nạp tiền</title>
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
        .info-message {
            color: #92400e;
            font-size: 1.1em;
            text-align: center;
            margin-bottom: 18px;
            font-weight: 600;
        }
        .transaction-details {
            background: #fef3c7;
            padding: 18px;
            border-radius: 10px;
            margin: 18px 0;
            border-left: 4px solid #f59e0b;
        }
        .detail-row {
            width: 100%;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #fde68a;
        }
        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .label {
            font-weight: bold;
            color: #78350f;
        }
        .value {
            color: #92400e;
            font-weight: 600;
        }
        .highlight {
            color: #d97706;
            font-weight: bold;
            font-size: 1.1em;
        }
        .status-badge {
            background: #fef3c7;
            color: #92400e;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
            border: 1px solid #fbbf24;
        }
        .info-box {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin: 15px 0;
            border-radius: 6px;
        }
        .info-box strong {
            color: #1e40af;
        }
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 15px 0;
            border-radius: 6px;
        }
        .btn {
            padding: 12px 28px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-block;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            color: white !important;
            margin: 10px auto;
            display: block;
            width: fit-content;
        }
        .btn:hover {
            background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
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
        ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        ul li {
            margin: 5px 0;
            color: #1e40af;
        }
    </style>
</head>
<body style="background: #f5f7fa; margin:0; padding:0; font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333;">
    <!--[if mso]>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #f5f7fa;">
        <tr>
            <td style="padding: 20px 0;">
    <![endif]-->
    <div class="container" style="max-width: 800px; margin: 0 auto; background: #fff;">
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
                                $fullLogoPath = public_path($logoPathConfig);
                            @endphp
                            @if(file_exists($fullLogoPath))
                                <img src="{{ $message->embed($fullLogoPath) }}" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            @else
                                @php
                                    $logoUrl = asset($logoPathConfig);
                                @endphp
                                <img src="{{ $logoUrl }}" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            @endif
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
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">⚙ ĐÃ NHẬN YÊU CẦU NẠP TIỀN</h1>
            <p style="margin: 0; font-size: 14px; color: #666; text-align: center;">Yêu cầu nạp tiền vào Quỹ tích lũy của bạn đang được xử lý</p>
        </div>
        
        <div class="content">
            <div class="info-message">
                Xin chào Anh(chị) <strong>{{ $customer->name }}</strong>,<br>
                Chúng tôi đã nhận được yêu cầu nạp tiền vào Quỹ tích lũy của bạn.
            </div>
            
            <div class="transaction-details" style="background: #fef3c7; padding: 18px; border-radius: 10px; margin: 18px 0; border-left: 4px solid #f59e0b;">
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #fde68a;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #fde68a;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #78350f;">Mã giao dịch:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #92400e; font-weight: 600;">{{ $transaction->transaction_code }}</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #fde68a;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #fde68a;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #78350f;">Số tiền nạp:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #d97706; font-weight: bold; font-size: 1.1em;">{{ number_format($transaction->amount) }} VNĐ</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #fde68a;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #fde68a;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #78350f;">⚙ Trạng thái:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #92400e; font-weight: 600;">
                            <span class="status-badge" style="background: #fef3c7; color: #92400e; padding: 6px 12px; border-radius: 20px; font-size: 0.9em; font-weight: bold; border: 1px solid #fbbf24;">⚙ Chờ phê duyệt</span>
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: none; margin-bottom: 0;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 0; padding-bottom: 10px; border-bottom: none;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #78350f;">Thời gian tạo:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #92400e; font-weight: 600;">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
            </div>

            <div class="warning-box">
                <strong>⚠️ Quan trọng:</strong><br>
                Giao dịch của bạn đang trong trạng thái <strong>chờ phê duyệt</strong>. 
                Số dư chưa được cộng vào tài khoản.
            </div>

            <div class="info-box">
                <strong>📌 Các bước tiếp theo:</strong>
                <ul>
                    <li>Admin sẽ xác minh giao dịch chuyển khoản của bạn</li>
                    <li>Thời gian xử lý: <strong>trong vòng 24 giờ làm việc</strong></li>
                    <li>Sau khi được duyệt, số dư sẽ tự động cập nhật</li>
                    <li>Bạn sẽ nhận email thông báo khi giao dịch được phê duyệt</li>
                </ul>
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <a href="{{ url('/accumulated-fund') }}" class="btn" style="padding: 12px 28px; border: none; border-radius: 8px; font-weight: bold; text-decoration: none; text-align: center; font-size: 15px; cursor: pointer; display: inline-block; background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%); color: white !important; margin: 10px auto; width: fit-content;">Xem trạng thái giao dịch</a>
            </div>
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
        </div>
    </div>
</body>
</html>

