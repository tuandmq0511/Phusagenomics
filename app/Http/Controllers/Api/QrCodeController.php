<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BookingSlot;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class QrCodeController extends Controller
{
    /**
     * Kiểm tra trạng thái booking dựa trên QR code
     * Format QR: XX-AB-CD-EF-BOOKGROUP-timeStart-timeEnd
     */
    public function checkStatus(Request $request)
{
    try {
        $code = $request->get('code');

        if (!$code) {
            return response()->json([
                'status' => 'Disable',
                'location' => null,
                'lab' => null,
                'device' => null,
                'device_type' => null,
                'booking_id' => null,
                'start_time' => null,
                'end_time' => null
            ], 200);
        }

        $parts = preg_split('/[-*]/', $code);
        if (count($parts) !== 7) {
            return response()->json([
                'status' => 'Disable',
                'location' => null,
                'lab' => null,
                'device' => null,
                'device_type' => null,
                'booking_id' => null,
                'start_time' => null,
                'end_time' => null
            ], 200);
        }

        [$location, $lab, $device, $deviceType, $bookingGroupRaw, $startUnix, $endUnix] = $parts;

        // 🔧 Fix quan trọng: chuyển "BOOK000065" => 65
        $bookingGroup = (int) str_replace('BOOK', '', $bookingGroupRaw);

        $allSlots = BookingSlot::where('booking_group', $bookingGroup)
            ->with(['timeSlot', 'device', 'lab.location'])
            ->orderBy('time_slot_id')
            ->get();

        if ($allSlots->isEmpty()) {
            return response()->json([
                'status' => 'Disable',
                'location' => null,
                'lab' => null,
                'device' => null,
                'device_type' => null,
                'booking_id' => null,
                'start_time' => null,
                'end_time' => null
            ], 200);
        }

        $firstSlot = $allSlots->first();
        $lastSlot = $allSlots->last();

        $bookingDate = Carbon::parse($firstSlot->booking_date);
        $startTime = Carbon::parse($firstSlot->timeSlot->start_time);
        $endTime = Carbon::parse($lastSlot->timeSlot->end_time);

        $bookingStartTime = $bookingDate->copy()->setTimeFromTimeString($startTime->format('H:i:s'));
        $bookingEndTime = $bookingDate->copy()->setTimeFromTimeString($endTime->format('H:i:s'));

        // ✅ Kiểm tra tất cả slot đều có status = paid
        $allPaid = $allSlots->every(fn($slot) => $slot->status === 'paid');

        // ✅ Kiểm tra QR code có hợp lệ không (booking group phải tồn tại và đã thanh toán)
        if ($allSlots->isEmpty() || !$allPaid) {
            return response()->json([
                'status' => 'Disable',
                'location' => null,
                'lab' => null,
                'device' => null,
                'device_type' => null,
                'booking_id' => null,
                'start_time' => null,
                'end_time' => null
            ], 200);
        }

        // ✅ Kiểm tra thông tin QR code có khớp với dữ liệu thực tế không
        $actualLocationId = $firstSlot->lab->location_id;
        $actualLabId = $firstSlot->lab_id;
        $actualDeviceId = $firstSlot->device_id;
        // Sử dụng cùng logic như QR code generation
        $actualDeviceType = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $firstSlot->device->name ?? 'UNKNOWN'));
        
        // Debug logging cho tất cả thông tin
        Log::info('QR Validation Debug', [
            'qr_device_type' => $deviceType,
            'actual_device_type' => $actualDeviceType,
            'device_match' => $deviceType == $actualDeviceType,
            'qr_booking_id' => $bookingGroupRaw,
            'actual_booking_id' => 'BOOK' . str_pad($bookingGroup, 6, '0', STR_PAD_LEFT),
            'booking_id_match' => $bookingGroupRaw == 'BOOK' . str_pad($bookingGroup, 6, '0', STR_PAD_LEFT),
            'qr_start_unix' => $startUnix,
            'qr_end_unix' => $endUnix,
            'qr_start_time' => Carbon::createFromTimestamp($startUnix)->toIso8601String(),
            'qr_end_time' => Carbon::createFromTimestamp($endUnix)->toIso8601String(),
            'actual_start_time' => $bookingStartTime->toIso8601String(),
            'actual_end_time' => $bookingEndTime->toIso8601String(),
            'start_time_match' => Carbon::createFromTimestamp($startUnix)->equalTo($bookingStartTime),
            'end_time_match' => Carbon::createFromTimestamp($endUnix)->equalTo($bookingEndTime)
        ]);
        
        // Kiểm tra thời gian từ QR code có khớp với thời gian thực tế không
        $qrStartTime = Carbon::createFromTimestamp($startUnix);
        $qrEndTime = Carbon::createFromTimestamp($endUnix);
        
        // So sánh với thông tin từ QR code
        if ($location != str_pad($actualLocationId, 2, '0', STR_PAD_LEFT) ||
            $lab != str_pad($actualLabId, 2, '0', STR_PAD_LEFT) ||
            $device != str_pad($actualDeviceId, 2, '0', STR_PAD_LEFT) ||
            trim($deviceType) != trim($actualDeviceType) ||
            $bookingGroupRaw != 'BOOK' . str_pad($bookingGroup, 6, '0', STR_PAD_LEFT) ||
            !$qrStartTime->equalTo($bookingStartTime) ||
            !$qrEndTime->equalTo($bookingEndTime)) {
            return response()->json([
                'status' => 'Disable',
                'location' => null,
                'lab' => null,
                'device' => null,
                'device_type' => null,
                'booking_id' => null,
                'start_time' => null,
                'end_time' => null
            ], 200);
        }

        return response()->json([
            'status' => 'Enable',
            'location' => $location,
            'lab' => $lab,
            'device' => $device,
            'device_type' => $deviceType,
            'booking_id' => $bookingGroupRaw,
            'start_time' => $bookingStartTime->toIso8601String(),
            'end_time' => $bookingEndTime->toIso8601String()
        ], 200);

    } catch (\Exception $e) {
        Log::error('QR Check Error: ' . $e->getMessage(), ['request' => $request->all()]);

        return response()->json([
            'status' => 'error',
            'location' => null,
            'lab' => null,
            'device' => null,
            'device_type' => null,
            'booking_id' => null,
            'start_time' => null,
            'end_time' => null
        ], 500);
    }
}



    /**
     * Kích hoạt booking (admin)
     */
    public function activateBooking(Request $request)
    {
        try {
            $bookingGroup = $request->get('booking_group');

            if (!$bookingGroup) {
                return response()->json([
                    'error' => 'Booking group is required',
                    'status' => 'error'
                ], 400);
            }

            $exists = BookingSlot::where('booking_group', $bookingGroup)->exists();

            if (!$exists) {
                return response()->json([
                    'error' => 'Booking not found',
                    'status' => 'error'
                ], 404);
            }

            BookingSlot::where('booking_group', $bookingGroup)
                ->update(['is_activated' => true]);

            return response()->json([
                'status' => 'success',
                'message' => 'Booking activated successfully',
                'booking_id' => $bookingGroup
            ], 200);

        } catch (\Exception $e) {
            Log::error('Activate booking error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Internal server error',
                'status' => 'error'
            ], 500);
        }
    }

    /**
     * Hủy kích hoạt booking (admin)
     */
    public function deactivateBooking(Request $request)
    {
        try {
            $bookingGroup = $request->get('booking_group');

            if (!$bookingGroup) {
                return response()->json([
                    'error' => 'Booking group is required',
                    'status' => 'error'
                ], 400);
            }

            $exists = BookingSlot::where('booking_group', $bookingGroup)->exists();

            if (!$exists) {
                return response()->json([
                    'error' => 'Booking not found',
                    'status' => 'error'
                ], 404);
            }

            BookingSlot::where('booking_group', $bookingGroup)
                ->update(['is_activated' => false]);

            return response()->json([
                'status' => 'success',
                'message' => 'Booking deactivated successfully',
                'booking_id' => $bookingGroup
            ], 200);

        } catch (\Exception $e) {
            Log::error('Deactivate booking error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Internal server error',
                'status' => 'error'
            ], 500);
        }
    }
}
