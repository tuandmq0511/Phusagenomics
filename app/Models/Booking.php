<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'name',
        'email',
        'phone',
        'booking_date',
        'total_amount',
        'status',
        'payment_method',
        'payment_status',
        'notes',
        'qr_code_path',
        'uuid',
    ];

    public function bookingSlots()
    {
        return $this->hasMany(BookingSlot::class);
    }
}