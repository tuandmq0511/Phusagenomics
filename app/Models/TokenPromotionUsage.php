<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Đã chuyển sang dùng AccumulatedFundPromotionUsage model
 * Model này chỉ giữ lại để tương thích với dữ liệu cũ trong database
 * Không nên sử dụng cho code mới
 */
class TokenPromotionUsage extends Model
{
    use HasFactory;

    protected $table = 'token_promotion_usage';

    protected $fillable = [
        'customer_id',
        'promotion_id',
        'transaction_id',
        'discount_amount',
        'bonus_tokens'
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'bonus_tokens' => 'decimal:2'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function promotion()
    {
        return $this->belongsTo(TokenPromotion::class);
    }

    public function transaction()
    {
        return $this->belongsTo(TokenTransaction::class);
    }
} 