@extends('backend.dashboard.layout')

@section('title')
    {{ $seo['meta_title'] ?? __('production.backend.chat.title') }}
@endsection

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('production.backend.chat.title')])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>
                        <i class="fa fa-comments"></i> 
                        {{ __('production.backend.chat.title') }} {{ $groupName }} - {{ $distributionName }}
                        @if($production->order)
                            <small class="text-muted">({{ __('production.backend.chat.order_label') }} #{{ $production->order->code ?? $production->order_id }})</small>
                        @endif
                    </h5>
                    <div class="ibox-tools">
                        <a href="{{ route('order.detail', $production->order_id) }}" class="btn btn-sm btn-info">
                            <i class="fa fa-arrow-left"></i> {{ __('production.backend.chat.back_to_order') }}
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
                                        <div class="col-md-8">
                                            <h5 style="margin: 0 0 5px 0; font-weight: 600;">
                                                {{ strtoupper(__('production.backend.chat.title')) }} {{ strtoupper($groupName) }} - {{ strtoupper($distributionName) }}
                                                @if($production->order)
                                                    ({{ strtoupper(__('production.backend.chat.order_label')) }} #{{ $production->order->code ?? $production->order_id }})
                                                @endif
                                            </h5>
                                            <div style="font-size: 13px; color: #6c757d;">
                                                {{ $distributionName }} - {{ $groupName }}
                                            </div>
                                            @if($production->order)
                                                <div style="font-size: 12px; color: #6c757d; margin-top: 3px;">
                                                    {{ __('production.backend.chat.order_label') }}: <a href="{{ route('order.detail', $production->order_id) }}" target="_blank">#{{ $production->order->code ?? $production->order_id }}</a>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="col-md-4 text-right">
                                            <small class="text-muted" id="message-count">{{ __('production.backend.chat.messages_count', ['count' => $messages->count()]) }}</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Messages Area -->
                                <div class="chat-messages" id="chat-messages" style="flex: 1; overflow-y: auto; overflow-x: hidden; padding: 20px; background: #fff; scroll-behavior: smooth;">
                                    @if($messages->count() > 0)
                                        @foreach($messages as $message)
                                            @php
                                                $isCurrentUser = ($message->sender_type === 'admin' && Auth::guard('web')->check()) || 
                                                                ($message->sender_type === 'customer' && Auth::guard('customer')->check());
                                                $messageBg = $isCurrentUser ? 'background: #0D0C55; color: white;' : 'background: #f1f1f1; color: #333;';
                                                $attachments = is_string($message->attachments) ? json_decode($message->attachments, true) : $message->attachments;
                                            @endphp
                                            <div class="message-item {{ $message->sender_type === 'admin' ? 'message-admin' : 'message-customer' }}" style="margin-bottom: 15px;">
                                                <div class="message-content" style="display: flex; {{ $message->sender_type === 'admin' ? 'justify-content: flex-end' : 'justify-content: flex-start' }};">
                                                    <div style="max-width: 70%; {{ $messageBg }} padding: 10px 15px; border-radius: 10px;">
                                                        @if($message->sender_type === 'admin' && $message->admin)
                                                            <div style="font-size: 12px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">
                                                                {{ $message->admin->name ?? $message->admin->email ?? 'Admin' }}
                                                            </div>
                                                        @endif
                                                        @if($message->message)
                                                            <div style="white-space: pre-wrap; word-wrap: break-word;">{{ $message->message }}</div>
                                                        @endif
                                                        @if($attachments && is_array($attachments) && count($attachments) > 0)
                                                            @foreach($attachments as $att)
                                                                @if(isset($att['type']) && $att['type'] === 'image')
                                                                    <div style="margin-top: 8px;">
                                                                        <img src="{{ $att['url'] }}" alt="{{ $att['name'] ?? 'Image' }}" 
                                                                             style="max-width: 300px; max-height: 300px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255,255,255,0.3);" 
                                                                             onclick="window.open('{{ $att['url'] }}', '_blank')">
                                                                    </div>
                                                                @else
                                                                    @php
                                                                        $bgColor = $isCurrentUser ? 'rgba(255,255,255,0.2)' : '#f5f5f5';
                                                                        $textColor = $isCurrentUser ? 'rgba(255,255,255,0.9)' : '#666';
                                                                    @endphp
                                                                    <div style="margin-top: 8px; padding: 8px; background: {{ $bgColor }}; border-radius: 8px; display: flex; align-items: center; gap: 8px; max-width: 300px; cursor: pointer;" 
                                                                         onclick="window.open('{{ $att['url'] }}', '_blank')">
                                                                        <i class="fa fa-file" style="font-size: 24px; color: {{ $textColor }};"></i>
                                                                        <div style="flex: 1; min-width: 0;">
                                                                            <div style="font-weight: 600; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: {{ $textColor }};">
                                                                                {{ $att['name'] ?? 'File' }}
                                                                            </div>
                                                                            @if(isset($att['size']))
                                                                                <div style="font-size: 10px; color: {{ $textColor }};">
                                                                                    {{ number_format($att['size'] / 1024, 2) }} KB
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                        <i class="fa fa-download" style="color: {{ $textColor }};"></i>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        @endif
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
                                            <p style="margin-top: 15px;">{{ __('production.backend.chat.empty') }}</p>
                                        </div>
                                    @endif
                                </div>
                                
                                <!-- Input Area -->
                                <div class="chat-input" style="padding: 15px; background: #f8f9fa; border-top: 1px solid #e7eaec; border-radius: 0 0 4px 4px;">
                                    <!-- Attachment preview area -->
                                    <div id="chat-attachments-preview" style="display: none; padding: 10px; background: #f5f5f5; border-bottom: 1px solid #ddd; margin-bottom: 10px; border-radius: 8px;">
                                        <div id="chat-attachments-list" style="display: flex; flex-wrap: wrap; gap: 8px;"></div>
                                    </div>
                                    
                                    <form id="chat-form" onsubmit="sendMessage(event)">
                                        <div class="input-wrapper" style="position: relative; display: flex; align-items: center; gap: 10px; background: white; border: 1px solid #ddd; border-radius: 20px; padding: 5px 10px;">
                                            <div class="input-actions-left" style="display: flex; gap: 5px;">
                                                <button type="button" onclick="toggleEmojiPicker()" class="action-btn" id="emoji-btn" title="Emoji" aria-label="{{ __('production.backend.chat.emoji_aria') }}" style="background: none; border: none; color: #666; font-size: 18px; cursor: pointer; padding: 5px 8px; transition: color 0.2s;">
                                                    <i class="fa fa-smile-o"></i>
                                                </button>
                                                <input type="file" id="chat-file-input" multiple accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.txt" style="display: none;" onchange="handleFileSelect(event)">
                                                <button type="button" onclick="document.getElementById('chat-file-input').click()" class="action-btn" title="{{ __('production.backend.chat.send_file') }}" aria-label="{{ __('production.backend.chat.send_file') }}" style="background: none; border: none; color: #666; font-size: 18px; cursor: pointer; padding: 5px 8px; transition: color 0.2s;">
                                                    <i class="fa fa-paperclip"></i>
                                                </button>
                                            </div>
                                            <input type="text" 
                                                   id="message-input" 
                                                   class="form-control" 
                                                   placeholder="{{ __('production.backend.chat.input_placeholder') }}" 
                                                   autocomplete="off"
                                                   style="flex: 1; border: none; outline: none; box-shadow: none; padding: 8px 10px;">
                                            <button type="submit" class="btn btn-primary" id="send-btn" style="border-radius: 50%; padding: 8px 12px; min-width: auto;">
                                                <i class="fa fa-paper-plane"></i>
                                            </button>
                                        </div>
                                    </form>
                                    
                                    <!-- Emoji picker -->
                                    <div id="chat-emoji-picker" style="display: none; position: absolute; bottom: 60px; left: 20px; background: white; border: 1px solid #ddd; border-radius: 8px; padding: 10px; width: 280px; max-height: 250px; overflow-y: auto; overflow-x: hidden; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                        <div style="display: grid; grid-template-columns: repeat(8, 1fr); gap: 5px;">
                                            @php
                                            $emojis = ['😀','😃','😄','😁','😆','😅','🤣','😂','🙂','🙃','😉','😊','😇','🥰','😍','🤩','😘','😗','😚','😙','🥲','😋','😛','😜','🤪','😝','🤑','🤗','🤭','🤫','🤔','🤐','🤨','😐','😑','😶','😏','😒','🙄','😬','🤥','😌','😔','😪','🤤','😴','😷','🤒','🤕','🤢','🤮','🤧','🥵','🥶','🥴','😵','🤯','🤠','🥳','🥸','😎','🤓','🧐','😕','😟','🙁','☹️','😮','😯','😲','😳','🥺','😦','😧','😨','😰','😥','😢','😭','😱','😖','😣','😞','😓','😩','😫','🥱','😤','😡','😠','🤬','😈','👿','💀','☠️','💩','🤡','👹','👺','👻','👽','👾','🤖','😺','😸','😹','😻','😼','😽','🙀','😿','😾','❤️','🧡','💛','💚','💙','💜','🖤','🤍','🤎','💔','❣️','💕','💞','💓','💗','💖','💘','💝','👍','👎','👊','✊','🤛','🤜','🤞','✌️','🤟','🤘','👌','🤌','🤏','👈','👉','👆','👇','☝️','✋','🤚','🖐️','🖖','👋','🤙','💪','🦾','🙏','✍️','💅','🤳','💃','🕺','👯','🧘','🛀','🛌','👨‍👩‍👧‍👦','👨‍👩‍👧','👨‍👩‍👦','👨‍👨‍👦','👩‍👩‍👧','👨‍👦','👨‍👦‍👦','👩‍👧','👩‍👧‍👦','👨‍👧','👨‍👧‍👦','🗣️','👤','👥','🫂','👣','🐵','🐶','🐺','🦊','🦝','🐱','🦁','🐯','🐴','🦄','🦓','🦌','🦬','🐮','🐷','🐗','🐽','🐏','🐑','🐐','🐪','🐫','🦙','🦒','🐘','🦣','🦏','🦛','🐭','🐹','🐰','🐇','🐿️','🦫','🦔','🦇','🐻','🐨','🐼','🦥','🦦','🦨','🦘','🦡','🐾','🦃','🐔','🐓','🐣','🐤','🐥','🐦','🐧','🕊️','🦅','🦆','🦢','🦉','🦤','🪶','🦩','🦚','🦜','🐸','🐊','🐢','🦎','🐍','🐲','🐉','🦕','🦖','🐳','🐋','🐬','🦭','🐟','🐠','🐡','🦈','🐙','🐚','🐌','🦋','🐛','🐜','🐝','🪲','🐞','🦗','🪳','🕷️','🕸️','🦂','🦟','🪰','🪱','🦠','💐','🌸','💮','🏵️','🌹','🥀','🌺','🌻','🌼','🌷','🌱','🪴','🌲','🌳','🌴','🌵','🌾','🌿','☘️','🍀','🍁','🍂','🍃','🍇','🍈','🍉','🍊','🍋','🍌','🍍','🥭','🍎','🍏','🍐','🍑','🍒','🍓','🫐','🥝'];
                                            @endphp
                                            @foreach($emojis as $emoji)
                                                <button type="button" onclick="insertEmoji('{{ $emoji }}')" style="background: none; border: none; font-size: 20px; cursor: pointer; padding: 5px; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.3)'" onmouseout="this.style.transform='scale(1)'">{{ $emoji }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let currentSessionId = '{{ $sessionId }}';
let currentOrderId = {{ $production->order_id }};
let currentProductionId = {{ $production->id }};
let currentGroup = '{{ $group }}';
let refreshInterval = null;
@php
    $isAdmin = Auth::guard('web')->check();
    $isCustomer = Auth::guard('customer')->check();
    $currentUserName = __('production.backend.chat.default_user');
    if ($isAdmin) {
        $currentUserName = Auth::guard('web')->user()->name ?? 'Admin';
    } elseif ($isCustomer) {
        $currentUserName = Auth::guard('customer')->user()->name ?? __('production.backend.chat.default_staff');
    }
@endphp
let isAdmin = {{ $isAdmin ? 'true' : 'false' }};
let isCustomer = {{ $isCustomer ? 'true' : 'false' }};
let currentUserName = @json($currentUserName);
const chatI18n = @json(trans('production.backend.chat'));
const ct = function(key, fallback) {
    const value = chatI18n[key];
    return (value === undefined || value === null || value === '') ? fallback : value;
};

$(document).ready(function() {
    console.log('Chat page initialized:', {
        sessionId: currentSessionId,
        orderId: currentOrderId,
        productionId: currentProductionId,
        group: currentGroup
    });
    
    // Delay initial scroll to avoid jump - wait for DOM to be fully rendered
    setTimeout(function() {
        scrollToBottom(false); // Instant scroll on initial load
    }, 100);
    
    // Don't load messages immediately since they're already rendered server-side
    // Just start the refresh interval (giảm từ 3s lên 10s để tối ưu hiệu năng)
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

function scrollToBottom(smooth = true) {
    const messagesContainer = document.getElementById('chat-messages');
    if (messagesContainer) {
        if (smooth) {
            // Check if user is near bottom (within 100px) before auto-scrolling
            const isNearBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 100;
            
            if (isNearBottom) {
                messagesContainer.scrollTo({
                    top: messagesContainer.scrollHeight,
                    behavior: 'smooth'
                });
            }
        } else {
            // Instant scroll (used on initial load)
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
    }
}

function loadMessages() {
    console.log('Loading messages for session:', currentSessionId);
    $.ajax({
        url: '{{ route("admin-chat.messages") }}',
        method: 'GET',
        data: {
            session_id: currentSessionId,
            order_id: currentOrderId
        },
        success: function(response) {
            console.log('Messages loaded - Full response:', response);
            if (response && response.success !== undefined) {
                if (response.success && response.data) {
                    const messages = response.data;
                    const currentCount = $('.message-item').length;
                    
                    console.log('Current message count:', currentCount, 'New messages:', messages.length);
                    console.log('Messages data:', messages);
                    
                    // Always update to ensure latest messages are shown
                    renderMessages(messages);
                } else {
                    console.warn('No messages in response:', response);
                    // If no messages, show empty state
                    renderMessages([]);
                }
            } else {
                // Fallback: treat response as array directly
                console.log('Response is array, treating as messages:', response);
                if (Array.isArray(response)) {
                    renderMessages(response);
                } else {
                    console.error('Invalid response format:', response);
                    renderMessages([]);
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading messages:', {
                status: status,
                error: error,
                response: xhr.responseText,
                xhr: xhr
            });
            if (xhr.responseJSON) {
                console.error('Error details:', xhr.responseJSON);
                alert(ct('err_load_messages', 'Error loading messages:') + ' ' + (xhr.responseJSON.message || error));
            }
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
                <p style="margin-top: 15px;">${ct('empty', 'No messages yet. Start the conversation!')}</p>
            </div>
        `);
        return;
    }
    
    messages.forEach(function(message) {
        const isAdminMessage = message.sender_type === 'admin';
        // Xác định tên người gửi: nếu là admin thì lấy từ admin, nếu là customer thì lấy từ customer_name
        let senderName = ct('default_user', 'User');
        if (isAdminMessage) {
            senderName = message.admin ? message.admin.name : 'Admin';
        } else {
            // Nếu là customer, hiển thị tên thực của customer (nhân viên Vùng KV)
            senderName = message.customer_name || ct('default_staff', 'Distribution staff');
        }
        
        // Xác định vị trí tin nhắn: nếu người gửi là người dùng hiện tại thì căn phải, ngược lại căn trái
        const isCurrentUser = (isAdminMessage && isAdmin) || (!isAdminMessage && isCustomer);
        const messageAlignment = isCurrentUser ? 'justify-content: flex-end' : 'justify-content: flex-start';
        const messageBg = isCurrentUser ? 'background: #0D0C55; color: white;' : 'background: #f1f1f1; color: #333;';
        const messageClass = isCurrentUser ? 'message-admin' : 'message-customer';
        
        const messageDate = new Date(message.created_at);
        const formattedDate = messageDate.toLocaleDateString('vi-VN') + ' ' + messageDate.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
        
        // Attachments
        let attachmentsHtml = '';
        if (message.attachments && message.attachments.length > 0) {
            message.attachments.forEach(att => {
                if (att.type === 'image') {
                    attachmentsHtml += `<div style="margin-top: 8px;">
                        <img src="${att.url}" alt="${escapeHtml(att.name)}" style="max-width: 300px; max-height: 300px; border-radius: 8px; cursor: pointer; border: 1px solid rgba(255,255,255,0.3);" onclick="window.open('${att.url}', '_blank')">
                    </div>`;
                } else {
                    const fileSize = att.size ? formatFileSize(att.size) : '';
                    const bgColor = isCurrentUser ? 'rgba(255,255,255,0.2)' : '#f5f5f5';
                    const textColor = isCurrentUser ? 'rgba(255,255,255,0.9)' : '#666';
                    attachmentsHtml += `<div style="margin-top: 8px; padding: 8px; background: ${bgColor}; border-radius: 8px; display: flex; align-items: center; gap: 8px; max-width: 300px; cursor: pointer;" onclick="window.open('${att.url}', '_blank')">
                        <i class="fa fa-file" style="font-size: 24px; color: ${textColor};"></i>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 600; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: ${textColor};">${escapeHtml(att.name)}</div>
                            ${fileSize ? `<div style="font-size: 10px; color: ${textColor};">${fileSize}</div>` : ''}
                        </div>
                        <i class="fa fa-download" style="color: ${textColor};"></i>
                    </div>`;
                }
            });
        }
        
        // Hiển thị tên admin bên trong tin nhắn nếu là tin nhắn từ admin
        let adminNameHtml = '';
        if (isAdminMessage && message.admin) {
            const adminName = message.admin.name || message.admin.email || 'Admin';
            adminNameHtml = `<div style="font-size: 12px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">
                ${escapeHtml(adminName)}
            </div>`;
        }
        
        const messageHtml = `
            <div class="message-item ${messageClass}" style="margin-bottom: 15px;">
                <div class="message-content" style="display: flex; ${messageAlignment};">
                    <div style="max-width: 70%; ${messageBg} padding: 10px 15px; border-radius: 10px;">
                        ${adminNameHtml}
                        ${message.message ? `<div style="white-space: pre-wrap; word-wrap: break-word;">${escapeHtml(message.message)}</div>` : ''}
                        ${attachmentsHtml}
                        <div style="font-size: 11px; margin-top: 5px; opacity: 0.7;">
                            ${formattedDate}
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        container.append(messageHtml);
    });
    
    $('#message-count').text(ct('messages_count', ':count messages').replace(':count', messages.length));
    
    // Use smooth scroll and only scroll if near bottom
    scrollToBottom(true);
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

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function sendMessage(event) {
    event.preventDefault();
    
    const messageInput = $('#message-input');
    const message = messageInput.val().trim();
    
    // Allow sending if there's a message OR attachments
    if (!message && chatAttachments.length === 0) {
        console.warn('Message and attachments are empty');
        return;
    }
    
    console.log('Sending message:', {
        production_id: currentProductionId,
        group: currentGroup,
        message: message,
        session_id: currentSessionId,
        attachments: chatAttachments
    });
    
    const sendBtn = $('#send-btn');
    sendBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
    
    // Prepare data with attachments
    const data = {
        _token: '{{ csrf_token() }}',
        production_id: currentProductionId,
        message: message || '',
        group: currentGroup
    };
    
    // Add attachments if any
    if (chatAttachments.length > 0) {
        data.attachments = chatAttachments;
    }
    
    $.ajax({
        url: '{{ route("admin-chat.send-to-distribution") }}',
        method: 'POST',
        data: data,
        success: function(response) {
            console.log('Message sent successfully - Full response:', response);
            if (response && response.success) {
                messageInput.val('');
                
                // Clear attachments
                chatAttachments = [];
                $('#chat-attachments-list').empty();
                $('#chat-attachments-preview').hide();
                
                console.log('Message sent successfully, session_id from response:', response.session_id || response.data?.session_id);
                console.log('Current session_id:', currentSessionId);
                
                // Verify session_id matches
                if (response.session_id && response.session_id !== currentSessionId) {
                    console.warn('Session ID mismatch! Expected:', currentSessionId, 'Got:', response.session_id);
                    currentSessionId = response.session_id; // Update to match
                }
                
                // Reload messages after a short delay to show the new message
                setTimeout(function() {
                    loadMessages();
                }, 300);
            } else {
                console.error('Send message failed:', response);
                const errorMsg = response && response.message ? response.message : ct('err_send_message', 'Error sending message.');
                alert(errorMsg);
            }
        },
        error: function(xhr) {
            console.error('Error sending message:', xhr);
            if (xhr.responseJSON) {
                console.error('Error details:', xhr.responseJSON);
                alert(xhr.responseJSON.message || ct('err_send_message_retry', 'An error occurred while sending the message. Please try again.'));
            } else {
                alert(ct('err_send_message_retry', 'An error occurred while sending the message. Please try again.'));
            }
        },
        complete: function() {
            sendBtn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i>');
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

// Emoji picker functions
let isEmojiPickerOpen = false;

function toggleEmojiPicker() {
    const picker = document.getElementById('chat-emoji-picker');
    if (picker) {
        isEmojiPickerOpen = !isEmojiPickerOpen;
        picker.style.display = isEmojiPickerOpen ? 'block' : 'none';
    }
}

function insertEmoji(emoji) {
    const input = document.getElementById('message-input');
    if (input) {
        const cursorPos = input.selectionStart || input.value.length;
        const textBefore = input.value.substring(0, cursorPos);
        const textAfter = input.value.substring(cursorPos);
        input.value = textBefore + emoji + textAfter;
        input.focus();
        input.setSelectionRange(cursorPos + emoji.length, cursorPos + emoji.length);
    }
    // Close emoji picker
    toggleEmojiPicker();
}

// Close emoji picker when clicking outside
$(document).on('click', function(e) {
    if (!$(e.target).closest('#chat-emoji-picker, #emoji-btn').length) {
        const picker = document.getElementById('chat-emoji-picker');
        if (picker && isEmojiPickerOpen) {
            picker.style.display = 'none';
            isEmojiPickerOpen = false;
        }
    }
});

// File upload functions
let chatAttachments = [];

function handleFileSelect(event) {
    const files = event.target.files;
    if (!files || files.length === 0) return;
    
    Array.from(files).forEach(file => {
        // Validate file size (10MB max)
        if (file.size > 10 * 1024 * 1024) {
            alert(ct('err_file_too_large', 'File ":name" exceeds 10MB. Please choose a smaller file.').replace(':name', file.name));
            return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 
                             'application/pdf', 'application/msword', 
                             'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                             'application/vnd.ms-excel',
                             'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                             'text/plain'];
        if (!allowedTypes.includes(file.type)) {
            alert(ct('err_file_invalid_type', 'File ":name" has invalid format. Allowed: jpg, png, gif, webp, pdf, doc, docx, xls, xlsx, txt.').replace(':name', file.name));
            return;
        }
        
        // Upload file
        uploadFile(file);
    });
    
    // Reset input
    event.target.value = '';
}

function uploadFile(file) {
    const formData = new FormData();
    formData.append('file', file);
    
    // Show preview
    const previewId = 'preview_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    addAttachmentPreview(file, previewId);
    
    $.ajax({
        url: '{{ route("admin-chat.upload-attachment") }}',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                // Update preview with server data
                chatAttachments.push(response.data);
                updateAttachmentPreview(previewId, response.data);
            } else {
                // Remove preview on error
                removeAttachmentPreview(previewId);
                alert(ct('err_upload_file', 'File upload error:') + ' ' + (response.message || ct('err_upload_file_generic', 'An error occurred while uploading file.')));
            }
        },
        error: function(xhr, status, error) {
            console.error('Error uploading file:', error);
            removeAttachmentPreview(previewId);
            alert(ct('err_upload_file_generic', 'An error occurred while uploading file.'));
        }
    });
}

function addAttachmentPreview(file, previewId) {
    const preview = $('#chat-attachments-preview');
    const list = $('#chat-attachments-list');
    
    let icon = 'fa-file';
    if (file.type.startsWith('image/')) {
        icon = 'fa-file-image-o';
    } else if (file.type === 'application/pdf') {
        icon = 'fa-file-pdf-o';
    } else if (file.type.includes('word')) {
        icon = 'fa-file-word-o';
    } else if (file.type.includes('excel') || file.type.includes('spreadsheet')) {
        icon = 'fa-file-excel-o';
    }
    
    const previewHtml = `
        <div id="${previewId}" class="attachment-preview" style="position: relative; display: inline-block; padding: 8px 12px; background: white; border: 1px solid #ddd; border-radius: 4px; margin-right: 8px;">
            <i class="fa ${icon}" style="margin-right: 5px;"></i>
            <span class="filename">${escapeHtml(file.name)}</span>
            <span class="upload-status" style="margin-left: 5px; color: #999;">
                <i class="fa fa-spinner fa-spin"></i>
            </span>
        </div>
    `;
    
    list.append(previewHtml);
    preview.show();
}

function updateAttachmentPreview(previewId, data) {
    const preview = $(`#${previewId}`);
    if (preview.length) {
        preview.find('.upload-status').html('<i class="fa fa-check" style="color: #28a745;"></i>');
        preview.attr('data-attachment-id', data.id || data.url);
    }
}

function removeAttachmentPreview(previewId) {
    const preview = $(`#${previewId}`);
    if (preview.length) {
        preview.fadeOut(200, function() {
            $(this).remove();
            
            // Hide preview area if no more attachments
            if ($('#chat-attachments-list .attachment-preview').length === 0) {
                $('#chat-attachments-preview').hide();
            }
        });
    }
    
    // Remove from attachments array
    chatAttachments = chatAttachments.filter(a => {
        const attachmentId = preview.attr('data-attachment-id');
        return (a.id || a.url) !== attachmentId;
    });
}

// Add remove button functionality to attachments
$(document).on('click', '.attachment-preview', function() {
    if (confirm(ct('confirm_remove_attachment', 'Remove this attachment?'))) {
        const previewId = $(this).attr('id');
        removeAttachmentPreview(previewId);
    }
});

// Hover styles for action buttons
$(document).on('mouseenter', '.action-btn', function() {
    $(this).css('color', '#0D0C55');
});
$(document).on('mouseleave', '.action-btn', function() {
    $(this).css('color', '#666');
});
</script>
@endpush

@endsection







