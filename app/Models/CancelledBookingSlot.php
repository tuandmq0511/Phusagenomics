<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CancelledBookingSlot extends Model
{
    use SoftDeletes;

    protected $table = 'cancelled_booking_slots';

    protected $fillable = [
        'booking_group', 'booking_id', 'name', 'email', 'phone', 'device_id',
        'booking_date', 'time_slot_id', 'status', 'note', 'cancel_reason',
        'cancelled_by', 'cancelled_at', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $dates = [
        'booking_date', 'cancelled_at', 'created_at', 'updated_at', 'deleted_at'
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function lab()
    {
        return $this->belongsTo(Lab::class, 'lab_id');
    }
} 