<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AdminNotificationRead extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'user_id',
        'user_type',
        'notification_type',
        'notification_id',
        'read_at'
    ];
    
    protected $casts = [
        'read_at' => 'datetime'
    ];

    /**
     * Public wrapper for getCurrentUserInfo — used by NotificationService for batch reads.
     */
    public static function getCurrentUserInfoPublic(?int $userId = null): array
    {
        return self::getCurrentUserInfo($userId);
    }

    /**
     * Lấy user_id và user_type từ Auth guard hiện tại.
     * Hỗ trợ cả web (User) và customer (Customer/CSKH).
     */
    private static function getCurrentUserInfo(?int $userId): array
    {
        if ($userId !== null) {
            // Nếu truyền userId thủ công, detect type từ guard đang active
            $type = Auth::guard('customer')->check() ? 'customer' : 'user';
            return [$userId, $type];
        }

        if (Auth::guard('customer')->check()) {
            return [Auth::guard('customer')->id(), 'customer'];
        }

        return [Auth::guard('web')->id() ?? Auth::id(), 'user'];
    }

    /**
     * Đánh dấu một thông báo đã đọc
     */
    public static function markAsRead($notificationType, $notificationId, $userId = null)
    {
        [$resolvedId, $userType] = self::getCurrentUserInfo($userId);

        if (!$resolvedId) {
            return null;
        }

        return self::updateOrCreate(
            [
                'user_id'           => $resolvedId,
                'user_type'         => $userType,
                'notification_type' => $notificationType,
                'notification_id'   => $notificationId,
            ],
            [
                'read_at' => now()
            ]
        );
    }
    
    /**
     * Kiểm tra xem thông báo đã được đọc chưa
     */
    public static function isRead($notificationType, $notificationId, $userId = null)
    {
        [$resolvedId, $userType] = self::getCurrentUserInfo($userId);

        if (!$resolvedId) {
            return false;
        }

        return self::where('user_id', $resolvedId)
            ->where('user_type', $userType)
            ->where('notification_type', $notificationType)
            ->where('notification_id', $notificationId)
            ->exists();
    }
    
    /**
     * Đánh dấu tất cả thông báo của một loại là đã đọc
     */
    public static function markAllAsRead($notificationType, $userId = null)
    {
        [$resolvedId, $userType] = self::getCurrentUserInfo($userId);

        if (!$resolvedId) {
            return false;
        }

        $notificationIds = [];
        
        switch ($notificationType) {
            case 'order':
                $notificationIds = \App\Models\Order::where('created_at', '>=', now()->subDays(7))
                    ->pluck('id')->toArray();
                break;
            case 'booking':
                $notificationIds = \App\Models\BookingSlot::where('created_at', '>=', now()->subDays(3))
                    ->pluck('id')->toArray();
                break;
            case 'contact':
                $notificationIds = \App\Models\Contact::where('created_at', '>=', now()->subDays(7))
                    ->pluck('id')->toArray();
                break;
        }
        
        foreach ($notificationIds as $id) {
            self::updateOrCreate(
                [
                    'user_id'           => $resolvedId,
                    'user_type'         => $userType,
                    'notification_type' => $notificationType,
                    'notification_id'   => $id,
                ],
                [
                    'read_at' => now()
                ]
            );
        }
        
        return true;
    }
    
    /**
     * Batch-check read status for multiple notifications in a single query per type.
     * Returns a set of "type:id" keys for notifications that are read.
     *
     * @param int    $userId
     * @param string $userType
     * @param array  $items  [['type' => string, 'id' => int], ...]
     * @return array  ['type:id' => true, ...]
     */
    public static function getBatchReadSet(int $userId, string $userType, array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $grouped = [];
        foreach ($items as $item) {
            $grouped[$item['type']][] = $item['id'];
        }

        $readSet = [];
        foreach ($grouped as $type => $ids) {
            self::where('user_id', $userId)
                ->where('user_type', $userType)
                ->where('notification_type', $type)
                ->whereIn('notification_id', array_unique($ids))
                ->pluck('notification_id')
                ->each(function ($id) use ($type, &$readSet) {
                    $readSet[$type . ':' . $id] = true;
                });
        }

        return $readSet;
    }

    /**
     * Relationship với User (chỉ áp dụng khi user_type = 'user')
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
