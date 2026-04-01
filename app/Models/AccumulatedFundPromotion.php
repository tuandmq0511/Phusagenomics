<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AccumulatedFundPromotion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'min_amount',
        'max_discount',
        'max_usage',
        'used_count',
        'start_date',
        'end_date',
        'is_active',
        'created_by'
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean'
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions()
    {
        return $this->hasMany(AccumulatedFundTransaction::class, 'promotion_id');
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(
            Language::class,
            'accumulated_fund_promotion_language',
            'accumulated_fund_promotion_id',
            'language_id'
        )->withPivot(
            'accumulated_fund_promotion_id',
            'language_id',
            'url',
            'name',
            'canonical',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'description',
            'content'
        )->withTimestamps();
    }

    // Kiểm tra khuyến mãi có hợp lệ không
    public function isValid()
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        
        if ($this->start_date && $now < $this->start_date) {
            return false;
        }

        if ($this->end_date && $now > $this->end_date) {
            return false;
        }

        if ($this->max_usage && $this->used_count >= $this->max_usage) {
            return false;
        }

        return true;
    }

    // Tính toán số tiền thưởng
    public function calculateBonus($depositAmount)
    {
        if ($depositAmount < $this->min_amount) {
            return 0;
        }

        if ($this->type === 'percentage') {
            $bonus = $depositAmount * ($this->value / 100);
            
            if ($this->max_discount) {
                $bonus = min($bonus, $this->max_discount);
            }
            
            return $bonus;
        } else {
            return $this->value;
        }
    }

    // Lấy tên loại khuyến mãi
    public function getTypeNameAttribute()
    {
        $types = [
            'percentage' => __('accumulated_fund.percentage'),
            'fixed' => __('accumulated_fund.fixed')
        ];

        return $types[$this->type] ?? $this->type;
    }

    // Lấy mô tả khuyến mãi
    public function getDescriptionTextAttribute()
    {
        if ($this->type === 'percentage') {
            $text = __('accumulated_fund.bonus') . " {$this->value}%";
            if ($this->max_discount) {
                $text .= " (" . __('accumulated_fund.max_label') . " " . number_format($this->max_discount) . " VNĐ)";
            }
        } else {
            $text = __('accumulated_fund.bonus') . " " . number_format($this->value) . " VNĐ";
        }

        if ($this->min_amount > 0) {
            $text .= " - " . __('accumulated_fund.minimum_deposit') . " " . number_format($this->min_amount) . " VNĐ";
        }

        return $text;
    }
}
