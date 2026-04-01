<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán thành công</title>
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
        .section-title {
            margin: 0 0 15px;
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
            padding-bottom: 8px;
            border-bottom: 2px solid #2f5acf;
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
            width: 100%;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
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
        .status.paid {
            background: #d4edda;
            color: #155724;
        }
        .action-buttons {
            width: 100%;
            margin: 0 auto;
            text-align: center;
            margin: 28px 0 18px 0;
            padding: 24px 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            border: 2px solid #dee2e6;
        }
        .btn {
            padding: 18px 48px;
            border-radius: 8px;
            font-weight: 700;
            text-decoration: none;
            text-align: center;
            font-size: 18px;
            line-height: 1.5;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-block;
            letter-spacing: 0.5px;
            margin: 0 8px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }
        .btn-checkin {
            background: #00319a;
            color: #ffffff !important;
            border: 3px solid #00319a;
        }
        .btn-checkin:hover {
            background: #001f66;
            border-color: #001f66;
            box-shadow: 0 8px 16px rgba(0, 49, 154, 0.4);
        }
        .btn-view {
            background: #4299e1;
            color: #ffffff !important;
            border: 3px solid #4299e1;
        }
        .btn-view:hover {
            background: #3182ce;
            border-color: #3182ce;
            box-shadow: 0 8px 16px rgba(66, 153, 225, 0.4);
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
                        <?php
                            $logoPath = isset($logoPath) ? $logoPath : null;
                            $logoSrc = isset($logoSrc) ? $logoSrc : null;
                        ?>
                        <?php if($logoPath && file_exists($logoPath)): ?>
                            <img src="<?php echo e($message->embed($logoPath)); ?>" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                        <?php elseif($logoSrc && strpos($logoSrc, 'data:') === 0): ?>
                            <img src="<?php echo e($logoSrc); ?>" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                        <?php else: ?>
                            <?php
                                $logoPathConfig = config('apps.general.homepage_logo', '/userfiles/image/logo/PHUSA.png');
                                $fullLogoPath = public_path($logoPathConfig);
                            ?>
                            <?php if(file_exists($fullLogoPath)): ?>
                                <img src="<?php echo e($message->embed($fullLogoPath)); ?>" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            <?php else: ?>
                                <?php
                                    $logoUrl = asset($logoPathConfig);
                                ?>
                                <img src="<?php echo e($logoUrl); ?>" alt="PHUSA GENOMICS" width="150" style="width: 150px; max-width: 180px; height: auto; display: block; border: 0;">
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td valign="middle" align="right" style="vertical-align: middle; text-align: right;">
                        <h2 style="margin: 0 0 8px 0; font-size: 16px; font-weight: 700; color: #2c3e50;"><?php echo e(config('apps.general.homepage_company', 'CÔNG TY CỔ PHẦN PHÙ SA GENOMICS')); ?></h2>
                        <p style="margin: 4px 0; font-size: 12px; color: #555;"><?php echo e(config('apps.general.contact_address', 'K1.15-16, Võ Nguyên Giáp, phường Phú Thứ, quận Cái Răng, TP. Cần Thơ')); ?></p>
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

        
        <div class="title-section" style="padding: 20px; background: #f8f9fa; border-bottom: 1px solid #e8ecef;">
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">✅ THANH TOÁN THÀNH CÔNG</h1>
        </div>

        
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <div class="content" style="background: #fff; padding: 0;">
            <div class="booking-details" style="background: #f8f9fa; padding: 18px; border-radius: 6px; margin: 18px 0; border: 1px solid #e0e0e0;">
                <h3 style="margin: 0 0 15px 0; font-size: 16px; font-weight: 700; color: #2c3e50; padding-bottom: 8px; border-bottom: 2px solid #2f5acf;">💳 Thông tin thanh toán</h3>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Mã giao dịch: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;">#<?php echo e($bookings->first()->booking_group); ?></td>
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
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Phương thức thanh toán: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;">
                            <?php if(in_array($bookings->first()->payment_method, ['token_wallet', 'accumulated_fund'])): ?>
                                Quỹ tích lũy
                            <?php else: ?>
                                Chuyển khoản ngân hàng
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <?php
                    $requiredSlots = $bookings->first()->device->required_slots ?? 1;
                    $deviceCost = ceil($bookings->count() / $requiredSlots) * $bookings->first()->device->price;
                    $totalChemical = 0;
                    if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0) {
                        foreach($chemicalSuppliesBooked as $chem) {
                            $totalChemical += $chem->price_at_booking * ($chem->quantity ?? 1);
                        }
                    }
                    $totalCost = $deviceCost + $totalChemical;
                ?>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Tiền thiết bị: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;"><?php echo e(number_format($deviceCost)); ?> VNĐ</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <?php if($totalChemical > 0): ?>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Tiền hóa chất & VTTH: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;"><?php echo e(number_format($totalChemical)); ?> VNĐ</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <?php endif; ?>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Tổng cộng: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; font-weight: bold; color: #00319a;"><?php echo e(number_format($totalCost)); ?> VNĐ</td>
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
                        <td style="padding-bottom: 10px; border-bottom: none;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 0; padding-bottom: 10px; border-bottom: none;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Trạng thái: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;">
                            <span class="status paid" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.95em; font-weight: bold; background: #d4edda; color: #155724;">✅ Đã thanh toán</span>
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
            </div>
            <div class="booking-details" style="background: #f8f9fa; padding: 18px; border-radius: 6px; margin: 18px 0; border: 1px solid #e0e0e0;">
                <h3 style="margin: 0 0 15px 0; font-size: 16px; font-weight: 700; color: #2c3e50; padding-bottom: 8px; border-bottom: 2px solid #2f5acf;">📋 Thông tin đặt lịch</h3>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Mã đặt lịch: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;">#<?php echo e($bookings->first()->booking_group); ?></td>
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
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Thiết bị: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;"><?php echo e($deviceName); ?></td>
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
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Phòng lab: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;"><?php echo e($labName); ?></td>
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
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Địa điểm: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;"><?php echo e($locationName); ?></td>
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
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Ngày sử dụng: &nbsp;</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333;"><?php echo e(\Carbon\Carbon::parse($bookingDate)->format('d/m/Y')); ?></td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <div class="detail-row">
                    <span class="label">Khung giờ:&nbsp;</span>
                    <span class="value">
                        <?php
                            $requiredSlots = $bookings->first()->device->required_slots ?? 1;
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
                        ?>
                        <ul class="time-slots">
                            <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo e($g['start'] ? \Carbon\Carbon::parse($g['start'])->format('H:i') : 'N/A'); ?> - <?php echo e($g['end'] ? \Carbon\Carbon::parse($g['end'])->format('H:i') : 'N/A'); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </span>
                </div>
                <?php if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0): ?>
                <div class="detail-row">
                    <div class="label">🧪 Hóa chất & VTTH đã đặt:&nbsp;</div>
                    <div class="value">
                        <ul style="padding-left: 18px; margin: 0;">
                            <?php $__currentLoopData = $chemicalSuppliesBooked; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <strong><?php echo e($chem->name); ?></strong>
                                    <?php if($chem->description): ?>
                                        <div style="font-size:0.95em; color:#666; margin-bottom:2px;"><?php echo e($chem->description); ?></div>
                                    <?php endif; ?>
                                    <span style="color:#1976d2; font-weight:600;"><?php echo e(number_format($chem->price_at_booking)); ?> VNĐ</span>
                                    <?php if(isset($chem->quantity) && $chem->quantity > 1): ?>
                                        <span style="color:#888;"> x <?php echo e($chem->quantity); ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="qr-section">
                <h3>📱 QR Code Check-in</h3>
                <div class="qr-code">
                    <?php echo $qrCode; ?>

                </div>
                <div class="qr-link" style="margin: 15px 0; text-align: center;">
                    <?php if(isset($qrUrl) && $qrUrl): ?>
                        <a href="<?php echo e($qrUrl); ?>" target="_blank" style="display: inline-block; padding: 12px 24px; background: #f8f9fa; color: #00319a !important; font-weight: 700; text-decoration: none; border-radius: 6px; border: 2px solid #00319a; font-size: 14px;">
                            👉 Xem hoặc tải mã QR Check-in
                        </a>
                    <?php endif; ?>
                </div>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td align="center" style="padding: 24px 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 10px; border: 2px solid #dee2e6;">
            <![endif]-->
                <div class="action-buttons" style="text-align: center; margin: 28px 0 18px 0; padding: 24px 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 10px; border: 2px solid #dee2e6;">
                    <a href="<?php echo e(route('lab-booking.show-checkin', $bookings->first()->id)); ?>" class="btn btn-checkin" style="display: inline-block; padding: 18px 48px; background: #00319a; color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 18px; line-height: 1.5; text-align: center; border: 3px solid #00319a; box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2); letter-spacing: 0.5px; margin-right: 15px;">
                        🚪 CHECK-IN NGAY
                    </a>
                    <a href="<?php echo e(route('lab-booking.show-checkin', $bookings->first()->id)); ?>" class="btn btn-view" style="display: inline-block; padding: 18px 48px; background: #4299e1; color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 18px; line-height: 1.5; text-align: center; border: 3px solid #4299e1; box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2); letter-spacing: 0.5px; margin-left: 15px;">
                        👁️ XEM CHI TIẾT
                    </a>
                </div>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <div class="qr-note">
                    <p><strong>Hướng dẫn sử dụng:&nbsp;</strong></p>
                    <ul style="text-align: left; margin: 10px 0;">
                        <li>Hiển thị QR code này khi đến phòng lab</li>
                        <li>Quét QR code để xác nhận check-in</li>
                        <li>QR code chỉ có hiệu lực trong thời gian đặt lịch</li>
                    </ul>
                </div>
            </div>
            <div class="booking-details">
                <h3>📞 Thông tin liên hệ</h3>
                <div class="detail-row">
                    <span class="label">Email:&nbsp;</span>
                    <span class="value"><?php echo e(env('EMAIL')); ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">Điện thoại:&nbsp;</span>
                    <span class="value"><?php echo e(env('PHONE')); ?></span>
                </div>
            </div>
        </div>

        
        <div class="section" style="padding: 20px; text-align: center; background: #f8f9fa; border-bottom: 1px solid #e8ecef;">
            <p style="margin: 8px 0; font-size: 14px; color: #333;"><strong>Chân thành cảm ơn Quý khách đã sử dụng dịch vụ của Phù Sa Genomics.</strong></p>
            <p style="margin: 8px 0; font-size: 14px; color: #333;"><strong>Trân trọng!</strong></p>
        </div>

        
        <div class="footer" style="padding: 20px; background: #2c3e50; color: #fff; font-size: 12px;">
            <h3 style="margin: 0 0 10px; font-size: 14px; font-weight: 700;"><?php echo e(config('apps.general.homepage_company', 'CÔNG TY CỔ PHẦN PHÙ SA GENOMICS')); ?></h3>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>Địa chỉ:</strong> <?php echo e(config('apps.general.contact_address', 'K1.15-16, Võ Nguyên Giáp, phường Phú Thứ, quận Cái Răng, TP. Cần Thơ')); ?></p>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>CSKH:</strong> <?php echo e(config('apps.general.contact_hotline', '02926515678')); ?> | <strong>Kế toán:</strong> 02926533888</p>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>Email:</strong> <a href="mailto:<?php echo e(config('apps.general.contact_email', 'cskh@phusagenomics.com')); ?>" style="color: #fff; text-decoration: none;"><?php echo e(config('apps.general.contact_email', 'cskh@phusagenomics.com')); ?></a></p>
            <p style="margin: 4px 0; line-height: 1.6;"><strong>MSDN:</strong> 1801727039</p>
            <p style="margin-top: 10px; font-size: 11px; opacity: 0.9;">Cấp ngày 08/07/2022 tại sở KH-ĐT TP. Cần Thơ</p>
        </div>
    </div>
</body>
</html><?php /**PATH C:\xampp\htdocs\phusa\resources\views/emails/booking-notification-payment-success.blade.php ENDPATH**/ ?>