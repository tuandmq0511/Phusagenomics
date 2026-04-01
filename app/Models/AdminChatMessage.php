<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'order_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'message',
        'attachments',
        'is_pinned',
        'mentions',
        'sender_type',
        'admin_id',
        'admin_name', // Tên admin được lưu trực tiếp để hiển thị khi reload trang
        'is_read',
        'is_read_admin',
        'is_read_customer',
        'read_at',
        'read_at_admin',
        'read_at_customer',
        'metadata'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'is_read_admin' => 'boolean',
        'is_read_customer' => 'boolean',
        'is_pinned' => 'boolean',
        'read_at' => 'datetime',
        'read_at_admin' => 'datetime',
        'read_at_customer' => 'datetime',
        'metadata' => 'json',
        'attachments' => 'json',
        'mentions' => 'json'
    ];

    protected $table = 'admin_chat_messages';

    /**
     * Get unread messages count
     */
    public static function getUnreadCount()
    {
        // Backend supports both admin and customer (CSKH) using different guards.
        // Trong trang quản trị, cả User (web) và Customer (CSKH) đều cần thấy "tin khách gửi chưa đọc bởi admin".
        $isAdmin = Auth::guard('web')->check();
        $isCustomer = Auth::guard('customer')->check();

        $hasPerRecipient = Schema::hasColumn('admin_chat_messages', 'is_read_admin')
            && Schema::hasColumn('admin_chat_messages', 'is_read_customer');

        if ($hasPerRecipient) {
            if ($isAdmin || $isCustomer) {
                // Admin/CSKH trong trang quản trị: đếm tin khách gửi chưa đọc bởi admin
                return static::where('sender_type', 'customer')
                    ->where('is_read_admin', false)
                    ->count();
            }
        }

        // Fallback legacy behavior (admin-only unread)
        return static::where('sender_type', 'customer')
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get recent conversations
     * Gom nhóm theo customer_email + order_id (nếu có order_id) hoặc customer_email (nếu không có order_id)
     * Để hiển thị: "Tên Customer" hoặc "Tên Customer - đơn hàng #X"
     */
    public static function getRecentConversations($limit = 20)
    {
        // Ưu tiên lấy thông tin customer từ messages của customer
        // Nếu không có customer messages, lấy từ admin messages (khi admin gửi tin nhắn về đơn hàng, có thể có customer info từ order)
        // Nhưng chỉ lấy từ admin messages nếu customer_name không phải là "Khách hàng ẩn danh" hoặc null
        // Sử dụng COALESCE để ưu tiên customer messages, fallback về admin messages (nhưng filter "Khách hàng ẩn danh")
        // Gom nhóm theo customer_email + order_id (nếu có) hoặc customer_email (nếu không có)
        // Trong trang quản trị (admin/CSKH), unread_count = tin khách gửi chưa đọc bởi admin.
        // Cả User (web) và Customer (CSKH) đều dùng is_read_admin khi xem danh sách hội thoại.
        $isAdminViewer = Auth::guard('web')->check();
        $isCustomerViewer = Auth::guard('customer')->check();
        $hasPerRecipient = \Illuminate\Support\Facades\Schema::hasColumn('admin_chat_messages', 'is_read_admin')
            && \Illuminate\Support\Facades\Schema::hasColumn('admin_chat_messages', 'is_read_customer');

        $unreadExpr = 'SUM(CASE WHEN sender_type = "customer" AND is_read = false THEN 1 ELSE 0 END) as unread_count';
        if ($hasPerRecipient && ($isAdminViewer || $isCustomerViewer)) {
            $unreadExpr = 'SUM(CASE WHEN sender_type = "customer" AND is_read_admin = false THEN 1 ELSE 0 END) as unread_count';
        }

        // ✅ Group theo customer_email để hiển thị 1 cuộc trò chuyện cho mỗi customer
        // Lấy tất cả session_id của mỗi customer_email và tổng hợp thông tin
        $conversations = static::select('customer_email')
                    ->selectRaw('COALESCE(
                        MAX(CASE WHEN sender_type = "customer" AND customer_name IS NOT NULL AND customer_name != "" THEN customer_name END),
                        MAX(CASE WHEN sender_type = "admin" AND order_id IS NOT NULL AND customer_name IS NOT NULL AND customer_name != "" AND customer_name != "Khách hàng ẩn danh" THEN customer_name END)
                    ) as customer_name')
                    ->selectRaw('COALESCE(
                        MAX(CASE WHEN sender_type = "customer" AND customer_phone IS NOT NULL AND customer_phone != "" THEN customer_phone END),
                        MAX(CASE WHEN sender_type = "admin" AND order_id IS NOT NULL AND customer_phone IS NOT NULL AND customer_phone != "" THEN customer_phone END)
                    ) as customer_phone')
                    ->selectRaw('MAX(created_at) as last_message_at')
                    ->selectRaw('COUNT(*) as message_count')
                    ->selectRaw($unreadExpr)
                    ->selectRaw('MAX(order_id) as order_id')
                    ->selectRaw('GROUP_CONCAT(DISTINCT session_id ORDER BY created_at DESC SEPARATOR ",") as all_session_ids')
                    ->whereNotNull('customer_email')
                    ->where('customer_email', '!=', '')
                    ->groupBy('customer_email')
                    ->orderBy('last_message_at', 'desc')
                    ->limit($limit)
                    ->get();
        
        // Lấy session_id mới nhất cho mỗi customer_email (để hiển thị preview)
        $customerEmails = $conversations->pluck('customer_email')->filter()->toArray();
        $latestSessions = [];
        if (!empty($customerEmails)) {
            $latestSessionsQuery = static::selectRaw('customer_email, session_id, MAX(created_at) as max_created_at')
                ->whereIn('customer_email', $customerEmails)
                ->whereNotNull('customer_email')
                ->where('customer_email', '!=', '')
                ->groupBy('customer_email', 'session_id')
                ->get()
                ->groupBy('customer_email')
                ->map(function($sessions) {
                    return $sessions->sortByDesc('max_created_at')->first()->session_id;
                });
            $latestSessions = $latestSessionsQuery->toArray();
        }
        
        // Gán session_id mới nhất vào conversation (để hiển thị preview)
        $conversations = $conversations->map(function($conversation) use ($latestSessions) {
            $conversation->session_id = $latestSessions[$conversation->customer_email] ?? null;
            // Lưu tất cả session_ids vào attribute để dùng khi load messages
            $allSessionIds = !empty($conversation->all_session_ids) ? explode(',', $conversation->all_session_ids) : [];
            $conversation->all_session_ids = array_filter($allSessionIds);
            return $conversation;
        })->filter(function($conversation) {
            return $conversation->session_id !== null;
        });
        
        // ✅ Batch load all related data to avoid N+1
        $sessionIds = $conversations->pluck('session_id')->toArray();
        $orderIds = $conversations->pluck('order_id')->filter()->unique()->toArray();
        $customerEmails = $conversations->pluck('customer_email')->filter()->unique()->toArray();
        
        // ✅ Batch query: Load last messages for all sessions at once
        $lastMessages = [];
        if (!empty($sessionIds)) {
            $lastMessagesQuery = static::select('id', 'session_id', 'message', 'metadata')
                ->whereIn('session_id', $sessionIds)
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('session_id')
                ->map(function($messages) {
                    return $messages->first(); // Get the latest message for each session
                });
            $lastMessages = $lastMessagesQuery->toArray();
        }
        
        // ✅ Batch query: Load orders with customer data
        $orders = [];
        if (!empty($orderIds)) {
            $orders = \App\Models\Order::whereIn('id', $orderIds)
                ->with('customer:id,code,email')
                ->get(['id', 'code', 'customer_id'])
                ->keyBy('id');
        }
        
        // ✅ Batch query: Load customers by email
        $customers = [];
        if (!empty($customerEmails)) {
            $customers = \App\Models\Customer::whereIn('email', $customerEmails)
                ->get(['id', 'code', 'email'])
                ->keyBy('email');
        }
        
        // ✅ Map conversations with batch-loaded data
        return $conversations->map(function($conversation) use ($lastMessages, $orders, $customers) {
            // Link đến trang chat và mở đúng hội thoại (trang admin-chat đọc ?session_id= để auto-select)
            $conversation->url = $conversation->session_id
                ? (route('admin-chat.index') . '?session_id=' . urlencode($conversation->session_id))
                : route('admin-chat.index');
            $conversation->title = $conversation->customer_name ?: 'Tin nhắn mới';
            $conversation->subtitle = null;
            $conversation->preview = null;

            // ✅ Use batch-loaded last message
            $lastMessage = $lastMessages[$conversation->session_id] ?? null;
            
            if ($lastMessage) {
                $conversation->preview = isset($lastMessage['message']) ? mb_substr($lastMessage['message'], 0, 80) : null;
                $meta = is_array($lastMessage['metadata'] ?? null) ? $lastMessage['metadata'] : (json_decode($lastMessage['metadata'] ?? '[]', true) ?: []);

                // Distribution (Vùng KV) chat → open dedicated distribution chat page
                if (!empty($meta['is_distribution_chat']) && !empty($meta['production_id'])) {
                    $conversation->url = route('admin-chat.distribution', ['production_id' => $meta['production_id']]);
                    $distributionName = $meta['distribution_name'] ?? ($meta['distribution_id'] ? ('Vùng KV #' . $meta['distribution_id']) : 'Vùng KV');
                    $groupName = $meta['group_name'] ?? ($meta['group'] ?? 'Tổng quát');
                    $orderCode = $meta['order_code'] ?? ($conversation->order_code ?? null);

                    $conversation->title = "Chat Vùng KV: {$distributionName}";
                    $conversation->subtitle = "{$groupName}" . ($orderCode ? " • Đơn #{$orderCode}" : '');
                }
                // Processor chat could be added here later if needed
            }

            // ✅ Use batch-loaded order data
            if ($conversation->order_id && isset($orders[$conversation->order_id])) {
                $order = $orders[$conversation->order_id];
                $conversation->order_code = $order->code ?? $order->id;
                // Lấy customer_code từ order nếu có customer
                if ($order->customer && $order->customer->code) {
                    $conversation->customer_code = $order->customer->code;
                }
            }
            
            // ✅ Use batch-loaded customer data
            if (empty($conversation->customer_code) && !empty($conversation->customer_email) && isset($customers[$conversation->customer_email])) {
                $customer = $customers[$conversation->customer_email];
                if ($customer->code) {
                    $conversation->customer_code = $customer->code;
                }
            }
            
            return $conversation;
        });
    }

    /**
     * Get messages for a session
     * @param string $sessionId
     * @param int $limit
     * @param int|null $orderId - If provided, only get messages for this order. 
     *                           If null and $includeAll = false, get messages without order_id (chat thông thường)
     *                           If null and $includeAll = true, get all messages (both with and without order_id)
     * @param bool $includeAll - If true and orderId is null, return all messages regardless of order_id
     */
    public static function getSessionMessages($sessionId, $limit = 50, $orderId = null, $includeAll = false)
    {
        $query = static::where('session_id', $sessionId);
        
        if ($orderId !== null) {
            // Nếu có order_id, chỉ lấy messages của order đó
            $query->where('order_id', $orderId);
        } elseif (!$includeAll) {
            // Nếu order_id là null và không includeAll, chỉ lấy messages không có order_id (chat thông thường)
            $query->whereNull('order_id');
        }
        // Nếu includeAll = true và orderId = null, không filter theo order_id (lấy tất cả)
        
        return $query->orderBy('created_at', 'asc')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Mark messages as read
     */
    public static function markAsRead($sessionId, $adminId = null)
    {
        $isAdminViewer = Auth::guard('web')->check();
        $isCustomerViewer = Auth::guard('customer')->check();
        $hasPerRecipient = \Illuminate\Support\Facades\Schema::hasColumn('admin_chat_messages', 'is_read_admin')
            && \Illuminate\Support\Facades\Schema::hasColumn('admin_chat_messages', 'is_read_customer');

        if ($hasPerRecipient) {
            // Trang quản trị: cả User (web) và Customer (CSKH) khi xem hội thoại đều đánh dấu "tin khách đã đọc bởi admin"
            if ($isAdminViewer || $isCustomerViewer) {
                return static::where('session_id', $sessionId)
                    ->where('sender_type', 'customer')
                    ->where('is_read_admin', false)
                    ->update([
                        'is_read_admin' => true,
                        'read_at_admin' => now(),
                        'is_read' => true,
                        'read_at' => now(),
                    ]);
            }
        }

        // Legacy behavior: admin reads customer messages
        return static::where('session_id', $sessionId)
            ->where('sender_type', 'customer')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);
    }

    /**
     * Get admin who responded
     */
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Get order associated with this chat
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Check if message is from customer
     */
    public function isFromCustomer()
    {
        return $this->sender_type === 'customer';
    }

    /**
     * Check if message is from admin
     */
    public function isFromAdmin()
    {
        return $this->sender_type === 'admin';
    }

    /**
     * Get formatted time
     */
    public function getFormattedTimeAttribute()
    {
        return $this->created_at->format('H:i');
    }

    /**
     * Get formatted date
     */
    public function getFormattedDateAttribute()
    {
        return $this->created_at->format('d/m/Y');
    }

    /**
     * Scope for unread messages
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope for customer messages
     */
    public function scopeFromCustomer($query)
    {
        return $query->where('sender_type', 'customer');
    }

    /**
     * Scope for admin messages
     */
    public function scopeFromAdmin($query)
    {
        return $query->where('sender_type', 'admin');
    }

    /**
     * Scope for specific session
     */
    public function scopeForSession($query, $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    /**
     * Get message preview (first 50 characters)
     */
    public function getPreviewAttribute()
    {
        return strlen($this->message) > 50 
            ? substr($this->message, 0, 50) . '...' 
            : $this->message;
    }

    /**
     * Check if message is recent (within last 5 minutes)
     */
    public function isRecent()
    {
        return $this->created_at->diffInMinutes(now()) <= 5;
    }

    /**
     * Get time ago in Vietnamese
     */
    public function getTimeAgoAttribute()
    {
        $diff = $this->created_at->diffForHumans();
        
        // Convert to Vietnamese
        $replacements = [
            'ago' => 'trước',
            'from now' => 'sau',
            'second' => 'giây',
            'seconds' => 'giây',
            'minute' => 'phút',
            'minutes' => 'phút',
            'hour' => 'giờ',
            'hours' => 'giờ',
            'day' => 'ngày',
            'days' => 'ngày',
            'week' => 'tuần',
            'weeks' => 'tuần',
            'month' => 'tháng',
            'months' => 'tháng',
            'year' => 'năm',
            'years' => 'năm'
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $diff);
    }
}
