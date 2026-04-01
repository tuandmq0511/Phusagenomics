<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\TokenWallet;
use App\Models\AccumulatedFund;
use App\Models\AccumulatedFundTransaction;
use App\Models\PromotionalAccount;

class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'code',
        'province_id',
        'ward_id',
        'address',
        'birthday',
        'image',
        'description',
        'user_agent',
        'ip',
        'customer_catalogue_id',
        'customer_type',
        'user_catalogue_id',
        'source_id',
        'publish',
        'vat_company',
        'tax_id',
        'tax_address',
        'verification_token',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected $attributes = [
        'publish' => 2
    ];


    public function customer_catalogues(){
        return $this->belongsTo(CustomerCatalogue::class, 'customer_catalogue_id', 'id');
    }

    public function sources(){
        return $this->belongsTo(Source::class, 'source_id', 'id');
    }

    public function primary_user_catalogue(){
        return $this->belongsTo(UserCatalogue::class, 'user_catalogue_id', 'id');
    }

    public function user_catalogues(){
        return $this->belongsToMany(UserCatalogue::class, 'customer_user_catalogue', 'customer_id', 'user_catalogue_id')
                    ->withTimestamps();
    }

    /**
     * ✅ Kiểm tra customer có permission cụ thể không
     * Tương tự như User::hasPermission()
     */
    public function hasPermission($permissionCanonical)
    {
        // Load user_catalogues nếu chưa load
        if (!$this->relationLoaded('user_catalogues')) {
            $this->load('user_catalogues.permissions');
        }
        
        // Kiểm tra user_catalogues có tồn tại không
        if (!$this->user_catalogues || $this->user_catalogues->isEmpty()) {
            return false;
        }
        
        // Duyệt qua tất cả user_catalogues (customer có thể có nhiều catalogues)
        foreach ($this->user_catalogues as $catalogue) {
            if (!$catalogue->permissions) {
                continue;
            }
            
            // Kiểm tra catalogue này có permission không
            if ($catalogue->permissions->contains('canonical', $permissionCanonical)) {
                return true;
            }
        }
        
        return false;
    }

    public function distributions(){
        return $this->belongsToMany(Distribution::class, 'customer_distribution', 'customer_id', 'distribution_id')
                    ->withTimestamps();
    }

    public function product_catalogues(){
        return $this->belongsToMany(ProductCatalogue::class, 'customer_product_catalogue', 'customer_id', 'product_catalogue_id')
                    ->withTimestamps();
    }

    public function tokenWallet()
    {
        return $this->hasOne(TokenWallet::class, 'customer_id', 'id')
                    ->where('is_deleted', false)
                    ->whereNull('deleted_at');
    }

    public function tokenTransactions()
    {
        return $this->hasMany(TokenTransaction::class);
    }

    public function bookingSlots()
    {
        return $this->hasMany(BookingSlot::class, 'email', 'email');
    }

    public function wallet()
    {
        return $this->hasOne(TokenWallet::class, 'customer_id', 'id')
                    ->where('is_deleted', false)
                    ->whereNull('deleted_at');
    }

    // Tạo ví token cho khách hàng nếu chưa có
    public function getOrCreateWallet()
    {
        if (!$this->tokenWallet) {
            // Kiểm tra xem có ví đã bị đánh dấu xóa không (cả soft delete và is_deleted)
            $deletedWallet = TokenWallet::withTrashed()
                                        ->where('customer_id', $this->id)
                                        ->where(function($query) {
                                            $query->where('is_deleted', true)
                                                  ->orWhereNotNull('deleted_at');
                                        })
                                        ->first();
            
            if ($deletedWallet) {
                // Nếu có ví đã bị đánh dấu xóa, khôi phục ví đó thay vì tạo mới
                $deletedWallet->update([
                    'is_deleted' => false,
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'delete_reason' => null
                ]);
                // Khôi phục soft delete
                $deletedWallet->restore();
                $this->refresh();
                return $this->tokenWallet;
            }
            
            $this->tokenWallet()->create([
                'customer_id' => $this->id,
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'total_bonus' => 0
            ]);
            $this->refresh();
        }

        return $this->tokenWallet;
    }

    public function accumulatedFund()
    {
        return $this->hasOne(AccumulatedFund::class, 'customer_id', 'id')
                    ->whereNull('deleted_at');
    }

    public function accumulatedFundTransactions()
    {
        return $this->hasMany(AccumulatedFundTransaction::class);
    }

    public function promotionalAccount()
    {
        return $this->hasOne(PromotionalAccount::class, 'customer_id', 'id')
                    ->whereNull('deleted_at');
    }
}
