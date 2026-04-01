<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'is_read',
        'read_at'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime'
    ];

    /**
     * Lấy số tin nhắn liên hệ chưa đọc
     */
    public static function getUnreadCount()
    {
        return static::where('is_read', false)->count();
    }

    /**
     * Lấy tin nhắn liên hệ gần đây
     */
    public static function getRecentContacts($limit = 10)
    {
        return static::orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Đánh dấu đã đọc
     */
    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now()
        ]);
    }
}
