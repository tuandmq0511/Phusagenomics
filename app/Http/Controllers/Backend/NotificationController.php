<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Models\AdminChatMessage;
use App\Models\AdminNotificationRead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
        // ✅ Hỗ trợ CẢ User (web) VÀ Customer (customer)
        $this->middleware('auth:web,customer');
    }

    /**
     * Hiển thị tất cả tin nhắn (mail notifications)
     * 🔒 PHÂN QUYỀN: CHỈ cho phép Super Admin HOẶC user có quyền contact.index
     */
    public function messages()
    {
        // 🔒 AUTHORIZATION CHECK
        $user = Auth::guard('web')->user() ?: Auth::guard('customer')->user();
        
        if (!$user) {
            abort(403, 'Unauthorized action.');
        }
        
        // ✅ Super Admin → Bypass (CHỈ áp dụng cho User, không cho Customer)
        $isWebUser = Auth::guard('web')->check();
        $isSuperAdmin = ($isWebUser && $user->user_catalogue_id == 1);
        
        if (!$isSuperAdmin) {
            // 🔒 KIỂM TRA QUYỀN: CHỈ cho phép nếu có quyền contact.index
            if (!$user->hasPermission('contact.index')) {
                abort(403, 'Bạn không có quyền truy cập trang này.');
            }
        }
        
        $config = [
            'seo' => [
                'meta_title' => 'Tất cả tin nhắn',
                'meta_description' => 'Xem tất cả tin nhắn và email từ khách hàng'
            ]
        ];

        // ✅ Lấy email notifications có phân quyền (contact messages)
        // NotificationService đã filter theo permissions (contact.index)
        $messageNotifications = $this->notificationService->getMessageRecentNotifications(20);
        
        // ✅ Lấy chat messages có phân quyền
        // Filter theo distribution_id và permissions
        $chatMessages = $this->notificationService->getFilteredChatMessages(20);

        return view('backend.notification.messages', compact('config', 'messageNotifications', 'chatMessages'));
    }

    /**
     * Hiển thị tất cả thông báo hệ thống (bell notifications)
     */
    public function notifications()
    {
        $config = [
            'seo' => [
                'meta_title' => 'Tất cả thông báo',
                'meta_description' => 'Xem tất cả thông báo hệ thống'
            ]
        ];

        // Chỉ lấy thông báo hệ thống (không bao gồm chat messages - đã có trang riêng)
        $systemNotifications = $this->notificationService->getSystemRecentNotifications(50);

        return view('backend.notification.notifications', compact('config', 'systemNotifications'));
    }

    /**
     * Đánh dấu thông báo đã đọc
     */
    public function markAsRead(Request $request)
    {
        $type = $request->input('type'); // 'order', 'booking', 'contact', 'chat'
        $id = $request->input('id');

        try {
            if ($type === 'chat') {
                // Trang quản trị: $id = session_id, đánh dấu tin khách đã đọc bởi admin/CSKH
                if ($id) {
                    AdminChatMessage::markAsRead($id, Auth::id());
                }
            } else {
                // Đánh dấu đã đọc cho system/message notifications
                AdminNotificationRead::markAsRead($type, $id);
            }

            return response()->json([
                'success' => true,
                'message' => 'Đã đánh dấu đã đọc'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Đánh dấu tất cả thông báo đã đọc
     */
    public function markAllAsRead(Request $request)
    {
        try {
            $type = $request->input('type', 'all'); // 'all', 'order', 'booking', 'contact'
            
            if ($type === 'all') {
                // Đánh dấu tất cả các loại
                AdminNotificationRead::markAllAsRead('order');
                AdminNotificationRead::markAllAsRead('booking');
                AdminNotificationRead::markAllAsRead('contact');
            } else {
                // Đánh dấu một loại cụ thể
                AdminNotificationRead::markAllAsRead($type);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Đã đánh dấu tất cả thông báo đã đọc'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
}
