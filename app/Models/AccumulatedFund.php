<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccumulatedFund extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'balance',
        'total_deposited',
        'total_spent',
        'total_bonus',
        'total_refunded',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'total_deposited' => 'decimal:2',
        'total_spent' => 'decimal:2',
        'total_bonus' => 'decimal:2',
        'total_refunded' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactions()
    {
        return $this->hasMany(AccumulatedFundTransaction::class, 'customer_id', 'customer_id')
                    ->whereNull('deleted_at');
    }
}
