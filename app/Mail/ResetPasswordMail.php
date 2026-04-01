<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public $token;
    public $email;
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type

    public function __construct($token, $email)
    {
        $this->token = $token;
        $this->email = $email;
        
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
                        Log::info('Logo loaded for reset password email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for reset password email', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for reset password email: ' . $e->getMessage());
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

    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
                    ->subject('Đặt lại mật khẩu')
                    ->view('emails.reset_password')
                    ->with([
                        'token' => $this->token,
                        'email' => $this->email,
                        'logoPath' => $this->logoPath,
                        'logoSrc' => $this->logoContent ? 'data:' . $this->logoMime . ';base64,' . $this->logoContent : null,
                    ]);
    }
    
}
