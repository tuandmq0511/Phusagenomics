<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class OrderProductFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'order_product_id',
        'file_type',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'uploaded_by',
    ];

    /**
     * Relationship với Order
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get uploaded by user
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get full storage path
     */
    public function getFullPathAttribute()
    {
        return storage_path('app/public/' . $this->file_path);
    }

    /**
     * Get public URL
     */
    public function getPublicUrlAttribute()
    {
        return asset('storage/' . $this->file_path);
    }

    /**
     * Check if file exists in storage
     */
    public function fileExists()
    {
        return Storage::disk('public')->exists($this->file_path);
    }

    /**
     * Delete file from storage
     */
    public function deleteFile()
    {
        if ($this->fileExists()) {
            Storage::disk('public')->delete($this->file_path);
        }
    }

    /**
     * Override delete to also delete physical file
     */
    public function delete()
    {
        $this->deleteFile();
        return parent::delete();
    }
}
