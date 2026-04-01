<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class OrderRefundMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public float $amount;
    public string $paymentMethod;
    public string $transactionCode;
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, float $amount, string $paymentMethod, string $transactionCode)
    {
        $this->order = $order;
        $this->amount = $amount;
        $this->paymentMethod = $paymentMethod;
        $this->transactionCode = $transactionCode;
        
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
                        Log::info('Logo loaded for refund email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for refund email', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for refund email: ' . $e->getMessage());
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $orderCode = $this->order->code ?? $this->order->id;
        return new Envelope(
            subject: 'Đơn hàng #' . $orderCode . ' đã được hoàn tiền - ' . config('app.name'),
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
            view: 'emails.order-refund',
            with: [
                'order' => $this->order,
                'amount' => $this->amount,
                'paymentMethod' => $this->paymentMethod,
                'transactionCode' => $this->transactionCode,
                'refundedAt' => Carbon::now(),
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
        return [];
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

