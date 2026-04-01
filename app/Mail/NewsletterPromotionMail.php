<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewsletterPromotionMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;
    public $content;
    public $unsubscribeUrl;
    public $email;

    /**
     * Create a new message instance.
     */
    public function __construct($email, $subject, $content, $unsubscribeToken)
    {
        $this->email = $email;
        $this->subject = $subject;
        $this->content = $content;
        $this->unsubscribeUrl = route('fe.newsletter.unsubscribe', [
            'email' => $email,
            'token' => $unsubscribeToken
        ]);
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject($this->subject)
                    ->view('emails.newsletter.promotion')
                    ->with([
                        'content' => $this->content,
                        'unsubscribeUrl' => $this->unsubscribeUrl
                    ]);
    }
}
