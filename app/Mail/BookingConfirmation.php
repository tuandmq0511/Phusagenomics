<?php

namespace App\Mail;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $bookings;

    public function __construct(Collection $bookings)
    {
        $this->bookings = $bookings;
    }

    public function envelope(): Envelope
    {
        $firstBooking = $this->bookings->first();
        return new Envelope(
            subject: 'Xác nhận đặt chỗ Lab - ' . $firstBooking->device->name,
        );
    }

    public function content(): Content
    {
        $firstBooking = $this->bookings->first();
        $qrCodePath = public_path('qrcodes/bookings/group_' . $firstBooking->booking_group . '.svg');
        $qrCodeBase64 = '';
        if (file_exists($qrCodePath)) {
            $qrCodeBase64 = base64_encode(file_get_contents($qrCodePath));
        }
        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $firstBooking->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();

        return new Content(
            view: 'emails.booking-confirmation',
            with: [
                'booking' => $firstBooking,
                'bookings' => $this->bookings,
                'deviceName' => $firstBooking->device->name,
                'labName' => $firstBooking->lab->name,
                'locationName' => $firstBooking->lab->location->name,
                'bookingDate' => $firstBooking->booking_date,
                'qrCodeBase64' => $qrCodeBase64,
                'chemicalSuppliesBooked' => $chemicalSuppliesBooked,
            ]
        );
    }


    public function attachments(): array
    {
        return [];
    }
}