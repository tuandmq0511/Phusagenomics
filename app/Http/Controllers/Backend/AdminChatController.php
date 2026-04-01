<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AdminChatMessage;
use App\Services\ChatService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminChatController extends Controller
{
    protected $chatService;
    protected $notificationService;

    public function __construct(ChatService $chatService, NotificationService $notificationService)
    {
        $this->chatService = $chatService;
        $this->notificationService = $notificationService;
        
        // Middleware để đảm bảo chỉ admin mới truy cập được
        $this->middleware('auth'); // ← Đã OK vì Authenticate::guards() check cả 2 guards
        $this->middleware(function ($request, $next) {
            // ✅ Check cả 2 guards
            if (!Auth::guard('web')->check() && !Auth::guard('customer')->check()) {
                return redirect()->route('auth.admin')->with('error', __('messages.chat.login_required_access'));
            }
            return $next($request);
        });
    }

    /**
     * Display admin chat dashboard (có phân quyền: CSKH chỉ thấy hội thoại thuộc quyền)
     */
    public function index()
    {
        $conversations = $this->notificationService->getFilteredChatMessages(50);
        $unreadData = $this->notificationService->getUnreadCount();
        $unreadCount = (int) ($unreadData['chat'] ?? 0);
        $stats = $this->chatService->getChatStats();
        // Đồng bộ stats với danh sách đã lọc theo phân quyền hiện tại (tránh lệch 43 vs 9).
        $stats['total_conversations'] = $conversations->count();
        $stats['unread_messages'] = $unreadCount;

        $seo = [
            'meta_title' => __('content.admin_chat.seo_title'),
            'meta_description' => __('content.admin_chat.seo_description'),
            'meta_keywords' => 'admin, chat, khách hàng, hỗ trợ'
        ];

        return view('backend.admin-chat.index', compact('conversations', 'unreadCount', 'stats', 'seo'));
    }

    /**
     * Get messages for a specific session
     * Cho phép cả admin và customer truy cập
     */
    public function getMessages(Request $request)
    {
        $sessionId = $request->input('session_id');
        
        if (!$sessionId) {
            return response()->json([
                'success' => false,
                'message' => 'Session ID is required'
            ]);
        }

        // Kiểm tra phân quyền nếu là chat với distribution group
        if (str_starts_with($sessionId, 'distribution_')) {
            // Parse distribution_id từ session_id
            $distributionId = null;
            if (preg_match('/^distribution_(\d+)_group_.*_order_\d+$/', $sessionId, $matches)) {
                $distributionId = (int)($matches[1] ?? 0);
            }

            Log::info('getMessages - Distribution chat check', [
                'session_id' => $sessionId,
                'distribution_id' => $distributionId,
                'regex_matched' => !empty($matches),
            ]);

            if ($distributionId) {
                $isCustomer = Auth::guard('customer')->check();
                $isUser = Auth::guard('web')->check();

                Log::info('getMessages - Auth check', [
                    'is_customer' => $isCustomer,
                    'is_user' => $isUser,
                    'customer_id' => $isCustomer ? Auth::guard('customer')->id() : null,
                    'user_id' => $isUser ? Auth::guard('web')->id() : null,
                ]);

                // ✅ Super Admin (user_catalogue_id = 1) luôn được phép
                $isSuperAdmin = false;
                if ($isUser) {
                    $user = Auth::guard('web')->user();
                    $isSuperAdmin = ($user->user_catalogue_id == 1);
                }

                if ($isSuperAdmin) {
                    // Super Admin thấy tất cả, không cần check distribution
                    Log::info('getMessages - Super Admin access granted');
                } elseif ($isCustomer) {
                    /** @var \App\Models\Customer $customer */
                    $customer = Auth::guard('customer')->user();
                    if (!$customer->relationLoaded('distributions')) {
                        $customer->load('distributions');
                    }
                    $customerDistributions = $customer->distributions->pluck('id')->toArray();

                    Log::info('getMessages - Customer distributions check', [
                        'customer_id' => $customer->id,
                        'customer_distributions' => $customerDistributions,
                        'required_distribution_id' => $distributionId,
                        'has_access' => in_array($distributionId, $customerDistributions),
                    ]);

                    if (empty($customerDistributions) || !in_array($distributionId, $customerDistributions)) {
                        Log::warning('getMessages - Access denied for customer', [
                            'customer_id' => $customer->id,
                            'customer_distributions' => $customerDistributions,
                            'required_distribution_id' => $distributionId,
                        ]);
                        return response()->json([
                            'success' => false,
                            'message' => __('messages.chat.no_distribution_permission')
                        ], 403);
                    }
                } elseif ($isUser) {
                    /** @var \App\Models\User $user */
                    $user = Auth::guard('web')->user();
                    Log::info('getMessages - User check', [
                        'user_id' => $user->id,
                        'user_distribution_id' => $user->distribution_id,
                        'required_distribution_id' => $distributionId,
                    ]);
                    if ($user->distribution_id && $user->distribution_id != $distributionId) {
                        Log::warning('getMessages - Access denied for user', [
                            'user_id' => $user->id,
                            'user_distribution_id' => $user->distribution_id,
                            'required_distribution_id' => $distributionId,
                        ]);
                        return response()->json([
                            'success' => false,
                            'message' => __('messages.chat.no_distribution_permission')
                        ], 403);
                    }
                } else {
                    // Không có ai đăng nhập - middleware sẽ xử lý, nhưng log để debug
                    Log::warning('getMessages - No authenticated user', [
                        'session_id' => $sessionId,
                    ]);
                }
            } else {
                // Không parse được distribution_id - có thể là session_id không đúng format
                Log::warning('getMessages - Cannot parse distribution_id from session_id', [
                    'session_id' => $sessionId,
                ]);
            }
        }

        // ✅ Lấy customer_email từ session_id, sau đó load tất cả messages từ tất cả session_id của customer đó
        $firstMessage = AdminChatMessage::where('session_id', $sessionId)
            ->whereNotNull('customer_email')
            ->where('customer_email', '!=', '')
            ->first(['customer_email']);
        
        $allSessionIds = [$sessionId]; // Mặc định chỉ có session_id hiện tại
        
        if (!$firstMessage || !$firstMessage->customer_email) {
            // Fallback: Nếu không tìm thấy customer_email, chỉ load messages từ session_id hiện tại
            $messages = AdminChatMessage::where('session_id', $sessionId)
                ->select(['id', 'session_id', 'order_id', 'customer_name', 'customer_email', 'message', 'attachments', 'is_pinned', 'mentions', 'sender_type', 'admin_id', 'admin_name', 'is_read', 'is_read_admin', 'is_read_customer', 'created_at'])
                ->orderBy('created_at', 'asc')
                ->get();
        } else {
            // Lấy tất cả session_id của customer_email này
            $allSessionIds = AdminChatMessage::where('customer_email', $firstMessage->customer_email)
                ->whereNotNull('customer_email')
                ->where('customer_email', '!=', '')
                ->distinct()
                ->pluck('session_id')
                ->toArray();
            
            // Load tất cả messages từ tất cả session_id của customer
            $messages = AdminChatMessage::whereIn('session_id', $allSessionIds)
                ->select(['id', 'session_id', 'order_id', 'customer_name', 'customer_email', 'message', 'attachments', 'is_pinned', 'mentions', 'sender_type', 'admin_id', 'admin_name', 'is_read', 'is_read_admin', 'is_read_customer', 'created_at']) // ✅ Bao gồm admin_name
                ->orderBy('created_at', 'asc') // Sắp xếp từ cũ đến mới để hiển thị đúng thứ tự
                ->get();
        }
        
        // Mark messages as read using ChatService (sẽ clear cache)
        // Lấy đúng user ID từ guard phù hợp
        // Đánh dấu đã đọc cho tất cả session_id của customer
        $currentUserId = Auth::guard('web')->check() ? Auth::guard('web')->id() : (Auth::guard('customer')->check() ? Auth::guard('customer')->id() : null);
        $updatedCount = 0;
        if ($currentUserId && !empty($allSessionIds)) {
            // Đánh dấu đã đọc cho tất cả session_id của customer
            foreach ($allSessionIds as $sid) {
                $updatedCount += $this->chatService->markAsRead($sid, $currentUserId);
            }
        }
        
        // Đảm bảo admin data được include trong JSON response
        // Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
        $messagesArray = $messages->map(function($message) {
            $messageData = $message->toArray();
            
            // Load admin data nếu message có admin_id và sender_type là admin
            if ($message->sender_type === 'admin') {
                // Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
                if ($message->admin_name) {
                    $messageData['admin'] = [
                        'id' => $message->admin_id,
                        'name' => $message->admin_name,
                        'email' => null // Có thể load từ relationship nếu cần
                    ];
                } elseif ($message->admin_id) {
                    // Fallback: Load từ relationship nếu admin_name chưa có (cho messages cũ)
                    $admin = \App\Models\User::find($message->admin_id, ['id', 'name', 'email']);
                    if ($admin) {
                        $messageData['admin'] = [
                            'id' => $admin->id,
                            'name' => $admin->name ?? $admin->email ?? 'Admin',
                            'email' => $admin->email ?? ''
                        ];
                    }
                }
            }
            
            return $messageData;
        })->values();
        
        // Debug log
        Log::info('Loading messages for admin chat', [
            'session_id' => $sessionId,
            'user_id' => $currentUserId,
            'user_type' => Auth::guard('web')->check() ? 'admin' : (Auth::guard('customer')->check() ? 'customer' : 'guest'),
            'messages_count' => $messages->count(),
            'admin_messages' => $messages->where('sender_type', 'admin')->count(),
            'customer_messages' => $messages->where('sender_type', 'customer')->count(),
            'updated_count' => $updatedCount,
            'sample_message' => $messages->first() ? [
                'id' => $messages->first()->id,
                'message' => substr($messages->first()->message, 0, 50),
                'sender_type' => $messages->first()->sender_type,
                'created_at' => $messages->first()->created_at,
                'admin_loaded' => $messages->first()->relationLoaded('admin'),
                'admin_data' => $messages->first()->admin ? ['id' => $messages->first()->admin->id, 'name' => $messages->first()->admin->name] : null
            ] : null
        ]);

        return response()->json([
            'success' => true,
            'data' => $messagesArray->all(), // Sử dụng array đã được xử lý để đảm bảo relationships được include
            'updated_count' => $updatedCount
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Send message to customer or distribution group
     */
    public function sendMessage(Request $request)
    {
        try {
            $request->validate([
                'session_id' => 'required|string|max:255',
                'message' => 'nullable|string|max:5000', // Cho phép null nếu chỉ gửi file
                'attachments' => 'nullable|array',
                'is_pinned' => 'nullable|boolean',
                'mentions' => 'nullable|array'
            ]);

            $sessionId = $request->input('session_id');
            
            // Kiểm tra xem có phải chat với distribution group không
            $isDistributionChat = strpos($sessionId, 'distribution_') === 0;
            
            // Lấy thông tin customer từ tin nhắn gần nhất trong session
            $lastMessage = AdminChatMessage::where('session_id', $sessionId)
                ->orderBy('created_at', 'desc')
                ->first();
                
            $customerName = $lastMessage ? $lastMessage->customer_name : null;
            $customerEmail = $lastMessage ? $lastMessage->customer_email : null;
            $customerPhone = $lastMessage ? $lastMessage->customer_phone : null;

            // Parse attachments và mentions
            $attachments = $request->input('attachments', []);
            $mentions = $request->input('mentions', []);
            
            // Nếu có message, parse mentions từ text
            if ($request->has('message') && !empty($request->input('message'))) {
                $parsedMentions = $this->parseMentions($request->input('message'));
                $mentions = array_merge($mentions, $parsedMentions);
            }

            // Đảm bảo message không bao giờ là null (database yêu cầu NOT NULL)
            // Nếu không có message text, dùng empty string
            $messageText = $request->input('message');
            $finalMessage = !empty($messageText) ? trim($messageText) : '';
            
            // Xác định admin_id và admin data
            // Hỗ trợ cả User (guard web) và Customer (guard customer) có quyền admin
            // Hiển thị tên thật của người đang gửi tin nhắn
            // Ưu tiên Customer nếu cả 2 guard đều active (customer vào admin)
            $adminId = null;
            $adminData = null;
            
            // Ưu tiên Customer guard nếu cả 2 đều login (customer truy cập admin)
            if (Auth::guard('customer')->check()) {
                $customer = Auth::guard('customer')->user();
                
                // Luôn sử dụng thông tin Customer để hiển thị tên người đang gửi tin nhắn
                // Tìm User tương ứng chỉ để lấy admin_id nếu cần (cho foreign key)
                $adminUser = \App\Models\User::where('email', $customer->email)->first();
                
                // Sử dụng admin_id từ User nếu có, nhưng luôn hiển thị tên Customer
                $adminId = $adminUser ? $adminUser->id : null;
                $adminData = [
                    'id' => $customer->id,
                    'name' => $customer->name ?? $customer->email ?? __('messages.chat.customer_fallback_name'), // Luôn hiển thị tên thật của Customer
                    'email' => $customer->email ?? ''
                ];
            }
            // Nếu chỉ có User (guard web) login
            elseif (Auth::guard('web')->check()) {
                $adminUser = Auth::guard('web')->user();
                $adminId = $adminUser->id;
                $adminData = [
                    'id' => $adminUser->id,
                    'name' => $adminUser->name ?? $adminUser->email ?? 'Admin',
                    'email' => $adminUser->email ?? ''
                ];
            }

            $message = AdminChatMessage::create([
                'session_id' => $sessionId,
                'order_id' => null, // Không lưu order_id vào field
                'customer_name' => $customerName,
                'customer_email' => $customerEmail,
                'customer_phone' => $customerPhone,
                'message' => $finalMessage,
                'attachments' => !empty($attachments) ? $attachments : null,
                'is_pinned' => $request->input('is_pinned', false),
                'mentions' => !empty($mentions) ? array_unique($mentions, SORT_REGULAR) : null,
                'sender_type' => 'admin',
                'admin_id' => $adminId, // Có thể null nếu là Customer không có User tương ứng
                'admin_name' => $adminData ? $adminData['name'] : null, // Lưu tên admin trực tiếp để hiển thị khi reload trang
                'is_read' => true, // Admin messages are auto-read
                'read_at' => now()
            ]);
            
            // Convert to array và thêm admin data
            $messageData = $message->toArray();
            if ($adminData) {
                $messageData['admin'] = $adminData;
            }

            Log::info('Admin message sent:', [
                'session_id' => $sessionId,
                'admin_id' => Auth::id(),
                'guard_web' => Auth::guard('web')->check(),
                'guard_customer' => Auth::guard('customer')->check(),
                'customer_id' => Auth::guard('customer')->check() ? Auth::guard('customer')->id() : null,
                'customer_name' => Auth::guard('customer')->check() ? Auth::guard('customer')->user()->name : null,
                'message_id' => $message->id,
                'message_admin_id' => $message->admin_id,
                'message_length' => strlen($request->input('message')),
                'message_data_has_admin' => isset($messageData['admin']),
                'message_data_admin' => $messageData['admin'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => __('messages.chat.message_sent_success'),
                'data' => $messageData
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending admin message:', [
                'error' => $e->getMessage(),
                'admin_id' => Auth::id(),
                'session_id' => $request->input('session_id')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.chat.send_failed')
            ], 500);
        }
    }

    /**
     * Mark messages as read
     */
    public function markAsRead(Request $request)
    {
        $sessionId = $request->input('session_id');
        
        if (!$sessionId) {
            return response()->json([
                'success' => false,
                'message' => 'Session ID is required'
            ]);
        }

        $updated = AdminChatMessage::markAsRead($sessionId, Auth::id());

        return response()->json([
            'success' => true,
            'message' => __('messages.chat.mark_read_success'),
            'updated_count' => $updated
        ]);
    }

    /**
     * Get unread count (có phân quyền: CSKH / User chỉ thấy tin nhắn thuộc quyền xem)
     * Dùng NotificationService để đồng bộ với dropdown thông báo và filter theo distribution/permission.
     */
    public function getUnreadCount()
    {
        $data = $this->notificationService->getUnreadCount();
        $count = (int) ($data['chat'] ?? 0);

        Log::info('Getting unread count (filtered)', [
            'count' => $count,
            'user_id' => Auth::id(),
            'guard' => Auth::guard('web')->check() ? 'web' : (Auth::guard('customer')->check() ? 'customer' : null)
        ]);

        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    }

    /**
     * Get recent conversations (có phân quyền: CSKH chỉ thấy hội thoại thuộc quyền)
     */
    public function getRecentConversations()
    {
        try {
            $conversations = $this->notificationService->getFilteredChatMessages(50);
            
            Log::info('Admin chat conversations loaded (filtered)', [
                'count' => $conversations->count(),
                'user_id' => Auth::id(),
                'guard' => Auth::guard('web')->check() ? 'web' : (Auth::guard('customer')->check() ? 'customer' : null)
            ]);

            return response()->json([
                'success' => true,
                'data' => $conversations,
                'count' => $conversations->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            Log::error('Error loading conversations:', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.error.occurred'),
                'data' => []
            ], 500);
        }
    }

    /**
     * Send message to processor (user/customer handling production)
     */
    public function sendMessageToProcessor(Request $request)
    {
        try {
            $request->validate([
                'production_id' => 'required|integer|exists:productions,id',
                'message' => 'nullable|string|max:1000', // Cho phép null nếu chỉ gửi file
                'attachments' => 'nullable|array',
            ]);

            // Kiểm tra: phải có message hoặc attachments
            if (empty($request->input('message')) && empty($request->input('attachments'))) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.message_or_attachment_required')
                ], 422);
            }

            $production = \App\Models\Production::with(['order'])->find($request->input('production_id'));
            
            // Load assignedUser sau để tránh lỗi eager loading
            if ($production && $production->assigned_user_id && $production->assigned_user_type) {
                if ($production->assigned_user_type === 'user') {
                    $production->setRelation('assignedUser', \App\Models\User::find($production->assigned_user_id));
                } elseif ($production->assigned_user_type === 'customer') {
                    $production->setRelation('assignedUser', \App\Models\Customer::find($production->assigned_user_id));
                }
            }
            
            if (!$production) {
                return response()->json([
                    'success' => false,
                    'message' => 'Production not found'
                ], 404);
            }

            if (!$production->assigned_user_id) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.production_not_assigned_processor')
                ], 400);
            }

            // Tạo session ID theo cấu trúc phân cấp: production_{production_id}_user_{user_id}
            // Đây là chat với phân công sản xuất cụ thể (assigned user)
            $sessionId = 'production_' . $production->id . '_user_' . $production->assigned_user_id;
            
            $assignedUser = $production->assignedUser;
            $processorName = $assignedUser ? 
                ($assignedUser->name ?? ($assignedUser->email ?? __('messages.chat.processor_fallback_name'))) :
                __('messages.chat.processor_fallback_name');
            $processorEmail = $assignedUser && isset($assignedUser->email) ? $assignedUser->email : null;

            // Đảm bảo message không bao giờ là null
            $messageText = $request->input('message');
            $finalMessage = !empty($messageText) ? trim($messageText) : '';
            
            // Parse attachments
            $attachments = $request->input('attachments', []);
            
            $message = AdminChatMessage::create([
                'session_id' => $sessionId,
                'order_id' => $production->order_id,
                'customer_name' => $processorName,
                'customer_email' => $processorEmail,
                'customer_phone' => $assignedUser && isset($assignedUser->phone) ? $assignedUser->phone : null,
                'message' => $finalMessage,
                'attachments' => !empty($attachments) ? $attachments : null,
                'sender_type' => 'admin',
                'admin_id' => Auth::id(),
                'is_read' => false, // Processor cần đọc
                'metadata' => [
                    'production_id' => $production->id,
                    'target_user_id' => $production->assigned_user_id,
                    'target_user_type' => $production->assigned_user_type,
                    'order_code' => $production->order->code ?? null,
                    'is_production_chat' => true
                ]
            ]);

            Log::info('Admin message sent to processor:', [
                'production_id' => $production->id,
                'processor_id' => $production->assigned_user_id,
                'admin_id' => Auth::id(),
                'session_id' => $sessionId
            ]);

            return response()->json([
                'success' => true,
                'message' => __('messages.chat.sent_to_processor'),
                'data' => $message
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending message to processor:', [
                'error' => $e->getMessage(),
                'admin_id' => Auth::id(),
                'production_id' => $request->input('production_id')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.chat.send_failed')
            ], 500);
        }
    }

    /**
     * Send message to all productions of an order (Quản lý sản xuất)
     */
    public function sendMessageToProductionManagement(Request $request)
    {
        try {
            $request->validate([
                'order_id' => 'required|integer|exists:orders,id',
                'message' => 'nullable|string|max:1000', // Cho phép null nếu chỉ gửi file
                'attachments' => 'nullable|array',
            ]);

            // Kiểm tra: phải có message hoặc attachments
            if (empty($request->input('message')) && empty($request->input('attachments'))) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.message_or_attachment_required')
                ], 422);
            }

            $order = \App\Models\Order::find($request->input('order_id'));
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            // Tạo session ID cho toàn bộ Quản lý sản xuất của đơn hàng
            $sessionId = 'production_management_order_' . $order->id;
            
            $orderCode = $order->code ?? '#' . $order->id;

            // Đảm bảo message không bao giờ là null
            $messageText = $request->input('message');
            $finalMessage = !empty($messageText) ? trim($messageText) : '';
            
            // Parse attachments
            $attachments = $request->input('attachments', []);
            
            $message = AdminChatMessage::create([
                'session_id' => $sessionId,
                'order_id' => $order->id,
                'customer_name' => __('messages.chat.production_management_order', ['code' => $orderCode]),
                'customer_email' => null,
                'customer_phone' => null,
                'message' => $finalMessage,
                'attachments' => !empty($attachments) ? $attachments : null,
                'sender_type' => 'admin',
                'admin_id' => Auth::id(),
                'is_read' => false,
                'metadata' => [
                    'order_id' => $order->id,
                    'order_code' => $orderCode,
                    'is_production_management_chat' => true
                ]
            ]);

            Log::info('Admin message sent to production management:', [
                'order_id' => $order->id,
                'admin_id' => Auth::id(),
                'session_id' => $sessionId
            ]);

            return response()->json([
                'success' => true,
                'message' => __('messages.chat.sent_to_production_management'),
                'data' => $message
            ], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending message to production management:', [
                'error' => $e->getMessage(),
                'admin_id' => Auth::id(),
                'order_id' => $request->input('order_id')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.chat.send_failed')
            ], 500);
        }
    }

    /**
     * Send message to distribution (Vùng KV được phân công sản xuất)
     * Cho phép cả admin và nhân viên Vùng KV (customer) gửi tin nhắn
     */
    public function sendMessageToDistribution(Request $request)
    {
        try {
            $request->validate([
                'production_id' => 'required|integer|exists:productions,id',
                'message' => 'nullable|string|max:1000', // Cho phép null nếu chỉ gửi file
                'attachments' => 'nullable|array',
            ]);

            // Kiểm tra: phải có message hoặc attachments
            if (empty($request->input('message')) && empty($request->input('attachments'))) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.message_or_attachment_required')
                ], 422);
            }

            $production = \App\Models\Production::with(['order', 'distribution'])->find($request->input('production_id'));
            
            if (!$production) {
                return response()->json([
                    'success' => false,
                    'message' => 'Production not found'
                ], 404);
            }

            if (!$production->distribution_id) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.production_not_assigned_distribution')
                ], 400);
            }

            $distribution = $production->distribution;
            if (!$distribution) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.not_found')
                ], 404);
            }

            // Tạo session ID theo cấu trúc phân cấp: distribution_{distribution_id}_group_{group}_order_{order_id}
            // Phân biệt theo group để chỉ chat với đúng nhóm (Oligo vs Sinh phẩm)
            $group = $production->group ?? 'general';
            $sessionId = 'distribution_' . $production->distribution_id . '_group_' . $group . '_order_' . $production->order_id;
            
            $distributionName = $distribution->name ?? __('messages.chat.distribution_fallback', ['id' => $production->distribution_id]);
            $groupName = $this->getGroupDisplayName($group);

            // Đảm bảo message không bao giờ là null
            $messageText = $request->input('message');
            $finalMessage = !empty($messageText) ? trim($messageText) : '';
            
            // Parse attachments
            $attachments = $request->input('attachments', []);
            
            // Xác định người gửi: admin hay customer (nhân viên Vùng KV)
            $isAdmin = Auth::guard('web')->check();
            $isCustomer = Auth::guard('customer')->check();
            
            // ✅ Super Admin (user_catalogue_id = 1) luôn được phép
            $isSuperAdmin = false;
            if ($isAdmin) {
                $user = Auth::guard('web')->user();
                $isSuperAdmin = ($user->user_catalogue_id == 1);
            }
            
            // Kiểm tra nếu customer có thuộc Vùng KV này không (chỉ nếu không phải Super Admin)
            if (!$isSuperAdmin && $isCustomer) {
                /** @var \App\Models\Customer $customer */
                $customer = Auth::guard('customer')->user();
                $customerDistributions = $customer->distributions()->pluck('distributions.id')->toArray();
                
                if (!in_array($production->distribution_id, $customerDistributions)) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.chat.not_in_distribution')
                    ], 403);
                }
            }
            
            // ✅ Kiểm tra nếu user (không phải Super Admin) có thuộc Vùng KV này không
            if (!$isSuperAdmin && $isAdmin) {
                $user = Auth::guard('web')->user();
                if ($user->distribution_id && $user->distribution_id != $production->distribution_id) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.chat.not_in_distribution')
                    ], 403);
                }
            }
            
            // Tạo tin nhắn với sender_type phù hợp
            $messageData = [
                'session_id' => $sessionId,
                'order_id' => $production->order_id,
                'message' => $finalMessage,
                'attachments' => !empty($attachments) ? $attachments : null,
                // legacy flag (admin-side) - keep for backward compatibility
                'is_read' => false,
                'metadata' => [
                    'production_id' => $production->id,
                    'distribution_id' => $production->distribution_id,
                    'distribution_name' => $distributionName,
                    'group' => $group,
                    'group_name' => $groupName,
                    'order_code' => $production->order->code ?? null,
                    'is_distribution_chat' => true
                ]
            ];
            
            if ($isAdmin) {
                // Admin gửi tin nhắn
                $messageData['sender_type'] = 'admin';
                $messageData['admin_id'] = Auth::guard('web')->id();
                $messageData['customer_name'] = $distributionName . ' - ' . $groupName;
                $messageData['customer_email'] = $distribution->email ?? null;
                $messageData['customer_phone'] = $distribution->phone ?? null;
                // Per-recipient unread: admin already read own message; customer has unread.
                $messageData['is_read_admin'] = true;
                $messageData['read_at_admin'] = now();
                $messageData['is_read_customer'] = false;
            } elseif ($isCustomer) {
                // Customer (nhân viên Vùng KV) gửi tin nhắn
                $customer = Auth::guard('customer')->user();
                $messageData['sender_type'] = 'customer';
                $messageData['customer_name'] = $customer->name ?? ($customer->email ?? __('messages.chat.distribution_staff_fallback_name'));
                $messageData['customer_email'] = $customer->email ?? null;
                $messageData['customer_phone'] = $customer->phone ?? null;
                // Per-recipient unread: customer already read own message; admin has unread.
                $messageData['is_read_customer'] = true;
                $messageData['read_at_customer'] = now();
                $messageData['is_read_admin'] = false;
            } else {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.login_required_send')
                ], 401);
            }
            
            try {
                $message = AdminChatMessage::create($messageData);
                
                // Reload message với relationships để đảm bảo có đầy đủ thông tin
                $message->load('admin:id,name,email');
                
                // Đảm bảo admin relationship được include trong JSON response
                $responseData = $message->toArray();
                if ($message->relationLoaded('admin') && $message->admin) {
                    $responseData['admin'] = [
                        'id' => $message->admin->id,
                        'name' => $message->admin->name,
                        'email' => $message->admin->email
                    ];
                }
                
                // Clear cache để đảm bảo tin nhắn mới được hiển thị ngay
                $this->chatService->clearConversationsCache();
                $this->chatService->clearSessionCache($sessionId, $production->order_id);
                
                Log::info('Message sent to distribution:', [
                    'production_id' => $production->id,
                    'distribution_id' => $production->distribution_id,
                    'sender_type' => $isAdmin ? 'admin' : 'customer',
                    'sender_id' => $isAdmin ? Auth::guard('web')->id() : Auth::guard('customer')->id(),
                    'session_id' => $sessionId,
                    'message_id' => $message->id,
                    'message_preview' => substr($finalMessage, 0, 50),
                    'message_data' => $messageData,
                    'admin_loaded' => $message->relationLoaded('admin'),
                    'admin_data' => $message->admin ? ['id' => $message->admin->id, 'name' => $message->admin->name, 'email' => $message->admin->email] : null,
                    'response_data_has_admin' => isset($responseData['admin'])
                ]);

                return response()->json([
                    'success' => true,
                    'message' => __('messages.chat.message_sent_success'),
                    'data' => $responseData, // Sử dụng array đã được xử lý để đảm bảo relationships được include
                    'session_id' => $sessionId // Trả về session_id để frontend có thể verify
                ], 200, [], JSON_UNESCAPED_UNICODE);
            } catch (\Exception $e) {
                Log::error('Error creating chat message:', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'message_data' => $messageData
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => __('messages.chat.save_failed') . ': ' . $e->getMessage()
                ], 500);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending message to distribution:', [
                'error' => $e->getMessage(),
                'sender_id' => Auth::id(),
                'production_id' => $request->input('production_id')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.chat.send_failed')
            ], 500);
        }
    }

    /**
     * Display dedicated chat page with processor (assigned user)
     */
    public function chatWithProcessor(Request $request, $productionId)
    {
        $this->authorize('modules', 'production.index'); // Ensure admin has permission

        $production = \App\Models\Production::with(['order', 'customer', 'product'])->find($productionId);

        if (!$production) {
            abort(404, 'Production not found');
        }

        if (!$production->assigned_user_id || !$production->assigned_user_type) {
            abort(400, __('messages.chat.production_not_assigned_processor'));
        }

        // Load assigned user
        $assignedUser = null;
        if ($production->assigned_user_type === 'user') {
            $assignedUser = \App\Models\User::find($production->assigned_user_id);
        } elseif ($production->assigned_user_type === 'customer') {
            $assignedUser = \App\Models\Customer::find($production->assigned_user_id);
        }

        if (!$assignedUser) {
            abort(404, __('messages.error.not_found'));
        }

        $processorName = $assignedUser->name ?? ($assignedUser->email ?? __('messages.chat.processor_fallback_name'));
        $sessionId = 'production_' . $production->id . '_user_' . $production->assigned_user_id;

        // Load messages for this specific session
        $messages = AdminChatMessage::where('session_id', $sessionId)
            ->with('admin:id,name') // Load admin info for sender
            ->orderBy('created_at', 'asc')
            ->get();
        
        // Mark messages as read for the current admin
        $this->chatService->markAsRead($sessionId, Auth::id());

        $seo = [
            'meta_title' => "Chat với {$processorName} (Đơn hàng #{$production->order->code})",
            'meta_description' => "Trang chat riêng với {$processorName} về đơn hàng #{$production->order->code}",
            'meta_keywords' => 'admin, chat, processor, production, order'
        ];

        return view('backend.admin-chat.processor', compact(
            'production',
            'assignedUser',
            'processorName',
            'sessionId',
            'messages',
            'seo'
        ));
    }

    /**
     * Get conversation details
     */
    public function getConversation(Request $request)
    {
        $sessionId = $request->input('session_id');
        
        if (!$sessionId) {
            return response()->json([
                'success' => false,
                'message' => 'Session ID is required'
            ]);
        }

        // ✅ Kiểm tra phân quyền nếu là chat với distribution group
        if (str_starts_with($sessionId, 'distribution_')) {
            $distributionId = null;
            if (preg_match('/^distribution_(\d+)_group_.*_order_\d+$/', $sessionId, $matches)) {
                $distributionId = (int)($matches[1] ?? 0);
            }

            if ($distributionId) {
                $isCustomer = Auth::guard('customer')->check();
                $isUser = Auth::guard('web')->check();
                $isSuperAdmin = false;

                if ($isUser) {
                    $user = Auth::guard('web')->user();
                    $isSuperAdmin = ($user->user_catalogue_id == 1);
                }

                if (!$isSuperAdmin) {
                    if ($isCustomer) {
                        $customer = Auth::guard('customer')->user();
                        if (!$customer->relationLoaded('distributions')) {
                            $customer->load('distributions');
                        }
                        $customerDistributions = $customer->distributions->pluck('id')->toArray();

                        if (empty($customerDistributions) || !in_array($distributionId, $customerDistributions)) {
                            return response()->json([
                                'success' => false,
                                'message' => __('messages.chat.no_distribution_permission')
                            ], 403);
                        }
                    } elseif ($isUser) {
                        $user = Auth::guard('web')->user();
                        if ($user->distribution_id && $user->distribution_id != $distributionId) {
                            return response()->json([
                                'success' => false,
                                'message' => __('messages.chat.no_distribution_permission')
                            ], 403);
                        }
                    }
                }
            }
        }

        // Tự động đánh dấu tin nhắn đã đọc khi admin xem cuộc trò chuyện (sẽ clear cache)
        $this->chatService->markAsRead($sessionId, Auth::id());

        $conversation = AdminChatMessage::where('session_id', $sessionId)
            ->select('customer_name', 'customer_email', 'customer_phone')
            ->first();

            // Lấy 50 messages mới nhất của session (không filter theo order_id)
            $messages = AdminChatMessage::where('session_id', $sessionId)
                ->with('admin:id,name,email') // Load admin relationship để hiển thị tên admin
                ->orderBy('created_at', 'desc') // Lấy mới nhất trước
                ->limit(50) // ✅ Chỉ lấy 50 messages gần nhất
                ->get()
                ->reverse() // Reverse lại để hiển thị đúng thứ tự (cũ → mới)
                ->values(); // Reset keys
            
            // Đảm bảo admin data được include trong response
            $messages = $messages->map(function($message) {
                $messageData = $message->toArray();
                
                // Load admin data nếu message có admin_id và sender_type là admin
                if ($message->admin_id && $message->sender_type === 'admin') {
                    // Thử load từ relationship trước
                    if ($message->relationLoaded('admin') && $message->admin) {
                        $messageData['admin'] = [
                            'id' => $message->admin->id,
                            'name' => $message->admin->name ?? $message->admin->email ?? 'Admin',
                            'email' => $message->admin->email ?? ''
                        ];
                    } else {
                        // Nếu relationship chưa load, load từ database
                        $admin = \App\Models\User::find($message->admin_id, ['id', 'name', 'email']);
                        if ($admin) {
                            $messageData['admin'] = [
                                'id' => $admin->id,
                                'name' => $admin->name ?? $admin->email ?? 'Admin',
                                'email' => $admin->email ?? ''
                            ];
                        }
                    }
                }
                
                return $messageData;
            })->values();

        return response()->json([
            'success' => true,
            'conversation' => $conversation,
            'messages' => $messages
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Clear cache manually
     */
    public function clearCache()
    {
        try {
            // Clear all chat related caches
            Cache::forget('chat_unread_count');
            Cache::forget('chat_stats');
            Cache::forget('chat_conversations_20');
            Cache::forget('chat_conversations_50');
            
            return response()->json([
                'success' => true,
                'message' => 'Cache cleared successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to clear cache'
            ]);
        }
    }

    /**
     * Display chat page with distribution group
     * Cho phép cả admin và nhân viên Vùng KV (customer) truy cập
     */
    /**
     * Chat với nhóm vùng KV - Dành cho Admin và Customer có quyền sản xuất
     * 
     * @param Request $request
     * @param int $productionId
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function chatWithDistribution(Request $request, $productionId)
    {
        \Illuminate\Support\Facades\Log::info('============ chatWithDistribution CALLED ============', [
            'production_id' => $productionId,
            'web_check' => Auth::guard('web')->check(),
            'customer_check' => Auth::guard('customer')->check(),
        ]);
        
        // Lấy production với relationships
        $production = \App\Models\Production::with(['order', 'distribution', 'product'])->find($productionId);
        
        if (!$production) {
            \Illuminate\Support\Facades\Log::warning('chatWithDistribution - Production not found', ['production_id' => $productionId]);
            return redirect()->route('production.index')->with('error', __('messages.error.not_found'));
        }

        \Illuminate\Support\Facades\Log::info('chatWithDistribution - Production found', [
            'production_id' => $production->id,
            'distribution_id' => $production->distribution_id,
        ]);

        if (!$production->distribution_id) {
            \Illuminate\Support\Facades\Log::warning('chatWithDistribution - No distribution assigned', ['production_id' => $productionId]);
            return redirect()->route('production.index')->with('error', __('messages.chat.production_not_assigned_distribution'));
        }

        // Kiểm tra quyền truy cập
        $canAccess = $this->checkChatDistributionAccess($production);
        
        \Illuminate\Support\Facades\Log::info('chatWithDistribution - Access check result', ['can_access' => $canAccess]);
        
        if (!$canAccess) {
            \Illuminate\Support\Facades\Log::warning('chatWithDistribution - Access denied');
            return redirect()->route('production.index')->with('error', __('messages.chat.no_chat_permission'));
        }
        
        \Illuminate\Support\Facades\Log::info('chatWithDistribution - Proceeding to load view');

        // Lấy thông tin chat
        $distribution = $production->distribution;
        $group = $production->group ?? 'general';
        $sessionId = 'distribution_' . $production->distribution_id . '_group_' . $group . '_order_' . $production->order_id;
        
        // Lấy messages
        $messages = AdminChatMessage::where('session_id', $sessionId)
            ->with(['order:id,code', 'admin:id,name,email'])
            ->orderBy('created_at', 'asc')
            ->get();

        // Đánh dấu đã đọc
        $currentUserId = Auth::guard('web')->check() ? Auth::guard('web')->id() : (Auth::guard('customer')->check() ? Auth::guard('customer')->id() : null);
        if ($currentUserId) {
            $this->chatService->markAsRead($sessionId, $currentUserId);
        }

        // SEO và display names
        $groupName = $this->getGroupDisplayName($group);
        $distributionName = $distribution->name ?? __('messages.chat.distribution_fallback', ['id' => $production->distribution_id]);
        
        $seo = [
            'meta_title' => __('messages.chat.distribution_meta_title', ['distribution' => $distributionName, 'group' => $groupName]),
            'meta_description' => __('messages.chat.distribution_meta_description', ['distribution' => $distributionName, 'group' => $groupName]),
        ];

        return view('backend.admin-chat.distribution', compact(
            'production',
            'distribution',
            'group',
            'groupName',
            'distributionName',
            'sessionId',
            'messages',
            'seo'
        ));
    }

    /**
     * Kiểm tra quyền truy cập chat distribution
     * - Admin (web guard): Luôn được phép
     * - Customer có permission 'production.access': Được phép
     * 
     * @param \App\Models\Production $production
     * @return bool
     */
    private function checkChatDistributionAccess($production): bool
    {
        // Kiểm tra Web guard (Admin/User)
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            \Illuminate\Support\Facades\Log::info('checkChatDistributionAccess - Web guard', [
                'user_id' => $user->id,
                'publish' => $user->publish,
                'user_catalogue_id' => $user->user_catalogue_id ?? null,
                'has_catalogues' => !empty($user->user_catalogues),
            ]);
            
            // ✅ Super Admin (user_catalogue_id = 1) luôn được phép
            if ($user && $user->user_catalogue_id == 1) {
                \Illuminate\Support\Facades\Log::info('checkChatDistributionAccess - Super Admin access granted');
                return true;
            }
            
            // Admin/User khác: phải có publish = 2 và có user_catalogues
            if ($user && $user->publish == 2 && $user->user_catalogues) {
                // ✅ Kiểm tra distribution_id nếu user có
                if ($user->distribution_id && $production->distribution_id) {
                    if ($user->distribution_id != $production->distribution_id) {
                        \Illuminate\Support\Facades\Log::warning('checkChatDistributionAccess - User distribution mismatch', [
                            'user_distribution_id' => $user->distribution_id,
                            'production_distribution_id' => $production->distribution_id,
                        ]);
                        return false;
                    }
                }
                return true;
            }
        }
        
        // Kiểm tra Customer guard
        if (Auth::guard('customer')->check()) {
            /** @var \App\Models\Customer $customer */
            $customer = Auth::guard('customer')->user();
            
            \Illuminate\Support\Facades\Log::info('checkChatDistributionAccess - Customer guard', [
                'customer_id' => $customer->id,
                'publish' => $customer->publish,
                'has_catalogues' => !empty($customer->user_catalogues),
            ]);
            
            // Customer phải có publish = 2
            if (!$customer || $customer->publish != 2) {
                \Illuminate\Support\Facades\Log::warning('checkChatDistributionAccess - Customer publish != 2');
                return false;
            }
            
            // ✅ Kiểm tra customer có thuộc distribution của production không
            if (!$customer->relationLoaded('distributions')) {
                $customer->load('distributions');
            }
            $customerDistributions = $customer->distributions->pluck('id')->toArray();
            
            if ($production->distribution_id && !in_array($production->distribution_id, $customerDistributions)) {
                \Illuminate\Support\Facades\Log::warning('checkChatDistributionAccess - Customer not in production distribution', [
                    'customer_distributions' => $customerDistributions,
                    'production_distribution_id' => $production->distribution_id,
                ]);
                return false;
            }
            
            // Load permissions nếu chưa load
            if (!$customer->relationLoaded('user_catalogues')) {
                $customer->load('user_catalogues.permissions');
            }
            
            \Illuminate\Support\Facades\Log::info('checkChatDistributionAccess - Customer catalogues loaded', [
                'catalogues_count' => $customer->user_catalogues->count(),
            ]);
            
            // Kiểm tra có permission liên quan đến production (production.index, production.detail, production.access, ...)
            if ($customer->user_catalogues) {
                foreach ($customer->user_catalogues as $catalogue) {
                    if ($catalogue->permissions) {
                        foreach ($catalogue->permissions as $permission) {
                            \Illuminate\Support\Facades\Log::debug('checkChatDistributionAccess - Checking permission', [
                                'permission_canonical' => $permission->canonical,
                            ]);
                            // Cho phép nếu có bất kỳ permission nào liên quan đến production
                            if (str_starts_with($permission->canonical, 'production.')) {
                                \Illuminate\Support\Facades\Log::info('checkChatDistributionAccess - Permission GRANTED', [
                                    'permission' => $permission->canonical,
                                ]);
                                return true; // Customer có quyền sản xuất
                            }
                        }
                    }
                }
            }
            
            \Illuminate\Support\Facades\Log::warning('checkChatDistributionAccess - No production permission found');
            return false; // Customer không có quyền
        }
        
        \Illuminate\Support\Facades\Log::warning('checkChatDistributionAccess - No guard authenticated');
        return false; // Không login
    }

    /**
     * Get display name for production group
     */
    private function getGroupDisplayName($group): string
    {
        $groupNames = [
            'oligo' => 'Oligo',
            'bio' => __('messages.chat.group_bio'),
            'primer' => 'Primer',
            'service' => __('messages.chat.group_service'),
            'equipment' => __('messages.chat.group_equipment'),
            'general' => __('messages.chat.group_general'),
            'other' => __('messages.chat.group_other')
        ];

        return $groupNames[strtolower($group)] ?? ucfirst($group);
    }

    /**
     * Parse mentions from message text (@tag)
     */
    /**
     * Parse mentions from message text (@tag)
     * ✅ Optimized: Batch query to avoid N+1
     */
    private function parseMentions($message)
    {
        $mentions = [];
        
        if (empty($message)) {
            return $mentions;
        }
        
        // Pattern: @username hoặc @[name](id)
        preg_match_all('/@(\w+)/', $message, $matches);
        
        if (!empty($matches[1])) {
            $usernames = array_unique($matches[1]);
            
            // ✅ Batch query for all usernames at once (avoid N+1)
            $users = \App\Models\User::where(function($query) use ($usernames) {
                foreach ($usernames as $username) {
                    $query->orWhere('email', $username)
                          ->orWhere('name', 'like', '%' . $username . '%');
                }
            })->get(['id', 'name', 'email'])->keyBy('email');
            
            $customers = \App\Models\Customer::where(function($query) use ($usernames) {
                foreach ($usernames as $username) {
                    $query->orWhere('email', $username)
                          ->orWhere('name', 'like', '%' . $username . '%');
                }
            })->get(['id', 'name', 'email'])->keyBy('email');
            
            // Map usernames to mentions
            foreach ($usernames as $username) {
                $user = $users->get($username);
                if ($user) {
                    $mentions[] = [
                        'type' => 'admin',
                        'id' => $user->id,
                        'name' => $user->name ?? $user->email,
                        'username' => $username
                    ];
                    continue;
                }
                
                $customer = $customers->get($username);
                if ($customer) {
                    
                    if ($customer) {
                        $mentions[] = [
                            'type' => 'customer',
                            'id' => $customer->id,
                            'name' => $customer->name ?? $customer->email,
                            'username' => $username
                        ];
                    }
                }
            }
        }
        
        return $mentions;
    }

    /**
     * Upload file attachment for chat message
     */
    public function uploadAttachment(Request $request)
    {
        try {
            // Validate file
            $validator = Validator::make($request->all(), [
                'file' => 'required|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt', // Max 10MB
            ], [
                'file.required' => __('messages.chat.file_required'),
                'file.max' => __('messages.chat.file_max_10mb'),
                'file.mimes' => __('messages.chat.file_invalid_type')
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.validation_failed'),
                    'errors' => $validator->errors()
                ], 422);
            }

            $file = $request->file('file');
            
            // Tạo thư mục theo năm/tháng
            $directory = 'chat-attachments/' . now()->format('Y/m');
            
            // Tạo tên file unique
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $fileName = pathinfo($originalName, PATHINFO_FILENAME);
            $uniqueFileName = Str::random(40) . '.' . $extension;
            
            // Lưu file
            $storedPath = $file->storeAs($directory, $uniqueFileName, 'public');
            
            if (!$storedPath) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.request_fail')
                ], 500);
            }
            
            // Lấy URL public - normalize để tránh double slash
            $baseUrl = rtrim(config('app.url'), '/');
            $publicUrl = $baseUrl . '/storage/' . ltrim($storedPath, '/');
            
            // Xác định loại file
            $mimeType = $file->getMimeType();
            $fileType = 'file';
            if (str_starts_with($mimeType, 'image/')) {
                $fileType = 'image';
            } elseif ($mimeType === 'application/pdf') {
                $fileType = 'pdf';
            } elseif (in_array($mimeType, ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])) {
                $fileType = 'document';
            } elseif (in_array($mimeType, ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])) {
                $fileType = 'spreadsheet';
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'url' => $publicUrl,
                    'path' => $storedPath,
                    'name' => $originalName,
                    'size' => $file->getSize(),
                    'type' => $fileType,
                    'mime_type' => $mimeType
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error uploading chat attachment (admin):', [
                'error' => $e->getMessage(),
                'admin_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.error.request_fail')
            ], 500);
        }
    }

    /**
     * Toggle pin message
     */
    public function togglePinMessage(Request $request)
    {
        try {
            $request->validate([
                'message_id' => 'required|integer|exists:admin_chat_messages,id'
            ]);

            $message = AdminChatMessage::find($request->input('message_id'));
            
            if (!$message) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.not_found')
                ], 404);
            }

            $message->is_pinned = !$message->is_pinned;
            $message->save();

            return response()->json([
                'success' => true,
                'message' => $message->is_pinned ? __('messages.chat.pin_success') : __('messages.chat.unpin_success'),
                'data' => [
                    'is_pinned' => $message->is_pinned
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error toggling pin message:', [
                'error' => $e->getMessage(),
                'message_id' => $request->input('message_id')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => __('messages.error.occurred')
            ], 500);
        }
    }
}
