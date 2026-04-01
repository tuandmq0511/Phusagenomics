<!DOCTYPE html>
<html>
<head>
    <base href="{{ config('app.url') }}" />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông tin check-in</title>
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
        .booking-details {
            background: #f8f9fa;
            padding: 18px;
            border-radius: 10px;
            margin: 18px 0;
        }
        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .detail-row .label,
        .detail-row .value {
            display: table-cell;
            vertical-align: top;
        }
        .detail-row .label {
            width: 40%;
            padding-right: 10px;
        }
        .detail-row .value {
            width: 60%;
            text-align: right;
        }
        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .label {
            font-weight: bold;
            color: #555;
        }
        .value {
            color: #333;
        }
        .status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.95em;
            font-weight: bold;
        }
        .status.confirmed {
            background: #e6f0ff;
            color: #00319a;
        }
        .action-buttons {
            display: table;
            width: 100%;
            margin: 0 auto;
            text-align: center;
            margin: 28px 0 18px 0;
            padding: 18px 0 0 0;
            background: #f8f9fa;
            border-radius: 10px;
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
        }
        .btn-checkin {
            background: #00319a;
            color: white;
        }
        .btn-checkin:hover {
            background: #001f66;
        }
        .btn-view {
            background: #4d7fff;
            color: white;
        }
        .btn-view:hover {
            background: #00319a;
        }
        .warning {
            background: #e6f0ff;
            border: 1px solid #b3d4ff;
            color: #00319a;
            padding: 14px 18px;
            border-radius: 10px;
            margin: 18px 0;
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
            .content {
                padding: 12px 6px;
            }
            .booking-details {
                padding: 10px 6px;
            }
            .action-buttons {
                padding: 10px 0 0 0;
            }
            .action-buttons .btn {
                margin: 8px 0;
                display: block;
            }
            .btn {
                width: 100%;
                font-size: 15px;
                padding: 12px 0;
            }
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
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">🚪 THÔNG TIN CHECK-IN</h1>
        </div>

        {{-- CONTENT --}}
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <div class="content" style="background: #fff; padding: 0;">
            <p>Xin chào Anh(chị) <strong>{{ $booking->name }}</strong>,</p>

            <h3>🔑 Mã QR Check-in</h3>
            <div class="qr-section">
                <p style="margin-bottom: 15px; color: #666;">Vui lòng bấm vào đường dẫn bên dưới để xem hoặc tải mã QR check-in cho tất cả các khung giờ của bạn trong ngày.</p>
                @if(isset($qrUrl) && $qrUrl)
                    <a href="{{ $qrUrl }}" target="_blank" style="color: #00319a; font-weight: bold; text-decoration: underline;">
                        👉 Bấm vào đây để xem mã QR Check-in
                    </a>
                @else
                    <div style="padding: 20px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 8px; text-align: center;">
                        <p style="margin: 0; color: #666;">QR Code không khả dụng</p>
                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #999;">Vui lòng liên hệ quản lý để được hỗ trợ.</p>
                    </div>
                @endif
                <p style="margin-top: 15px; font-size: 12px; color: #888;">Mã tham chiếu: #{{ $booking->booking_group }}</p>
            </div>

            <div class="warning">
                <strong>📋 Hướng dẫn check-in:</strong>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li>Vui lòng có mặt đúng giờ đã đặt</li>
                    <li>Quét mã QR tại thiết bị hoặc cửa phòng lab</li>
                    <li>Đảm bảo đúng thời gian đã đặt</li>
                    <li>Mang theo giấy tờ tùy thân để xác minh</li>
                    <li>Liên hệ quản lý phòng lab nếu gặp vấn đề</li>
                </ul>
            </div>

            <div class="booking-details">
                <h3>📋 Thông tin đặt lịch</h3>
                <div class="detail-row">
                    <span class="label">Mã đặt lịch:&nbsp;</span>
                    <span class="value">#{{ $booking->booking_group }}</span>
                </div>
                <div class="detail-row">
                    <span class="label">Thiết bị:&nbsp;</span>
                    <span class="value">{{ $deviceName }}</span>
                </div>
                <div class="detail-row">
                    <span class="label">Phòng lab:&nbsp;</span>
                    <span class="value">{{ $labName }}</span>
                </div>
                <div class="detail-row">
                    <span class="label">Địa điểm:&nbsp;</span>
                    <span class="value">{{ $locationName }}</span>
                </div>
                <div class="detail-row">
                    <span class="label">Ngày sử dụng:&nbsp;</span>
                    <span class="value">{{ \Carbon\Carbon::parse($bookingDate)->format('d/m/Y') }}</span>
                </div>
                <div class="detail-row">
                    <span class="label">Khung giờ:&nbsp;</span>
                    <span class="value">
                        @if(isset($bookings) && $bookings->isNotEmpty())
                            @php
                                $requiredSlots = $booking->device->required_slots ?? 1;
                                $sortedSlots = $bookings->sortBy(function($b) {
                                    return $b->timeSlot ? $b->timeSlot->start_time : '';
                                })->values();
                                $groups = [];
                                for ($i = 0; $i < $sortedSlots->count(); $i += $requiredSlots) {
                                    $g = $sortedSlots->slice($i, $requiredSlots);
                                    $groups[] = [
                                        'start' => $g->first()->timeSlot->start_time ?? null,
                                        'end' => $g->last()->timeSlot->end_time ?? null,
                                    ];
                                }
                            @endphp
                            <ul class="time-slots">
                                @foreach($groups as $g)
                                    <li>{{ $g['start'] ? \Carbon\Carbon::parse($g['start'])->format('H:i') : 'N/A' }} - {{ $g['end'] ? \Carbon\Carbon::parse($g['end'])->format('H:i') : 'N/A' }}</li>
                                @endforeach
                            </ul>
                        @else
                            <span>{{ $timeSlot ?? 'N/A' }}</span>
                        @endif
                    </span>
                </div>
                @if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0)
                <div class="detail-row">
                    <div class="label">🧪 Hóa chất & VTTH đã đặt:&nbsp;</div>
                    <div class="value">
                        <ul style="padding-left: 18px; margin: 0;">
                            @foreach($chemicalSuppliesBooked as $chem)
                                <li>
                                    <strong>{{ $chem->name }}</strong>
                                    @if($chem->description)
                                        <div style="font-size:0.95em; color:#666; margin-bottom:2px;">{{ $chem->description }}</div>
                                    @endif
                                    <span style="color:#1976d2; font-weight:600;">{{ number_format($chem->price_at_booking) }} VNĐ</span>
                                    @if(isset($chem->quantity) && $chem->quantity > 1)
                                        <span style="color:#888;"> x {{ $chem->quantity }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endif
                <div class="detail-row">
                    <span class="label">Trạng thái:&nbsp;</span>
                    <span class="value">✅ Đã xác nhận - Sẵn sàng check-in</span>
                </div>
            </div>

            <div class="action-buttons">
                <a href="{{ route('lab-booking.show-checkin', $booking->id) }}" class="btn btn-checkin" style="margin-right: 10px;">
                    🚪 Check-in ngay
                </a>

                <a href="{{ route('lab-booking.show-checkin', $booking->id) }}" class="btn btn-view">
                    👁️ Xem chi tiết
                </a>
            </div>

            <div class="booking-details">
                <h3>📞 Thông tin liên hệ</h3>
                <div class="detail-row">
                    <span class="label">Email:&nbsp;</span>
                    <span class="value">{{ env('EMAIL') }}</span>
                </div>
                <div class="detail-row">
                    <span class="label">Điện thoại:&nbsp;</span>
                    <span class="value">{{ env('PHONE') }}</span>
                </div>
            </div>
        </div>

        {{-- CLOSING --}}
        <div class="section" style="padding: 20px; text-align: center; background: #f8f9fa; border-bottom: 1px solid #e8ecef;">
            <p style="margin: 8px 0; font-size: 14px; color: #333;">Nếu bạn có bất kỳ câu hỏi nào, vui lòng liên hệ với chúng tôi qua:</p>
            <p style="margin: 8px 0; font-size: 14px; color: #333;">📧 Email: {{ env('EMAIL') }} | 📞 Hotline: {{ env('PHONE') }}</p>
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