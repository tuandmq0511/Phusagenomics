<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class OrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;
    public $qrCodeContent = null;
    public $qrCodeMime = null;
    public $qrCodeUrl = null;
    public $qrCodePath = null; // Path to QR code file for attachment
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type
    public $excelFilePath = null; // Path to Excel file for attachment (deprecated, use excelFilePaths)
    public $excelFilePaths = []; // Array of Excel file paths, each for a PO code
    
    /**
     * Create a new message instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
        
        // Nếu đã có QR code từ service (CartService), xử lý để convert sang base64
        if (isset($data['hasQrCode']) && $data['hasQrCode'] && !empty($data['qrCodeSrc'])) {
            // Nếu là local path, đọc file và convert sang base64
            if (strpos($data['qrCodeSrc'], '/') === 0 && strpos($data['qrCodeSrc'], 'http') !== 0) {
                // Local path - đọc file và convert sang base64
                $imagePath = public_path($data['qrCodeSrc']);
                if (file_exists($imagePath)) {
                    $imageContent = file_get_contents($imagePath);
                    if ($imageContent) {
                        $this->qrCodeContent = base64_encode($imageContent);
                        $this->qrCodeMime = $this->getMimeType($imagePath);
                        Log::info('Converted local QR image to base64 in constructor', [
                            'path' => $data['qrCodeSrc']
                        ]);
                    }
                }
            } elseif (strpos($data['qrCodeSrc'], 'http') === 0) {
                // External URL từ API - giữ nguyên để xử lý sau
                $this->qrCodeUrl = $data['qrCodeSrc'];
            } else {
                // Đã là base64
                $this->qrCodeContent = $data['qrCodeSrc'];
                $this->qrCodeMime = 'image/png';
            }
            // Không return, tiếp tục xử lý để đảm bảo có QR code
        }
        
        // Tạo QR code mới nếu chưa có và đơn hàng là online payment
        if (isset($data['order']) && $data['order']->method === 'online' && ($data['order']->payment ?? 'unpaid') !== 'paid') {
            try {
                // Kiểm tra cấu hình QR code có được bật không
                if (!config('bank_transfer.qr_code.enabled', true)) {
                    Log::info('QR code is disabled in config');
                    return;
                }
                
                // Đồng bộ nội dung và số tiền với trang payment
                $transferContent = $data['order']->fullname . ' thanh toan don hang #' . $data['order']->code;
                $cartTotal = (float) ($data['order']->cart['cartTotal'] ?? 0);
                $shippingFee = (float) ($data['order']->shipping ?? 0);
                $totalAmount = $cartTotal + $shippingFee;

                // Ưu tiên VietQR động giống payment page
                if (config('bank_transfer.qr_code.use_vietqr', false)) {
                    // Lấy dynamic VietQR string với đúng số tiền và nội dung đơn hàng
                    $accountNo   = config('bank_transfer.account_number');
                    $accountName = config('bank_transfer.account_holder');
                    $bankName    = config('bank_transfer.bank_name');
                    $acqId       = \App\Helpers\PaymentQrCodeHelper::getBankBin($bankName);

                    $dynamicVietQrString = \App\Helpers\PaymentQrCodeHelper::generateVietQrStringFromApi(
                        $accountNo,
                        $accountName,
                        $acqId,
                        $totalAmount,
                        $transferContent
                    );

                    // Fallback về chuỗi tĩnh nếu API thất bại
                    if (empty($dynamicVietQrString)) {
                        $dynamicVietQrString = config('bank_transfer.qr_code.vietqr_string');
                        if (!empty($dynamicVietQrString)) {
                            Log::warning('VietQR API failed in OrderMail, using static vietqr_string');
                        }
                    }

                    if (!empty($dynamicVietQrString)) {
                        // Tải PNG từ api.qrserver.com dùng dynamic VietQR string (đúng số tiền/nội dung)
                        $qrApiBase     = rtrim(config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/'), '/');
                        $externalQrUrl = $qrApiBase . '?size=300x300&ecc=M&data=' . urlencode($dynamicVietQrString);
                        $pngContent    = @file_get_contents($externalQrUrl);

                        if ($pngContent) {
                            // Lưu PNG xuống file để dùng embed() trong email (Gmail không hỗ trợ data: URI)
                            $directory = public_path('qrcodes/payments');
                            if (!file_exists($directory)) {
                                mkdir($directory, 0755, true);
                            }
                            $pngPath = $directory . '/email_qr_order_' . $data['order']->code . '.png';
                            file_put_contents($pngPath, $pngContent);
                            $this->qrCodePath    = $pngPath;
                            $this->qrCodeContent = base64_encode($pngContent);
                            $this->qrCodeMime    = 'image/png';
                            $this->qrCodeUrl     = $externalQrUrl;
                            Log::info('VietQR PNG saved for email embed()', [
                                'order_code' => $data['order']->code,
                                'path'       => $pngPath,
                                'amount'     => $totalAmount,
                            ]);
                        } else {
                            // Không download được PNG — chỉ lưu URL để content() xử lý tiếp
                            $this->qrCodeUrl = $externalQrUrl;
                            Log::warning('Could not download VietQR PNG in constructor, will retry in content()');
                        }
                    }
                }

                // Fallback sang API text nếu không có VietQR
                if (!$this->qrCodeUrl && config('bank_transfer.qr_code.use_api', false)) {
                    $qrContent = config('bank_transfer.bank_name', '') . "\n"
                        . config('bank_transfer.account_number', '') . "\n"
                        . config('bank_transfer.account_holder', '') . "\n"
                        . "Số tiền: " . number_format($totalAmount) . "đ\n"
                        . "Nội dung: " . $transferContent;

                    $qrApiUrl = config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/');
                    $this->qrCodeUrl = $qrApiUrl . '?size=300x300&data=' . urlencode($qrContent);
                }

                if (!$this->qrCodeUrl) {
                    // Sử dụng QR image tĩnh hoặc generate local
                    $qrImagePath = config('bank_transfer.qr_code.image_path', '/images/qr-payment.png');
                    
                    if ($qrImagePath && file_exists(public_path($qrImagePath))) {
                        // Lưu path để dùng cho attachment
                        $this->qrCodePath = public_path($qrImagePath);
                        // Đọc file và convert sang base64 để embed trong email
                        $imageContent = file_get_contents($this->qrCodePath);
                        if ($imageContent) {
                            $this->qrCodeContent = base64_encode($imageContent);
                            $this->qrCodeMime = $this->getMimeType($this->qrCodePath);
                            
                            Log::info('Using static QR image for email (base64)', [
                                'qr_image' => $qrImagePath,
                                'order_id' => $data['order']->id,
                                'order_code' => $data['order']->code ?? $data['order']->id,
                                'mime_type' => $this->qrCodeMime
                            ]);
                        } else {
                            Log::warning('Failed to read QR image file', ['path' => $qrImagePath]);
                        }
                    } else {
                        // Generate QR local với thông tin ngân hàng
                        $qrContent = config('bank_transfer.bank_name', '') . "\n" . 
                                     config('bank_transfer.account_number', '') . "\n" . 
                                     config('bank_transfer.account_holder', '') . "\n" .
                                     "Số tiền: " . number_format($totalAmount) . "đ\n" .
                                     "Nội dung: " . $transferContent;
                        
                        // Tạo thư mục nếu chưa tồn tại
                        $directory = public_path('qrcodes/payments');
                        if (!file_exists($directory)) {
                            mkdir($directory, 0755, true);
                        }
                        
                        // Tạo PNG (Gmail không hiển thị SVG inline; GD extension có sẵn trong XAMPP)
                        try {
                            $qrCodeContent = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)
                                ->margin(2)
                                ->errorCorrection('M')
                                ->format('png')
                                ->encoding('UTF-8')
                                ->generate($qrContent);
                            
                            // Lưu file
                            $filename = "payment_order_{$data['order']->code}.png";
                            $path = $directory . '/' . $filename;
                            file_put_contents($path, $qrCodeContent);
                            
                            // Lưu raw content để có thể dùng base64
                            $this->qrCodeContent = base64_encode($qrCodeContent);
                            $this->qrCodeMime = 'image/png';
                            
                            // Lưu cả URL
                            $this->qrCodeUrl = url('qrcodes/payments/' . $filename);
                            
                            Log::info('QR code generated locally for email', [
                                'order_id' => $data['order']->id,
                                'order_code' => $data['order']->code ?? $data['order']->id,
                                'qr_url' => $this->qrCodeUrl
                            ]);
                            
                        } catch (\Exception $e) {
                            Log::warning('PNG QR Code generation failed (Imagick not installed?): ' . $e->getMessage());
                            // Fallback: dùng api.qrserver.com để get PNG (không cần Imagick)
                            $qrApiBase = rtrim(config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/'), '/');
                            $externalQrUrl = $qrApiBase . '?size=300x300&ecc=M&data=' . urlencode($qrContent);
                            $pngContent = @file_get_contents($externalQrUrl);
                            if ($pngContent) {
                                $this->qrCodeContent = base64_encode($pngContent);
                                $this->qrCodeMime = 'image/png';
                                $this->qrCodeUrl = $externalQrUrl;
                            }
                        }
                    }
                }

                if ($this->qrCodeUrl) {
                    Log::info('QR code generated for order email', [
                        'order_id' => $data['order']->id,
                        'order_code' => $data['order']->code ?? $data['order']->id,
                        'qr_url' => $this->qrCodeUrl,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to generate QR code for email: ' . $e->getMessage(), [
                    'order_id' => $data['order']->id ?? null,
                    'order_code' => $data['order']->code ?? null
                ]);
            }
        }
        
        // Xử lý logo để embed vào email
        try {
            $logoPath = config('apps.general.homepage_logo', '/userfiles/image/logo/PHUSA.png');
            if ($logoPath && strpos($logoPath, '/') === 0) {
                $fullLogoPath = public_path($logoPath);
                if (file_exists($fullLogoPath)) {
                    $this->logoPath = $fullLogoPath;
                    $logoImageContent = file_get_contents($fullLogoPath);
                    if ($logoImageContent) {
                        $this->logoContent = base64_encode($logoImageContent);
                        $this->logoMime = $this->getMimeType($fullLogoPath);
                        Log::info('Logo loaded for email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for email: ' . $e->getMessage());
        }
        
        // ✅ Tạo file Excel cho MỖI sản phẩm (theo index trong po_codes)
        // Đảm bảo mỗi sản phẩm có file Excel riêng, kể cả khi PO code giống nhau
        try {
            $order = $data['order'] ?? null;
            if (!$order) {
                Log::warning('Order not found in data for Excel generation');
                return;
            }
            
            // ✅ Load order_product trực tiếp từ DB để tránh vấn đề BelongsToMany
            // với đơn tay: nhiều sản phẩm cùng product_id hoặc product_id = null
            $orderProductRecords = \Illuminate\Support\Facades\DB::table('order_product')
                ->where('order_id', $order->id)
                ->orderBy('id', 'asc')
                ->get();
            
            $productGroups = []; // Để theo dõi các nhóm sản phẩm đã có file Excel
            
            if ($order->po_codes && is_array($order->po_codes)) {
                // ✅ Đếm số lần mỗi PO code xuất hiện để quyết định có thêm số hay không
                $poCodeCounts = [];
                foreach ($order->po_codes as $po) {
                    if (isset($po['po_code'])) {
                        $poCodeKey = $po['po_code'];
                        $poCodeCounts[$poCodeKey] = ($poCodeCounts[$poCodeKey] ?? 0) + 1;
                    }
                }
                
                // ✅ Loop qua po_codes theo index để đảm bảo mỗi sản phẩm có file Excel riêng
                foreach ($order->po_codes as $index => $po) {
                    // Mỗi sản phẩm đều cần có file Excel; nếu thiếu po_code thì dùng mã thay thế
                    $poCode = isset($po['po_code']) && (string) $po['po_code'] !== '' ? $po['po_code'] : ('ORDER-' . $order->id . '-' . $index);
                    $productType = $po['product_type'] ?? null;
                    
                    // Xác định nhóm sản phẩm từ product_type hoặc po_code
                    $group = null;
                    if ($productType) {
                        $productTypeUpper = strtoupper(trim($productType));
                        $groupMap = [
                            'OLIGO' => 'OLI',
                            'OLI' => 'OLI',
                            'PREMIUM' => 'OLI',
                            'BIO' => 'BIO',
                            'SERVICE' => 'SER',
                            'SER' => 'SER',
                            'EQUIPMENT' => 'IST',
                            'IST' => 'IST',
                        ];
                        if (in_array($productTypeUpper, ['OLI', 'BIO', 'SER', 'IST'])) {
                            $group = $productTypeUpper;
                        } elseif (isset($groupMap[$productTypeUpper])) {
                            $group = $groupMap[$productTypeUpper];
                        }
                    }
                    
                    // Nếu chưa có group, thử parse từ po_code
                    if (!$group && isset($po['po_code'])) {
                        if (preg_match('/^(OLI|BIO|SER|IST)-PO#/i', $po['po_code'], $matches)) {
                            $group = strtoupper($matches[1]);
                        }
                    }
                    
                    if ($group) {
                        $productGroups[$group] = true;
                    }
                    
                    // Kiểm tra nếu là oligo product type (bao gồm 'oli' từ đơn tay)
                    $isOligo = false;
                    if ($productType) {
                        $oligoTypes = ['oli', 'oligo', 'premium', 'probe', 'endo_exo', 'single_fluor', 'genomic', 'hiod', 'long', 'osp', 'gspga'];
                        $isOligo = in_array(strtolower($productType), $oligoTypes);
                    }
                    // Có check "Thêm danh sách đã nhập (chi tiết từng dòng)" = có oligo_sequences (OLI) hoặc gblock_items (SER)
                    $hasDetailList = false;
                    if (isset($orderProductRecords[$index])) {
                        $pivotOption = json_decode($orderProductRecords[$index]->option ?? '{}', true);
                        if (is_array($pivotOption)) {
                            if ($isOligo) {
                                $hasDetailList = !empty($pivotOption['oligo_sequences']);
                            } elseif ($productType && strtolower((string) $productType) === 'ser') {
                                $hasDetailList = !empty($pivotOption['gblock_items']);
                            }
                        }
                    }
                    // ✅ Tạo file Excel: có danh sách chi tiết → Excel template OLI/SER; không → Excel đơn hàng bình thường
                    // Reset $excelFile mỗi vòng để tránh dùng nhầm giá trị từ vòng trước
                    $excelFile = null;
                    if ($isOligo && $hasDetailList) {
                        $excelFile = \App\Http\Controllers\Backend\OligoController::generateOligoExcelXlsxByPOCode($order, $poCode, $index);
                    } elseif ($productType && strtolower((string) $productType) === 'ser' && $hasDetailList) {
                        $excelFile = \App\Http\Controllers\Backend\OligoController::generateSerExcelXlsxByPOCode($order, $poCode, $index);
                    }
                    if (!isset($excelFile) || $excelFile === null) {
                        // Không có danh sách chi tiết → Excel đơn hàng bình thường (code cũ)
                        $orderClone = clone $order;
                        $uniquePOCode = $poCode . '_idx' . $index;
                        if (is_array($order->po_codes) && isset($order->po_codes[$index])) {
                            $tempPOCodes = $order->po_codes;
                            $tempPOCodes[$index] = array_merge($tempPOCodes[$index], ['po_code' => $uniquePOCode]);
                            $orderClone->po_codes = $tempPOCodes;
                            $excelFile = \App\Http\Controllers\Backend\OrderController::generateOrderExcelXlsxByPOCode($orderClone, $uniquePOCode);
                        } else {
                            $excelFile = \App\Http\Controllers\Backend\OrderController::generateOrderExcelXlsxByPOCode($order, $poCode);
                        }
                    }
                    
                    if ($excelFile) {
                        // ✅ Tạo tên file unique cho mỗi sản phẩm
                        // Chỉ thêm số khi có nhiều sản phẩm cùng PO code
                        $safePOCode = preg_replace('/[^a-zA-Z0-9_-]/', '_', $poCode);
                        $poCodeCount = $poCodeCounts[$poCode] ?? 1;
                        
                        if ($poCodeCount > 1) {
                            // Có nhiều sản phẩm cùng PO code: đếm số lần PO code này xuất hiện trước index hiện tại
                            $samePOCodeIndex = 0;
                            for ($i = 0; $i < $index; $i++) {
                                if (isset($order->po_codes[$i]['po_code']) && $order->po_codes[$i]['po_code'] === $poCode) {
                                    $samePOCodeIndex++;
                                }
                            }
                            $uniqueFilename = $safePOCode . '_' . ($samePOCodeIndex + 1) . '.xlsx';
                        } else {
                            // Chỉ có 1 sản phẩm với PO code này: không thêm số
                            $uniqueFilename = $safePOCode . '.xlsx';
                        }
                        
                        $this->excelFilePaths[] = [
                            'path' => $excelFile,
                            'po_code' => $poCode,
                            'index' => $index,
                            'filename' => $uniqueFilename
                        ];
                        
                        Log::info('Order Excel file generated for product (order confirmation)', [
                            'order_id' => $order->id,
                            'product_index' => $index,
                            'po_code' => $poCode,
                            'product_type' => $productType,
                            'product_group' => $group ?? 'UNKNOWN',
                            'is_oligo' => $isOligo,
                            'excel_file' => $excelFile,
                            'filename' => $uniqueFilename
                        ]);
                    } else {
                        Log::warning('Failed to generate Excel file for product', [
                            'order_id' => $order->id,
                            'product_index' => $index,
                            'po_code' => $poCode,
                            'product_type' => $productType,
                            'is_oligo' => $isOligo
                        ]);
                    }
                }
                
                // Log tổng kết các nhóm sản phẩm đã có file Excel
                $groupsList = array_keys($productGroups);
                Log::info('Excel files generated for product groups (order confirmation)', [
                    'order_id' => $order->id,
                    'product_groups' => $groupsList,
                    'total_groups' => count($groupsList),
                    'total_excel_files' => count($this->excelFilePaths),
                    'expected_groups' => ['OLI', 'BIO', 'SER', 'IST']
                ]);
            } else {
                // Fallback: tạo file Excel tổng nếu không có PO codes
                $this->excelFilePath = \App\Http\Controllers\Backend\OrderController::generateOrderExcelXlsx($order);
                if ($this->excelFilePath) {
                    Log::info('Order Excel file generated for order confirmation email (no PO codes)', [
                        'order_id' => $order->id,
                        'excel_file' => $this->excelFilePath
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to generate order Excel file for order confirmation email', [
                'order_id' => $data['order']->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $orderCode = isset($this->data['order']) ? ($this->data['order']->code ?? $this->data['order']->id) : '';
        return new Envelope(
            subject: 'Đơn hàng #' . $orderCode . ' Xác nhận đặt hàng - ' . config('app.name'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Ưu tiên sử dụng QR code từ $data (nếu có từ CartService)
        $qrCodeSrc = null;
        $qrCodeDownloadUrl = null;
        
        // Ưu tiên sử dụng QR code đã được xử lý trong constructor
        if ($this->qrCodeContent) {
            // Sử dụng QR code được tạo trong constructor (đã là base64)
            $qrCodeSrc = 'data:' . $this->qrCodeMime . ';base64,' . $this->qrCodeContent;
            $qrCodeDownloadUrl = $this->qrCodeUrl;
        } elseif ($this->qrCodeUrl) {
            // Chỉ có URL (từ API) - thử download và lưu file local để dùng embed() (Gmail không hỗ trợ data: URI)
            if (strpos($this->qrCodeUrl, 'http') === 0) {
                try {
                    $imageContent = @file_get_contents($this->qrCodeUrl);
                    $isSvgContent = $imageContent && (
                        stripos($this->qrCodeUrl, '.svg') !== false
                        || (strlen($imageContent) > 4 && substr(ltrim($imageContent), 0, 4) === '<svg')
                        || stripos(substr($imageContent, 0, 200), '<svg') !== false
                    );

                    $pngBytesToSave = null;
                    $sourceLabel = null;

                    if ($imageContent && !$isSvgContent) {
                        $pngBytesToSave = $imageContent;
                        $sourceLabel = 'direct download';
                        $qrCodeDownloadUrl = $this->qrCodeUrl;
                    } else {
                        // SVG không hiển thị được trong Gmail — dùng api.qrserver.com để lấy PNG
                        $vietQrString = config('bank_transfer.qr_code.vietqr_string');
                        if ($vietQrString) {
                            $qrApiBase = rtrim(config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/'), '/');
                            $externalQrUrl = $qrApiBase . '?size=300x300&ecc=M&data=' . urlencode($vietQrString);
                            $fetched = @file_get_contents($externalQrUrl);
                            if ($fetched) {
                                $pngBytesToSave = $fetched;
                                $sourceLabel = 'external API (SVG fallback)';
                                $qrCodeDownloadUrl = $externalQrUrl;
                                Log::info('Downloaded PNG QR from external API (SVG fallback)', ['api' => $qrApiBase]);
                            } else {
                                // Last resort: URL trực tiếp (Gmail sẽ fetch khi mở mail)
                                $qrCodeSrc = $externalQrUrl;
                                $qrCodeDownloadUrl = $externalQrUrl;
                                Log::info('Using external QR API URL directly (download failed)');
                            }
                        } else {
                            $qrCodeSrc = $this->qrCodeUrl;
                            $qrCodeDownloadUrl = $this->qrCodeUrl;
                        }
                    }

                    // Lưu PNG xuống file local và dùng embed() — cách duy nhất hiển thị được trong Gmail
                    if ($pngBytesToSave) {
                        try {
                            $directory = public_path('qrcodes/payments');
                            if (!file_exists($directory)) {
                                mkdir($directory, 0755, true);
                            }
                            $orderCode = $this->data['order']->code ?? ($this->data['order']->id ?? 'unknown');
                            $localPath = $directory . '/email_qr_order_' . $orderCode . '.png';
                            file_put_contents($localPath, $pngBytesToSave);
                            $this->qrCodePath = $localPath;
                            // qrCodeSrc chỉ dùng làm fallback khi embed thất bại
                            $qrCodeSrc = 'data:image/png;base64,' . base64_encode($pngBytesToSave);
                            Log::info('Saved QR PNG to local file for embed()', [
                                'source' => $sourceLabel,
                                'path' => $localPath,
                            ]);
                        } catch (\Exception $saveEx) {
                            // Không lưu được file — dùng data: URI làm dự phòng
                            $qrCodeSrc = 'data:image/png;base64,' . base64_encode($pngBytesToSave);
                            Log::warning('Could not save QR PNG to disk, falling back to data URI: ' . $saveEx->getMessage());
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to download QR code from API: ' . $e->getMessage());
                    $qrCodeSrc = $this->qrCodeUrl;
                    $qrCodeDownloadUrl = $this->qrCodeUrl;
                }
            } else {
                $qrCodeSrc = $this->qrCodeUrl;
                $qrCodeDownloadUrl = $this->qrCodeUrl;
            }
        } elseif (isset($this->data['hasQrCode']) && $this->data['hasQrCode'] && !empty($this->data['qrCodeSrc'])) {
            // Fallback: xử lý từ $data nếu chưa được xử lý trong constructor
            if (strpos($this->data['qrCodeSrc'], '/') === 0 && strpos($this->data['qrCodeSrc'], 'http') !== 0) {
                // Local path
                $imagePath = public_path($this->data['qrCodeSrc']);
                if (file_exists($imagePath)) {
                    $imageContent = file_get_contents($imagePath);
                    $mimeType = $this->getMimeType($imagePath);
                    $qrCodeSrc = 'data:' . $mimeType . ';base64,' . base64_encode($imageContent);
                    $qrCodeDownloadUrl = url($this->data['qrCodeSrc']);
                }
            } elseif (strpos($this->data['qrCodeSrc'], 'http') === 0) {
                // External URL
                $qrCodeSrc = $this->data['qrCodeSrc'];
                $qrCodeDownloadUrl = $this->data['qrCodeDownloadUrl'] ?? $this->data['qrCodeSrc'];
            } else {
                // Đã là base64
                $qrCodeSrc = $this->data['qrCodeSrc'];
                $qrCodeDownloadUrl = $this->data['qrCodeDownloadUrl'] ?? null;
            }
        }
        
        // Debug logging
        Log::info('OrderMail content() - QR code data', [
            'has_qrCodeContent' => !empty($this->qrCodeContent),
            'has_qrCodeUrl' => !empty($this->qrCodeUrl),
            'qrCodePath' => $this->qrCodePath,
            'qrCodeSrc_length' => $qrCodeSrc ? strlen($qrCodeSrc) : 0,
            'qrCodeSrc_type' => $qrCodeSrc ? (strpos($qrCodeSrc, 'data:') === 0 ? 'base64' : 'url') : 'null',
            'hasQrCode' => !empty($qrCodeSrc) || !empty($this->qrCodePath),
            'embed_mode' => !empty($this->qrCodePath) ? 'local_file' : 'data_uri_or_url',
        ]);
        
        // Xử lý logo source
        $logoSrc = null;
        if ($this->logoContent) {
            $logoSrc = 'data:' . $this->logoMime . ';base64,' . $this->logoContent;
        }
        
        // Đảm bảo truyền vào cả $data và biến riêng để template có thể dùng cả hai cách
        return new Content(
            view: 'mail.order',
            with: [
                'qrCodeSrc' => $qrCodeSrc,
                'qrCodeDownloadUrl' => $qrCodeDownloadUrl,
                'hasQrCode' => !empty($qrCodeSrc) || !empty($this->qrCodePath),
                'qrCodePath' => $this->qrCodePath, // Pass path để template có thể dùng $message->embed()
                'logoPath' => $this->logoPath, // Pass logo path để template có thể dùng $message->embed()
                'logoSrc' => $logoSrc // Pass base64 logo source
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];
        $attachedGroups = []; // Theo dõi các nhóm sản phẩm đã được đính kèm
        
        // ✅ FIX: Đính kèm file Excel cho MỖI sản phẩm (theo index)
        // Sử dụng filename unique để tránh trùng lặp khi có nhiều sản phẩm cùng PO code
        if (!empty($this->excelFilePaths)) {
            foreach ($this->excelFilePaths as $excelFile) {
                if (isset($excelFile['path']) && file_exists($excelFile['path'])) {
                    $poCode = $excelFile['po_code'] ?? 'PO';
                    $index = $excelFile['index'] ?? 0;
                    
                    // ✅ Sử dụng filename unique nếu có, nếu không thì tạo từ PO code và index
                    if (isset($excelFile['filename']) && !empty($excelFile['filename'])) {
                        $filename = $excelFile['filename'];
                    } else {
                        $safePOCode = preg_replace('/[^a-zA-Z0-9_-]/', '_', $poCode);
                        $filename = $safePOCode . '_' . ($index + 1) . '.xlsx';
                    }
                    
                    $attachments[] = Attachment::fromPath($excelFile['path'])
                        ->as($filename)
                        ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                    
                    // Xác định nhóm sản phẩm từ PO code
                    $group = null;
                    if (preg_match('/^(OLI|BIO|SER|IST)-PO#/i', $poCode, $matches)) {
                        $group = strtoupper($matches[1]);
                        $attachedGroups[$group] = true;
                    }
                    
                    Log::info('Excel file attached to order confirmation email (by product)', [
                        'order_id' => $this->data['order']->id ?? null,
                        'product_index' => $index,
                        'po_code' => $poCode,
                        'product_group' => $group ?? 'UNKNOWN',
                        'filename' => $filename,
                        'file_path' => $excelFile['path']
                    ]);
                } else {
                    Log::warning('Excel file not found for attachment', [
                        'order_id' => $this->data['order']->id ?? null,
                        'product_index' => $excelFile['index'] ?? 'N/A',
                        'po_code' => $excelFile['po_code'] ?? 'N/A',
                        'file_path' => $excelFile['path'] ?? 'N/A'
                    ]);
                }
            }
        }
        
        // Fallback: đính kèm file Excel tổng nếu không có PO codes
        if (empty($attachments) && $this->excelFilePath && file_exists($this->excelFilePath)) {
            $orderCode = $this->data['order']->code ?? $this->data['order']->id ?? '';
            $filename = 'Don_hang_' . $orderCode . '_' . date('Y-m-d') . '.xlsx';
            
            $attachments[] = Attachment::fromPath($this->excelFilePath)
                ->as($filename)
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            
            Log::info('Excel file attached to order confirmation email (fallback)', [
                'order_id' => $this->data['order']->id ?? null,
                'filename' => $filename,
                'file_path' => $this->excelFilePath
            ]);
        }
        
        // Log tổng kết các nhóm sản phẩm đã được đính kèm
        if (!empty($attachedGroups)) {
            $groupsList = array_keys($attachedGroups);
            Log::info('Excel files attached for product groups (order confirmation)', [
                'order_id' => $this->data['order']->id ?? null,
                'attached_groups' => $groupsList,
                'total_attached_files' => count($attachments),
                'expected_groups' => ['OLI', 'BIO', 'SER', 'IST']
            ]);
        }
        
        return $attachments;
    }
    
    /**
     * Clean up temporary files after email is sent
     */
    public function __destruct()
    {
        // Xóa file Excel tạm sau khi gửi email
        if ($this->excelFilePath && file_exists($this->excelFilePath)) {
            @unlink($this->excelFilePath);
        }
        
        // Xóa các file Excel theo PO code
        if (!empty($this->excelFilePaths)) {
            foreach ($this->excelFilePaths as $excelFile) {
                if (isset($excelFile['path']) && file_exists($excelFile['path'])) {
                    @unlink($excelFile['path']);
                }
            }
        }
    }

    /**
     * Get MIME type of a file safely
     * ✅ Thay thế mime_content_type() để tương thích với mọi hosting
     *
     * @param string $filePath
     * @return string
     */
    protected function getMimeType(string $filePath): string
    {
        // 1. Thử dùng finfo_file() (modern, recommended)
        if (function_exists('finfo_open') && function_exists('finfo_file')) {
            try {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $mimeType = finfo_file($finfo, $filePath);
                    finfo_close($finfo);
                    if ($mimeType && $mimeType !== 'application/octet-stream') {
                        return $mimeType;
                    }
                }
            } catch (\Exception $e) {
                // Fallback to next method
            }
        }

        // 2. Thử dùng mime_content_type() nếu có
        if (function_exists('mime_content_type')) {
            try {
                $mimeType = mime_content_type($filePath);
                if ($mimeType && $mimeType !== 'application/octet-stream') {
                    return $mimeType;
                }
            } catch (\Exception $e) {
                // Fallback to next method
            }
        }

        // 3. Fallback: Detect từ file extension
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf',
        ];

        return $mimeTypes[$extension] ?? 'image/png'; // Default to PNG
    }
}
