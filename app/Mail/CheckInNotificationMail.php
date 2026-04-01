<?php

namespace App\Mail;

use Illuminate\Support\Facades\File;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CheckInNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Collection $bookings;
    public $qrCode;

    public function __construct(Collection $bookings, $qrCode = null)
    {
        $this->bookings = $bookings;
        $this->qrCode = $qrCode;
    }

    public function envelope(): Envelope
    {
        $firstBooking = $this->bookings->first();
        return new Envelope(
            subject: 'Thông tin nhận phòng - ' . optional($firstBooking->device)->name,
        );
    }

    public function content(): Content
    {
        $firstBooking = $this->bookings->first();
        
        // Đường dẫn public đến file QR code SVG
        $qrUrl = url('qrcodes/bookings/checkin/group_' . $firstBooking->booking_group . '.svg');
        // Thêm base64 QR code
        $qrPath = public_path('qrcodes/bookings/checkin/group_' . $firstBooking->booking_group . '.svg');
        $qrCodeBase64 = '';
        if (file_exists($qrPath)) {
            $qrCodeBase64 = base64_encode(file_get_contents($qrPath));
        }
        // Lấy các gói hóa chất đã đặt cho group này
        $chemicalSuppliesBooked = DB::table('booking_chemical_supply')
            ->join('chemical_supplies', 'booking_chemical_supply.chemical_supply_id', '=', 'chemical_supplies.id')
            ->where('booking_group', $firstBooking->booking_group)
            ->select('chemical_supplies.name', 'chemical_supplies.description', 'booking_chemical_supply.price_at_booking', 'booking_chemical_supply.quantity')
            ->get();
        return new Content(
            view: 'emails.booking-notification-checkin',
            with: [
                'booking' => $firstBooking,
                'bookings' => $this->bookings,
                'deviceName' => optional($firstBooking->device)->name,
                'labName' => optional(optional($firstBooking->device)->lab)->name,
                'locationName' => optional(optional(optional($firstBooking->device)->lab)->location)->name,
                'bookingDate' => $firstBooking->booking_date,
                'qrUrl' => $qrUrl,
                'qrCodeBase64' => $qrCodeBase64,
                'groupedSlots' => $this->bookings,
                'chemicalSuppliesBooked' => $chemicalSuppliesBooked,
            ]
        );
    }

    private function generateQrCodeContent($booking)
    {
        // Tạo nội dung QR code theo format: XX-AB-CD-EF-XYZVBNMK-timeStart-timeEnd
        $locationId = str_pad(optional(optional(optional($booking->device)->lab)->location)->id ?? '01', 2, '0', STR_PAD_LEFT);
        $labId = str_pad(optional(optional($booking->device)->lab)->id ?? '01', 2, '0', STR_PAD_LEFT);
        $deviceId = str_pad(optional($booking->device)->id ?? '01', 2, '0', STR_PAD_LEFT);
        
        // Làm sạch tên thiết bị (loại bỏ dấu cách và dấu)
        $deviceName = optional($booking->device)->name ?? 'Device';
        $deviceNameClean = preg_replace('/[^a-zA-Z0-9]/', '', $deviceName);
        $deviceNameClean = substr($deviceNameClean, 0, 2);
        $deviceNameClean = str_pad($deviceNameClean, 2, 'X', STR_PAD_RIGHT);
        
        $bookingGroup = $booking->booking_group;
        
        // Lấy thời gian đầu tiên và cuối cùng
        $firstSlot = $this->bookings->first();
        $lastSlot = $this->bookings->last();
        
        $timeStart = Carbon::parse($firstSlot->timeSlot->start_time)->timestamp;
        $timeEnd = Carbon::parse($lastSlot->timeSlot->end_time)->timestamp;
        
        $qrContent = "{$locationId}-{$labId}-{$deviceId}-{$deviceNameClean}-{$bookingGroup}-{$timeStart}-{$timeEnd}";
        
        // Tạo SVG QR code đơn giản
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">';
        $svg .= '<rect width="200" height="200" fill="white"/>';
        $svg .= '<text x="100" y="100" text-anchor="middle" dy=".3em" font-family="Arial" font-size="10" fill="black">';
        $svg .= htmlspecialchars($qrContent);
        $svg .= '</text>';
        $svg .= '</svg>';
        
        return $svg;
    }

    public function attachments(): array
    {
        return [];
    }
}