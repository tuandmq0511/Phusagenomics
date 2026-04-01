<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'status',
        'description',
    ];
        protected $casts = [
        'price' => 'integer'
    ];

    public function labs()
    {
        return $this->belongsToMany(Lab::class, 'device_lab');
    }

    /**
     * Get the first lab associated with this device.
     * This relationship works with eager loading via with('lab')
     * Note: This will load all labs, but the accessor will return the first one
     */
    public function lab()
    {
        return $this->belongsToMany(Lab::class, 'device_lab')
            ->orderBy('device_lab.id');
    }

    /**
     * Accessor to get the first lab when accessed as $device->lab
     * This handles both eager loaded and lazy loaded relationships
     */
    public function getLabAttribute()
    {
        // If the relationship is already loaded, get the first lab from it
        if ($this->relationLoaded('lab')) {
            $labs = $this->getRelation('lab');
            if ($labs instanceof \Illuminate\Database\Eloquent\Collection) {
                return $labs->first();
            }
            return $labs;
        }
        // Otherwise, lazy load the first lab
        return $this->lab()->first();
    }

    public function bookingSlots()
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'device_language', 'device_id', 'language_id')
            ->withPivot(
                'device_id',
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

    // Accessor để format status
    public function getStatusTextAttribute()
    {
        $statuses = [
            'active' => 'Hoạt động',
            'inactive' => 'Không hoạt động',
            'maintenance' => 'Bảo trì'
        ];

        return $statuses[$this->status] ?? 'Không xác định';
    }


     // Accessor để lấy class CSS cho status
     public function getStatusClassAttribute()
     {
         $classes = [
             'active' => 'bg-green-100 text-green-800',
             'inactive' => 'bg-red-100 text-red-800',
             'maintenance' => 'bg-yellow-100 text-yellow-800'
         ];
         
         return $classes[$this->status] ?? 'bg-gray-100 text-gray-800';
     }
 
     // Scope để lọc theo status
     public function scopeActive($query)
     {
         return $query->where('status', 'active');
     }
 
     public function scopeInactive($query)
     {
         return $query->where('status', 'inactive');
     }
 
     public function scopeMaintenance($query)
     {
         return $query->where('status', 'maintenance');
     }
     // Get formatted price
    public function getFormattedPriceAttribute()
    {
        return number_format($this->price, 0, ',', '.') . ' VNĐ';
    }
}