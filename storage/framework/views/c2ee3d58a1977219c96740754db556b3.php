<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nạp tiền Quỹ tích lũy thành công</title>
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
        .success {
            color: #059669;
            font-size: 1.15em;
            text-align: center;
            margin-bottom: 18px;
            font-weight: bold;
        }
        .transaction-details {
            background: #f8f9fa;
            padding: 18px;
            border-radius: 10px;
            margin: 18px 0;
            border-left: 4px solid #72ACD6;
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
            font-weight: 600;
        }
        .highlight {
            color: #059669;
            font-weight: bold;
            font-size: 1.1em;
        }
        .bonus-alert {
            background: #d1fae5;
            border: 2px solid #059669;
            border-radius: 8px;
            padding: 12px;
            margin: 15px 0;
            text-align: center;
            color: #065f46;
        }
        .info-box {
            background: #EEFFFF;
            border-left: 4px solid #72ACD6;
            padding: 15px;
            margin: 15px 0;
            border-radius: 6px;
        }
        .info-box strong {
            color: #0D0C55;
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
            <h1 style="margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #2c3e50; text-align: center;">🏦 NẠP TIỀN QUỸ TÍCH LŨY THÀNH CÔNG</h1>
        </div>

        
        <div class="section" style="padding: 20px; border-bottom: 1px solid #e8ecef;">
            <div class="content" style="background: #fff; padding: 0;">
            <div class="success">
                Xin chào Anh(chị) <strong><?php echo e($customer->name); ?></strong>,<br>
                Giao dịch nạp tiền vào Quỹ tích lũy của bạn đã được phê duyệt thành công!
            </div>
            
            <div class="transaction-details" style="background: #f8f9fa; padding: 18px; border-radius: 10px; margin: 18px 0; border-left: 4px solid #72ACD6;">
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Mã giao dịch:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333; font-weight: 600;"><?php echo e($transaction->transaction_code); ?></td>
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
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Số tiền nạp vào Quỹ tích lũy:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #059669; font-weight: bold; font-size: 1.1em;"><?php echo e(number_format($transaction->amount)); ?> VNĐ</td>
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
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Số dư Quỹ tích lũy sau khi nạp:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #059669; font-weight: bold; font-size: 1.1em;"><?php echo e(number_format($transaction->balance_after)); ?> VNĐ</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <?php
                    $autoBonus = round($transaction->amount * 0.05, 2); // 5% tự động
                    $totalPromotionalBonus = $promotionBonus + $autoBonus;
                ?>
                <?php if($totalPromotionalBonus > 0): ?>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="border-top: 2px solid #72ACD6; margin-top: 10px; padding-top: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-top: 10px; padding-top: 10px; margin-bottom: 10px; padding-bottom: 10px; border-top: 2px solid #72ACD6; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;"><strong>📌 TK Khuyến mãi nhận được:</strong></td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333; font-weight: 600;"></td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <?php if($promotionBonus > 0): ?>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">• Thưởng từ mã khuyến mãi:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #059669; font-weight: bold; font-size: 1.1em;">+<?php echo e(number_format($promotionBonus)); ?> VNĐ</td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
                <?php endif; ?>
                <?php if($autoBonus > 0): ?>
                <!--[if mso]>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="padding-bottom: 10px; border-bottom: 1px solid #eee;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">• Thưởng 5% tự động:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #059669; font-weight: bold; font-size: 1.1em;">+<?php echo e(number_format($autoBonus)); ?> VNĐ</td>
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
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;"><strong>Tổng TK Khuyến mãi:</strong></td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #059669; font-weight: bold; font-size: 1.1em;"><?php echo e(number_format($totalPromotionalBonus)); ?> VNĐ</td>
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
                        <td style="padding-bottom: 10px; border-bottom: none; margin-bottom: 0;">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin-bottom: 0; padding-bottom: 10px; border-bottom: none;">
                    <tr>
                        <td width="40%" valign="top" style="width: 40%; padding-right: 10px; vertical-align: top; font-weight: bold; color: #555;">Thời gian phê duyệt:</td>
                        <td width="60%" valign="top" align="right" style="width: 60%; text-align: right; vertical-align: top; color: #333; font-weight: 600;"><?php echo e($transaction->approved_at ? $transaction->approved_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i')); ?></td>
                    </tr>
                </table>
                <!--[if mso]>
                        </td>
                    </tr>
                </table>
                <![endif]-->
            </div>

            <?php
                $autoBonus = round($transaction->amount * 0.05, 2);
                $totalPromotionalBonus = $promotionBonus + $autoBonus;
            ?>
            <?php if($totalPromotionalBonus > 0): ?>
            <div class="bonus-alert">
                <strong>🎉 Chúc mừng!</strong><br>
                Bạn đã nhận được <strong><?php echo e(number_format($totalPromotionalBonus)); ?> VNĐ</strong> vào <strong>Tài khoản khuyến mãi</strong>!
                <?php if($promotionBonus > 0 && $autoBonus > 0): ?>
                    <br><small>(<?php echo e(number_format($promotionBonus)); ?> VNĐ từ mã khuyến mãi + <?php echo e(number_format($autoBonus)); ?> VNĐ tự động)</small>
                <?php elseif($promotionBonus > 0): ?>
                    <br><small>(<?php echo e(number_format($promotionBonus)); ?> VNĐ từ mã khuyến mãi)</small>
                <?php else: ?>
                    <br><small>(<?php echo e(number_format($autoBonus)); ?> VNĐ tự động 5%)</small>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="info-box">
                <strong>📌 Thông tin quan trọng:</strong><br>
                • <strong>Quỹ tích lũy:</strong> <?php echo e(number_format($transaction->balance_after)); ?> VNĐ (số tiền nạp gốc)<br>
                <?php if($totalPromotionalBonus > 0): ?>
                • <strong>Tài khoản khuyến mãi:</strong> +<?php echo e(number_format($totalPromotionalBonus)); ?> VNĐ (thưởng từ mã KM + 5% tự động)<br>
                <?php endif; ?>
                • Bạn có thể sử dụng Quỹ tích lũy để thanh toán đơn hàng<br>
                • Xem lịch sử giao dịch tại trang "Quỹ tích lũy" trong tài khoản
            </div>

            <a href="<?php echo e(url('/accumulated-fund')); ?>" class="btn">Xem Quỹ tích lũy của tôi</a>
        </div>
        
        <!--[if mso]>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="background: #f8f9fa; padding: 18px; text-align: center; border-radius: 0 0 14px 14px; font-size: 0.9em; color: #666;">
        <![endif]-->
            </div>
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
</html>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/emails/accumulated-fund-deposit-success.blade.php ENDPATH**/ ?>