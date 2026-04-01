<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class EmailChangeRequest extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'customer_id',
        'old_email',
        'new_email',
        'verification_token',
        'expires_at',
        'verified',
        'verified_at',
        'email_verified',
        'email_verified_at',
    ];
    
    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'verified' => 'boolean',
        'email_verified' => 'boolean',
    ];
    
    /**
     * Quan hệ với Customer
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    
    /**
     * Kiểm tra token có hết hạn không
     */
    public function isExpired()
    {
        return Carbon::now()->greaterThan($this->expires_at);
    }
    
    /**
     * Kiểm tra token có hợp lệ không (chưa hết hạn và chưa được xác nhận)
     */
    public function isValid()
    {
        return !$this->isExpired() && !$this->verified;
    }
    
    /**
     * Kiểm tra email đã được xác nhận chưa (nhưng chưa cập nhật vào customer)
     */
    public function isEmailVerified()
    {
        return $this->email_verified === true;
    }
    
    /**
     * Xóa các email change request đã hết hạn hoặc đã được xác nhận
     */
    public static function cleanupExpired()
    {
        return self::where(function($query) {
            $query->where('expires_at', '<', Carbon::now())
                  ->orWhere('verified', true);
        })->delete();
    }
}
