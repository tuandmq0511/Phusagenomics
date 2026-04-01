<?php

namespace App\Helpers;

use Carbon\Carbon;

class QrCodeHelper
{
    public static function parse($code)
    {
        $parts = explode('*', $code);

        if (count($parts) !== 7) {
            return [
                'status' => 'Invalid Format',
            ];
        }

        list($location, $lab, $device, $deviceType, $booking_id, $start_unix, $end_unix) = $parts;

        $now = Carbon::now('+07:00')->timestamp;

        $status = ($now >= intval($start_unix) && $now <= intval($end_unix)) ? 'Enable' : 'Expired';

        return [
            'status' => $status,
            'booking_id' => $booking_id,
            'start_time' => Carbon::createFromTimestamp($start_unix)->toIso8601String(),
            'end_time' => Carbon::createFromTimestamp($end_unix)->toIso8601String(),
        ];
    }
}
