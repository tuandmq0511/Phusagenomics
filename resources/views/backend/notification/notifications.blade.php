@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

@php
    $systemNotificationsCount = count($systemNotifications);
    $unreadCount = count(array_filter($systemNotifications, fn($n) => !($n['is_read'] ?? false)));
    $readCount = $systemNotificationsCount - $unreadCount;
@endphp

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <div class="uk-flex uk-flex-middle uk-flex-space-between" style="flex-wrap: wrap; gap: 15px;">
                    <div class="uk-flex uk-flex-middle" style="gap: 15px;">
                        <h5 style="margin: 0;"><i class="fa fa-bell"></i> Thông báo hệ thống</h5>
                        @if($systemNotificationsCount > 0)
                            <div style="display: flex; gap: 8px;">
                                @if($unreadCount > 0)
                                <span class="label label-primary">{{ $unreadCount }} chưa đọc</span>
                                @endif
                                <span class="label label-default">{{ $systemNotificationsCount }} tổng</span>
                            </div>
                        @endif
                    </div>
                    
                    <div class="uk-flex uk-flex-middle" style="gap: 10px; flex-wrap: wrap;">
                        <!-- Search Box -->
                        <div class="notification-search-wrapper">
                            <i class="fa fa-search"></i>
                            <input type="text" 
                                   class="notification-search-input" 
                                   id="notification-search"
                                   placeholder="Tìm kiếm thông báo...">
                            <button class="search-clear-btn" id="clear-search" style="display: none;">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                        
                        <!-- Action Buttons -->
                        @if($systemNotificationsCount > 0)
                        <button type="button" class="btn btn-primary btn-sm" id="mark-all-read-btn">
                            <i class="fa fa-check-circle"></i> Đánh dấu tất cả đã đọc
                        </button>
                        @endif
                        <button type="button" class="btn btn-white btn-sm" id="refresh-notifications-btn">
                            <i class="fa fa-refresh"></i> Làm mới
                        </button>
                        <a href="{{ route('notification.messages') }}" class="btn btn-info btn-sm">
                            <i class="fa fa-envelope"></i> Tin nhắn
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="ibox-content" style="padding: 0;">
                <!-- Filter Tabs -->
                @if($systemNotificationsCount > 0)
                <div class="notification-filter-tabs">
                    <button class="filter-tab active" data-filter="all">
                        <i class="fa fa-th-list"></i> Tất cả ({{ $systemNotificationsCount }})
                    </button>
                    @if($unreadCount > 0)
                    <button class="filter-tab" data-filter="unread">
                        <i class="fa fa-circle text-primary"></i> Chưa đọc ({{ $unreadCount }})
                    </button>
                    @endif
                    @if($readCount > 0)
                    <button class="filter-tab" data-filter="read">
                        <i class="fa fa-check text-success"></i> Đã đọc ({{ $readCount }})
                    </button>
                    @endif
                </div>
                @endif
                
                <!-- Notifications List -->
                <div class="notification-list-container" id="notifications-container">
                    @forelse($systemNotifications as $notification)
                        @php
                            $isRead = $notification['is_read'] ?? false;
                            $notifType = $notification['type'] ?? 'default';
                            $typeIcons = [
                                'order' => 'fa-shopping-cart',
                                'booking' => 'fa-calendar',
                                'accumulated_fund_deposit' => 'fa-money',
                                'review' => 'fa-star',
                                'overdue_production_order' => 'fa-exclamation-triangle',
                                'contact' => 'fa-envelope',
                            ];
                            $typeColors = [
                                'order' => '#1ab394',
                                'booking' => '#1c84c6',
                                'accumulated_fund_deposit' => '#f8ac59',
                                'review' => '#ed5565',
                                'overdue_production_order' => '#ed5565',
                                'contact' => '#23c6c8',
                            ];
                            $icon = $typeIcons[$notifType] ?? 'fa-bell';
                            $color = $typeColors[$notifType] ?? '#1ab394';
                        @endphp
                        
                        <div class="notification-item {{ $isRead ? 'read' : 'unread' }}" 
                             data-notification-id="{{ $notification['id'] ?? '' }}"
                             data-notification-type="{{ $notifType }}"
                             data-read="{{ $isRead ? 'true' : 'false' }}"
                             data-search="{{ strtolower(($notification['title'] ?? '') . ' ' . ($notification['message'] ?? '')) }}">
                            
                            <!-- Icon Badge -->
                            <div class="notification-icon" style="background: {{ $color }};">
                                <i class="fa {{ $icon }}"></i>
                            </div>
                            
                            <!-- Content -->
                            <div class="notification-content">
                                <div class="notification-header">
                                    <h4 class="notification-title">
                                        {{ $notification['title'] ?? 'Thông báo' }}
                                        @if(!$isRead)
                                        <span class="label label-primary label-sm">Mới</span>
                                        @endif
                                    </h4>
                                    <span class="notification-time">
                                        <i class="fa fa-clock-o"></i> {{ $notification['time'] ?? '' }}
                                    </span>
                                </div>
                                <p class="notification-message">{{ $notification['message'] ?? '' }}</p>
                                
                                @if(isset($notification['avatar']) && !empty($notification['avatar']))
                                <div class="notification-avatar-small">
                                    <img src="{{ $notification['avatar'] }}" 
                                         alt="Avatar"
                                         onerror="this.src='{{ asset('backend/img/profile_small.jpg') }}'">
                                </div>
                                @endif
                            </div>
                            
                            <!-- Actions -->
                            <div class="notification-actions">
                                @if(isset($notification['url']) && $notification['url'] !== '#')
                                    <a href="{{ $notification['url'] }}" 
                                       class="btn btn-primary btn-xs"
                                       title="Xem chi tiết">
                                        <i class="fa fa-eye"></i> Xem
                                    </a>
                                @endif
                                
                                @if(!$isRead)
                                    <button class="btn btn-success btn-xs btn-mark-read"
                                            data-notification-type="{{ $notifType }}"
                                            data-notification-id="{{ $notification['id'] ?? '' }}"
                                            title="Đánh dấu đã đọc">
                                        <i class="fa fa-check"></i>
                                    </button>
                                @else
                                    <span class="text-muted" style="font-size: 11px;">
                                        <i class="fa fa-check-circle text-success"></i> Đã đọc
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="notification-empty">
                            <i class="fa fa-bell-slash-o" style="font-size: 64px; color: #d1dade; margin-bottom: 15px;"></i>
                            <h4 style="color: #676a6c; margin-bottom: 5px;">Chưa có thông báo</h4>
                            <p style="color: #a7a7a7; margin: 0;">Hiện tại không có thông báo hệ thống nào.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="notification-loading-overlay" class="loading-overlay-modern" style="display: none;">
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

    const NotificationApp = {
        currentFilter: 'all',
        searchTerm: '',

        init: function() {
            this.initSearch();
            this.initFilter();
            this.initActions();
            this.initItemClick();
        },

        initSearch: function() {
            const self = this;
            let searchTimeout;

            $('#notification-search').on('input', function() {
                clearTimeout(searchTimeout);
                const value = $(this).val().toLowerCase();
                
                searchTimeout = setTimeout(() => {
                    self.searchTerm = value;
                    self.applyFilters();
                    
                    if (value) {
                        $('#clear-search').fadeIn(150);
                    } else {
                        $('#clear-search').fadeOut(150);
                    }
                }, 300);
            });

            $('#clear-search').on('click', function() {
                $('#notification-search').val('');
                self.searchTerm = '';
                self.applyFilters();
                $(this).fadeOut(150);
            });
        },

        initFilter: function() {
            const self = this;
            
            $('.filter-tab').on('click', function() {
                $('.filter-tab').removeClass('active');
                $(this).addClass('active');
                self.currentFilter = $(this).data('filter');
                self.applyFilters();
            });
        },

        applyFilters: function() {
            const items = $('.notification-item');
            let visibleCount = 0;

            items.each(function() {
                const $item = $(this);
                const isRead = $item.data('read') === 'true' || $item.data('read') === true;
                const searchData = $item.data('search') || '';
                
                let showByFilter = true;
                let showBySearch = true;

                // Apply filter
                if (this.currentFilter === 'unread' && isRead) {
                    showByFilter = false;
                } else if (this.currentFilter === 'read' && !isRead) {
                    showByFilter = false;
                }

                // Apply search
                if (this.searchTerm && !searchData.includes(this.searchTerm)) {
                    showBySearch = false;
                }

                if (showByFilter && showBySearch) {
                    $item.fadeIn(200);
                    visibleCount++;
                } else {
                    $item.fadeOut(200);
                }
            }.bind(this));

            // Show "no results" message if needed
            if (visibleCount === 0 && items.length > 0) {
                if (!$('#no-results-msg').length) {
                    $('#notifications-container').append(`
                        <div id="no-results-msg" class="notification-empty" style="display: none;">
                            <i class="fa fa-search" style="font-size: 64px; color: #d1dade; margin-bottom: 15px;"></i>
                            <h4 style="color: #676a6c; margin-bottom: 5px;">Không tìm thấy kết quả</h4>
                            <p style="color: #a7a7a7; margin: 0;">Thử tìm kiếm với từ khóa khác.</p>
                        </div>
                    `);
                }
                $('#no-results-msg').fadeIn(200);
            } else {
                $('#no-results-msg').fadeOut(200);
            }
        },

        initActions: function() {
            const self = this;

            // Mark all as read
            $('#mark-all-read-btn').on('click', function(e) {
                e.preventDefault();
                
                Swal.fire({
                    title: 'Xác nhận',
                    text: 'Bạn có chắc chắn muốn đánh dấu tất cả thông báo đã đọc?',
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

            // Mark individual as read
            $(document).on('click', '.btn-mark-read', function(e) {
                e.stopPropagation();
                const type = $(this).data('notification-type');
                const id = $(this).data('notification-id');
                self.markAsRead(type, id, $(this));
            });

            // Refresh
            $('#refresh-notifications-btn').on('click', function(e) {
                e.preventDefault();
                self.refresh();
            });
        },

        initItemClick: function() {
            $(document).on('click', '.notification-item', function(e) {
                if (!$(e.target).closest('.notification-actions, .btn-mark-read').length) {
                    const url = $(this).find('.notification-actions a').attr('href');
                    if (url) {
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
                        toastr.success(response.message || 'Đã đánh dấu tất cả thông báo đã đọc');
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

        markAsRead: function(type, id, $button) {
            const self = this;
            const $item = $button.closest('.notification-item');

            $.ajax({
                url: '{{ route("notification.mark-read") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    type: type,
                    id: id
                },
                success: function(response) {
                    if (response.success) {
                        $item.removeClass('unread').addClass('read');
                        $item.data('read', 'true');
                        $item.find('.label-primary').fadeOut(200);
                        $button.replaceWith('<span class="text-muted" style="font-size: 11px;"><i class="fa fa-check-circle text-success"></i> {{ __('messages.notification.read') }}</span>');
                        toastr.success('{{ __('messages.notification.marked_read') }}');
                        
                        // Update badge count
                        setTimeout(() => {
                            self.updateBadgeCount();
                        }, 300);
                    } else {
                        toastr.error(response.message || '{{ __('messages.error.request_fail') }}');
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || '{{ __('messages.error.request_fail') }}');
                }
            });
        },

        updateBadgeCount: function() {
            const unreadCount = $('.notification-item.unread').length;
            const $unreadBadge = $('.ibox-title .label-primary');
            
            if (unreadCount > 0) {
                $unreadBadge.text(unreadCount + ' chưa đọc');
            } else {
                $unreadBadge.fadeOut(200);
            }
        },

        showLoading: function() {
            $('#notification-loading-overlay').fadeIn(200);
        },

        hideLoading: function() {
            $('#notification-loading-overlay').fadeOut(200);
        },

        refresh: function() {
            this.showLoading();
            setTimeout(() => window.location.reload(), 400);
        }
    };

    // Initialize
    $(document).ready(function() {
        NotificationApp.init();
    });
})();
</script>
@endpush

@push('styles')
<style>
/* ============================================
   NOTIFICATION PAGE - INSPINIA STYLE
   ============================================ */

/* Search Box */
.notification-search-wrapper {
    position: relative;
    width: 250px;
}

.notification-search-wrapper i.fa-search {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #a7a7a7;
    font-size: 13px;
    pointer-events: none;
}

.notification-search-input {
    width: 100%;
    padding: 6px 32px 6px 32px;
    border: 1px solid #e5e6e7;
    border-radius: 3px;
    font-size: 13px;
    transition: all 0.3s ease;
    background: white;
}

.notification-search-input:focus {
    outline: none;
    border-color: #1ab394;
    box-shadow: 0 0 0 2px rgba(26, 179, 148, 0.1);
}

.search-clear-btn {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: #e5e6e7;
    border: none;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #676a6c;
    font-size: 10px;
    transition: all 0.2s ease;
    padding: 0;
}

.search-clear-btn:hover {
    background: #d1dade;
    color: #1ab394;
}

/* Filter Tabs */
.notification-filter-tabs {
    display: flex;
    gap: 0;
    border-bottom: 1px solid #e7eaec;
    background: #f3f3f4;
    padding: 0 20px;
}

.filter-tab {
    padding: 12px 20px;
    border: none;
    background: transparent;
    color: #676a6c;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 6px;
}

.filter-tab:hover {
    background: #e7eaec;
    color: #1ab394;
}

.filter-tab.active {
    background: white;
    color: #1ab394;
    border-bottom-color: #1ab394;
}

.filter-tab i {
    font-size: 12px;
}

/* Notifications Container */
.notification-list-container {
    min-height: 200px;
}

/* Notification Item */
.notification-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    border-bottom: 1px solid #e7eaec;
    transition: all 0.2s ease;
    cursor: pointer;
    background: white;
    position: relative;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-item:hover {
    background: #f9f9f9;
}

.notification-item.unread {
    background: #f3f9f8;
    border-left: 3px solid #1ab394;
}

.notification-item.unread:hover {
    background: #e8f5f2;
}

.notification-item.read {
    opacity: 0.85;
}

/* Icon Badge */
.notification-icon {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}

/* Content */
.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 6px;
}

.notification-title {
    font-size: 14px;
    font-weight: 600;
    color: #676a6c;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.notification-time {
    font-size: 11px;
    color: #a7a7a7;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 4px;
}

.notification-message {
    font-size: 13px;
    color: #676a6c;
    margin: 0;
    line-height: 1.5;
    word-break: break-word;
}

.notification-avatar-small {
    margin-top: 8px;
}

.notification-avatar-small img {
    width: 32px;
    height: 32px;
    border-radius: 4px;
    object-fit: cover;
    border: 1px solid #e7eaec;
}

/* Actions */
.notification-actions {
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: flex-end;
}

.notification-actions .btn {
    min-width: 70px;
}

/* Empty State */
.notification-empty {
    text-align: center;
    padding: 80px 20px;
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
@media (max-width: 768px) {
    .ibox-title .uk-flex {
        flex-direction: column;
        align-items: stretch !important;
    }
    
    .notification-search-wrapper {
        width: 100%;
    }
    
    .notification-filter-tabs {
        overflow-x: auto;
        padding: 0 10px;
    }
    
    .filter-tab {
        padding: 10px 15px;
        font-size: 12px;
        white-space: nowrap;
    }
    
    .notification-item {
        padding: 15px;
        gap: 12px;
    }
    
    .notification-icon {
        width: 36px;
        height: 36px;
        font-size: 16px;
    }
    
    .notification-actions {
        flex-direction: row;
        width: 100%;
    }
    
    .notification-actions .btn {
        flex: 1;
        min-width: auto;
    }
}

@media (max-width: 480px) {
    .notification-item {
        flex-wrap: wrap;
    }
    
    .notification-actions {
        width: 100%;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #e7eaec;
    }
}
</style>
@endpush
