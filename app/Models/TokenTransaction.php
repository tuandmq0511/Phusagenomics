<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @deprecated Đã chuyển sang dùng AccumulatedFundTransaction model
 * Model này chỉ giữ lại để tương thích với dữ liệu cũ trong database
 * Không nên sử dụng cho code mới
 */
class TokenTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'transaction_code',
        'type',
        'amount',
        'token_amount',
        'balance_before',
        'balance_after',
        'status',
        'description',
        'payment_proof',
        'booking_group',
        'promotion_id',
        'approved_by',
        'approved_at',
        'admin_note'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'token_amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'approved_at' => 'datetime'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function promotion()
    {
        return $this->belongsTo(TokenPromotion::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function bookingSlots()
    {
        return $this->hasMany(BookingSlot::class, 'booking_group', 'booking_group');
    }

    public function promotionUsage()
    {
        return $this->hasOne(TokenPromotionUsage::class, 'transaction_id');
    }

    // Tạo mã giao dịch tự động
    public static function generateTransactionCode()
    {
        do {
            $code = 'TXN' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('transaction_code', $code)->exists());

        return $code;
    }

    // Lấy tên loại giao dịch
    public function getTypeNameAttribute()
    {
        $types = [
            'deposit' => 'Nạp tiền',
            'payment' => 'Thanh toán',
            'bonus' => 'Thưởng',
            'refund' => 'Hoàn tiền',
            'expired' => 'Hết hạn'
        ];

        return isset($types[$this->type]) ? $types[$this->type] : 'Admin thao tác';
    }

    // Lấy tên trạng thái
    public function getStatusNameAttribute()
    {
        $statuses = [
            'pending' => 'Chờ xử lý',
            'completed' => 'Hoàn thành',
            'failed' => 'Thất bại',
            'cancelled' => 'Đã hủy'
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