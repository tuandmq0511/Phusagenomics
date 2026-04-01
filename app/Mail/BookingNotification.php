<?php

namespace App\Mail;

use App\Models\TimeSlot;
use App\Models\BookingSlot;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use App\Models\Booking; // THAY BookingSlot => Booking
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BookingNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $bookings;

    public function __construct(Collection $bookings)
    {
        $this->bookings = $bookings;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[ADMIN] Đặt chỗ mới - ' . optional($this->bookings->first()->device)->name
        );
    }

    public function content(): Content
    {
        $first = $this->bookings->first();
        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $first->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();

        return new Content(
            view: 'emails.booking-notification-admin',
            with: [
                'booking' => $first,
                'deviceName' => optional($first->device)->name,
                'labName' => optional($first->lab)->name,
                'locationName' => optional(optional($first->lab)->location)->name,
                'timeSlots' => $this->bookings->pluck('timeSlot'),
                'bookingDate' => $first->booking_date,
                'chemicalSuppliesBooked' => $chemicalSuppliesBooked,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}