<?php

namespace App\Mail;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class BookingCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public Collection $bookings;

    /**
     * Create a new message instance.
     */
    public function __construct(Collection $bookings)
    {
        $this->bookings = $bookings;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $firstBooking = $this->bookings->first();
        return new Envelope(
            subject: 'Đơn hàng đã bị hủy - ' . optional($firstBooking->device)->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $firstBooking = $this->bookings->first();
        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $firstBooking->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();
        return new Content(
            view: 'emails.booking-cancelled',
            with: [
                'booking' => $firstBooking,
                'bookings' => $this->bookings,
                'deviceName' => optional($firstBooking->device)->name,
                'labName' => optional($firstBooking->lab)->name,
                'locationName' => optional(optional($firstBooking->lab)->location)->name,
                'bookingDate' => $firstBooking->booking_date,
                'groupedSlots' => $this->bookings,
                'cancelledAt' => Carbon::now(),
                'chemicalSuppliesBooked' => $chemicalSuppliesBooked,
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
}
