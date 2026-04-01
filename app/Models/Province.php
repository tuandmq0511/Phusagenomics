<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Province extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    protected $table = 'provinces';
    protected $primaryKey = 'code'; 
    public $incrementing = false;

    public function wards()
    {
        return $this->hasMany(Ward::class, 'province_code', 'code');
    }

    public function orders(){
        return $this->hasMany(Order::class, 'province_id', 'code');
    }
    
}
