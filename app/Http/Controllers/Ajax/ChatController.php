<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Models\AdminChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Send message from frontend to admin
     */
    public function sendMessage(Request $request)
    {
        try {
            // Kiểm tra đăng nhập
            if (!Auth::guard('customer')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn cần đăng nhập để sử dụng tính năng chat',
                    'requires_login' => true
                ], 401);
            }
            
            $customer = Auth::guard('customer')->user();
            
            // Rate limiting - tối đa 10 tin nhắn/phút cho mỗi user
            $key = 'chat_message:' . $customer->id;
            if (RateLimiter::tooManyAttempts($key, 10)) {
                $seconds = RateLimiter::availableIn($key);
                return response()->json([
                    'success' => false,
                    'message' => "Bạn đã gửi quá nhiều tin nhắn. Vui lòng thử lại sau {$seconds} giây.",
                    'retry_after' => $seconds
                ], 429);
            }
            
            RateLimiter::hit($key, 60); // 60 giây

            // Validate request - cho phép gửi chỉ attachment (message nullable nếu có attachments)
            $validator = Validator::make($request->all(), [
                'message' => [
                    'nullable',
                    'string',
                    'max:1000',
                    function ($attribute, $value, $fail) use ($request) {
                        // Lấy attachments từ request
                        $attachments = $request->input('attachments', []);
                        $hasAttachments = !empty($attachments) && is_array($attachments) && count($attachments) > 0;
                        
                        // Nếu không có message và không có attachments, báo lỗi
                        $messageValue = trim($value ?? '');
                        if (empty($messageValue) && !$hasAttachments) {
                            $fail('Vui lòng nhập tin nhắn hoặc đính kèm file.');
                        }
                        // Nếu có message, kiểm tra regex
                        if (!empty($messageValue) && preg_match('/[<>]/', $messageValue)) {
                            $fail('Tin nhắn chứa ký tự không hợp lệ');
                        }
                    }
                ],
                'session_id' => 'required|string|max:255|regex:/^[a-zA-Z0-9_-]+$/',
                'order_id' => 'nullable|integer|exists:orders,id', // Lưu trong metadata để admin biết
                'page_url' => 'nullable|string|max:500|url',
                'attachments' => 'nullable|array'
            ], [
                'session_id.regex' => 'Session ID không hợp lệ',
                'order_id.exists' => 'Mã đơn hàng không tồn tại',
                'page_url.url' => 'URL không hợp lệ'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Create chat message - sử dụng thông tin từ authenticated customer
            // Nếu customer không có name hoặc name rỗng, dùng "Khách hàng ẩn danh" để nhất quán với admin view
            $customerName = $customer->name;
            if (empty($customerName) || trim($customerName) === '') {
                $customerName = 'Khách hàng ẩn danh';
            }
            
            // Lấy order_id nếu có (để lưu trong metadata, không filter)
            $orderId = $request->input('order_id');
            $metadata = [
                'customer_id' => $customer->id,
                'page_url' => $request->input('page_url'),
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip()
            ];
            
            // Nếu có order_id, lưu vào metadata để admin biết
            if ($orderId) {
                $order = \App\Models\Order::find($orderId);
                if ($order) {
                    $metadata['order_id'] = $orderId;
                    $metadata['order_code'] = $order->code ?? '#' . $orderId;
                }
            }
            
            // Parse attachments từ request
            $attachments = [];
            if ($request->has('attachments') && is_array($request->input('attachments'))) {
                $attachments = $request->input('attachments');
            }
            
            // Parse mentions từ message (@tag) - chỉ parse nếu có message
            $messageText = $request->input('message');
            $mentions = [];
            if (!empty($messageText)) {
                $mentions = $this->parseMentions($messageText);
            }
            
            try {
                // Đảm bảo message không bao giờ là null (database yêu cầu NOT NULL)
                // Nếu không có message text, dùng empty string
                $finalMessage = !empty($messageText) ? trim($messageText) : '';
                
                $message = AdminChatMessage::create([
                    'session_id' => $request->input('session_id'),
                    'order_id' => null, // Không lưu order_id vào field, chỉ lưu trong metadata
                    'customer_name' => $customerName,
                    'customer_email' => $customer->email,
                    'customer_phone' => $customer->phone,
                    'message' => $finalMessage,
                    'attachments' => !empty($attachments) ? $attachments : null,
                    'mentions' => !empty($mentions) ? $mentions : null,
                    'sender_type' => 'customer',
                    'is_read' => false,
                    'metadata' => $metadata
                ]);
            } catch (\Exception $e) {
                Log::error('Error creating chat message:', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'attachments' => $attachments,
                    'attachments_count' => count($attachments),
                    'attachments_type' => gettype($attachments)
                ]);
                throw $e;
            }

            Log::info('Customer message received:', [
                'session_id' => $request->input('session_id'),
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'message_length' => strlen($messageText ?? ''),
                'has_attachments' => !empty($attachments),
                'attachments_count' => count($attachments),
                'page_url' => $request->input('page_url')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tin nhắn đã được gửi thành công',
                'data' => [
                    'id' => $message->id,
                    'session_id' => $message->session_id,
                    'created_at' => $message->created_at->format('H:i d/m/Y')
                ]
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Validation errors - đã được xử lý ở trên
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error sending customer message:', [
                'error' => $e->getMessage(),
                'session_id' => $request->input('session_id'),
                'customer_id' => Auth::guard('customer')->id(),
                'customer_name' => $request->input('customer_name'),
                'has_attachments' => $request->has('attachments'),
                'attachments_count' => $request->has('attachments') ? count($request->input('attachments', [])) : 0,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi gửi tin nhắn: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get messages for a session (for frontend)
     */
    public function getMessages(Request $request)
    {
        try {
            // ✅ Nếu không phải AJAX request (truy cập trực tiếp từ browser), redirect về trang chủ
            if (!$request->ajax() && !$request->wantsJson() && !$request->expectsJson()) {
                return redirect()->route('home.index');
            }
            
            // Kiểm tra đăng nhập
            if (!Auth::guard('customer')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn cần đăng nhập để xem tin nhắn',
                    'requires_login' => true
                ], 401);
            }
            
            $customer = Auth::guard('customer')->user();
            $sessionId = $request->input('session_id');
            $orderId = $request->input('order_id'); // Lấy order_id nếu có
            
            if (!$sessionId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session ID is required'
                ]);
            }

            // Nếu có order_id, tìm tất cả messages liên quan đến đơn hàng này
            // (từ metadata hoặc field order_id) để khách hàng thấy được lịch sử chat cũ
            if ($orderId) {
                // Tìm tất cả session_id có liên quan đến đơn hàng này
                $relatedSessionIds = AdminChatMessage::where(function($query) use ($orderId) {
                    // Tìm messages có order_id trong field order_id
                    $query->where('order_id', $orderId)
                    // Hoặc có order_id trong metadata (JSON)
                    ->orWhereRaw('JSON_EXTRACT(metadata, "$.order_id") = ?', [$orderId])
                    ->orWhereRaw('JSON_EXTRACT(metadata, "$.order_id") = ?', [(string)$orderId]);
                })
                ->distinct()
                ->pluck('session_id')
                ->toArray();
                
                // Thêm session_id hiện tại vào danh sách (nếu chưa có)
                if (!in_array($sessionId, $relatedSessionIds)) {
                    $relatedSessionIds[] = $sessionId;
                }
                
                // Lấy tất cả messages từ các session liên quan
                $messages = AdminChatMessage::whereIn('session_id', $relatedSessionIds)
                    ->where(function($query) use ($orderId, $customer) {
                        // Messages phải có order_id trong field hoặc metadata
                        $query->where(function($q) use ($orderId) {
                            $q->where('order_id', $orderId)
                              ->orWhereRaw('JSON_EXTRACT(metadata, "$.order_id") = ?', [$orderId])
                              ->orWhereRaw('JSON_EXTRACT(metadata, "$.order_id") = ?', [(string)$orderId]);
                        })
                        // Và phải thuộc về khách hàng này hoặc là tin nhắn từ admin
                        ->where(function($q) use ($customer) {
                            $q->where('customer_email', $customer->email)
                              ->orWhere('sender_type', 'admin');
                        });
                    })
                    ->select(['id', 'session_id', 'order_id', 'customer_name', 'customer_email', 'message', 'attachments', 'sender_type', 'admin_id', 'admin_name', 'is_read', 'created_at', 'metadata'])
                    ->orderBy('created_at', 'desc')
                    ->limit(100) // Tăng limit lên 100 để lấy đủ lịch sử chat
                    ->get()
                    ->reverse()
                    ->values();
                
                Log::info('Frontend getMessages with order_id:', [
                    'order_id' => $orderId,
                    'session_id' => $sessionId,
                    'customer_id' => $customer->id,
                    'customer_email' => $customer->email,
                    'total_messages' => $messages->count()
                ]);
            } else {
                // Chat thông thường - tìm tất cả session_id của khách hàng để lấy lịch sử chat cũ
                // Tìm tất cả session_id có messages của khách hàng này (không có order_id - chat thường)
                $relatedSessionIds = AdminChatMessage::where('customer_email', $customer->email)
                    ->where(function($query) {
                        // Chỉ lấy messages không có order_id (chat thường)
                        $query->whereNull('order_id')
                              ->orWhere('order_id', 0);
                    })
                    ->distinct()
                    ->pluck('session_id')
                    ->toArray();
                
                // Lọc thêm: Loại bỏ các session có order_id trong metadata
                // (Lấy tất cả messages trước, sau đó filter trong PHP để tránh vấn đề với JSON query)
                if (!empty($relatedSessionIds)) {
                    $allMessages = AdminChatMessage::whereIn('session_id', $relatedSessionIds)
                        ->where('customer_email', $customer->email)
                        ->get(['session_id', 'metadata', 'order_id']);
                    
                    // Lọc các session chỉ có messages không có order_id trong metadata
                    $validSessionIds = [];
                    foreach ($relatedSessionIds as $sid) {
                        $sessionMessages = $allMessages->where('session_id', $sid);
                        $hasOrderId = false;
                        foreach ($sessionMessages as $msg) {
                            // Kiểm tra order_id trong field
                            if ($msg->order_id) {
                                $hasOrderId = true;
                                break;
                            }
                            // Kiểm tra order_id trong metadata
                            if ($msg->metadata) {
                                $metadata = is_string($msg->metadata) ? json_decode($msg->metadata, true) : $msg->metadata;
                                if (isset($metadata['order_id']) && !empty($metadata['order_id'])) {
                                    $hasOrderId = true;
                                    break;
                                }
                            }
                        }
                        if (!$hasOrderId) {
                            $validSessionIds[] = $sid;
                        }
                    }
                    $relatedSessionIds = $validSessionIds;
                }
                
                // Thêm session_id hiện tại vào danh sách (nếu chưa có)
                if (!in_array($sessionId, $relatedSessionIds)) {
                    $relatedSessionIds[] = $sessionId;
                }
                
                // Giới hạn số lượng session để tránh query quá nhiều (lấy 10 session gần nhất)
                if (count($relatedSessionIds) > 10) {
                    // Lấy 10 session có tin nhắn mới nhất
                    $recentSessions = AdminChatMessage::whereIn('session_id', $relatedSessionIds)
                        ->where('customer_email', $customer->email)
                        ->select('session_id')
                        ->selectRaw('MAX(created_at) as last_message_at')
                        ->groupBy('session_id')
                        ->orderBy('last_message_at', 'desc')
                        ->limit(10)
                        ->pluck('session_id')
                        ->toArray();
                    $relatedSessionIds = $recentSessions;
                }
                
                // Debug: Kiểm tra tổng số messages
                $totalMessages = AdminChatMessage::whereIn('session_id', $relatedSessionIds)
                    ->where('customer_email', $customer->email)
                    ->count();

                // ✅ Lấy messages từ tất cả session liên quan (chat thường - không có order_id)
                if (!empty($relatedSessionIds)) {
                    $messages = AdminChatMessage::whereIn('session_id', $relatedSessionIds)
                        ->where(function($query) use ($customer) {
                            $query->where('customer_email', $customer->email)
                                  ->orWhere('sender_type', 'admin'); // Admin messages luôn hiển thị
                        })
                        ->where(function($query) {
                            // Chỉ lấy messages không có order_id (chat thường)
                            $query->whereNull('order_id')
                                  ->orWhere('order_id', 0);
                        })
                        ->select(['id', 'session_id', 'customer_name', 'customer_email', 'message', 'attachments', 'sender_type', 'admin_id', 'admin_name', 'is_read', 'created_at', 'metadata']) // ✅ Bao gồm admin_name và metadata
                        ->orderBy('created_at', 'desc') // Lấy mới nhất trước
                        ->limit(100) // Tăng limit lên 100 để lấy đủ lịch sử chat
                        ->get()
                        ->filter(function($message) {
                            // Lọc thêm: Loại bỏ messages có order_id trong metadata
                            if ($message->metadata) {
                                $metadata = is_string($message->metadata) ? json_decode($message->metadata, true) : $message->metadata;
                                if (isset($metadata['order_id']) && !empty($metadata['order_id'])) {
                                    return false; // Có order_id trong metadata, bỏ qua
                                }
                            }
                            return true; // Không có order_id, giữ lại
                        })
                        ->reverse() // Reverse lại để hiển thị đúng thứ tự (cũ → mới)
                        ->values(); // Reset keys
                } else {
                    // Nếu không có session nào, chỉ lấy messages từ session hiện tại
                    $messages = AdminChatMessage::where('session_id', $sessionId)
                        ->where(function($query) use ($customer) {
                            $query->where('customer_email', $customer->email)
                                  ->orWhere('sender_type', 'admin');
                        })
                        ->where(function($query) {
                            $query->whereNull('order_id')
                                  ->orWhere('order_id', 0);
                        })
                        ->select(['id', 'session_id', 'customer_name', 'customer_email', 'message', 'attachments', 'sender_type', 'admin_id', 'admin_name', 'is_read', 'created_at'])
                        ->orderBy('created_at', 'desc')
                        ->limit(50)
                        ->get()
                        ->reverse()
                        ->values();
                }
                
                Log::info('Frontend getMessages (chat thường):', [
                    'session_id' => $sessionId,
                    'related_sessions' => count($relatedSessionIds),
                    'customer_id' => $customer->id,
                    'customer_email' => $customer->email,
                    'total_messages' => $totalMessages,
                    'returned_messages_count' => $messages->count()
                ]);
            }
            
            // Đảm bảo admin data được include trong response
            // Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
            $messages = $messages->map(function($message) {
                $messageData = $message->toArray();
                
                // Load admin data nếu message có sender_type là admin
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

            return response()->json([
                'success' => true,
                'data' => $messages
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (\Exception $e) {
            Log::error('Error getting messages for frontend:', [
                'error' => $e->getMessage(),
                'session_id' => $request->input('session_id'),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải tin nhắn'
            ], 500);
        }
    }

    /**
     * Get orders for customer (for order support chat)
     */
    public function getOrders(Request $request)
    {
        try {
            // Kiểm tra đăng nhập
            if (!Auth::guard('customer')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn cần đăng nhập để xem đơn hàng',
                    'requires_login' => true
                ], 401);
            }
            
            $customer = Auth::guard('customer')->user();
            
            // Lấy danh sách đơn hàng của khách hàng
            $orders = \App\Models\Order::where('customer_id', $customer->id)
                ->whereNull('deleted_at')
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get(['id', 'code', 'created_at', 'confirm', 'payment', 'delivery']);
            
            return response()->json([
                'success' => true,
                'data' => $orders->map(function($order) {
                    return [
                        'id' => $order->id,
                        'code' => $order->code ?? $order->id,
                        'created_at' => $order->created_at->format('d/m/Y H:i'),
                        'status' => $order->confirm,
                        'payment' => $order->payment,
                        'delivery' => $order->delivery
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting orders for chat:', [
                'error' => $e->getMessage(),
                'customer_id' => Auth::guard('customer')->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải danh sách đơn hàng'
            ], 500);
        }
    }

    /**
     * Get order details for chat support
     */
    public function getOrderDetails(Request $request)
    {
        try {
            // Kiểm tra đăng nhập
            if (!Auth::guard('customer')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn cần đăng nhập để xem chi tiết đơn hàng',
                    'requires_login' => true
                ], 401);
            }
            
            $customer = Auth::guard('customer')->user();
            $orderId = $request->input('order_id');
            
            if (!$orderId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order ID is required'
                ], 400);
            }

            // Kiểm tra đơn hàng thuộc về khách hàng
            $order = \App\Models\Order::where('id', $orderId)
                ->where('customer_id', $customer->id)
                ->with(['products', 'provinces', 'customer'])
                ->first();
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại hoặc không thuộc về bạn'
                ], 404);
            }

            // Tính tổng tiền
            // Ưu tiên lấy từ cart field nếu có (chính xác hơn vì đã tính discount, VAT, etc)
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $cartTotal = (float)($cart['cartTotal'] ?? 0);
            
            // Nếu không có cartTotal, tính từ products
            if ($cartTotal == 0) {
                foreach ($order->products as $product) {
                    $productTotal = $product->pivot->qty * $product->pivot->price;
                    $cartTotal += $productTotal;
                }
            }
            
            $products = [];
            foreach ($order->products as $product) {
                $productTotal = $product->pivot->qty * $product->pivot->price;
                $products[] = [
                    'name' => $product->pivot->name,
                    'qty' => $product->pivot->qty,
                    'price' => number_format($product->pivot->price, 0, ',', '.'),
                    'total' => number_format($productTotal, 0, ',', '.')
                ];
            }
            
            $shipping = (float)($order->shipping ?? 0);
            $grandTotal = $cartTotal + $shipping;

            // Format trạng thái
            $statusText = $this->getStatusText($order->confirm);
            $paymentText = $this->getPaymentText($order->payment);
            $deliveryText = $this->getDeliveryText($order->delivery);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $order->id,
                    'code' => $order->code ?? '#' . $order->id,
                    'created_at' => $order->created_at->format('d/m/Y H:i'),
                    'fullname' => $order->fullname,
                    'phone' => $order->phone,
                    'email' => $order->email,
                    'address' => $order->address,
                    'province_id' => $order->province_id,
                    'customer_code' => $order->customer->code ?? null,
                    'status' => $order->confirm,
                    'status_text' => $statusText,
                    'payment' => $order->payment,
                    'payment_text' => $paymentText,
                    'delivery' => $order->delivery,
                    'delivery_text' => $deliveryText,
                    'shipping' => number_format($shipping, 0, ',', '.'),
                    'shipping_company' => $order->shipping_company,
                    'tracking_code' => $order->tracking_code,
                    'total_amount' => number_format($cartTotal, 0, ',', '.'),
                    'grand_total' => number_format($grandTotal, 0, ',', '.'),
                    'products' => $products,
                    'description' => $order->description,
                    'po_code' => $order->po_code
                ]
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (\Exception $e) {
            Log::error('Error getting order details for chat:', [
                'error' => $e->getMessage(),
                'order_id' => $request->input('order_id'),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải chi tiết đơn hàng'
            ], 500);
        }
    }

    /**
     * Get status text in Vietnamese
     */
    private function getStatusText($status)
    {
        $statusMap = [
            'new' => 'Mới',
            'confirm' => 'Đã xác nhận',
            'cancle' => 'Đã hủy',
            'processing' => 'Đang xử lý'
        ];
        return $statusMap[$status] ?? $status;
    }

    /**
     * Get payment text in Vietnamese
     */
    private function getPaymentText($payment)
    {
        $paymentMap = [
            'unpaid' => 'Chưa thanh toán',
            'paid' => 'Đã thanh toán',
            'partial' => 'Thanh toán một phần'
        ];
        return $paymentMap[$payment] ?? $payment;
    }

    /**
     * Get delivery text in Vietnamese
     */
    private function getDeliveryText($delivery)
    {
        $deliveryMap = [
            'pending' => 'Chờ giao hàng',
            'shipping' => 'Đang giao hàng',
            'delivered' => 'Đã giao hàng',
            'cancelled' => 'Đã hủy giao hàng'
        ];
        return $deliveryMap[$delivery] ?? $delivery;
    }

    /**
     * Parse mentions from message text (@tag)
     * ✅ Optimized: Batch query to avoid N+1
     */
    private function parseMentions($message)
    {
        $mentions = [];
        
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
                    $mentions[] = [
                        'type' => 'customer',
                        'id' => $customer->id,
                        'name' => $customer->name ?? $customer->email,
                        'username' => $username
                    ];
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
            // Kiểm tra đăng nhập
            if (!Auth::guard('customer')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn cần đăng nhập để upload file',
                    'requires_login' => true
                ], 401);
            }
            
            $customer = Auth::guard('customer')->user();
            
            // Validate file
            $validator = Validator::make($request->all(), [
                'file' => 'required|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt', // Max 10MB
            ], [
                'file.required' => 'Vui lòng chọn file',
                'file.max' => 'File không được vượt quá 10MB',
                'file.mimes' => 'File không đúng định dạng. Chấp nhận: jpg, jpeg, png, gif, webp, pdf, doc, docx, xls, xlsx, txt'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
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
                    'message' => 'Không thể lưu file'
                ], 500);
            }
            
            // Lấy URL public - normalize để tránh double slash
            // $storedPath đã là relative path từ storage/app/public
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
            Log::error('Error uploading chat attachment:', [
                'error' => $e->getMessage(),
                'customer_id' => Auth::guard('customer')->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi upload file'
            ], 500);
        }
    }

    /**
     * Get messages for a specific order (DEPRECATED - không còn sử dụng)
     * Giữ lại để tương thích ngược, nhưng trả về messages từ session thay vì filter theo order_id
     */
    public function getOrderMessages(Request $request)
    {
        try {
            // Kiểm tra đăng nhập
            if (!Auth::guard('customer')->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn cần đăng nhập để xem tin nhắn',
                    'requires_login' => true
                ], 401);
            }
            
            $customer = Auth::guard('customer')->user();
            $sessionId = $request->input('session_id');
            
            if (!$sessionId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session ID is required'
                ], 400);
            }

            // Lấy tất cả messages của session (không filter theo order_id)
            $messages = AdminChatMessage::where('session_id', $sessionId)
                ->where(function($query) use ($customer) {
                    $query->where('customer_email', $customer->email)
                          ->orWhere('sender_type', 'admin'); // Admin messages luôn hiển thị
                })
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $messages
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (\Exception $e) {
            Log::error('Error getting order messages:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải tin nhắn'
            ], 500);
        }
    }
}

