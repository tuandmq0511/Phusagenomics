<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\NewsletterSubscription;

class NewsletterConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subscription;
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type

    /**
     * Create a new message instance.
     */
    public function __construct(NewsletterSubscription $subscription)
    {
        $this->subscription = $subscription;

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
                        Log::info('Logo loaded for newsletter confirmation email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for newsletter confirmation email', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for newsletter confirmation email: ' . $e->getMessage());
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
        return $this->subject('Đăng ký nhận thông tin khuyến mãi thành công - ' . config('app.name'))
                    ->view('emails.newsletter.confirmation')
                    ->with([
                        'subscription' => $this->subscription,
                        'unsubscribeUrl' => route('fe.newsletter.unsubscribe', ['email' => $this->subscription->email, 'token' => md5($this->subscription->email . $this->subscription->created_at)]),
                        'logoPath' => $this->logoPath,
                        'logoSrc' => $this->logoContent ? 'data:' . $this->logoMime . ';base64,' . $this->logoContent : null,
                    ]);
    }
}
