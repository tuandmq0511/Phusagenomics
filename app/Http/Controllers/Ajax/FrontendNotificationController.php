<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FrontendNotificationController extends Controller
{
    /**
     * Lấy thông báo cho khách hàng
     * Không dùng middleware auth:customer ở đây để tránh lỗi 500 khi chưa đăng nhập
     */
    public function getCustomerNotifications()
    {
        try {
            $customer = Auth::guard('customer')->user();
            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.notification.login_to_view'),
                    'data' => [
                        'total' => 0,
                        'system_count' => 0,
                        'message_count' => 0,
                        'unread_total' => 0,
                        'unread_system_count' => 0,
                        'unread_message_count' => 0,
                        'system_notifications' => [],
                        'message_notifications' => []
                    ]
                ], 401);
            }

            // Khởi tạo các service với error handling
            $orderNotifications = [];
            $bookingNotifications = [];
            $messageNotifications = [];
            $unreadOrderCount = 0;
            $unreadBookingCount = 0;
            $unreadMessageCount = 0;

            try {
                $notificationService = new NotificationService();
                $messageNotifications = $notificationService->getMessageRecentNotifications(4);
                $unreadMessageCount = $this->countUnreadNotifications($messageNotifications);
            } catch (\Exception $e) {
                Log::error('Error getting message notifications: ' . $e->getMessage());
                $messageNotifications = [];
            }

            try {
                // Lấy thông báo đơn hàng của khách hàng từ OrderNotification
                $orderNotificationService = new \App\Services\OrderNotificationService();
                $orderNotifications = $this->getOrderNotifications($customer->id);
                $unreadOrderCount = $orderNotificationService->getUnreadCount($customer->id);
            } catch (\Exception $e) {
                Log::error('Error getting order notifications: ' . $e->getMessage());
                $orderNotifications = [];
                $unreadOrderCount = 0;
            }

            try {
                // Lấy thông báo booking của khách hàng
                $bookingNotifications = $this->getBookingNotifications($customer->id);
                $unreadBookingCount = $this->countUnreadNotifications($bookingNotifications);
            } catch (\Exception $e) {
                Log::error('Error getting booking notifications: ' . $e->getMessage());
                $bookingNotifications = [];
                $unreadBookingCount = 0;
            }
            
            $unreadSystemCount = $unreadOrderCount + $unreadBookingCount;
            $totalUnreadCount = $unreadSystemCount + $unreadMessageCount;
            
            // Tính tổng số thông báo (để tương thích ngược)
            $totalCount = count($orderNotifications) + count($bookingNotifications) + count($messageNotifications);
            $systemCount = count($orderNotifications) + count($bookingNotifications);
            $messageCount = count($messageNotifications);

            return response()->json([
                'success' => true,
                'data' => [
                    'total' => $totalCount,
                    'system_count' => $systemCount,
                    'message_count' => $messageCount,
                    'unread_total' => $totalUnreadCount,
                    'unread_system_count' => $unreadSystemCount,
                    'unread_message_count' => $unreadMessageCount,
                    'system_notifications' => array_merge($orderNotifications, $bookingNotifications),
                    'message_notifications' => $messageNotifications
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getCustomerNotifications: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            // Trả về response hợp lý thay vì 500
            return response()->json([
                'success' => false,
                'message' => __('messages.notification.failed_get'),
                'data' => [
                    'total' => 0,
                    'system_count' => 0,
                    'message_count' => 0,
                    'unread_total' => 0,
                    'unread_system_count' => 0,
                    'unread_message_count' => 0,
                    'system_notifications' => [],
                    'message_notifications' => []
                ]
            ], 200); // Trả về 200 với success = false thay vì 500
        }
    }

    /**
     * Lấy thông báo đơn hàng của khách hàng từ OrderNotification
     */
    private function getOrderNotifications($customerId)
    {
        try {
            $orderNotificationService = new \App\Services\OrderNotificationService();
            $notifications = $orderNotificationService->getRecentNotifications($customerId, 10);
            
            return $notifications->map(function ($notification) {
                return [
                    'id' => $notification['id'],
                    'type' => $notification['type'],
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'url' => $this->getNotificationUrl($notification),
                    'time' => $notification['time_ago'],
                    'avatar' => $this->generateAvatarFromName('Đơn hàng'),
                    'timestamp' => strtotime($notification['created_at']),
                    'is_read' => $notification['is_read']
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Error in getOrderNotifications: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy thông báo booking của khách hàng
     */
    private function getBookingNotifications($customerId)
    {
        $notifications = [];
        
        try {
            // Lấy customer để lấy email
            $customer = \App\Models\Customer::find($customerId);
            if (!$customer || !$customer->email) {
                return $notifications;
            }
            
            // Lấy booking gần đây của khách hàng theo email
            $bookings = \App\Models\BookingSlot::where('email', $customer->email)
                ->with(['device', 'timeSlot'])
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();

            foreach ($bookings as $booking) {
                $deviceName = $booking->device->name ?? __('messages.notification.booking_device_fallback');
                $statusText = $this->getBookingStatusText($booking->status);
                $notificationId = 'booking_' . $booking->id;
                
                // Kiểm tra trạng thái đã đọc
                $isRead = \App\Models\CustomerNotificationRead::isRead('booking', $notificationId, $customerId);
                
                $notifications[] = [
                    'id' => $notificationId,
                    'type' => 'booking',
                    'title' => __('messages.notification.booking_title_prefix') . ' ' . $deviceName,
                    'message' => __('messages.notification.booking_message_prefix') . ' ' . $statusText,
                    'url' => route('customer.bookings.html'),
                    'time' => $this->getTimeAgo($booking->created_at),
                    'avatar' => $this->generateAvatarFromName(__('messages.notification.booking_avatar')),
                    'timestamp' => $booking->created_at->timestamp,
                    'is_read' => $isRead
                ];
            }
        } catch (\Exception $e) {
            Log::error('Error in getBookingNotifications: ' . $e->getMessage());
        }

        return $notifications;
    }

    /**
     * Lấy text trạng thái đơn hàng
     */
    private function getOrderStatusText($order)
    {
        if (($order->payment ?? null) === 'paid') {
            return __('messages.notification.status_paid');
        } elseif (($order->confirm ?? null) === 'cancle') {
            return __('messages.notification.status_cancelled');
        } else {
            return __('messages.notification.status_pending');
        }
    }

    /**
     * Lấy text trạng thái booking
     */
    private function getBookingStatusText($status)
    {
        switch ($status) {
            case 'paid':
                return __('messages.notification.status_paid');
            case 'pending':
                return __('messages.notification.status_pending');
            case 'cancelled':
                return __('messages.notification.status_cancelled');
            default:
                return __('messages.notification.status_unknown');
        }
    }

    /**
     * Tính thời gian trước
     */
    private function getTimeAgo($datetime)
    {
        $now = now();
        $diff = $now->diffInMinutes($datetime);
        
        if ($diff < 1) {
            return __('messages.notification.just_now');
        } elseif ($diff < 60) {
            return trans('messages.notification.minutes_ago', ['count' => $diff]);
        } elseif ($diff < 1440) {
            return trans('messages.notification.hours_ago', ['count' => floor($diff / 60)]);
        } else {
            return trans('messages.notification.days_ago', ['count' => floor($diff / 1440)]);
        }
    }

    /**
     * Tạo avatar từ tên
     */
    private function generateAvatarFromName($name)
    {
        $initials = '';
        $words = explode(' ', $name);
        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= mb_substr($word, 0, 1);
            }
        }
        
        $colors = ['#007bff', '#28a745', '#ffc107', '#dc3545', '#6f42c1', '#fd7e14'];
        $color = $colors[array_rand($colors)];
        
        return "https://ui-avatars.com/api/?name=" . urlencode($initials) . "&background=" . substr($color, 1) . "&color=fff&size=40";
    }

    /**
     * Lấy URL cho thông báo dựa trên loại và order_id
     */
    private function getNotificationUrl($notification)
    {
        if (isset($notification['order_id']) && $notification['order_id']) {
            return route('my-order.detail', $notification['order_id']);
        }
        
        // Mặc định dựa trên loại thông báo
        switch ($notification['type']) {
            case 'order_created':
            case 'order_paid':
            case 'order_shipped':
            case 'order_delivered':
            case 'order_cancelled':
                return route('my-order.index');
            case 'payment_success':
            case 'deposit_success':
                return route('customer.profile');
            default:
                return '#';
        }
    }

    /**
     * Đếm số thông báo chưa đọc
     */
    private function countUnreadNotifications($notifications)
    {
        $unreadCount = 0;
        foreach ($notifications as $notification) {
            if (isset($notification['is_read']) && $notification['is_read'] === false) {
                $unreadCount++;
            } elseif (!isset($notification['is_read'])) {
                // Nếu không có trường is_read, coi như chưa đọc
                $unreadCount++;
            }
        }
        return $unreadCount;
    }

    /**
     * Hiển thị trang xem tất cả thông báo
     */
    public function index()
    {
        if (!Auth::guard('customer')->check()) {
            return redirect()->route('fe.auth.login.template')->with('error', __('messages.notification.login_to_view'));
        }

        $customer = Auth::guard('customer')->user();
        
        // Lấy tất cả thông báo (tăng số lượng lên 100)
        $orderNotificationService = new \App\Services\OrderNotificationService();
        $orderNotifications = $this->getOrderNotificationsForPage($customer->id);
        $bookingNotifications = $this->getBookingNotificationsForPage($customer->id);
        
        $notificationService = new NotificationService();
        $messageNotifications = $this->formatMessageNotifications($notificationService->getMessageRecentNotifications(100));
        
        // Gộp tất cả thông báo
        $allNotifications = array_merge($orderNotifications, $bookingNotifications, $messageNotifications);
        
        // Sắp xếp theo timestamp giảm dần
        usort($allNotifications, function($a, $b) {
            return ($b['timestamp'] ?? 0) - ($a['timestamp'] ?? 0);
        });

        return view('frontend.notification.index', compact('allNotifications'));
    }

    /**
     * Lấy thông báo đơn hàng cho trang xem tất cả (nhiều hơn)
     */
    private function getOrderNotificationsForPage($customerId)
    {
        try {
            $orderNotificationService = new \App\Services\OrderNotificationService();
            $notifications = $orderNotificationService->getRecentNotifications($customerId, 100);
            
            return $notifications->map(function ($notification) {
                return [
                    'id' => $notification['id'],
                    'type' => $notification['type'],
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'url' => $this->getNotificationUrl($notification),
                    'time' => $notification['time_ago'],
                    'avatar' => $this->generateAvatarFromName(__('messages.notification.order_avatar')),
                    'timestamp' => isset($notification['created_at']) ? strtotime($notification['created_at']) : time(),
                    'is_read' => $notification['is_read'] ?? false
                ];
            })->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Lấy thông báo booking cho trang xem tất cả (nhiều hơn)
     */
    private function getBookingNotificationsForPage($customerId)
    {
        $notifications = [];
        
        try {
            // Lấy booking gần đây của khách hàng (tăng lên 50)
            $bookings = \App\Models\BookingSlot::where('customer_id', $customerId)
                ->with(['device', 'timeSlot'])
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();

            foreach ($bookings as $booking) {
                $deviceName = $booking->device->name ?? __('messages.notification.booking_device_fallback');
                $statusText = $this->getBookingStatusText($booking->status);
                $notifications[] = [
                    'id' => 'booking_' . $booking->id,
                    'type' => 'booking',
                    'title' => __('messages.notification.booking_title_prefix') . ' ' . $deviceName,
                    'message' => __('messages.notification.booking_message_prefix') . ' ' . $statusText,
                    'url' => route('customer.bookings.html'),
                    'time' => $this->getTimeAgo($booking->created_at),
                    'avatar' => $this->generateAvatarFromName(__('messages.notification.booking_avatar')),
                    'timestamp' => $booking->created_at->timestamp,
                    'is_read' => false
                ];
            }
        } catch (\Exception $e) {
            // Trả về mảng rỗng nếu có lỗi
        }

        return $notifications;
    }

    /**
     * Format message notifications
     */
    private function formatMessageNotifications($messageNotifications)
    {
        $formatted = [];
        foreach ($messageNotifications as $notification) {
            $formatted[] = [
                'id' => 'message_' . ($notification['id'] ?? uniqid()),
                'type' => 'message',
                'title' => $notification['title'] ?? __('messages.notification.message_title_fallback'),
                'message' => $notification['message'] ?? '',
                'url' => $notification['url'] ?? '#',
                'time' => $notification['time'] ?? '',
                'avatar' => $this->generateAvatarFromName(__('messages.notification.message_avatar')),
                'timestamp' => isset($notification['timestamp']) ? $notification['timestamp'] : time(),
                'is_read' => $notification['is_read'] ?? false
            ];
        }
        return $formatted;
    }
}


