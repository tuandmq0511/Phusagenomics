<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Traits\QrCodeGenerator;

class BookingPaymentSuccess extends Mailable
{
    use Queueable, SerializesModels, QrCodeGenerator;

    public $bookings;
    public $deviceName;
    public $labName;
    public $locationName;
    public $bookingDate;
    public $totalCost;
    public $qrCode;
    public $qrUrl;
    public $chemicalSuppliesBooked;

    /**
     * Create a new message instance.
     */
    public function __construct($bookings)
    {
        $this->bookings = $bookings;
        $this->deviceName = $bookings->first()->device->name ?? 'N/A';
        $this->labName = $bookings->first()->lab->name ?? 'N/A';
        $this->locationName = $bookings->first()->lab->location->name ?? 'N/A';
        $this->bookingDate = $bookings->first()->booking_date ?? 'N/A';
        
        $requiredSlots = $bookings->first()->device->required_slots ?? 1;
        $deviceCost = ceil($bookings->count() / $requiredSlots) * $bookings->first()->device->price;
        
        // Lấy các gói hóa chất đã đặt cho group này
        $this->chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $bookings->first()->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();
        
        $totalChemical = 0;
        if($this->chemicalSuppliesBooked->count() > 0) {
            foreach($this->chemicalSuppliesBooked as $chem) {
                $totalChemical += $chem->price_at_booking * ($chem->quantity ?? 1);
            }
        }
        
        $this->totalCost = $deviceCost + $totalChemical;

        // Generate QR code for the booking group
        $this->qrCode = $this->qrCodeForGroup($bookings->first()->booking_group, $bookings, 'bookings', false);
        $this->qrUrl = url('qrcodes/bookings/bookings/group_' . $bookings->first()->booking_group . '.svg');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Thông báo thanh toán thành công - ' . optional($this->bookings->first()->device)->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-notification-payment-success',
            with: [
                'booking' => $this->bookings->first(),
                'bookings' => $this->bookings,
                'deviceName' => $this->deviceName,
                'labName' => $this->labName,
                'locationName' => $this->locationName,
                'bookingDate' => $this->bookingDate,
                'totalCost' => $this->totalCost,
                'qrCode' => $this->qrCode,
                'qrUrl' => $this->qrUrl,
                'chemicalSuppliesBooked' => $this->chemicalSuppliesBooked,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
} 