<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Chào mừng đến với {{ config('app.name') }}</title>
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
        
        p {
            line-height: 1.7;
            font-size: 16px;
            margin: 18px 0;
        }
        .cta-btn {
            display: inline-block;
            background-color: #4299e1;
            color: #ffffff !important;
            padding: 18px 48px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 700;
            text-decoration: none;
            margin: 24px 0 0 0;
            border: 3px solid #4299e1;
            box-shadow: 0 6px 12px rgba(66, 153, 225, 0.4);
            letter-spacing: 0.5px;
        }
        .cta-btn:hover {
            background-color: #3182ce;
            border-color: #3182ce;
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
                        @if(isset($logoPath) && $logoPath && file_exists($logoPath))
                            <img src="{{ $message->embed($logoPath) }}" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                        @elseif(isset($logoSrc) && $logoSrc && strpos($logoSrc, 'data:') === 0)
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
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">🎉 CHÀO MỪNG, {{ $data['name'] }}!</h1>
        </div>

        {{-- CONTENT --}}
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <div class="content" style="background: #fff; padding: 0;">

        <p>Cảm ơn bạn đã đăng ký tài khoản tại <strong>{{ config('app.name') }}</strong>!</p>

        <p>Chúng tôi rất vui khi có bạn đồng hành cùng hệ thống. Hy vọng bạn sẽ có trải nghiệm thật tuyệt vời và hữu ích khi sử dụng các dịch vụ của chúng tôi.</p>

        <!--[if mso]>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td align="center" style="padding: 20px 0;">
        <![endif]-->
        <div style="text-align: center; margin: 24px 0; padding: 24px 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 8px; border: 2px solid #dee2e6;">
            <a href="{{ url('/') }}" class="cta-btn" style="display: inline-block; padding: 18px 48px; background: #4299e1; color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 18px; line-height: 1.5; text-align: center; border: 3px solid #4299e1; box-shadow: 0 6px 12px rgba(66, 153, 225, 0.4); letter-spacing: 0.5px;">
                🚀 KHÁM PHÁ NGAY
            </a>
        </div>
        <!--[if mso]>
                </td>
            </tr>
        </table>
        <![endif]-->

        <p>Nếu bạn cần bất kỳ hỗ trợ nào, đừng ngần ngại liên hệ với chúng tôi.</p>

        <p>Trân trọng,<br>
        Đội ngũ hỗ trợ<br>
        <strong>{{ config('app.name') }}</strong></p>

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
