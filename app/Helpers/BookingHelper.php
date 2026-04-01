<?php

namespace App\Helpers;

use App\Models\BookingSlot;
use App\Models\ChemicalSupply;
use App\Services\AccumulatedFundService;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingHelper
{
    /**
     * Tính tổng tiền booking từ dữ liệu đầu vào frontend.
     * Công thức chuẩn: ceil(slot_count / required_slots) * device_price + chemical_total
     */
    public static function calculateBookingAmountFromInput($device, int $slotCount, array $packageIds = [], array $packageQuantities = []): float
    {
        $requiredSlots = max((int)($device->required_slots ?? 1), 1);
        $devicePrice = (float)($device->price ?? 0);
        $numGroups = (int) ceil(max($slotCount, 0) / $requiredSlots);
        $deviceCost = $numGroups * $devicePrice;

        $chemicalCost = 0.0;
        if (!empty($packageIds)) {
            $chemicalSupplies = ChemicalSupply::whereIn('id', $packageIds)->get();
            foreach ($chemicalSupplies as $pkg) {
                $qty = isset($packageQuantities[$pkg->id]) ? (int)$packageQuantities[$pkg->id] : 1;
                if ($qty < 1) {
                    continue;
                }
                $chemicalCost += ((float)$pkg->price * $qty);
            }
        }

        return (float)($deviceCost + $chemicalCost);
    }

    /**
     * Tính tổng tiền cần hoàn cho booking group
     * Bao gồm: device price * số slot + chemical supplies
     */
    public static function calculateRefundAmount($bookingGroup): float
    {
        $bookingSlots = BookingSlot::where('booking_group', $bookingGroup)->get();
        
        if ($bookingSlots->isEmpty()) {
            return 0;
        }
        
        $firstSlot = $bookingSlots->first();
        $device = $firstSlot?->device;
        $slotCount = (int)$bookingSlots->count();

        // device cost theo nhóm slot giống màn booking list
        $requiredSlots = max((int)($device->required_slots ?? 1), 1);
        $devicePrice = (float)($device->price ?? 0);
        $numGroups = (int) ceil($slotCount / $requiredSlots);
        $deviceCost = $numGroups * $devicePrice;

        // chemical cost theo booking_group
        $chemicalCost = (float) DB::table('booking_chemical_supply')
            ->where('booking_group', $bookingGroup)
            ->sum(DB::raw('price_at_booking * quantity'));

        return (float)($deviceCost + $chemicalCost);
    }
    
    /**
     * Hoàn tiền cho booking group nếu đã thanh toán bằng quỹ tích lũy
     * 
     * @param string $bookingGroup
     * @param string $reason Lý do hoàn tiền
     * @return array ['success' => bool, 'refunded' => bool, 'amount' => float, 'message' => string]
     */
    public static function refundBookingIfNeeded($bookingGroup, $reason = 'Hủy đặt lịch'): array
    {
        try {
            $bookingSlots = BookingSlot::where('booking_group', $bookingGroup)->get();
            
            if ($bookingSlots->isEmpty()) {
                return [
                    'success' => false,
                    'refunded' => false,
                    'amount' => 0,
                    'message' => 'Không tìm thấy booking group'
                ];
            }
            
            $firstSlot = $bookingSlots->first();
            
            // Kiểm tra xem có cần hoàn tiền không: đã paid và thanh toán bằng quỹ tích lũy
            $isPaidByFund = in_array($firstSlot->payment_method, ['accumulated_fund', 'token_wallet'])
                || !empty($firstSlot->accumulated_fund_transaction_id);
            if ($firstSlot->status !== 'paid' || !$isPaidByFund) {
                return [
                    'success' => true,
                    'refunded' => false,
                    'amount' => 0,
                    'message' => 'Booking chưa thanh toán hoặc không thanh toán bằng quỹ tích lũy'
                ];
            }
            
            // Tính tổng tiền cần hoàn
            $totalRefundAmount = self::calculateRefundAmount($bookingGroup);
            
            if ($totalRefundAmount <= 0) {
                return [
                    'success' => true,
                    'refunded' => false,
                    'amount' => 0,
                    'message' => 'Không có tiền cần hoàn'
                ];
            }
            
            // Tìm customer
            $customer = Customer::where('email', $firstSlot->email)->first();
            
            if (!$customer) {
                return [
                    'success' => false,
                    'refunded' => false,
                    'amount' => $totalRefundAmount,
                    'message' => 'Không tìm thấy khách hàng'
                ];
            }
            
            // Thực hiện hoàn tiền
            $accumulatedFundService = new AccumulatedFundService();
            $refundResult = $accumulatedFundService->refundBooking(
                $customer->id,
                $bookingGroup,
                $totalRefundAmount,
                $reason
            );
            
            if ($refundResult['success']) {
                Log::info('Booking refund successful', [
                    'booking_group' => $bookingGroup,
                    'amount' => $totalRefundAmount,
                    'customer_id' => $customer->id,
                    'reason' => $reason
                ]);
                
                return [
                    'success' => true,
                    'refunded' => true,
                    'amount' => $totalRefundAmount,
                    'message' => 'Đã hoàn tiền thành công'
                ];
            } else {
                Log::error('Booking refund failed', [
                    'booking_group' => $bookingGroup,
                    'amount' => $totalRefundAmount,
                    'error' => $refundResult['message']
                ]);
                
                return [
                    'success' => false,
                    'refunded' => false,
                    'amount' => $totalRefundAmount,
                    'message' => $refundResult['message']
                ];
            }
            
        } catch (\Exception $e) {
            Log::error('Booking refund exception', [
                'booking_group' => $bookingGroup,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'refunded' => false,
                'amount' => 0,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ];
        }
    }
}

