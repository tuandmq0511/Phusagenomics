<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CustomerNotificationRead extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'customer_id',
        'notification_type',
        'notification_id',
        'read_at'
    ];
    
    protected $casts = [
        'read_at' => 'datetime'
    ];
    
    /**
     * Đánh dấu một thông báo đã đọc
     */
    public static function markAsRead($notificationType, $notificationId, $customerId = null)
    {
        $customerId = $customerId ?? Auth::guard('customer')->id();
        
        if (!$customerId) {
            return false;
        }
        
        return self::updateOrCreate(
            [
                'customer_id' => $customerId,
                'notification_type' => $notificationType,
                'notification_id' => $notificationId
            ],
            [
                'read_at' => now()
            ]
        );
    }
    
    /**
     * Kiểm tra xem thông báo đã được đọc chưa
     */
    public static function isRead($notificationType, $notificationId, $customerId = null)
    {
        $customerId = $customerId ?? Auth::guard('customer')->id();
        
        if (!$customerId) {
            return false;
        }
        
        return self::where('customer_id', $customerId)
            ->where('notification_type', $notificationType)
            ->where('notification_id', $notificationId)
            ->exists();
    }
    
    /**
     * Đánh dấu tất cả thông báo của một loại là đã đọc
     */
    public static function markAllAsRead($notificationType, $customerId = null)
    {
        $customerId = $customerId ?? Auth::guard('customer')->id();
        
        if (!$customerId) {
            return false;
        }
        
        // Get all notification IDs for this type
        $notificationIds = [];
        
        switch ($notificationType) {
            case 'booking':
                // Get customer email
                $customer = \App\Models\Customer::find($customerId);
                if ($customer && $customer->email) {
                    $bookings = \App\Models\BookingSlot::where('email', $customer->email)
                        ->where('created_at', '>=', now()->subDays(30))
                        ->pluck('id')
                        ->toArray();
                    foreach ($bookings as $bookingId) {
                        $notificationIds[] = 'booking_' . $bookingId;
                    }
                }
                break;
        }
        
        // Mark all as read
        foreach ($notificationIds as $notificationId) {
            self::updateOrCreate(
                [
                    'customer_id' => $customerId,
                    'notification_type' => $notificationType,
                    'notification_id' => $notificationId
                ],
                [
                    'read_at' => now()
                ]
            );
        }
        
        return true;
    }
}
