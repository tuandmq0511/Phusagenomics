<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderNotificationController extends Controller
{
    protected $orderNotificationService;

    public function __construct(OrderNotificationService $orderNotificationService)
    {
        $this->orderNotificationService = $orderNotificationService;
    }

    /**
     * Lấy thông báo đơn hàng của khách hàng
     */
    public function getOrderNotifications(Request $request)
    {
        if (!Auth::guard('customer')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đăng nhập để xem thông báo'
            ], 401);
        }

        try {
            $customer = Auth::guard('customer')->user();
            $data = $this->orderNotificationService->getNotificationData($customer->id);

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch order notifications: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể tải thông báo. Vui lòng thử lại sau.'
            ], 500);
        }
    }

    /**
     * Đánh dấu thông báo đã đọc
     */
    public function markAsRead(Request $request)
    {
        if (!Auth::guard('customer')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đăng nhập'
            ], 401);
        }

        // Handle both JSON and FormData requests
        $notificationId = $request->input('notification_id') ?? $request->notification_id;
        
        if (!$notificationId) {
            return response()->json([
                'success' => false,
                'message' => 'notification_id is required'
            ], 400);
        }

        try {
            $customer = Auth::guard('customer')->user();
            
            Log::info('Mark notification as read request', [
                'customer_id' => $customer->id,
                'notification_id' => $notificationId,
                'notification_id_type' => gettype($notificationId)
            ]);
            
            // Kiểm tra nếu là booking notification (dạng "booking_123")
            if (is_string($notificationId) && strpos($notificationId, 'booking_') === 0) {
                // Xử lý booking notification
                Log::info('Processing booking notification', ['notification_id' => $notificationId]);
                $result = \App\Models\CustomerNotificationRead::markAsRead('booking', $notificationId, $customer->id);
                
                Log::info('Booking notification mark result', ['result' => $result ? 'success' : 'failed']);
                
                if ($result) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Đã đánh dấu đã đọc'
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không thể đánh dấu đã đọc'
                    ], 500);
                }
            } else {
                // Xử lý order notification (integer ID)
                // Validate chỉ khi không phải booking
                if (!is_numeric($notificationId)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'ID thông báo không hợp lệ'
                    ], 400);
                }
                
                $request->validate([
                    'notification_id' => 'integer|exists:order_notifications,id'
                ]);
                
                $success = $this->orderNotificationService->markAsRead(
                    (int)$notificationId,
                    $customer->id
                );

                if ($success) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Đã đánh dấu đã đọc'
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không tìm thấy thông báo'
                    ], 404);
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to mark notification as read: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể đánh dấu đã đọc. Vui lòng thử lại sau.'
            ], 500);
        }
    }

    /**
     * Đánh dấu tất cả thông báo đã đọc
     */
    public function markAllAsRead(Request $request)
    {
        if (!Auth::guard('customer')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đăng nhập'
            ], 401);
        }

        try {
            $customer = Auth::guard('customer')->user();
            
            // Đánh dấu tất cả order notifications đã đọc
            $this->orderNotificationService->markAllAsRead($customer->id);
            
            // Đánh dấu tất cả booking notifications đã đọc
            \App\Models\CustomerNotificationRead::markAllAsRead('booking', $customer->id);

            return response()->json([
                'success' => true,
                'message' => 'Đã đánh dấu tất cả thông báo đã đọc'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to mark all notifications as read: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể đánh dấu tất cả đã đọc. Vui lòng thử lại sau.'
            ], 500);
        }
    }

}