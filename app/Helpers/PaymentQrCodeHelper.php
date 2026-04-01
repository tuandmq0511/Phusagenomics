<?php

namespace App\Helpers;

use App\Models\Order;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Log;

class PaymentQrCodeHelper
{
    /**
     * Generate QR code for payment
     */
    public static function generatePaymentQrCode(Order $order, $size = 200)
    {
        try {
            // Tạo nội dung QR code cho thanh toán
            $qrContent = self::generatePaymentQrContent($order);
            
            if (!$qrContent) {
                return null;
            }

            // Tạo thư mục nếu chưa tồn tại
            $directory = public_path('qrcodes/payments');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            $filename = "payment_order_{$order->code}.svg";
            $path = $directory . '/' . $filename;

            // Thử sử dụng SimpleSoftwareIO QR Code trước
            try {
                $qrCodeContent = QrCode::size($size)
                    ->margin(2)
                    ->errorCorrection('M')
                    ->format('svg')
                    ->encoding('UTF-8')
                    ->generate($qrContent);
            } catch (\Exception $e) {
                // Nếu lỗi imagick, sử dụng Bacon QR Code
                Log::warning('SimpleSoftwareIO QR Code failed, using Bacon QR Code: ' . $e->getMessage());
                $qrCodeContent = self::generateBaconQrCode($qrContent, $size);
            }

            file_put_contents($path, $qrCodeContent);

            return [
                'content' => $qrCodeContent,
                'path' => $path,
                'url' => asset('qrcodes/payments/' . $filename),
                'filename' => $filename
            ];

        } catch (\Exception $e) {
            Log::error('Payment QR Code generation failed: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
            return null;
        }
    }

    /**
     * Generate QR code content for payment
     * Sử dụng thông tin ngân hàng từ config (giống payment page)
     */
    private static function generatePaymentQrContent(Order $order)
    {
        // Kiểm tra cấu hình QR code
        if (!config('bank_transfer.qr_code.enabled', true)) {
            return null;
        }
        
        // Tạo nội dung chuyển khoản
        $transferContent = $order->fullname . ' thanh toan don hang #ĐH' . $order->id;
        $totalAmount = $order->cart['cartTotal'] ?? 0;
        
        // Tạo QR code content với thông tin ngân hàng (giống payment.blade.php)
        $qrContent = config('bank_transfer.bank_name', '') . "\n" . 
                     config('bank_transfer.account_number', '') . "\n" . 
                     config('bank_transfer.account_holder', '') . "\n" .
                     "Số tiền: " . number_format($totalAmount) . "đ\n" .
                     "Nội dung: " . $transferContent;
        
        return $qrContent;
    }

    /**
     * Generate QR code using Bacon QR Code (fallback)
     */
    private static function generateBaconQrCode($content, $size = 200)
    {
        try {
            $renderer = new ImageRenderer(
                new RendererStyle($size),
                new SvgImageBackEnd()
            );
            
            $writer = new Writer($renderer);
            $svgContent = $writer->writeString($content);
            
            return $svgContent;
        } catch (\Exception $e) {
            Log::error('Bacon QR Code generation failed: ' . $e->getMessage());
            // Fallback: tạo SVG đơn giản với text
            return self::generateSimpleSvgQrCode($content, $size);
        }
    }

    /**
     * Generate simple SVG QR code with text (final fallback)
     */
    private static function generateSimpleSvgQrCode($content, $size = 200)
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">';
        $svg .= '<rect width="' . $size . '" height="' . $size . '" fill="white" stroke="black" stroke-width="2"/>';
        $svg .= '<text x="' . ($size/2) . '" y="' . ($size/2) . '" text-anchor="middle" dy=".3em" font-family="Arial, sans-serif" font-size="12" fill="black">';
        $svg .= htmlspecialchars($content);
        $svg .= '</text>';
        $svg .= '</svg>';
        
        return $svg;
    }

    /**
     * Get QR code URL for order (generate if not exists)
     * Ưu tiên sử dụng QR image tĩnh từ config nếu có
     * Ưu tiên cao nhất: Chuỗi VietQR EMV nếu được cấu hình
     */
    public static function getPaymentQrCodeUrl(Order $order, $size = 200)
    {
        // Kiểm tra cấu hình QR code có được bật không
        if (!config('bank_transfer.qr_code.enabled', true)) {
            return null;
        }
        
        // ƯU TIÊN CAO NHẤT: Sử dụng chuỗi VietQR EMV động nếu được cấu hình
        if (config('bank_transfer.qr_code.use_vietqr', false)) {
            // Tạo QR code động với số tiền và nội dung từ đơn hàng
            $result = self::generateDynamicVietQrForOrder($order, $size);
            if ($result) {
                return $result['url'];
            }
            
            // Fallback: dùng chuỗi VietQR tĩnh nếu không tạo được động
            $vietQrString = config('bank_transfer.qr_code.vietqr_string');
            if (!empty($vietQrString)) {
                $filename = "vietqr_payment.svg";
                $result = self::generateQrCodeFromVietQrString($vietQrString, $size, $filename, 'svg');
                if ($result) {
                    return $result['url'];
                }
            }
        }
        
        // Nếu không dùng API và có QR image tĩnh, sử dụng image tĩnh
        if (!config('bank_transfer.qr_code.use_api', false)) {
            $qrImagePath = config('bank_transfer.qr_code.image_path', '/images/qr-payment.png');
            if ($qrImagePath && file_exists(public_path($qrImagePath))) {
                return asset($qrImagePath);
            }
        }
        
        // Nếu dùng API, tạo QR code động với thông tin ngân hàng
        if (config('bank_transfer.qr_code.use_api', false)) {
            $transferContent = $order->fullname . ' thanh toan don hang #ĐH' . $order->id;
            $totalAmount = $order->cart['cartTotal'] ?? 0;
            
            $qrContent = config('bank_transfer.bank_name', '') . "\n" . 
                         config('bank_transfer.account_number', '') . "\n" . 
                         config('bank_transfer.account_holder', '') . "\n" .
                         "Số tiền: " . number_format($totalAmount) . "đ\n" .
                         "Nội dung: " . $transferContent;
            
            $qrApiUrl = config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/');
            return $qrApiUrl . '?size=' . $size . 'x' . $size . '&data=' . urlencode($qrContent);
        }
        
        // Fallback: generate QR code local với thông tin ngân hàng
        $filename = "payment_order_{$order->code}.svg";
        $path = public_path('qrcodes/payments/' . $filename);
        
        // Nếu file chưa tồn tại, tạo mới
        if (!file_exists($path)) {
            $result = self::generatePaymentQrCode($order, $size);
            if ($result) {
                return $result['url'];
            }
        }
        
        return asset('qrcodes/payments/' . $filename);
    }

    /**
     * Generate QR code content for email (returns URL or base64 PNG)
     */
    public static function generatePaymentQrCodeForEmail(Order $order, $size = 150)
    {
        try {
            $qrContent = self::generatePaymentQrContent($order);
            
            if (!$qrContent) {
                return null;
            }

            // Tạo thư mục nếu chưa tồn tại
            $directory = public_path('qrcodes/payments');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            $filename = "payment_order_{$order->code}.png";
            $path = $directory . '/' . $filename;

            // Ưu tiên tạo PNG (tốt nhất cho email - được hỗ trợ rộng rãi)
            try {
                $qrCodeContent = QrCode::size($size)
                    ->margin(2)
                    ->errorCorrection('M')
                    ->format('png')
                    ->encoding('UTF-8')
                    ->generate($qrContent);
                
                // Lưu PNG file
                file_put_contents($path, $qrCodeContent);
                
                // Trả về base64 PNG để embed trong email (không bị chặn bởi email clients)
                return 'data:image/png;base64,' . base64_encode($qrCodeContent);
                
            } catch (\Exception $e) {
                // Nếu PNG không được (cần imagick), thử SVG
                Log::warning('PNG QR Code generation failed, trying SVG: ' . $e->getMessage());
                
                try {
                    $qrCodeContent = QrCode::size($size)
                        ->margin(2)
                        ->errorCorrection('M')
                        ->format('svg')
                        ->encoding('UTF-8')
                        ->generate($qrContent);
                    
                    // Lưu SVG file
                    $svgPath = str_replace('.png', '.svg', $path);
                    file_put_contents($svgPath, $qrCodeContent);
                    
                    // Trả về base64 SVG để embed trong email
                    return 'data:image/svg+xml;base64,' . base64_encode($qrCodeContent);
                    
                } catch (\Exception $e2) {
                    // Fallback: dùng Bacon QR Code để tạo SVG
                    Log::warning('SVG QR Code generation failed, using Bacon QR Code: ' . $e2->getMessage());
                    
                    $qrCodeContent = self::generateBaconQrCode($qrContent, $size);
                    $svgPath = str_replace('.png', '.svg', $path);
                    file_put_contents($svgPath, $qrCodeContent);
                    
                    // Trả về base64 SVG
                    return 'data:image/svg+xml;base64,' . base64_encode($qrCodeContent);
                }
            }

        } catch (\Exception $e) {
            Log::error('Payment QR Code generation for email failed: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
            return null;
        }
    }

    /**
     * Generate QR code from VietQR EMV string
     * Tạo QR code thanh toán từ chuỗi VietQR EMV đã được mã hóa sẵn
     * 
     * @param string $vietQrString Chuỗi VietQR EMV (ví dụ: 00020101021138540010A00000072701240006970452011018017270390208QRIBFTTA53037045802VN63046C49)
     * @param int $size Kích thước QR code (mặc định 300)
     * @param string|null $filename Tên file (nếu null sẽ tự động tạo)
     * @param string $format Định dạng file: 'svg' hoặc 'png' (mặc định 'svg')
     * @return array|null Trả về array chứa content, path, url, filename hoặc null nếu lỗi
     */
    public static function generateQrCodeFromVietQrString($vietQrString, $size = 300, $filename = null, $format = 'svg')
    {
        try {
            if (empty($vietQrString)) {
                Log::error('VietQR string is empty');
                return null;
            }

            // Tạo thư mục nếu chưa tồn tại
            $directory = public_path('qrcodes/payments');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            // Tạo tên file nếu chưa có
            if (!$filename) {
                $hash = substr(md5($vietQrString), 0, 8);
                $filename = "vietqr_{$hash}.{$format}";
            } else {
                // Đảm bảo extension đúng
                $filename = preg_replace('/\.(svg|png)$/i', '', $filename) . ".{$format}";
            }

            $path = $directory . '/' . $filename;

            // Thử sử dụng SimpleSoftwareIO QR Code trước
            try {
                $qrCodeContent = QrCode::size($size)
                    ->margin(2)
                    ->errorCorrection('M')
                    ->format($format)
                    ->encoding('UTF-8')
                    ->generate($vietQrString);
            } catch (\Exception $e) {
                // Nếu lỗi, sử dụng Bacon QR Code (chỉ hỗ trợ SVG)
                Log::warning('SimpleSoftwareIO QR Code failed, using Bacon QR Code: ' . $e->getMessage());
                if ($format === 'svg') {
                    $qrCodeContent = self::generateBaconQrCode($vietQrString, $size);
                } else {
                    // Nếu cần PNG nhưng không có imagick, tạo SVG thay thế
                    Log::warning('PNG format not available, generating SVG instead');
                    $filename = str_replace('.png', '.svg', $filename);
                    $path = str_replace('.png', '.svg', $path);
                    $qrCodeContent = self::generateBaconQrCode($vietQrString, $size);
                }
            }

            // Lưu file
            file_put_contents($path, $qrCodeContent);

            return [
                'content' => $qrCodeContent,
                'path' => $path,
                'url' => asset('qrcodes/payments/' . $filename),
                'filename' => $filename,
                'vietqr_string' => $vietQrString
            ];

        } catch (\Exception $e) {
            Log::error('VietQR QR Code generation failed: ' . $e->getMessage(), [
                'vietqr_string_length' => strlen($vietQrString ?? ''),
                'size' => $size,
                'format' => $format
            ]);
            return null;
        }
    }

    /**
     * Get QR code URL from VietQR string (generate if not exists)
     * Lấy URL QR code từ chuỗi VietQR (tạo mới nếu chưa tồn tại)
     * 
     * @param string $vietQrString Chuỗi VietQR EMV
     * @param int $size Kích thước QR code
     * @param string $format Định dạng file: 'svg' hoặc 'png'
     * @return string|null URL của QR code hoặc null nếu lỗi
     */
    public static function getQrCodeUrlFromVietQrString($vietQrString, $size = 300, $format = 'svg')
    {
        try {
            if (empty($vietQrString)) {
                return null;
            }

            // Tạo hash để tạo tên file cố định
            $hash = substr(md5($vietQrString), 0, 8);
            $filename = "vietqr_{$hash}.{$format}";
            $path = public_path('qrcodes/payments/' . $filename);

            // Nếu file chưa tồn tại, tạo mới
            if (!file_exists($path)) {
                $result = self::generateQrCodeFromVietQrString($vietQrString, $size, $filename, $format);
                if ($result) {
                    return $result['url'];
                }
                return null;
            }

            return asset('qrcodes/payments/' . $filename);

        } catch (\Exception $e) {
            Log::error('Get VietQR QR Code URL failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate VietQR string using VietQR API
     * Tạo chuỗi VietQR bằng cách gọi VietQR API
     * 
     * @param string $accountNo Số tài khoản
     * @param string $accountName Tên chủ tài khoản
     * @param int $acqId Mã ngân hàng (BIN)
     * @param float $amount Số tiền (VND)
     * @param string $addInfo Nội dung chuyển khoản
     * @return string|null Chuỗi VietQR EMV hoặc null nếu lỗi
     */
    public static function generateVietQrStringFromApi($accountNo, $accountName, $acqId, $amount = 0, $addInfo = '')
    {
        try {
            // Sử dụng VietQR API để generate
            // API endpoint: https://api.vietqr.io/v2/generate hoặc https://dev.vietqr.org/vqr/
            
            // Thử nhiều endpoint khác nhau
            $apiUrls = [
                'https://api.vietqr.io/v2/generate',
                'https://api.vietqr.io/v1/generate',
                'https://dev.vietqr.org/vqr/generate'
            ];
            
            // Giữ nguyên nội dung gốc, chỉ cắt khi quá dài (100 ký tự)
            // API VietQR thường chấp nhận đến 100 ký tự cho addInfo
            $optimizedContent = self::optimizeTransferContent($addInfo, 100);
            
            // Log để debug
            Log::info('VietQR content', [
                'original' => $addInfo,
                'optimized' => $optimizedContent,
                'original_length' => mb_strlen($addInfo, 'UTF-8'),
                'optimized_length' => mb_strlen($optimizedContent, 'UTF-8')
            ]);
            
            $data = [
                'accountNo' => $accountNo,
                'accountName' => $accountName,
                'acqId' => (string) $acqId,
                'amount' => (int) $amount,
                'addInfo' => $optimizedContent, // Tối đa 100 ký tự
            ];
            
            // Thử từng endpoint
            foreach ($apiUrls as $apiUrl) {
                try {
                    $result = self::callVietQrApi($apiUrl, $data);
                    if ($result) {
                        return $result;
                    }
                } catch (\Exception $e) {
                    Log::warning("VietQR API endpoint failed: {$apiUrl}", ['error' => $e->getMessage()]);
                    continue;
                }
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('Generate VietQR from API failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Call VietQR API
     * Gọi VietQR API
     * 
     * @param string $apiUrl URL của API
     * @param array $data Dữ liệu gửi đi
     * @return string|null Chuỗi VietQR EMV hoặc null
     */
    private static function callVietQrApi($apiUrl, $data)
    {
        // Thử format text trước
        $data['format'] = 'text';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new \Exception('CURL error: ' . $error);
        }
        
        if ($httpCode !== 200) {
            throw new \Exception('HTTP error: ' . $httpCode);
        }
        
        $result = json_decode($response, true);
        
        // Kiểm tra các format response có thể có
        if (isset($result['data']['qrCodeString'])) {
            return $result['data']['qrCodeString'];
        }
        
        if (isset($result['data']['qrCode'])) {
            $qrCode = $result['data']['qrCode'];
            // Nếu là base64 image, bỏ qua
            if (strpos($qrCode, 'data:image') === 0 || strlen($qrCode) > 200) {
                return null;
            }
            return $qrCode;
        }
        
        // Thử format khác: qrDataURL có thể chứa EMV string
        if (isset($result['data']['qrDataURL'])) {
            $qrDataURL = $result['data']['qrDataURL'];
            // Nếu không phải data:image, có thể là EMV string
            if (strpos($qrDataURL, 'data:image') !== 0) {
                return $qrDataURL;
            }
        }
        
        return null;
    }

    /**
     * Optimize transfer content to fit within limit
     * Tối ưu nội dung chuyển khoản để vừa trong giới hạn
     * Ưu tiên giữ nguyên nội dung gốc, chỉ cắt khi thực sự cần thiết
     * 
     * @param string $content Nội dung gốc
     * @param int $maxLength Giới hạn tối đa (mặc định 100)
     * @return string Nội dung đã tối ưu
     */
    private static function optimizeTransferContent($content, $maxLength = 100)
    {
        // Loại bỏ khoảng trắng thừa
        $content = trim($content);
        
        // Nếu đã ngắn hơn giới hạn, giữ nguyên hoàn toàn
        if (mb_strlen($content, 'UTF-8') <= $maxLength) {
            return $content;
        }
        
        // Nếu dài hơn giới hạn, cắt nhưng ưu tiên giữ phần quan trọng
        // Tìm mã đơn hàng (pattern: #ĐH84, #84, don hang #ĐH84, etc.)
        if (preg_match('/#?(?:ĐH|DH)?(\d+)/ui', $content, $matches)) {
            $orderCode = $matches[1];
            $orderCodePos = mb_strpos($content, $matches[0], 0, 'UTF-8');
            
            // Nếu mã đơn hàng ở cuối, ưu tiên giữ phần cuối
            $contentLength = mb_strlen($content, 'UTF-8');
            if ($orderCodePos > ($contentLength - 20)) {
                // Mã đơn hàng gần cuối, lấy phần cuối
                return mb_substr($content, -$maxLength, $maxLength, 'UTF-8');
            }
            
            // Nếu mã đơn hàng ở giữa hoặc đầu, cố gắng giữ cả tên và mã
            // Format: "Ten thanh toan don hang #ĐH84"
            if (preg_match('/(.+?)\s+thanh\s+toan\s+don\s+hang\s+#(?:ĐH|DH)?(\d+)/ui', $content, $fullMatches)) {
                $name = trim($fullMatches[1]);
                $code = $fullMatches[2];
                
                // Thử giữ tên ngắn gọn + "thanh toan don hang #ĐHcode"
                $shortName = mb_substr($name, 0, 30, 'UTF-8');
                $fullContent = "{$shortName} thanh toan don hang #ĐH{$code}";
                
                if (mb_strlen($fullContent, 'UTF-8') <= $maxLength) {
                    return $fullContent;
                }
                
                // Nếu vẫn dài, chỉ giữ "thanh toan don hang #ĐHcode"
                $minContent = "thanh toan don hang #ĐH{$code}";
                if (mb_strlen($minContent, 'UTF-8') <= $maxLength) {
                    return $minContent;
                }
            }
        }
        
        // Nếu không tìm thấy pattern, cắt từ đầu nhưng ưu tiên giữ phần cuối
        $length = mb_strlen($content, 'UTF-8');
        if ($length > $maxLength) {
            // Lấy phần cuối (thường chứa mã đơn hàng)
            return mb_substr($content, -$maxLength, $maxLength, 'UTF-8');
        }
        
        return $content;
    }

    /**
     * Get bank BIN code from bank name
     * Lấy mã BIN từ tên ngân hàng
     * 
     * @param string $bankName Tên ngân hàng
     * @return int Mã BIN
     */
    public static function getBankBin($bankName)
    {
        $bankBins = [
            'KIENLONGBANK' => 970452,
            'KIEN LONG' => 970452,
            'KIENLONG' => 970452,
            'HDBANK' => 970437,
            'VCB' => 970436,
            'VIETCOMBANK' => 970436,
            'TCB' => 970407,
            'MB' => 970422,
            'VPB' => 970432,
            'ACB' => 970416,
            'BIDV' => 970418,
            'VIB' => 970441,
            'STB' => 970403,
            'TPB' => 970423,
            'DAB' => 970425,
            'SHB' => 970443,
            'MSB' => 970426,
            'OCB' => 970448,
            'SCB' => 970429,
        ];
        
        $bankNameUpper = strtoupper($bankName);
        foreach ($bankBins as $key => $bin) {
            if (strpos($bankNameUpper, $key) !== false) {
                return $bin;
            }
        }
        
        // Default: Kiên Long Bank
        return 970452;
    }

    /**
     * Generate QR code with dynamic VietQR for order
     * Tạo QR code với VietQR động cho đơn hàng
     * 
     * @param Order $order Đơn hàng
     * @param int $size Kích thước QR code
     * @return array|null Kết quả tạo QR code
     */
    public static function generateDynamicVietQrForOrder($order, $size = 300)
    {
        try {
            // Lấy thông tin ngân hàng từ config
            $accountNo = config('bank_transfer.account_number');
            $accountName = config('bank_transfer.account_holder');
            $bankName = config('bank_transfer.bank_name');
            
            if (empty($accountNo) || empty($accountName)) {
                Log::error('Bank account info not configured');
                return null;
            }
            
            // Tính tổng tiền
            $cartTotal = $order->cart['cartTotal'] ?? 0;
            $vatAmount = (float) ($order->vat_amount ?? 0);
            $shippingFee = (float) ($order->shipping ?? 0);
            $totalAmount = $cartTotal + $vatAmount + $shippingFee;
            
            // Tạo nội dung chuyển khoản
            $transferContent = $order->fullname . ' thanh toan don hang #ĐH' . $order->id;
            
            // Lấy mã BIN từ tên ngân hàng
            $acqId = self::getBankBin($bankName);
            
            // Generate chuỗi VietQR từ API
            $vietQrString = self::generateVietQrStringFromApi(
                $accountNo,
                $accountName,
                $acqId,
                $totalAmount,
                $transferContent
            );
            
            // Nếu API không hoạt động, fallback về chuỗi base
            if (empty($vietQrString)) {
                $baseVietQrString = config('bank_transfer.qr_code.vietqr_string');
                if (!empty($baseVietQrString)) {
                    $vietQrString = $baseVietQrString;
                    Log::warning('VietQR API failed, using static string');
                } else {
                    return null;
                }
            }
            
            // Tạo QR code từ chuỗi động
            $filename = "vietqr_order_{$order->code}.svg";
            $result = self::generateQrCodeFromVietQrString(
                $vietQrString,
                $size,
                $filename,
                'svg'
            );
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Generate dynamic VietQR for order failed: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
                'order_code' => $order->code ?? null
            ]);
            return null;
        }
    }

    /**
     * Generate QR code URL with dynamic VietQR from order info
     * Tạo URL QR code với VietQR động từ thông tin đơn hàng
     * 
     * @param array $orderInfo Thông tin đơn hàng (array)
     * @param float $totalAmount Tổng tiền
     * @param string $transferContent Nội dung chuyển khoản
     * @param int $size Kích thước QR code
     * @return string|null URL của QR code
     */
    public static function getDynamicVietQrUrlFromOrderInfo($orderInfo, $totalAmount, $transferContent, $size = 300)
    {
        try {
            // Lấy thông tin ngân hàng từ config
            $accountNo = config('bank_transfer.account_number');
            $accountName = config('bank_transfer.account_holder');
            $bankName = config('bank_transfer.bank_name');
            
            if (empty($accountNo) || empty($accountName)) {
                Log::error('Bank account info not configured');
                // Fallback về chuỗi tĩnh
                return self::getStaticVietQrUrl($size);
            }
            
            // Lấy mã BIN từ tên ngân hàng
            $acqId = self::getBankBin($bankName);
            
            // Tạo tên file dựa trên order code và amount để cache
            $orderCode = $orderInfo['code'] ?? $orderInfo['id'] ?? 'unknown';
            $amountHash = substr(md5($totalAmount . $transferContent), 0, 6);
            $filename = "vietqr_order_{$orderCode}_{$amountHash}.svg";
            
            // Kiểm tra xem file đã tồn tại chưa
            $path = public_path('qrcodes/payments/' . $filename);
            if (file_exists($path)) {
                return asset('qrcodes/payments/' . $filename);
            }
            
            // Generate chuỗi VietQR từ API
            $vietQrString = self::generateVietQrStringFromApi(
                $accountNo,
                $accountName,
                $acqId,
                $totalAmount,
                $transferContent
            );
            
            // Nếu API không hoạt động, fallback về chuỗi base
            if (empty($vietQrString)) {
                Log::warning('VietQR API failed, using static string');
                return self::getStaticVietQrUrl($size);
            }
            
            // Tạo QR code từ chuỗi động
            $result = self::generateQrCodeFromVietQrString(
                $vietQrString,
                $size,
                $filename,
                'svg'
            );
            
            return $result ? $result['url'] : self::getStaticVietQrUrl($size);
            
            /* CODE CŨ - GỌI API (TẠM TẮT)
            // Lấy thông tin ngân hàng từ config
            $accountNo = config('bank_transfer.account_number');
            $accountName = config('bank_transfer.account_holder');
            $bankName = config('bank_transfer.bank_name');
            
            if (empty($accountNo) || empty($accountName)) {
                Log::error('Bank account info not configured');
                return null;
            }
            
            // Lấy mã BIN từ tên ngân hàng
            $acqId = self::getBankBin($bankName);
            
            // Generate chuỗi VietQR từ API
            $vietQrString = self::generateVietQrStringFromApi(
                $accountNo,
                $accountName,
                $acqId,
                $totalAmount,
                $transferContent
            );
            
            // Nếu API không hoạt động, fallback về chuỗi base
            if (empty($vietQrString)) {
                $baseVietQrString = config('bank_transfer.qr_code.vietqr_string');
                if (!empty($baseVietQrString)) {
                    $vietQrString = $baseVietQrString;
                    Log::warning('VietQR API failed, using static string');
                } else {
                    return null;
                }
            }
            
            // Tạo tên file dựa trên order code
            $orderCode = $orderInfo['code'] ?? $orderInfo['id'] ?? 'unknown';
            $filename = "vietqr_order_{$orderCode}.svg";
            
            // Tạo QR code
            $result = self::generateQrCodeFromVietQrString(
                $vietQrString,
                $size,
                $filename,
                'svg'
            );
            
            return $result ? $result['url'] : null;
            */
            
        } catch (\Exception $e) {
            Log::error('Get dynamic VietQR URL from order info failed: ' . $e->getMessage());
            return self::getStaticVietQrUrl($size);
        }
    }

    /**
     * Get static VietQR URL (fallback)
     * Lấy URL QR code từ chuỗi tĩnh (dự phòng)
     * 
     * @param int $size Kích thước QR code
     * @return string|null URL của QR code
     */
    private static function getStaticVietQrUrl($size = 300)
    {
        $baseVietQrString = config('bank_transfer.qr_code.vietqr_string');
        if (empty($baseVietQrString)) {
            return null;
        }
        
        $filename = "vietqr_payment.svg";
        $result = self::generateQrCodeFromVietQrString(
            $baseVietQrString,
            $size,
            $filename,
            'svg'
        );
        
        return $result ? $result['url'] : null;
    }

    /**
     * Generate QR code URL for lab booking payment
     * Tạo URL QR code thanh toán cho lab booking
     * 
     * @param float $totalCost Tổng tiền booking
     * @param string $bookingGroup Mã nhóm booking
     * @param int $size Kích thước QR code
     * @return string|null URL của QR code
     */
    public static function getLabBookingQrCodeUrl($totalCost, $bookingGroup, $size = 300)
    {
        try {
            // Tạo nội dung chuyển khoản cho lab booking
            $transferContent = "donhang {$bookingGroup}";
            
            // Tạo orderInfo giả để tái sử dụng hàm getDynamicVietQrUrlFromOrderInfo
            $orderInfo = [
                'code' => $bookingGroup,
                'id' => $bookingGroup
            ];
            
            // Sử dụng hàm đã có để tạo QR code động
            $qrUrl = self::getDynamicVietQrUrlFromOrderInfo(
                $orderInfo,
                $totalCost,
                $transferContent,
                $size
            );
            
            return $qrUrl;
            
        } catch (\Exception $e) {
            Log::error('Get lab booking QR code URL failed: ' . $e->getMessage(), [
                'total_cost' => $totalCost,
                'booking_group' => $bookingGroup
            ]);
            return null;
        }
    }
}
