<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PromotionalAccountTransaction extends Model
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
        'approved_by',
        'approved_at',
        'admin_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    /**
     * Tạo mã giao dịch tự động
     */
    public static function generateTransactionCode()
    {
        return 'PA' . date('YmdHis') . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    }

    /**
     * Relationship với Customer
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Relationship với Order
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relationship với User (admin approver)
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

