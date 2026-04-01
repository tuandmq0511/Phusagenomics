<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductionNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $productions;
    public $order;
    public $customer;
    public $distribution;
    public $productType;

    /**
     * Create a new message instance.
     */
    public function __construct($productions, $order, $customer, $distribution, $productType = null)
    {
        $this->productions = $productions;
        $this->order = $order;
        $this->customer = $customer;
        $this->distribution = $distribution;
        $this->productType = $productType;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $orderCode = $this->order->code ?? $this->order->id;
        $subject = '[Sản xuất] Đơn hàng mới #' . $orderCode . ' - Vùng KV ' . $this->distribution->name;
        
        if ($this->productType) {
            $subject .= ' - ' . $this->productType;
        }
        
        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.production-notification',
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
}
