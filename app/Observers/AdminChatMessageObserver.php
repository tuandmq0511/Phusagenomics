<?php

namespace App\Observers;

use App\Models\AdminChatMessage;
use App\Events\AdminChatMessageSent;
use App\Events\AdminChatMessageRead;
use Illuminate\Support\Facades\Log;

class AdminChatMessageObserver
{
    /**
     * Handle the AdminChatMessage "created" event.
     */
    public function created(AdminChatMessage $message): void
    {
        // Dispatch event khi có tin nhắn mới
        try {
            event(new AdminChatMessageSent($message));
            
            Log::info('AdminChatMessage created and event dispatched', [
                'message_id' => $message->id,
                'session_id' => $message->session_id,
                'sender_type' => $message->sender_type
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to dispatch AdminChatMessageSent event', [
                'error' => $e->getMessage(),
                'message_id' => $message->id
            ]);
        }
    }

    /**
     * Handle the AdminChatMessage "updated" event.
     */
    public function updated(AdminChatMessage $message): void
    {
        // Nếu tin nhắn được đánh dấu là đã đọc
        if ($message->isDirty('is_read') && $message->is_read && $message->sender_type === 'customer') {
            try {
                event(new AdminChatMessageRead($message->session_id, $message->admin_id ?? 0));
                
                Log::info('AdminChatMessage marked as read and event dispatched', [
                    'message_id' => $message->id,
                    'session_id' => $message->session_id,
                    'admin_id' => $message->admin_id
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to dispatch AdminChatMessageRead event', [
                    'error' => $e->getMessage(),
                    'message_id' => $message->id
                ]);
            }
        }
    }

    /**
     * Handle the AdminChatMessage "deleted" event.
     */
    public function deleted(AdminChatMessage $message): void
    {
        // Có thể thêm logic xử lý khi xóa tin nhắn nếu cần
    }
}

