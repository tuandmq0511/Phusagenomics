<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo đặt chỗ Lab mới - Quản trị viên</title>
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
        .status.pending {
            background: #fff3cd;
            color: #856404;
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
        .btn-approve {
            background: #48bb78;
            color: white;
        }
        .btn-approve:hover {
            background: #38a169;
        }
        .btn-view {
            background: #4299e1;
            color: white;
        }
        .btn-view:hover {
            background: #3182ce;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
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
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">🔔 ĐẶT CHỖ LAB MỚI - QUẢN TRỊ VIÊN</h1>
        </div>

        {{-- CONTENT --}}
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <div class="content" style="background: #fff; padding: 0;">
                <div class="alert-box">
                    <div class="alert-icon">⚡</div>
                    <div class="alert-content">
                        <h3>Yêu cầu đặt chỗ mới</h3>
                        <p>Một yêu cầu đặt chỗ lab mới vừa được gửi và đang chờ xác nhận từ bạn.</p>
                    </div>
                </div>

                <div class="booking-summary">
                    <div class="summary-title">
                        📋 Thông tin đặt chỗ #{{ $booking->booking_group }}
                    </div>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Thiết bị</div>
                            <div class="detail-value">{{ $deviceName }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Phòng lab</div>
                            <div class="detail-value">{{ $labName }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Địa điểm</div>
                            <div class="detail-value">{{ $locationName }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Ngày đặt</div>
                            <div class="detail-value">{{ \Carbon\Carbon::parse($bookingDate)->format('d/m/Y') }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Khung giờ</div>
                            <div class="detail-value">
                                @php
                                    $requiredSlots = $booking->device->required_slots ?? 1;
                                    $sortedSlots = $timeSlots->sortBy(function($b) {
                                        return $b->start_time;
                                    })->values();
                                    $groups = [];
                                    for ($i = 0; $i < $sortedSlots->count(); $i += $requiredSlots) {
                                        $g = $sortedSlots->slice($i, $requiredSlots);
                                        $groups[] = [
                                            'start' => $g->first()->start_time ?? null,
                                            'end' => $g->last()->end_time ?? null,
                                        ];
                                    }
                                @endphp
                                @foreach($groups as $g)
                                    <div>
                                        {{ $g['start'] ? \Carbon\Carbon::parse($g['start'])->format('H:i') : 'N/A' }} - {{ $g['end'] ? \Carbon\Carbon::parse($g['end'])->format('H:i') : 'N/A' }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0)
                        <div class="detail-item">
                            <div class="detail-label">🧪 Hóa chất & VTTH đã đặt</div>
                            <div class="detail-value">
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
                        @php
                            $deviceCost = ceil($timeSlots->count() / ($booking->device->required_slots ?? 1)) * $booking->device->price;
                            $totalChemical = 0;
                            if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0) {
                                foreach($chemicalSuppliesBooked as $chem) {
                                    $totalChemical += $chem->price_at_booking * ($chem->quantity ?? 1);
                                }
                            }
                            $totalCost = $deviceCost + $totalChemical;
                        @endphp
                        <div class="detail-item">
                            <div class="detail-label">Tiền thiết bị</div>
                            <div class="detail-value">{{ number_format($deviceCost) }} VNĐ</div>
                        </div>
                        @if($totalChemical > 0)
                        <div class="detail-item">
                            <div class="detail-label">Tiền hóa chất & VTTH</div>
                            <div class="detail-value">{{ number_format($totalChemical) }} VNĐ</div>
                        </div>
                        @endif
                        <div class="detail-item">
                            <div class="detail-label">Tổng cộng</div>
                            <div class="detail-value" style="font-weight:bold; color:#00319a;">{{ number_format($totalCost) }} VNĐ</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Trạng thái</div>
                            <div class="detail-value">
                                <span class="status-badge status-pending">Chờ xác nhận</span>
                            </div>
                        </div>
                    </div>
                    @if ($booking->note)
                    <div class="note-section">
                        <strong>📝 Ghi chú từ khách hàng:</strong>
                        <p style="margin: 10px 0 0 0; font-style: italic;">"{{ $booking->note }}"</p>
                    </div>
                    @endif
                </div>

                <div class="customer-info">
                    <div class="summary-title">
                        👤 Thông tin khách hàng
                    </div>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Họ tên</div>
                            <div class="detail-value">{{ $booking->name }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value">{{ $booking->email }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Số điện thoại</div>
                            <div class="detail-value">{{ $booking->phone }}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Thời gian đặt</div>
                            <div class="detail-value">{{ $booking->created_at->format('H:i d/m/Y') }}</div>
                        </div>
                    </div>
                </div>

                {{-- <div class="action-buttons">
                    <a href="" class="btn btn-approve">
                        ✅ Xác nhận đặt chỗ
                    </a>
                    <a href="" class="btn btn-reject">
                        ❌ Từ chối đặt chỗ
                    </a>
                    <a href="" class="btn btn-view">
                        👁️ Xem chi tiết
                    </a>
                </div> --}}

                <div class="quick-actions">
                    <h4>🚀 Hành động nhanh:</h4>
                    <ul>
                        <li>Kiểm tra tình trạng thiết bị và phòng lab</li>
                        <li>Xác nhận không có xung đột lịch trình</li>
                        <li>Liên hệ khách hàng nếu cần thông tin bổ sung</li>
                        <li>Cập nhật trạng thái đặt chỗ trong hệ thống</li>
                    </ul>
                </div>

                <div style="background: #f0f9ff; border: 1px solid #7dd3fc; border-radius: 8px; padding: 20px; margin: 25px 0;">
                    <strong>💡 Lưu ý:</strong>
                    <p style="margin: 10px 0 0 0;">
                        Vui lòng xử lý yêu cầu này trong vòng 2 giờ để đảm bảo trải nghiệm tốt nhất cho khách hàng. 
                        Khách hàng sẽ nhận được email thông báo tự động sau khi bạn thực hiện hành động.
                    </p>
                </div>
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