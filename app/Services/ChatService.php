<?php

namespace App\Services;

use App\Models\AdminChatMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ChatService
{
    /**
     * Send message from customer to admin
     */
    public function sendCustomerMessage($data)
    {
        try {
            // Đảm bảo message không bao giờ là null
            $messageText = $data['message'] ?? '';
            $finalMessage = !empty($messageText) ? trim($messageText) : '';
            
            $message = AdminChatMessage::create([
                'session_id' => $data['session_id'],
                'customer_name' => $data['customer_name'] ?? 'Khách hàng ẩn danh',
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'message' => $finalMessage,
                'sender_type' => 'customer',
                'is_read' => false,
                'metadata' => [
                    'page_url' => $data['page_url'] ?? null,
                    'user_agent' => $data['user_agent'] ?? null,
                    'ip_address' => $data['ip_address'] ?? null,
                    'timestamp' => now()->toISOString()
                ]
            ]);

            // Clear cache for conversations
            $this->clearConversationsCache();

            Log::info('Customer message sent successfully', [
                'message_id' => $message->id,
                'session_id' => $data['session_id'],
                'customer_name' => $data['customer_name']
            ]);

            return $message;

        } catch (\Exception $e) {
            Log::error('Error sending customer message', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Send message from admin to customer
     */
    public function sendAdminMessage($data)
    {
        try {
            // Đảm bảo message không bao giờ là null
            $messageText = $data['message'] ?? '';
            $finalMessage = !empty($messageText) ? trim($messageText) : '';
            
            $message = AdminChatMessage::create([
                'session_id' => $data['session_id'],
                'message' => $finalMessage,
                'sender_type' => 'admin',
                'admin_id' => $data['admin_id'],
                'is_read' => true,
                'read_at' => now()
            ]);

            // Clear cache for conversations
            $this->clearConversationsCache();

            Log::info('Admin message sent successfully', [
                'message_id' => $message->id,
                'session_id' => $data['session_id'],
                'admin_id' => $data['admin_id']
            ]);

            return $message;

        } catch (\Exception $e) {
            Log::error('Error sending admin message', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Get conversations with caching
     */
    public function getRecentConversations($limit = 20)
    {
        $cacheKey = "chat_conversations_{$limit}";
        
        // Tăng cache từ 60s lên 120s để giảm DB queries
        return Cache::remember($cacheKey, 120, function () use ($limit) {
            return AdminChatMessage::getRecentConversations($limit);
        });
    }

    /**
     * Get messages for session with caching
     * @param string $sessionId
     * @param int $limit
     * @param int|null $orderId - If provided, only get messages for this order. If null, get messages without order_id
     */
    public function getSessionMessages($sessionId, $limit = 50, $orderId = null)
    {
        $cacheKey = "chat_messages_{$sessionId}_{$limit}_" . ($orderId ?? 'null');
        
        // Tăng cache từ 30s lên 60s để giảm DB queries
        return Cache::remember($cacheKey, 60, function () use ($sessionId, $limit, $orderId) {
            return AdminChatMessage::getSessionMessages($sessionId, $limit, $orderId);
        });
    }

    /**
     * Get unread count with caching
     */
    public function getUnreadCount()
    {
        $cacheKey = 'chat_unread_count';
        
        // Tăng cache từ 5s lên 30s để giảm DB queries (vẫn đủ fresh)
        return Cache::remember($cacheKey, 30, function () {
            return AdminChatMessage::getUnreadCount();
        });
    }

    /**
     * Mark messages as read
     */
    public function markAsRead($sessionId, $adminId = null)
    {
        $updated = AdminChatMessage::markAsRead($sessionId, $adminId);
        
        // Clear related caches
        $this->clearConversationsCache();
        $this->clearUnreadCountCache();
        
        return $updated;
    }

    /**
     * Get chat statistics
     */
    public function getChatStats()
    {
        $cacheKey = 'chat_stats';
        
        // Giảm thời gian cache xuống 10 giây để đảm bảo dữ liệu fresh
        return Cache::remember($cacheKey, 10, function () {
            return [
                'total_messages' => AdminChatMessage::count(),
                'unread_messages' => AdminChatMessage::getUnreadCount(),
                'total_conversations' => AdminChatMessage::getRecentConversations(100)->count(),
                'messages_today' => AdminChatMessage::whereDate('created_at', today())->count(),
                'messages_this_week' => AdminChatMessage::whereBetween('created_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ])->count(),
                'avg_response_time' => $this->getAverageResponseTime()
            ];
        });
    }

    /**
     * Get average response time
     * ✅ Optimized: Use single query with self-join instead of N+1 queries
     */
    private function getAverageResponseTime()
    {
        try {
            // ✅ Use raw SQL with self-join to calculate response times in one query
            // Find pairs of (customer message, next admin message) and calculate time diff
            $result = \DB::select("
                SELECT AVG(response_time_minutes) as avg_response_time
                FROM (
                    SELECT 
                        TIMESTAMPDIFF(MINUTE, m1.created_at, m2.created_at) as response_time_minutes
                    FROM admin_chat_messages m1
                    JOIN admin_chat_messages m2 ON m1.session_id = m2.session_id
                    WHERE m1.sender_type = 'customer'
                      AND m2.sender_type = 'admin'
                      AND m2.created_at > m1.created_at
                      AND m2.created_at = (
                          SELECT MIN(created_at)
                          FROM admin_chat_messages m3
                          WHERE m3.session_id = m1.session_id
                            AND m3.sender_type = 'admin'
                            AND m3.created_at > m1.created_at
                      )
                    LIMIT 1000
                ) as response_times
            ");
            
            return $result[0]->avg_response_time ? round($result[0]->avg_response_time, 2) : 0;
        } catch (\Exception $e) {
            Log::error('Error calculating average response time:', [
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Clear conversations cache
     */
    public function clearConversationsCache()
    {
        Cache::forget('chat_conversations_20');
        Cache::forget('chat_conversations_50');
        Cache::forget('chat_stats');
    }

    /**
     * Clear unread count cache
     */
    public function clearUnreadCountCache()
    {
        Cache::forget('chat_unread_count');
    }
    
    /**
     * Clear messages cache for a specific session
     */
    public function clearSessionCache($sessionId, $orderId = null)
    {
        $cacheKey = "chat_messages_{$sessionId}_50_" . ($orderId ?? 'null');
        Cache::forget($cacheKey);
        // Also clear for other common limits
        Cache::forget("chat_messages_{$sessionId}_30_" . ($orderId ?? 'null'));
        Cache::forget("chat_messages_{$sessionId}_100_" . ($orderId ?? 'null'));
    }

    /**
     * Clean old messages (older than 6 months)
     */
    public function cleanOldMessages()
    {
        $cutoffDate = now()->subMonths(6);
        
        $deleted = AdminChatMessage::where('created_at', '<', $cutoffDate)->delete();
        
        Log::info('Cleaned old chat messages', ['deleted_count' => $deleted]);
        
        return $deleted;
    }

    /**
     * Get active sessions (with messages in last 24 hours)
     */
    public function getActiveSessions()
    {
        return AdminChatMessage::where('created_at', '>=', now()->subDay())
            ->distinct('session_id')
            ->pluck('session_id');
    }
}
