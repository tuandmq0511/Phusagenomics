<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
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
        'province_id',
        'ward_id',
        'address',
        'birthday',
        'image',
        'description',
        'user_agent',
        'ip',
        'user_catalogue_id',
        'distribution_id',
        'publish',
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


    public function user_catalogues(){
        return $this->belongsTo(UserCatalogue::class, 'user_catalogue_id', 'id');
    }

    public function primary_user_catalogue(){
        return $this->belongsTo(UserCatalogue::class, 'user_catalogue_id', 'id');
    }

    public function distribution(){
        return $this->belongsTo(\App\Models\Distribution::class, 'distribution_id', 'id');
    }

    public function productCatalogues(){
        return $this->belongsToMany(\App\Models\ProductCatalogue::class, 'user_product_catalogue', 'user_id', 'product_catalogue_id')
                    ->withTimestamps();
    }

    public function hasPermission($permissionCanonical){
        // Kiểm tra user có user_catalogue_id không
        if(!$this->user_catalogue_id) {
            return false;
        }

        // Kiểm tra user_catalogues có tồn tại không
        if(!$this->user_catalogues) {
            return false;
        }

        // Kiểm tra permissions có tồn tại không
        if(!$this->user_catalogues->permissions) {
            return false;
        }

        return $this->user_catalogues->permissions->contains('canonical', $permissionCanonical);
    }


}
