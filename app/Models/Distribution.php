<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\QueryScopes;

class Distribution extends Model
{
    use HasFactory, SoftDeletes, QueryScopes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'map',
        'province_id',
        'province_ids',
        'publish',
    ];

    protected $casts = [
        'province_ids' => 'array',
    ];

    protected $table = 'distributions';

    public function customers(){
        return $this->belongsToMany(Customer::class, 'customer_distribution', 'distribution_id', 'customer_id')
                    ->withTimestamps();
    }
    
    public function users(){
        return $this->hasMany(User::class, 'distribution_id');
    }
   
}
