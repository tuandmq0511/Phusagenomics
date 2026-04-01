<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PendingRegistration extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'company',
        'customer_type',
        'vat_company',
        'tax_id',
        'tax_address',
        'address',
        'province_id',
        'district_id',
        'ward_id',
        'verification_token',
        'customer_catalogue_id',
        'expires_at',
    ];
    
    protected $casts = [
        'expires_at' => 'datetime',
    ];
    
    /**
     * Kiểm tra token có hết hạn không
     */
    public function isExpired()
    {
        return Carbon::now()->greaterThan($this->expires_at);
    }
    
    /**
     * Xóa các pending registration đã hết hạn
     */
    public static function cleanupExpired()
    {
        return self::where('expires_at', '<', Carbon::now())->delete();
    }
}
