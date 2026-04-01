<?php

namespace App\Support;

use App\Models\BookingSlot;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BookingRevenueCalculator
{
    /**
     * Lấy doanh thu booking theo từng group đã thanh toán.
     * Công thức: ceil(slot_count / required_slots) * device_price + chemical_total
     */
    public static function getPaidBookingGroupRevenues($startDate = null, $endDate = null): Collection
    {
        $slotsQuery = BookingSlot::with('device:id,price,required_slots')
            ->where('status', 'paid')
            ->whereNull('deleted_at');

        if (!empty($startDate) && !empty($endDate)) {
            $slotsQuery->whereDate('created_at', '>=', $startDate)
                ->whereDate('created_at', '<=', $endDate);
        }

        $slots = $slotsQuery->get();
        if ($slots->isEmpty()) {
            return collect();
        }

        $groups = $slots->groupBy(function ($slot) {
            return !empty($slot->booking_group) ? (string) $slot->booking_group : ('individual_' . $slot->id);
        });

        $bookingGroups = $groups->map(function ($group) {
            return $group->first()->booking_group;
        })->filter()->unique()->values();

        $chemicalTotals = $bookingGroups->isEmpty()
            ? collect()
            : DB::table('booking_chemical_supply')
                ->select('booking_group', DB::raw('SUM(price_at_booking * quantity) as chemical_total'))
                ->whereIn('booking_group', $bookingGroups->all())
                ->groupBy('booking_group')
                ->pluck('chemical_total', 'booking_group');

        return $groups->map(function ($group) use ($chemicalTotals) {
            $first = $group->first();
            $slotCount = max((int) $group->count(), 1);
            $requiredSlots = max((int) ($first->device->required_slots ?? 1), 1);
            $devicePrice = (float) ($first->device->price ?? 0);
            $deviceCost = ceil($slotCount / $requiredSlots) * $devicePrice;

            $chemicalTotal = 0.0;
            if (!empty($first->booking_group)) {
                $chemicalTotal = (float) ($chemicalTotals[(string) $first->booking_group] ?? 0);
            }

            return [
                'booking_group' => $first->booking_group,
                'created_at' => $first->created_at instanceof Carbon
                    ? $first->created_at
                    : Carbon::parse($first->created_at),
                'revenue' => (float) ($deviceCost + $chemicalTotal),
            ];
        })->values();
    }
}

