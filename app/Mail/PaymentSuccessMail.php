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
use App\Traits\QrCodeGenerator;

class PaymentSuccessMail extends Mailable
{
    use Queueable, SerializesModels, QrCodeGenerator;

    public Collection $bookings;

    public function __construct(Collection $bookings)
    {
        $this->bookings = $bookings;
    }

    public function envelope(): Envelope
    {
        $firstBooking = $this->bookings->first();
        return new Envelope(
            subject: 'Thông báo thanh toán thành công - ' . optional($firstBooking->device)->name
        );
    }

    public function content(): Content
    {
        $firstBooking = $this->bookings->first();
        $requiredSlots = $firstBooking->device->required_slots ?? 1;
        $devicePrice = $firstBooking->device->price ?? 0;
        $bookingCount = $this->bookings->count();
        $totalCost = ceil($bookingCount / $requiredSlots) * $devicePrice;
        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $firstBooking->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();
        // Tạo QR code SVG cho nhóm booking
        $qrCode = $this->qrCodeForGroup($firstBooking->booking_group, $this->bookings, 'bookings', false);
        // Đường dẫn public đến file QR code SVG
        $qrUrl = url('qrcodes/bookings/bookings/group_' . $firstBooking->booking_group . '.svg');
        return new Content(
            view: 'emails.booking-notification-payment-success',
            with: [
                'booking' => $firstBooking,
                'bookings' => $this->bookings,
                'deviceName' => optional($firstBooking->device)->name,
                'labName' => optional(optional($firstBooking->device)->lab)->name,
                'locationName' => optional(optional(optional($firstBooking->device)->lab)->location)->name,
                'timeSlot' => Carbon::parse($firstBooking->timeSlot->start_time)->format('H:i') . ' - ' . 
                         Carbon::parse($firstBooking->timeSlot->end_time)->format('H:i'),
                'bookingDate' => $firstBooking->booking_date,
                'totalCost' => $totalCost,
                'qrCode' => $qrCode,
                'qrUrl' => $qrUrl,
                'chemicalSuppliesBooked' => $chemicalSuppliesBooked,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}