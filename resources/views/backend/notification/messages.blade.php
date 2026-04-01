@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

@php
    $chatMessagesCount = $chatMessages->count();
    $messageNotificationsCount = count($messageNotifications);
    $totalCount = $chatMessagesCount + $messageNotificationsCount;
    $chatUnreadCount = $chatMessages->where('unread_count', '>', 0)->count();
@endphp

<div class="row mt20">
    <!-- Chat Messages Section -->
    <div class="col-lg-6">
        <div class="ibox float-e-margins">
            <div class="ibox-title" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
                <div class="uk-flex uk-flex-middle uk-flex-space-between" style="flex-wrap: wrap; gap: 10px;">
                    <div class="uk-flex uk-flex-middle" style="gap: 10px;">
                        <h5 style="margin: 0; color: white;">
                            <i class="fa fa-comments"></i> Tin nhắn Chat
                        </h5>
                        @if($chatMessagesCount > 0)
                            <div style="display: flex; gap: 6px;">
                                @if($chatUnreadCount > 0)
                                <span class="label label-danger">{{ $chatUnreadCount }} mới</span>
                                @endif
                                <span class="label" style="background: rgba(255,255,255,0.3);">{{ $chatMessagesCount }} tổng</span>
                            </div>
                        @endif
                    </div>
                    
                    <div class="uk-flex uk-flex-middle" style="gap: 8px;">
                        <div class="chat-search-wrapper">
                            <i class="fa fa-search"></i>
                            <input type="text" 
                                   class="chat-search-input" 
                                   id="chat-search"
                                   placeholder="Tìm kiếm chat...">
                            <button class="search-clear-btn" id="clear-chat-search" style="display: none;">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="ibox-content" style="padding: 0; min-height: 400px; max-height: 600px; overflow-y: auto;">
                <div id="chat-messages-list">
                    @forelse($chatMessages as $chat)
                        <div class="message-item {{ $chat->unread_count > 0 ? 'unread' : '' }}" 
                             data-url="{{ route('admin-chat.index') }}"
                             data-type="chat"
                             data-search="{{ strtolower(($chat->customer_name ?: 'Khách hàng') . ' ' . ($chat->customer_email ?: '')) }}">
                            
                            <div class="message-avatar">
                                <div class="avatar-circle chat-avatar">
                                    <i class="fa fa-user"></i>
                                </div>
                                @if($chat->unread_count > 0)
                                <span class="unread-badge-small">{{ $chat->unread_count }}</span>
                                @endif
                            </div>
                            
                            <div class="message-content">
                                <div class="message-header">
                                    <h4 class="message-sender">
                                        {{ $chat->customer_name ?: 'Khách hàng' }}
                                        @if($chat->unread_count > 0)
                                        <span class="label label-primary label-sm">Mới</span>
                                        @endif
                                    </h4>
                                    <span class="message-time">
                                        <i class="fa fa-clock-o"></i>
                                        {{ \Carbon\Carbon::parse($chat->last_message_at)->diffForHumans() }}
                                    </span>
                                </div>
                                <p class="message-preview">
                                    <i class="fa fa-envelope-o"></i> {{ $chat->customer_email ?: 'Không có email' }}
                                </p>
                            </div>
                            
                            <div class="message-actions">
                                <a href="{{ route('admin-chat.index') }}" 
                                   class="btn btn-primary btn-xs"
                                   title="Trả lời">
                                    <i class="fa fa-reply"></i> Trả lời
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="message-empty">
                            <i class="fa fa-comments-o" style="font-size: 48px; color: #d1dade; margin-bottom: 12px;"></i>
                            <h4 style="color: #676a6c; margin-bottom: 5px; font-size: 16px;">Chưa có tin nhắn chat</h4>
                            <p style="color: #a7a7a7; margin: 0; font-size: 13px;">Hiện tại không có tin nhắn chat nào từ khách hàng.</p>
                        </div>
                    @endforelse
                </div>
            </div>
            
            @if($chatMessagesCount > 0)
            <div class="ibox-footer">
                <a href="{{ route('admin-chat.index') }}" class="btn btn-block btn-white">
                    <i class="fa fa-comments"></i> Mở trang chat đầy đủ
                </a>
            </div>
            @endif
        </div>
    </div>
    
    <!-- Contact/Email Messages Section -->
    <div class="col-lg-6">
        <div class="ibox float-e-margins">
            <div class="ibox-title" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; border: none;">
                <div class="uk-flex uk-flex-middle uk-flex-space-between" style="flex-wrap: wrap; gap: 10px;">
                    <div class="uk-flex uk-flex-middle" style="gap: 10px;">
                        <h5 style="margin: 0; color: white;">
                            <i class="fa fa-envelope"></i> Liên hệ & Email
                        </h5>
                        @if($messageNotificationsCount > 0)
                            <span class="label" style="background: rgba(255,255,255,0.3);">{{ $messageNotificationsCount }} tin nhắn</span>
                        @endif
                    </div>
                    
                    <div class="uk-flex uk-flex-middle" style="gap: 8px;">
                        <div class="email-search-wrapper">
                            <i class="fa fa-search"></i>
                            <input type="text" 
                                   class="email-search-input" 
                                   id="email-search"
                                   placeholder="Tìm kiếm liên hệ...">
                            <button class="search-clear-btn" id="clear-email-search" style="display: none;">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="ibox-content" style="padding: 0; min-height: 400px; max-height: 600px; overflow-y: auto;">
                <div id="email-messages-list">
                    @forelse($messageNotifications as $notification)
                        @php
                            $isRead = $notification['is_read'] ?? false;
                        @endphp
                        
                        <div class="message-item {{ !$isRead ? 'unread' : '' }}" 
                             data-url="{{ $notification['url'] ?? '#' }}"
                             data-type="email"
                             data-search="{{ strtolower(($notification['title'] ?? '') . ' ' . ($notification['message'] ?? '')) }}">
                            
                            <div class="message-avatar">
                                @if(isset($notification['avatar']) && !empty($notification['avatar']))
                                    <img src="{{ $notification['avatar'] }}" 
                                         alt="Avatar"
                                         class="avatar-img"
                                         onerror="this.src='{{ asset('backend/img/profile_small.jpg') }}'">
                                @else
                                    <div class="avatar-circle email-avatar">
                                        <i class="fa fa-envelope"></i>
                                    </div>
                                @endif
                            </div>
                            
                            <div class="message-content">
                                <div class="message-header">
                                    <h4 class="message-sender">
                                        {{ $notification['title'] ?? 'Liên hệ mới' }}
                                        @if(!$isRead)
                                        <span class="label label-primary label-sm">Mới</span>
                                        @endif
                                    </h4>
                                    <span class="message-time">
                                        <i class="fa fa-clock-o"></i>
                                        {{ $notification['time'] ?? '' }}
                                    </span>
                                </div>
                                <p class="message-preview">{{ $notification['message'] ?? '' }}</p>
                            </div>
                            
                            <div class="message-actions">
                                @if(isset($notification['url']) && $notification['url'] !== '#')
                                    <a href="{{ $notification['url'] }}" 
                                       class="btn btn-info btn-xs"
                                       title="Xem chi tiết">
                                        <i class="fa fa-eye"></i> Xem
                                    </a>
                                @else
                                    <button class="btn btn-default btn-xs" disabled>
                                        <i class="fa fa-ban"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="message-empty">
                            <i class="fa fa-envelope-open-o" style="font-size: 48px; color: #d1dade; margin-bottom: 12px;"></i>
                            <h4 style="color: #676a6c; margin-bottom: 5px; font-size: 16px;">Chưa có liên hệ</h4>
                            <p style="color: #a7a7a7; margin: 0; font-size: 13px;">Hiện tại không có tin nhắn liên hệ hoặc email nào.</p>
                        </div>
                    @endforelse
                </div>
            </div>
            
            @if($messageNotificationsCount > 0)
            <div class="ibox-footer">
                <a href="{{ route('contact.index') }}" class="btn btn-block btn-white">
                    <i class="fa fa-envelope"></i> Xem tất cả liên hệ
                </a>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Quick Actions Bar -->
<div class="row">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-content" style="text-align: center; padding: 20px;">
                <div class="uk-flex uk-flex-center uk-flex-middle" style="gap: 15px; flex-wrap: wrap;">
                    <a href="{{ route('notification.notifications') }}" class="btn btn-primary">
                        <i class="fa fa-bell"></i> Xem thông báo hệ thống
                    </a>
                    <button type="button" class="btn btn-success" id="mark-all-read-btn">
                        <i class="fa fa-check-circle"></i> Đánh dấu tất cả đã đọc
                    </button>
                    <button type="button" class="btn btn-white" id="refresh-btn">
                        <i class="fa fa-refresh"></i> Làm mới
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="message-loading-overlay" class="loading-overlay-modern" style="display: none;">
    <div class="sk-spinner sk-spinner-wave">
        <div class="sk-rect1"></div>
        <div class="sk-rect2"></div>
        <div class="sk-rect3"></div>
        <div class="sk-rect4"></div>
        <div class="sk-rect5"></div>
    </div>
    <p style="color: white; margin-top: 20px; font-weight: 500;">Đang xử lý...</p>
</div>
@endsection

@push('scripts')
<script>
(function() {
    'use strict';

    const MessagesApp = {
        chatSearchTerm: '',
        emailSearchTerm: '',

        init: function() {
            this.initSearch();
            this.initActions();
            this.initItemClick();
        },

        initSearch: function() {
            const self = this;
            let chatSearchTimeout;
            let emailSearchTimeout;

            // Chat search
            $('#chat-search').on('input', function() {
                clearTimeout(chatSearchTimeout);
                const value = $(this).val().toLowerCase();
                
                chatSearchTimeout = setTimeout(() => {
                    self.chatSearchTerm = value;
                    self.filterItems('#chat-messages-list', value);
                    
                    if (value) {
                        $('#clear-chat-search').fadeIn(150);
                    } else {
                        $('#clear-chat-search').fadeOut(150);
                    }
                }, 300);
            });

            $('#clear-chat-search').on('click', function() {
                $('#chat-search').val('');
                self.chatSearchTerm = '';
                self.filterItems('#chat-messages-list', '');
                $(this).fadeOut(150);
            });

            // Email search
            $('#email-search').on('input', function() {
                clearTimeout(emailSearchTimeout);
                const value = $(this).val().toLowerCase();
                
                emailSearchTimeout = setTimeout(() => {
                    self.emailSearchTerm = value;
                    self.filterItems('#email-messages-list', value);
                    
                    if (value) {
                        $('#clear-email-search').fadeIn(150);
                    } else {
                        $('#clear-email-search').fadeOut(150);
                    }
                }, 300);
            });

            $('#clear-email-search').on('click', function() {
                $('#email-search').val('');
                self.emailSearchTerm = '';
                self.filterItems('#email-messages-list', '');
                $(this).fadeOut(150);
            });
        },

        filterItems: function(containerSelector, searchTerm) {
            const items = $(containerSelector).find('.message-item');
            let visibleCount = 0;

            if (!searchTerm) {
                items.fadeIn(200);
                return;
            }

            items.each(function() {
                const searchData = $(this).data('search') || '';
                if (searchData.includes(searchTerm)) {
                    $(this).fadeIn(200);
                    visibleCount++;
                } else {
                    $(this).fadeOut(200);
                }
            });

            // Show "no results" if needed
            const $container = $(containerSelector);
            const $noResults = $container.find('.no-results-msg');
            
            if (visibleCount === 0 && items.length > 0) {
                if ($noResults.length === 0) {
                    $container.append(`
                        <div class="no-results-msg message-empty">
                            <i class="fa fa-search" style="font-size: 48px; color: #d1dade; margin-bottom: 12px;"></i>
                            <h4 style="color: #676a6c; margin-bottom: 5px; font-size: 16px;">Không tìm thấy kết quả</h4>
                            <p style="color: #a7a7a7; margin: 0; font-size: 13px;">Thử tìm kiếm với từ khóa khác.</p>
                        </div>
                    `);
                }
                $container.find('.no-results-msg').fadeIn(200);
            } else {
                $noResults.fadeOut(200);
            }
        },

        initActions: function() {
            const self = this;

            $('#mark-all-read-btn').on('click', function(e) {
                e.preventDefault();
                
                Swal.fire({
                    title: 'Xác nhận',
                    text: 'Bạn có chắc chắn muốn đánh dấu tất cả tin nhắn đã đọc?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#1ab394',
                    cancelButtonColor: '#d33',
                    confirmButtonText: '<i class="fa fa-check"></i> Đồng ý',
                    cancelButtonText: '<i class="fa fa-times"></i> Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        self.markAllAsRead();
                    }
                });
            });

            $('#refresh-btn').on('click', function(e) {
                e.preventDefault();
                self.refresh();
            });
        },

        initItemClick: function() {
            $(document).on('click', '.message-item', function(e) {
                if (!$(e.target).closest('.message-actions').length) {
                    const url = $(this).data('url');
                    if (url && url !== '#') {
                        window.location.href = url;
                    }
                }
            });
        },

        markAllAsRead: function() {
            const self = this;
            self.showLoading();

            $.ajax({
                url: '{{ route("notification.mark-all-read") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    self.hideLoading();
                    if (response.success) {
                        toastr.success(response.message || 'Đã đánh dấu tất cả tin nhắn đã đọc');
                        setTimeout(() => window.location.reload(), 800);
                    } else {
                        toastr.error(response.message || 'Có lỗi xảy ra');
                    }
                },
                error: function(xhr) {
                    self.hideLoading();
                    toastr.error(xhr.responseJSON?.message || 'Có lỗi xảy ra khi cập nhật trạng thái');
                }
            });
        },

        showLoading: function() {
            $('#message-loading-overlay').fadeIn(200);
        },

        hideLoading: function() {
            $('#message-loading-overlay').fadeOut(200);
        },

        refresh: function() {
            this.showLoading();
            setTimeout(() => window.location.reload(), 400);
        }
    };

    // Initialize
    $(document).ready(function() {
        MessagesApp.init();
    });
})();
</script>
@endpush

@push('styles')
<style>
/* ============================================
   MESSAGES PAGE - INSPINIA STYLE
   ============================================ */

/* Search Boxes */
.chat-search-wrapper,
.email-search-wrapper {
    position: relative;
    width: 200px;
}

.chat-search-wrapper i.fa-search,
.email-search-wrapper i.fa-search {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.7);
    font-size: 12px;
    pointer-events: none;
}

.chat-search-input,
.email-search-input {
    width: 100%;
    padding: 5px 28px 5px 28px;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 3px;
    font-size: 12px;
    transition: all 0.3s ease;
    background: rgba(255,255,255,0.9);
    color: #676a6c;
}

.chat-search-input:focus,
.email-search-input:focus {
    outline: none;
    background: white;
    border-color: rgba(255,255,255,0.6);
}

.search-clear-btn {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    background: #e5e6e7;
    border: none;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #676a6c;
    font-size: 9px;
    transition: all 0.2s ease;
    padding: 0;
}

.search-clear-btn:hover {
    background: #d1dade;
}

/* Message Item */
.message-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px 20px;
    border-bottom: 1px solid #e7eaec;
    transition: all 0.2s ease;
    cursor: pointer;
    background: white;
    position: relative;
}

.message-item:last-child {
    border-bottom: none;
}

.message-item:hover {
    background: #f9f9f9;
}

.message-item.unread {
    background: #f3f9f8;
    border-left: 3px solid #1ab394;
}

.message-item.unread:hover {
    background: #e8f5f2;
}

/* Avatar */
.message-avatar {
    flex-shrink: 0;
    width: 42px;
    height: 42px;
    position: relative;
}

.avatar-circle {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.chat-avatar {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.email-avatar {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
}

.avatar-img {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    object-fit: cover;
    border: 1px solid #e7eaec;
}

.unread-badge-small {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ed5565;
    color: white;
    font-size: 10px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

/* Content */
.message-content {
    flex: 1;
    min-width: 0;
}

.message-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 4px;
}

.message-sender {
    font-size: 14px;
    font-weight: 600;
    color: #676a6c;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.message-time {
    font-size: 11px;
    color: #a7a7a7;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 3px;
}

.message-preview {
    font-size: 13px;
    color: #676a6c;
    margin: 0;
    line-height: 1.4;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.message-preview i {
    color: #a7a7a7;
    margin-right: 4px;
}

/* Actions */
.message-actions {
    flex-shrink: 0;
    display: flex;
    align-items: center;
}

/* Empty State */
.message-empty {
    text-align: center;
    padding: 60px 20px;
}

/* Footer */
.ibox-footer {
    padding: 12px 15px;
    background-color: #f3f3f4;
    border-top: 1px solid #e7eaec;
}

.ibox-footer .btn {
    font-size: 13px;
    font-weight: 500;
}

/* Loading Overlay - INSPINIA Style */
.loading-overlay-modern {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

/* INSPINIA Spinner */
.sk-spinner-wave.sk-spinner {
    width: 50px;
    height: 40px;
    text-align: center;
    font-size: 10px;
}

.sk-spinner-wave div {
    background-color: #1ab394;
    height: 100%;
    width: 6px;
    display: inline-block;
    animation: sk-waveStretchDelay 1.2s infinite ease-in-out;
}

.sk-spinner-wave .sk-rect2 {
    animation-delay: -1.1s;
}

.sk-spinner-wave .sk-rect3 {
    animation-delay: -1s;
}

.sk-spinner-wave .sk-rect4 {
    animation-delay: -0.9s;
}

.sk-spinner-wave .sk-rect5 {
    animation-delay: -0.8s;
}

@keyframes sk-waveStretchDelay {
    0%, 40%, 100% {
        transform: scaleY(0.4);
    }
    20% {
        transform: scaleY(1);
    }
}

/* Responsive */
@media (max-width: 991px) {
    .col-lg-6 {
        margin-bottom: 20px;
    }
    
    .chat-search-wrapper,
    .email-search-wrapper {
        width: 160px;
    }
}

@media (max-width: 768px) {
    .ibox-title .uk-flex {
        flex-direction: column;
        align-items: stretch !important;
    }
    
    .chat-search-wrapper,
    .email-search-wrapper {
        width: 100%;
    }
    
    .message-item {
        padding: 12px 15px;
        gap: 10px;
    }
    
    .message-avatar {
        width: 36px;
        height: 36px;
    }
    
    .avatar-circle,
    .avatar-img {
        width: 36px;
        height: 36px;
        font-size: 16px;
    }
    
    .message-sender {
        font-size: 13px;
    }
    
    .message-preview {
        font-size: 12px;
    }
}

@media (max-width: 480px) {
    .message-item {
        flex-wrap: wrap;
    }
    
    .message-actions {
        width: 100%;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #e7eaec;
    }
    
    .message-actions .btn {
        width: 100%;
    }
}
</style>
@endpush
