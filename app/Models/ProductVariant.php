<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'code',
        'specification',
        'delivery_time',
        'quantity',
        'sku',
        'price',
        'barcode',
        'file_name',
        'file_url',
        'album',
        'publish',
        'user_id',
        'uuid',
        'order',
    ];

    protected $table = 'product_variants';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($variant) {
            // Auto-generate UUID if not set
            if (empty($variant->uuid)) {
                $variant->uuid = Str::uuid()->toString();
            }
        });
    }


    public function products(){
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function languages(){
        return $this->belongsToMany(Language::class, 'product_variant_language' , 'product_variant_id', 'language_id')
        ->withPivot(
            'name',
            'code',
            'specification',
            'delivery_time',
        )->withTimestamps();
    }

}
