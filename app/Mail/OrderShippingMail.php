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

class OrderShippingMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public string $shippingCompany;
    public string $trackingCode;
    public string $shippingNote;
    public Carbon $shippedAt;
    public ?string $poCode;
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, string $shippingCompany, string $trackingCode, string $shippingNote = '', Carbon $shippedAt = null, string $poCode = null)
    {
        $this->order = $order;
        $this->shippingCompany = $shippingCompany;
        $this->trackingCode = $trackingCode;
        $this->shippingNote = $shippingNote;
        $this->shippedAt = $shippedAt ?? now();
        $this->poCode = $poCode;
        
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
                        Log::info('Logo loaded for shipping email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for shipping email', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for shipping email: ' . $e->getMessage());
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'Đơn hàng đã được giao - Mã vận đơn: ' . $this->trackingCode;
        
        if ($this->poCode) {
            $subject .= ' (PO: ' . $this->poCode . ')';
        }
        
        $subject .= ' - ' . config('app.name');
        
        return new Envelope(
            subject: $subject,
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
            view: 'emails.order-shipping',
            with: [
                'order' => $this->order,
                'shippingCompany' => $this->shippingCompany,
                'trackingCode' => $this->trackingCode,
                'shippingNote' => $this->shippingNote,
                'shippedAt' => $this->shippedAt,
                'customer' => $this->order->customer,
                'poCode' => $this->poCode,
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
