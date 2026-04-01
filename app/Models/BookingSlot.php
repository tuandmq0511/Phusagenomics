<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookingSlot extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_group',
        'booking_id',
        'name', 'email', 'phone', 'device_id', 'lab_id',
        'booking_date', 'time_slot_id', 'status', 'note',
        'payment_method', 'token_transaction_id', 'accumulated_fund_transaction_id'
    ];

    protected $casts = [
        'booking_date' => 'date'
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function bookingLogs()
    {
        return $this->hasMany(BookingLog::class);
    }

    public function lab()
    {
        return $this->belongsTo(Lab::class);
    }

    public function tokenTransaction()
    {
        return $this->belongsTo(TokenTransaction::class, 'token_transaction_id');
    }

    public function accumulatedFundTransaction()
    {
        return $this->belongsTo(AccumulatedFundTransaction::class, 'accumulated_fund_transaction_id');
    }

    // Lấy tên phương thức thanh toán
    public function getPaymentMethodNameAttribute()
    {
        $methods = [
            'bank_transfer' => 'Chuyển khoản',
            'token_wallet' => 'Quỹ tích lũy', // Backward compatibility
            'accumulated_fund' => 'Quỹ tích lũy'
        ];

        return $methods[$this->payment_method] ?? $this->payment_method;
    }
    
    // Kiểm tra xem booking đã thanh toán bằng quỹ tích lũy chưa (bao gồm cả token_wallet cũ)
    public function isPaidWithAccumulatedFund()
    {
        return in_array($this->payment_method, ['accumulated_fund', 'token_wallet']) 
            && $this->status === 'paid';
    }
}