<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccumulatedFundTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'transaction_code',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'status',
        'description',
        'order_id',
        'booking_group',
        'promotion_id',
        'approved_by',
        'approved_at',
        'admin_note'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'approved_at' => 'datetime'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function promotion()
    {
        return $this->belongsTo(AccumulatedFundPromotion::class, 'promotion_id');
    }

    public function bookingSlots()
    {
        return $this->hasMany(BookingSlot::class, 'booking_group', 'booking_group');
    }

    // Tạo mã giao dịch tự động
    public static function generateTransactionCode()
    {
        do {
            $code = 'AF' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('transaction_code', $code)->exists());

        return $code;
    }

    // Lấy tên loại giao dịch (phân biệt đơn hàng vs đặt lịch, kèm mã tham chiếu)
    public function getTypeNameAttribute()
    {
        $types = [
            'deposit' => __('accumulated_fund.deposit'),
            'bonus' => __('accumulated_fund.bonus'),
        ];

        if (isset($types[$this->type])) {
            return $types[$this->type];
        }

        if ($this->type === 'payment') {
            if ($this->order_id) {
                $code = $this->order ? $this->order->code : $this->order_id;
                return __('accumulated_fund.payment') . ' #' . $code;
            }
            return $this->booking_group ? __('accumulated_fund.payment') . ' #' . $this->booking_group : __('accumulated_fund.payment');
        }

        if ($this->type === 'refund') {
            if ($this->order_id) {
                $code = $this->order ? $this->order->code : $this->order_id;
                return __('accumulated_fund.refund') . ' #' . $code;
            }
            return $this->booking_group ? __('accumulated_fund.refund') . ' #' . $this->booking_group : __('accumulated_fund.refund');
        }

        return 'Other';
    }

    // Lấy tên trạng thái
    public function getStatusNameAttribute()
    {
        $statuses = [
            'pending' => __('accumulated_fund.pending'),
            'completed' => __('accumulated_fund.completed'),
            'failed' => __('accumulated_fund.failed'),
            'cancelled' => __('accumulated_fund.cancelled')
        ];

        return $statuses[$this->status] ?? $this->status;
    }

    // Lấy class CSS cho trạng thái
    public function getStatusClassAttribute()
    {
        $classes = [
            'pending' => 'badge-warning',
            'completed' => 'badge-success',
            'failed' => 'badge-danger',
            'cancelled' => 'badge-secondary'
        ];

        return $classes[$this->status] ?? 'badge-secondary';
    }
}
