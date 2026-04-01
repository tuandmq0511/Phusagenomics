<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use App\Models\TokenTransaction;
use App\Models\Customer;

class DepositSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public $transaction;
    public $customer;
    public $logoPath = null; // Path to logo file for embedding
    public $logoContent = null; // Base64 logo content
    public $logoMime = null; // Logo MIME type

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(TokenTransaction $transaction, Customer $customer)
    {
        $this->transaction = $transaction;
        $this->customer = $customer;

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
                        Log::info('Logo loaded for deposit success email embedding', [
                            'logo_path' => $logoPath,
                            'mime_type' => $this->logoMime
                        ]);
                    }
                } else {
                    Log::warning('Logo file not found for deposit success email', ['path' => $fullLogoPath]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load logo for deposit success email: ' . $e->getMessage());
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
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Nạp VNĐ thành công')
            ->view('emails.deposit-success')
            ->with([
                'transaction' => $this->transaction,
                'customer' => $this->customer,
                'logoPath' => $this->logoPath,
                'logoSrc' => $this->logoContent ? 'data:' . $this->logoMime . ';base64,' . $this->logoContent : null,
            ]);
    }
} 