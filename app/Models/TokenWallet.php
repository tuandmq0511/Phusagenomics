<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @deprecated Đã chuyển sang dùng AccumulatedFund model
 * Model này chỉ giữ lại để tương thích với dữ liệu cũ trong database
 * Không nên sử dụng cho code mới
 */
class TokenWallet extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'balance',
        'total_deposited',
        'total_spent',
        'total_bonus',
        'is_deleted',
        'deleted_by',
        'delete_reason'
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'total_deposited' => 'decimal:2',
        'total_spent' => 'decimal:2',
        'total_bonus' => 'decimal:2',
        'is_deleted' => 'boolean'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactions()
    {
        return $this->hasMany(TokenTransaction::class, 'customer_id', 'customer_id');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    // Tính toán số dư VNĐ trực tiếp
    public function getBalanceAttribute($value)
    {
        return $value; // Trả về VNĐ trực tiếp
    }

    // Chuyển đổi VNĐ sang VNĐ (không cần chuyển đổi)
    public static function vndToVnd($vndAmount)
    {
        return $vndAmount;
    }
} 