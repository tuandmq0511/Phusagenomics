@extends('backend.dashboard.layout')

@section('title')
    {{ $seo['meta_title'] ?? 'Chat với người xử lý' }}
@endsection

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => 'Chat với người xử lý'])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>
                        <i class="fa fa-comments"></i> 
                        Chat với {{ $processorName }}
                        @if($production->order)
                            <small class="text-muted">(Đơn hàng #{{ $production->order->code ?? $production->order_id }})</small>
                        @endif
                    </h5>
                    <div class="ibox-tools">
                        <a href="{{ route('order.detail', $production->order_id) }}" class="btn btn-sm btn-info">
                            <i class="fa fa-arrow-left"></i> Quay lại đơn hàng
                        </a>
                        <a class="collapse-link">
                            <i class="fa fa-chevron-up"></i>
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <div class="row">
                        <!-- Chat Messages -->
                        <div class="col-md-12">
                            <div class="chat-container" style="height: 600px; border: 1px solid #e7eaec; border-radius: 4px; display: flex; flex-direction: column;">
                                <!-- Chat Header -->
                                <div class="chat-header" style="padding: 15px; background: #f8f9fa; border-bottom: 1px solid #e7eaec; border-radius: 4px 4px 0 0;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6 style="margin: 0;">
                                                <i class="fa fa-user"></i> 
                                                {{ $processorName }}
                                                @if(isset($assignedUser->email))
                                                    <small class="text-muted">({{ $assignedUser->email }})</small>
                                                @endif
                                            </h6>
                                            @if($production->order)
                                                <small class="text-muted">
                                                    Đơn hàng: <a href="{{ route('order.detail', $production->order_id) }}" target="_blank">#{{ $production->order->code ?? $production->order_id }}</a>
                                                </small>
                                            @endif
                                        </div>
                                        <div class="col-md-6 text-right">
                                            <small class="text-muted" id="message-count">{{ $messages->count() }} tin nhắn</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Messages Area -->
                                <div class="chat-messages" id="chat-messages" style="flex: 1; overflow-y: auto; padding: 20px; background: #fff;">
                                    @if($messages->count() > 0)
                                        @foreach($messages as $message)
                                            <div class="message-item {{ $message->sender_type === 'admin' ? 'message-admin' : 'message-customer' }}" style="margin-bottom: 15px;">
                                                <div class="message-content" style="display: flex; {{ $message->sender_type === 'admin' ? 'justify-content: flex-end' : 'justify-content: flex-start' }};">
                                                    <div style="max-width: 70%; {{ $message->sender_type === 'admin' ? 'background: #0D0C55; color: white;' : 'background: #f1f1f1; color: #333;' }} padding: 10px 15px; border-radius: 10px;">
                                                        @if($message->sender_type === 'admin' && $message->admin)
                                                            <div style="font-size: 12px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">
                                                                {{ $message->admin->name ?? $message->admin->email ?? 'Admin' }}
                                                            </div>
                                                        @endif
                                                        <div style="white-space: pre-wrap; word-wrap: break-word;">{{ $message->message }}</div>
                                                        <div style="font-size: 11px; margin-top: 5px; opacity: 0.7;">
                                                            {{ $message->created_at->format('d/m/Y H:i') }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="text-center text-muted" style="padding: 40px;">
                                            <i class="fa fa-comments" style="font-size: 48px; opacity: 0.3;"></i>
                                            <p style="margin-top: 15px;">Chưa có tin nhắn nào. Hãy bắt đầu cuộc trò chuyện!</p>
                                        </div>
                                    @endif
                                </div>
                                
                                <!-- Input Area -->
                                <div class="chat-input" style="padding: 15px; background: #f8f9fa; border-top: 1px solid #e7eaec; border-radius: 0 0 4px 4px;">
                                    <form id="chat-form" onsubmit="sendMessage(event)">
                                        <div class="input-group">
                                            <input type="text" 
                                                   id="message-input" 
                                                   class="form-control" 
                                                   placeholder="Nhập tin nhắn của bạn..." 
                                                   autocomplete="off"
                                                   required>
                                            <span class="input-group-btn">
                                                <button type="submit" class="btn btn-primary" id="send-btn">
                                                    <i class="fa fa-paper-plane"></i> Gửi
                                                </button>
                                            </span>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
let currentSessionId = '{{ $sessionId }}';
let currentOrderId = {{ $production->order_id }};
let currentProductionId = {{ $production->id }};
let refreshInterval = null;

$(document).ready(function() {
    // Auto scroll to bottom
    scrollToBottom();
    
    // Auto refresh messages every 10 seconds (giảm từ 3s để tối ưu hiệu năng)
    refreshInterval = setInterval(function() {
        loadMessages();
    }, 10000); // ✅ Tăng từ 3000ms lên 10000ms để giảm 70% requests
    
    // Focus on input
    $('#message-input').focus();
    
    // Enter key to send
    $('#message-input').on('keypress', function(e) {
        if (e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            sendMessage(e);
        }
    });
});

function scrollToBottom() {
    const messagesContainer = document.getElementById('chat-messages');
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
}

function loadMessages() {
    $.ajax({
        url: '{{ route("admin-chat.messages") }}',
        method: 'GET',
        data: {
            session_id: currentSessionId,
            order_id: currentOrderId
        },
        success: function(response) {
            if (response.success && response.data) {
                const messages = response.data;
                const currentCount = $('.message-item').length;
                
                // Only update if new messages
                if (messages.length !== currentCount) {
                    renderMessages(messages);
                }
            }
        },
        error: function(xhr) {
            console.error('Error loading messages:', xhr);
        }
    });
}

function renderMessages(messages) {
    const container = $('#chat-messages');
    container.empty();
    
    if (messages.length === 0) {
        container.html(`
            <div class="text-center text-muted" style="padding: 40px;">
                <i class="fa fa-comments" style="font-size: 48px; opacity: 0.3;"></i>
                <p style="margin-top: 15px;">Chưa có tin nhắn nào. Hãy bắt đầu cuộc trò chuyện!</p>
            </div>
        `);
        return;
    }
    
    messages.forEach(function(message) {
        const isAdmin = message.sender_type === 'admin';
        const senderName = isAdmin ? (message.admin ? message.admin.name : 'Admin') : (message.customer_name || '{{ $processorName }}');
        const messageDate = new Date(message.created_at);
        const formattedDate = messageDate.toLocaleDateString('vi-VN') + ' ' + messageDate.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
        
        // Hiển thị tên admin bên trong tin nhắn nếu là tin nhắn từ admin
        let adminNameHtml = '';
        if (isAdmin && message.admin) {
            const adminName = message.admin.name || message.admin.email || 'Admin';
            adminNameHtml = `<div style="font-size: 12px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">
                ${escapeHtml(adminName)}
            </div>`;
        }
        
        const messageHtml = `
            <div class="message-item ${isAdmin ? 'message-admin' : 'message-customer'}" style="margin-bottom: 15px;">
                <div class="message-content" style="display: flex; ${isAdmin ? 'justify-content: flex-end' : 'justify-content: flex-start' }};">
                    <div style="max-width: 70%; ${isAdmin ? 'background: #0D0C55; color: white;' : 'background: #f1f1f1; color: #333;'} padding: 10px 15px; border-radius: 10px;">
                        ${adminNameHtml}
                        <div style="white-space: pre-wrap; word-wrap: break-word;">${escapeHtml(message.message)}</div>
                        <div style="font-size: 11px; margin-top: 5px; opacity: 0.7;">
                            ${formattedDate}
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        container.append(messageHtml);
    });
    
    $('#message-count').text(messages.length + ' tin nhắn');
    scrollToBottom();
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

function sendMessage(event) {
    event.preventDefault();
    
    const messageInput = $('#message-input');
    const message = messageInput.val().trim();
    
    if (!message) {
        return;
    }
    
    const sendBtn = $('#send-btn');
    sendBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Đang gửi...');
    
    $.ajax({
        url: '{{ route("admin-chat.send-to-processor") }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            production_id: currentProductionId,
            message: message
        },
        success: function(response) {
            if (response.success) {
                messageInput.val('');
                // Reload messages after a short delay
                setTimeout(function() {
                    loadMessages();
                }, 500);
            } else {
                alert(response.message || @json(__('messages.chat.send_failed')));
            }
        },
        error: function(xhr) {
            console.error('Error sending message:', xhr);
            alert(@json(__('messages.chat.send_failed')));
        },
        complete: function() {
            sendBtn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Gửi');
            messageInput.focus();
        }
    });
}

// Cleanup on page unload
$(window).on('beforeunload', function() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>
@endpush

@endsection


