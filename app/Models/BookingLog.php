<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingLog extends Model
{
    use HasFactory;

    protected $fillable = ['booking_slot_id', 'action', 'performed_by'];

    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime'
    ];

    public function bookingSlot()
    {
        return $this->belongsTo(BookingSlot::class);
    }
}