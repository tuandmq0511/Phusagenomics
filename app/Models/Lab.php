<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lab extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'description', 'location_id', 'address', 'latitude', 'longitude', 'google_maps_url',
        'staff_name', 'staff_phone', 'staff_email'
    ];


    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function devices()
    {
        return $this->belongsToMany(Device::class, 'device_lab');
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'lab_language', 'lab_id', 'language_id')
            ->withPivot(
                'lab_id',
                'language_id',
                'url',
                'name',
                'address',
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