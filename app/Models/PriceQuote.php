<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceQuote extends Model
{
    protected $fillable = [
        'code',
        'customer_label',
        'phone',
        'creator_name',
        'form_payload',
        'excel_file_path',
        'order_id',
        'converted_at',
    ];

    protected $casts = [
        'form_payload' => 'array',
        'converted_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(\App\Models\Order::class);
    }

    public function isConvertedToOrder(): bool
    {
        return $this->order_id !== null;
    }
}
