<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class OrderPaymentSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public string $transactionId;
    public Carbon $paidAt;
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type
    public $excelFilePath = null; // Path to Excel file for attachment (deprecated, use excelFilePaths)
    public $excelFilePaths = []; // Array of Excel file paths, each for a PO code

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, string $transactionId = '', Carbon $paidAt = null)
    {
        $this->order = $order;
        $this->transactionId = $transactionId;
        $this->paidAt = $paidAt ?? now();
        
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
                        Log::info('Logo loaded for payment success email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for payment success email', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for payment success email: ' . $e->getMessage());
        }
        
        // ✅ FIX: Tạo file Excel cho MỖI sản phẩm (theo index trong po_codes)
        // Đảm bảo mỗi sản phẩm có file Excel riêng, kể cả khi PO code giống nhau
        try {
            $productGroups = []; // Để theo dõi các nhóm sản phẩm đã có file Excel
            
            if ($order->po_codes && is_array($order->po_codes)) {
                // ✅ Load order_product trực tiếp từ DB để tránh vấn đề BelongsToMany
                $orderProductRecords = \Illuminate\Support\Facades\DB::table('order_product')
                    ->where('order_id', $order->id)
                    ->orderBy('id', 'asc')
                    ->get();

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
                    
                    // Kiểm tra nếu là oligo product type
                    $isOligo = false;
                    if ($productType) {
                        $oligoTypes = ['oli', 'oligo', 'premium', 'probe', 'endo_exo', 'single_fluor', 'genomic', 'hiod', 'long', 'osp', 'gspga'];
                        $isOligo = in_array(strtolower($productType), $oligoTypes);
                    }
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
                    // ✅ Reset $excelFile mỗi vòng để tránh dùng nhầm giá trị từ vòng trước
                    $excelFile = null;
                    if ($isOligo && $hasDetailList) {
                        $excelFile = \App\Http\Controllers\Backend\OligoController::generateOligoExcelXlsxByPOCode($order, $poCode, $index);
                    } elseif ($productType && strtolower((string) $productType) === 'ser' && $hasDetailList) {
                        $excelFile = \App\Http\Controllers\Backend\OligoController::generateSerExcelXlsxByPOCode($order, $poCode, $index);
                    }
                    if (!isset($excelFile) || $excelFile === null) {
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
                        
                        Log::info('Order Excel file generated for product (payment success)', [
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
                Log::info('Excel files generated for product groups (payment success)', [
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
                    Log::info('Order Excel file generated for payment success email (no PO codes)', [
                        'order_id' => $order->id,
                        'excel_file' => $this->excelFilePath
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to generate order Excel file for payment success email', [
                'order_id' => $order->id ?? null,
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
        $orderCode = $this->order->code ?? $this->order->id;
        return new Envelope(
            subject: 'Đơn hàng #' . $orderCode . ' Đặt hàng thành công - ' . config('app.name'),
        );
    }
    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Xử lý logo source
        $logoSrc = null;
        if ($this->logoContent) {
            $logoSrc = 'data:' . $this->logoMime . ';base64,' . $this->logoContent;
        }
        
        return new Content(
            view: 'emails.order-payment-success',
            with: [
                'order' => $this->order,
                'transactionId' => $this->transactionId,
                'paidAt' => $this->paidAt,
                'customer' => $this->order->customer,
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
                    
                    Log::info('Excel file attached to payment success email (by product)', [
                        'order_id' => $this->order->id ?? null,
                        'product_index' => $index,
                        'po_code' => $poCode,
                        'product_group' => $group ?? 'UNKNOWN',
                        'filename' => $filename,
                        'file_path' => $excelFile['path']
                    ]);
                } else {
                    Log::warning('Excel file not found for attachment', [
                        'order_id' => $this->order->id ?? null,
                        'product_index' => $excelFile['index'] ?? 'N/A',
                        'po_code' => $excelFile['po_code'] ?? 'N/A',
                        'file_path' => $excelFile['path'] ?? 'N/A'
                    ]);
                }
            }
        }
        
        // Fallback: đính kèm file Excel tổng nếu không có PO codes
        if (empty($attachments) && $this->excelFilePath && file_exists($this->excelFilePath)) {
            $orderCode = $this->order->code ?? $this->order->id;
            $filename = 'Don_hang_' . $orderCode . '_' . date('Y-m-d') . '.xlsx';
            
            $attachments[] = Attachment::fromPath($this->excelFilePath)
                ->as($filename)
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            
            Log::info('Excel file attached to payment success email (fallback)', [
                'order_id' => $this->order->id ?? null,
                'filename' => $filename,
                'file_path' => $this->excelFilePath
            ]);
        }
        
        // Log tổng kết các nhóm sản phẩm đã được đính kèm
        if (!empty($attachedGroups)) {
            $groupsList = array_keys($attachedGroups);
            Log::info('Excel files attached for product groups (payment success)', [
                'order_id' => $this->order->id ?? null,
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
