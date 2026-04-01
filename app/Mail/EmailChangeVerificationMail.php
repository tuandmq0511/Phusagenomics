<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EmailChangeVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;
    public $logoPath = null;
    public $logoContent = null;
    public $logoMime = null;

    /**
     * Create a new message instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
        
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
                        Log::info('Logo loaded for email change verification embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for email change verification', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for email change verification: ' . $e->getMessage());
        }
    }

    /**
     * Get MIME type of file
     */
    private function getMimeType($filePath)
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        return $mimeType ?: 'image/png';
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Xác nhận đổi địa chỉ email - ' . config('app.name'))
                    ->view('emails.customer.verify-email-change')
                    ->with([
                        'data' => $this->data,
                        'logoPath' => $this->logoPath,
                        'logoSrc' => $this->logoContent ? 'data:' . $this->logoMime . ';base64,' . $this->logoContent : null,
                    ]);
    }
}
