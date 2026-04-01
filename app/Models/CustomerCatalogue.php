<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Traits\QueryScopes;

class CustomerCatalogue extends Model
{
    use HasFactory, SoftDeletes, QueryScopes;

    protected $fillable = [
        'name',
        'description',
        'publish',
        'debt_payment_days',
    ];

    protected $table = 'customer_catalogues';

    public function customers()
    {
        return $this->hasMany(Customer::class, 'customer_catalogue_id', 'id');
    }

    public function permissions(){
        return  $this->belongsToMany(Permission::class, 'customer_catalogue_permission' , 'customer_catalogue_id', 'permission_id');
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'customer_catalogue_language', 'customer_catalogue_id', 'language_id')
            ->withPivot(
                'customer_catalogue_id',
                'language_id',
                'url',
                'name',
                'canonical',
                'meta_title',
                'meta_keyword',
                'meta_description',
                'description',
                'content'
            )
            ->withTimestamps();
    }
}
