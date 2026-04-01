<?php

namespace App\Traits;

use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

trait QrCodeGenerator
{
    private function generateQrContentForGroup($bookingGroupCollection)
    {
        if ($bookingGroupCollection->isEmpty()) {
            return null;
        }

        $sortedBookings = $bookingGroupCollection->sortBy('timeSlot.start_time');
        $firstBooking = $sortedBookings->first();
        $lastBooking = $sortedBookings->last();

        $location = optional($firstBooking->lab->location);
        $lab = optional($firstBooking->lab);
        $device = optional($firstBooking->device);

        // XX = id location (2 số)
        $locationIndex = str_pad($location->id ?? 0, 2, '0', STR_PAD_LEFT);
        
        // AB = lab_id (2 số)
        $labIndex = str_pad($lab->id ?? 0, 2, '0', STR_PAD_LEFT);
        
        // CD = device_id (2 số)
        $deviceIndex = str_pad($device->id ?? 0, 2, '0', STR_PAD_LEFT);

        // EF = device name (không dấu, không cách)
        $deviceType = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $device->name ?? 'UNKNOWN'));

        // XYZVBNMK = booking_group
        if (is_numeric($firstBooking->booking_group)) {
            $bookingGroup = 'BOOK' . str_pad($firstBooking->booking_group, 6, '0', STR_PAD_LEFT);
        } else {
            $bookingGroup = $firstBooking->booking_group;
        }

        // Time +7 (Asia/Ho_Chi_Minh) - lấy thời gian bắt đầu từ slot đầu tiên và kết thúc từ slot cuối cùng
        $date = Carbon::parse($firstBooking->booking_date)->timezone('Asia/Ho_Chi_Minh');
        $startTimestamp = Carbon::parse($firstBooking->timeSlot->start_time)->setDateFrom($date)->timezone('Asia/Ho_Chi_Minh')->timestamp;
        $endTimestamp = Carbon::parse($lastBooking->timeSlot->end_time)->setDateFrom($date)->timezone('Asia/Ho_Chi_Minh')->timestamp;

        return "{$locationIndex}-{$labIndex}-{$deviceIndex}-{$deviceType}-{$bookingGroup}-{$startTimestamp}-{$endTimestamp}";
    }

    private function qrCodeForGroup($booking_group_id, $bookingGroupCollection, $subfolder = 'bookings', $checkin = false)
    {
        try {
            $qrString = $this->generateQrContentForGroup($bookingGroupCollection);
            
            if (!$qrString) {
                \Log::error('QR Content generation failed for booking group: ' . $booking_group_id);
                return null;
            }

            $folder = $checkin ? 'checkin' : 'bookings';
            $path = public_path("qrcodes/{$subfolder}/{$folder}/group_{$booking_group_id}.svg");
            
            // Tạo thư mục nếu chưa tồn tại
            $directory = dirname($path);
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            // Thử sử dụng SimpleSoftwareIO QR Code trước
            try {
                $qrCodeContent = QrCode::size(300)
                    ->margin(2)
                    ->errorCorrection('M')
                    ->format('svg')
                    ->encoding('UTF-8')
                    ->generate($qrString);
            } catch (\Exception $e) {
                // Nếu lỗi imagick, sử dụng Bacon QR Code
                \Log::warning('SimpleSoftwareIO QR Code failed, using Bacon QR Code: ' . $e->getMessage());
                $qrCodeContent = $this->generateBaconQrCode($qrString);
            }

            file_put_contents($path, $qrCodeContent);

            return $qrCodeContent;

        } catch (\Exception $e) {
            \Log::error('QR Code Group generation failed: ' . $e->getMessage(), [
                'booking_group_id' => $booking_group_id
            ]);
            return null;
        }
    }

    /**
     * Tạo QR code sử dụng Bacon QR Code (không cần imagick)
     */
    private function generateBaconQrCode($content)
    {
        try {
            $renderer = new ImageRenderer(
                new RendererStyle(300),
                new SvgImageBackEnd()
            );
            
            $writer = new Writer($renderer);
            $svgContent = $writer->writeString($content);
            
            return $svgContent;
        } catch (\Exception $e) {
            \Log::error('Bacon QR Code generation failed: ' . $e->getMessage());
            // Fallback: tạo SVG đơn giản với text
            return $this->generateSimpleSvgQrCode($content);
        }
    }

    /**
     * Tạo SVG QR code đơn giản với text (fallback cuối cùng)
     */
    private function generateSimpleSvgQrCode($content)
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 300 300">';
        $svg .= '<rect width="300" height="300" fill="white" stroke="black" stroke-width="2"/>';
        $svg .= '<text x="150" y="150" text-anchor="middle" dy=".3em" font-family="Arial, sans-serif" font-size="12" fill="black">';
        $svg .= htmlspecialchars($content);
        $svg .= '</text>';
        $svg .= '</svg>';
        
        return $svg;
    }
} 