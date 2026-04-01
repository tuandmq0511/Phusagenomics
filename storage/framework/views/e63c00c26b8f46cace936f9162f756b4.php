<!-- Mainly scripts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="backend/js/bootstrap.min.js"></script>
<script src="backend/js/plugins/metisMenu/jquery.metisMenu.js"></script>
<script src="backend/js/plugins/slimscroll/jquery.slimscroll.min.js"></script>
<script src="backend/plugins/jquery-ui.js"></script>



<script src="backend/js/inspinia.js"></script>

<!-- jQuery UI -->
<script src="backend/js/plugins/toastr/toastr.min.js"></script>
<?php if(isset($config['js']) && is_array($config['js'])): ?>
    <?php $__currentLoopData = $config['js']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo '<script src="'.$val.'"></script>'; ?>

    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>

<script src="backend/library/library.js"></script>

<script>
    // Script for handling group deletion in booking list
    $(document).ready(function() {
        // Use event delegation for a more robust click handling
        $(document).on('click', '.delete-group-btn', function (e) {
            e.preventDefault();
            
            let url = $(this).data('url');
            let ids = $(this).data('ids');

            if (!url || !ids) {
                alert(<?php echo json_encode(__('messages.error.not_found'), 15, 512) ?>);
                return;
            }
            
            // --- TEMPORARY DEBUGGING WITH confirm() ---
            const userConfirmed = confirm(<?php echo json_encode(__('lab.backend.booking.confirm_cancel_group'), 15, 512) ?>);

            if (userConfirmed) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _token: '<?php echo e(csrf_token()); ?>',
                        ids: ids
                    },
                    success: function(response) {
                        alert(<?php echo json_encode(__('messages.success.delete'), 15, 512) ?>);
                        location.reload();
                    },
                    error: function(xhr) {
                        alert(<?php echo json_encode(__('messages.error.request_fail'), 15, 512) ?>);
                    }
                });
            }
        });
    });

    // Script for handling status update in booking detail page
    function updateStatus(bookingId, status) {
        let statusText = '';
        switch(status) {
            case 'paid': statusText = 'Đã thanh toán'; break;
            case 'cancelled': statusText = 'Hủy bỏ'; break;
            default: statusText = status;
        }

        // --- TEMPORARY DEBUGGING WITH confirm() ---
        const userConfirmedUpdate = confirm("Bạn có chắc chắn muốn cập nhật trạng thái thành '" + statusText + "' không?");

        if (userConfirmedUpdate) {
            const form = document.getElementById('statusUpdateForm');
            if (form) {
                form.action = '/booking-slot/' + bookingId + '/update-status';
                const statusInput = document.getElementById('statusInput');
                if (statusInput) {
                    statusInput.value = status;
                }
                form.submit();
            }
        }
    }

    // Admin Search Functionality
    $(document).ready(function() {
        let searchTimeout;
        const searchInput = $('#top-search');
        const searchResults = $('#search-results');
        const searchContent = $('.search-results-content');

        // Search models configuration
        const searchModels = [
            { name: 'Product', label: 'Sản phẩm', route: 'product.index' },
            { name: 'Post', label: 'Bài viết', route: 'post.index' },
            { name: 'User', label: 'Người dùng', route: 'user.index' },
            { name: 'Customer', label: 'Khách hàng', route: 'customer.index' },
            { name: 'Order', label: 'Đơn hàng', route: 'order.index' },
            { name: 'Promotion', label: 'Khuyến mại', route: 'promotion.index' }
        ];

        searchInput.on('input', function() {
            const keyword = $(this).val().trim();
            
            // Clear previous timeout
            clearTimeout(searchTimeout);
            
            if (keyword.length < 2) {
                searchResults.hide();
                return;
            }

            // Debounce search
            searchTimeout = setTimeout(function() {
                performSearch(keyword);
            }, 300);
        });

        function performSearch(keyword) {
            searchContent.html('<div class="search-loading"><i class="fa fa-spinner fa-spin"></i> Đang tìm kiếm...</div>');
            searchResults.show();

            // Search in all models
            const searchPromises = searchModels.map(model => {
                return $.ajax({
                    url: '<?php echo e(route("ajax.dashboard.findModelObject")); ?>',
                    method: 'GET',
                    data: {
                        model: model.name,
                        keyword: keyword
                    }
                }).then(function(response) {
                    return {
                        model: model,
                        results: response
                    };
                }).catch(function() {
                    return {
                        model: model,
                        results: []
                    };
                });
            });

            Promise.all(searchPromises).then(function(allResults) {
                displaySearchResults(allResults, keyword);
            });
        }

        function displaySearchResults(allResults, keyword) {
            let html = '';
            let hasResults = false;

            allResults.forEach(function(result) {
                if (result.results && result.results.length > 0) {
                    hasResults = true;
                    html += `<div class="search-model-group">
                        <div class="search-model-title">
                            <i class="fa fa-folder"></i> ${result.model.label}
                        </div>
                        <div class="search-model-results">`;
                    
                    result.results.slice(0, 5).forEach(function(item) {
                        const url = `<?php echo e(url('admin')); ?>/${result.model.route.replace('.index', '')}/${item.id}/edit`;
                        html += `<a href="${url}" class="search-result-item">
                            <i class="fa fa-file-o"></i>
                            <span class="search-result-text">${highlightKeyword(item.name, keyword)}</span>
                        </a>`;
                    });
                    
                    if (result.results.length > 5) {
                        const moreUrl = `<?php echo e(url('admin')); ?>/${result.model.route}?keyword=${encodeURIComponent(keyword)}`;
                        html += `<a href="${moreUrl}" class="search-result-more">
                            <i class="fa fa-plus"></i> Xem thêm ${result.results.length - 5} kết quả...
                        </a>`;
                    }
                    
                    html += '</div></div>';
                }
            });

            if (!hasResults) {
                html = `<div class="search-no-results">
                    <i class="fa fa-search"></i>
                    <p>Không tìm thấy kết quả nào cho "${keyword}"</p>
                </div>`;
            }

            searchContent.html(html);
        }

        function highlightKeyword(text, keyword) {
            const regex = new RegExp(`(${keyword})`, 'gi');
            return text.replace(regex, '<strong>$1</strong>');
        }

        // Hide search results when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#admin-search-form, #search-results').length) {
                searchResults.hide();
            }
        });

        // Prevent form submission
        $('#admin-search-form').on('submit', function(e) {
            e.preventDefault();
        });
    });

    // ✅ Pass server-side chat notifications to JavaScript (có phân quyền)
    <?php
        $notificationService = new \App\Services\NotificationService();
        $chatNotifications = $notificationService->getFilteredChatMessages(3);
    ?>
    window.chatNotifications = <?php echo json_encode($chatNotifications); ?>;

    // Notifications Functionality
    $(document).ready(function() {
        // Prefetch ngay khi load trang để tránh hiển thị dữ liệu cũ 1-2s lúc vừa mở dropdown
        refreshNotifications();

        // Auto refresh notifications every 30 seconds
        setInterval(function() {
            refreshNotifications();
        }, 30000);

        // Refresh notifications when dropdowns are opened
        $('#mail-notification, #bell-notification').on('click', function() {
            // Thêm hiệu ứng loading
            $(this).find('i').addClass('fa-spin');
            refreshNotifications();
        });

        // Khi dropdown chuẩn bị mở, clear content cũ và show loading ngay lập tức
        // (bootstrap dropdown trigger)
        $('#mail-notification').on('show.bs.dropdown', function() {
            $('#mail-loading').show();
            $('#mail-content').hide();
        });
        $('#bell-notification').on('show.bs.dropdown', function() {
            $('#bell-loading').show();
            $('#bell-content').hide();
        });

        function refreshNotifications() {
            $.ajax({
                url: '<?php echo e(route("ajax.notifications.refresh")); ?>',
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        // Update mail count với hiệu ứng và ẩn nếu = 0
                        const mailCount = response.data.message_count || 0;
                        const mailBadge = $('#mail-count');
                        if (mailCount > 0) {
                            mailBadge.fadeOut(200, function() {
                                $(this).text(mailCount).fadeIn(200);
                            });
                            mailBadge.show();
                        } else {
                            mailBadge.fadeOut(200, function() {
                                $(this).text('0');
                            });
                            mailBadge.hide();
                        }
                        
                        // Update bell count với hiệu ứng và ẩn nếu = 0
                        const bellCount = (response.data.system_count || 0) + (response.data.chat_count || 0);
                        const bellBadge = $('#bell-count');
                        if (bellCount > 0) {
                            bellBadge.fadeOut(200, function() {
                                $(this).text(bellCount).fadeIn(200);
                            });
                            bellBadge.show();
                        } else {
                            bellBadge.fadeOut(200, function() {
                                $(this).text('0');
                            });
                            bellBadge.hide();
                        }
                        
                        // Update content for both dropdowns
                        updateMailContent(response.data.message_notifications);
                        updateBellContent(response.data.system_notifications, response.data.chat_notifications);
                    }
                },
                error: function() {
                    console.log('Failed to refresh notifications');
                },
                complete: function() {
                    // Loại bỏ hiệu ứng loading
                    $('#mail-notification, #bell-notification').find('i').removeClass('fa-spin');
                }
            });
        }

        function updateMailContent(notifications) {
            const mailContent = $('#mail-content');
            const mailLoading = $('#mail-loading');
            
            mailLoading.show();
            mailContent.hide();
            
            setTimeout(function() {
                let html = '';
                
                // Chỉ hiển thị thông báo chưa đọc
                const unreadMessageNotifications = notifications ? notifications.filter(function(n) {
                    return !n.is_read;
                }) : [];
                
                if (unreadMessageNotifications && unreadMessageNotifications.length > 0) {
                    unreadMessageNotifications.forEach(function(notification, index) {
                        // Thêm class và data attributes để có thể đánh dấu đã đọc khi click
                        const notificationType = notification.type || '';
                        const notificationId = notification.id || '';
                        const canMarkAsRead = notificationType && notificationId;
                        const notificationClass = notificationType && notificationId ? 'notification-link' : '';
                        const dataTypeAttr = notificationType ? `data-notification-type="${notificationType}"` : '';
                        const dataIdAttr = notificationId ? `data-notification-id="${notificationId}"` : '';
                        
                        // Thêm data attributes cho overdue_production_order
                        let metadataAttrs = '';
                        if (notificationType === 'overdue_production_order' && notification.metadata) {
                            const meta = notification.metadata;
                            if (meta.order_id) metadataAttrs += ` data-order-id="${meta.order_id}"`;
                            if (meta.po_code) metadataAttrs += ` data-po-code="${meta.po_code}"`;
                            if (meta.production_id) metadataAttrs += ` data-production-id="${meta.production_id}"`;
                        }
                        
                        html += `
                            <li class="notification-item-wrapper" data-notification-type="${notificationType}" data-notification-id="${notificationId}">
                                <div class="dropdown-messages-box" style="position: relative; padding-right: 50px;">
                                    <a href="${notification.url}" class="${notificationClass}" ${dataTypeAttr} ${dataIdAttr}${metadataAttrs} style="display: block; text-decoration: none; color: inherit;">
                                        <img alt="image" class="img-circle pull-left" src="${notification.avatar}" 
                                             onerror="this.src='<?php echo e(asset('backend/img/profile_small.jpg')); ?>'" style="margin-right: 10px;">
                                        <div>
                                            <small class="pull-right">${notification.time}</small>
                                            <strong>${notification.title}</strong><br>
                                            <small class="text-muted">${notification.message}</small>
                                        </div>
                                    </a>
                                    ${canMarkAsRead ? `
                                    <button class="btn-mark-read" 
                                            data-notification-type="${notificationType}" 
                                            data-notification-id="${notificationId}"
                                            title="Đánh dấu đã đọc"
                                            style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; border: none; border-radius: 4px; padding: 4px 8px; font-size: 11px; cursor: pointer; transition: all 0.3s; z-index: 10;">
                                        <i class="fa fa-check"></i> Đã đọc
                                    </button>
                                    ` : ''}
                                </div>
                            </li>
                        `;
                        
                        if (index < unreadMessageNotifications.length - 1) {
                            html += '<li class="divider"></li>';
                        }
                    });
                } else {
                    html = `
                        <li>
                            <div class="text-center" style="padding: 20px;">
                                <i class="fa fa-envelope-o" style="font-size: 24px; color: #ddd;"></i>
                                <p style="margin-top: 10px; color: #999;">Không có tin nhắn mới</p>
                            </div>
                        </li>
                    `;
                }
                
                // Thêm nút "Xem tất cả" (luôn hiển thị)
                html += '<li class="divider"></li>';
                html += `
                    <li>
                        <div class="text-center link-block">
                            <a href="<?php echo e(route('notification.messages')); ?>">
                                <i class="fa fa-envelope"></i> <strong>Xem tất cả tin nhắn</strong>
                            </a>
                        </div>
                    </li>
                `;
                
                mailContent.html(html);
                mailLoading.hide();
                mailContent.show();
            }, 0); // Render ngay để tránh delay khi mở dropdown
        }

        function updateBellContent(notifications, chatNotifications = []) {
            const bellContent = $('#bell-content');
            const bellLoading = $('#bell-loading');
            
            bellLoading.show();
            bellContent.hide();
            
            setTimeout(function() {
                let html = '';
                
                // Hiển thị chat notifications trước
                if (chatNotifications && chatNotifications.length > 0) {
                    let chatIndex = 0;
                    chatNotifications.forEach(function(chat, index) {
                        if (chat.unread_count > 0) {
                            // Format thời gian
                            let timeAgo = '';
                            if (chat.last_message_at) {
                                const lastMessageDate = new Date(chat.last_message_at);
                                const now = new Date();
                                const diffMs = now - lastMessageDate;
                                const diffMins = Math.floor(diffMs / 60000);
                                
                                if (diffMins < 1) {
                                    timeAgo = 'Vừa xong';
                                } else if (diffMins < 60) {
                                    timeAgo = diffMins + ' phút trước';
                                } else if (diffMins < 1440) {
                                    timeAgo = Math.floor(diffMins / 60) + ' giờ trước';
                                } else {
                                    timeAgo = Math.floor(diffMins / 1440) + ' ngày trước';
                                }
                            }
                            
                            // Thêm class và data attributes để có thể đánh dấu đã đọc khi click
                            const chatSessionId = chat.session_id || '';
                            const canMarkChatAsRead = chatSessionId && chatSessionId !== '';
                            
                            // ✅ Sử dụng URL, title, subtitle từ chat object (đã được set đúng từ backend)
                            const chatUrl = chat.url || '<?php echo e(route("admin-chat.index")); ?>';
                            const chatTitle = chat.title || ('Tin nhắn mới từ ' + (chat.customer_name || 'Khách hàng'));
                            const chatSubtitle = chat.subtitle || null;
                            const chatPreview = chat.preview || null;
                            
                            // Xác định icon và màu theo loại chat
                            let chatIcon = 'fa-comments';
                            let chatColor = '#2196f3';
                            if (chatTitle.includes('Chat Vùng KV') || chatTitle.includes('Vùng KV')) {
                                chatIcon = 'fa-users';
                                chatColor = '#f093fb';
                            }
                            
                            html += `
                                <li class="notification-item-wrapper" data-notification-type="chat" data-notification-id="${chatSessionId}">
                                    <div class="dropdown-messages-box" style="position: relative; padding-right: 50px;">
                                        <a href="${chatUrl}" class="notification-link" data-notification-type="chat" data-notification-id="${chatSessionId}">
                                            <div class="media-body">
                                                <i class="fa ${chatIcon}" style="font-size: 20px; color: ${chatColor}; margin-right: 10px;"></i>
                                                <div class="media-body">
                                                    <strong>${chatTitle}</strong><br>
                                                    ${chatSubtitle ? `<small class="text-muted" style="font-weight: 600;">${chatSubtitle}</small><br>` : ''}
                                                    ${chatPreview ? `<small class="text-muted" style="display:block; max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${chatPreview}</small><br>` : ''}
                                                    <small class="text-muted">${chat.unread_count} tin nhắn chưa đọc</small>
                                                    <br>
                                                    <small class="text-muted pull-right">${timeAgo}</small>
                                                </div>
                                            </div>
                                        </a>
                                        ${canMarkChatAsRead ? `
                                        <button class="btn-mark-read" 
                                                data-notification-type="chat" 
                                                data-notification-id="${chatSessionId}"
                                                title="Đánh dấu đã đọc"
                                                style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; border: none; border-radius: 4px; padding: 4px 8px; font-size: 11px; cursor: pointer; transition: all 0.3s; z-index: 10;">
                                            <i class="fa fa-check"></i> Đã đọc
                                        </button>
                                        ` : ''}
                                    </div>
                                </li>
                            `;
                            
                            chatIndex++;
                        }
                    });
                    
                    // Thêm divider sau chat notifications nếu có system notifications
                    if (chatIndex > 0 && notifications && notifications.length > 0) {
                        html += '<li class="divider"></li>';
                    }
                }
                
                // Hiển thị notifications: CHỈ thông báo chưa đọc
                let allNotifications = notifications || [];
                
                // Tách thành 2 nhóm: chưa đọc và đã đọc
                let unreadNotifications = allNotifications.filter(function(n) {
                    return !n.is_read;
                });
                
                // Sắp xếp chưa đọc: Ưu tiên cảnh báo (overdue) trước
                unreadNotifications = unreadNotifications.sort(function(a, b) {
                    const aIsWarning = (a.type === 'overdue_production_order');
                    const bIsWarning = (b.type === 'overdue_production_order');
                    
                    if (aIsWarning && !bIsWarning) return -1;
                    if (!aIsWarning && bIsWarning) return 1;
                    return 0; // Giữ nguyên thứ tự backend
                });
                
                // ✅ Chỉ hiển thị danh sách chưa đọc
                const displayNotifications = unreadNotifications;
                
                if (displayNotifications && displayNotifications.length > 0) {
                    if (html) {
                        html += '<li class="divider"></li>';
                    }
                    
                    displayNotifications.forEach(function(notification, index) {
                        // Thêm class và data attributes để có thể đánh dấu đã đọc khi click
                        const notificationType = notification.type || '';
                        const notificationId = notification.id || '';
                        const canMarkAsRead = notificationType && notificationId;
                        const notificationClass = notificationType && notificationId ? 'notification-link' : '';
                        const dataTypeAttr = notificationType ? `data-notification-type="${notificationType}"` : '';
                        const dataIdAttr = notificationId ? `data-notification-id="${notificationId}"` : '';
                        
                        // Thêm data attributes cho overdue_production_order
                        let metadataAttrs = '';
                        if (notificationType === 'overdue_production_order' && notification.metadata) {
                            const meta = notification.metadata;
                            if (meta.order_id) metadataAttrs += ` data-order-id="${meta.order_id}"`;
                            if (meta.po_code) metadataAttrs += ` data-po-code="${meta.po_code}"`;
                            if (meta.production_id) metadataAttrs += ` data-production-id="${meta.production_id}"`;
                        }
                        
                        html += `
                            <li class="notification-item-wrapper" data-notification-type="${notificationType}" data-notification-id="${notificationId}">
                                <div class="dropdown-messages-box" style="position: relative; padding-right: 50px;">
                                    <a href="${notification.url}" class="${notificationClass}" ${dataTypeAttr} ${dataIdAttr}${metadataAttrs} style="text-decoration: none; color: inherit;">
                                        <div class="media-body">
                                            <img src="${notification.avatar}" onerror="this.src='<?php echo e(asset('backend/img/profile_small.jpg')); ?>'" alt="Avatar" class="img-circle" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                                            <div class="media-body">
                                                <strong>${notification.title}</strong><br>
                                                <small class="text-muted">${notification.message}</small>
                                                <br>
                                                <small class="text-muted pull-right">${notification.time}</small>
                                            </div>
                                        </div>
                                    </a>
                                    ${canMarkAsRead ? `
                                    <button class="btn-mark-read" 
                                            data-notification-type="${notificationType}" 
                                            data-notification-id="${notificationId}"
                                            title="Đánh dấu đã đọc"
                                            style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; border: none; border-radius: 4px; padding: 4px 8px; font-size: 11px; cursor: pointer; transition: all 0.3s; z-index: 10;">
                                        <i class="fa fa-check"></i> Đã đọc
                                    </button>
                                    ` : ''}
                                </div>
                            </li>
                        `;
                        
                        if (index < displayNotifications.length - 1) {
                            html += '<li class="divider"></li>';
                        }
                    });
                }
                
                // Nếu không có thông báo nào (bao gồm cả chat và system)
                const hasChatNotifications = chatNotifications && chatNotifications.length > 0 && chatNotifications.some(function(chat) {
                    return chat.unread_count > 0;
                });
                const hasSystemNotifications = unreadNotifications && unreadNotifications.length > 0;
                
                if (!hasChatNotifications && !hasSystemNotifications) {
                    html = `
                        <li>
                            <div class="text-center" style="padding: 20px;">
                                <i class="fa fa-bell-o" style="font-size: 24px; color: #ddd;"></i>
                                <p style="margin-top: 10px; color: #999;">Không có thông báo mới</p>
                            </div>
                        </li>
                    `;
                }
                
                bellContent.html(html);
                bellLoading.hide();
                bellContent.show();
            }, 0); // Render ngay để tránh delay khi mở dropdown
        }
        
        // Function to mark notification as read
        function markNotificationAsRead(notificationType, notificationId, $element) {
            if (!notificationType || !notificationId) return;
            
            $.ajax({
                url: '<?php echo e(route("notification.mark-read")); ?>',
                method: 'POST',
                data: {
                    _token: '<?php echo e(csrf_token()); ?>',
                    type: notificationType,
                    id: notificationId
                },
                success: function(response) {
                    if (response.success) {
                        console.log('Marked notification as read:', notificationType, notificationId);
                        
                        // Ẩn hoàn toàn notification item khi đánh dấu đã đọc
                        if ($element) {
                            const $wrapper = $element.closest('.notification-item-wrapper');
                            const $divider = $wrapper.next('.divider');
                            
                            // Ẩn notification với animation
                            $wrapper.fadeOut(300, function() {
                                $(this).remove();
                                
                                // Xóa divider nếu có (divider sau notification)
                                if ($divider.length) {
                                    $divider.remove();
                                }
                                
                                // Kiểm tra xem divider trước notification có cần xóa không
                                const $prevDivider = $wrapper.prev('.divider');
                                if ($prevDivider.length) {
                                    // Kiểm tra xem có notification nào còn lại sau divider này không
                                    const $nextItem = $prevDivider.next('.notification-item-wrapper');
                                    if (!$nextItem.length || $nextItem.length === 0) {
                                        $prevDivider.remove();
                                    }
                                }
                                
                                // Kiểm tra xem còn notification nào không
                                const $bellContent = $('#bell-content');
                                const $mailContent = $('#mail-content');
                                const remainingNotifications = $bellContent.find('.notification-item-wrapper').length + 
                                                               $mailContent.find('.notification-item-wrapper').length;
                                
                                // Nếu không còn notification nào, có thể hiển thị message trống (sẽ được refresh tự động)
                            });
                        }
                        
                        // Refresh notifications immediately to update badge count và danh sách
                        refreshNotifications();
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Failed to mark notification as read:', error);
                    alert(<?php echo json_encode(__('messages.error.request_fail'), 15, 512) ?>);
                }
            });
        }
        
        // Auto-mark notifications as read when clicked
        $(document).on('click', '.notification-link', function(e) {
            const $link = $(this);
            const notificationType = $link.data('notification-type');
            const notificationId = $link.data('notification-id');
            
            // Xử lý click cho notification quá hạn - chuyển đến trang Quản lý sản xuất và mở PO code
            if (notificationType === 'overdue_production_order') {
                e.preventDefault();
                e.stopPropagation();
                
                const orderId = $link.data('order-id');
                const poCode = $link.data('po-code');
                const productionId = $link.data('production-id');
                
                // Mark as read
                if (notificationType && notificationId) {
                    markNotificationAsRead(notificationType, notificationId, $link);
                }
                
                // Chuyển đến trang Quản lý sản xuất với query parameter để tự động mở PO modal
                if (productionId) {
                    // Nếu có production_id, redirect đến production index với production_id để mở modal
                    window.location.href = '/admin/production/index?open_production=' + productionId;
                } else if (poCode) {
                    // Nếu không có production_id nhưng có po_code, redirect với po_code
                    window.location.href = '/admin/production/index?open_po=' + encodeURIComponent(poCode);
                } else {
                    // Fallback: redirect đến production index
                    window.location.href = '/admin/production/index';
                }
                return false;
            }
            
            // Mark as read via AJAX if we have both type and ID
            if (notificationType && notificationId) {
                markNotificationAsRead(notificationType, notificationId, $link);
            }
        });
        
        // Handle "Đã đọc" button click
        $(document).on('click', '.btn-mark-read', function(e) {
            e.preventDefault();
            e.stopPropagation(); // Ngăn chặn event bubble lên notification link
            
            const $btn = $(this);
            const notificationType = $btn.data('notification-type');
            const notificationId = $btn.data('notification-id');
            
            // Disable button to prevent double-click
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
            
            markNotificationAsRead(notificationType, notificationId, $btn);
        });
        
        // Mark all as read button
        $(document).on('click', '#mark-all-read-btn', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: '<?php echo e(route("notification.mark-all-read")); ?>',
                method: 'POST',
                data: {
                    _token: '<?php echo e(csrf_token()); ?>',
                    type: 'all'
                },
                success: function(response) {
                    if (response.success) {
                        // Refresh notification count
                        refreshNotifications();
                        
                        // Show success message
                        alert(<?php echo json_encode(__('messages.notification.marked_all_read'), 15, 512) ?>);
                    }
                },
                error: function() {
                    alert(<?php echo json_encode(__('messages.error.request_fail'), 15, 512) ?>);
                }
            });
        });
    });
</script>

<script>
// Auto redirect to chat page only when NEW messages arrive (not blocking navigation)
$(document).ready(function() {
    // Check if we're already on the admin chat page
    function isOnAdminChatPage() {
        const currentPath = window.location.pathname;
        return currentPath.includes('admin-chat') || currentPath.endsWith('admin-chat/');
    }
    
    // Store unread count
    let currentUnreadCount = 0;
    let isCheckingUnread = false;
    let previousUnreadCount = 0;
    let hasRedirectedForNewMessage = false; // Track if we've already redirected for a new message
    
    // Function to check unread count
    function checkUnreadCount(callback) {
        if (isCheckingUnread) return;
        isCheckingUnread = true;
        
        $.ajax({
            url: '<?php echo e(route("admin-chat.unread-count")); ?>',
            method: 'GET',
            data: { _: new Date().getTime() },
            success: function(response) {
                if (response.success) {
                    currentUnreadCount = parseInt(response.count) || 0;
                    if (callback) callback(currentUnreadCount);
                }
            },
            error: function() {
                console.log('Failed to check unread count');
            },
            complete: function() {
                isCheckingUnread = false;
            }
        });
    }
    
    // Function to redirect to chat page when there are NEW unread messages
    function redirectToChat() {
        // Only redirect if not already on chat page and haven't redirected for this new message
        if (!isOnAdminChatPage() && !hasRedirectedForNewMessage) {
            hasRedirectedForNewMessage = true;
            window.location.href = '<?php echo e(route("admin-chat.index")); ?>';
        }
    }
    
    // Initial check after page load - just track the count, don't redirect
    setTimeout(function() {
        checkUnreadCount(function(count) {
            previousUnreadCount = count;
            // Don't redirect on page load, only redirect when NEW messages arrive
        });
    }, 1000);
    
    // Check every 3 seconds for new messages - but don't redirect for old messages
    setInterval(function() {
        if (!isOnAdminChatPage()) {
            checkUnreadCount(function(count) {
                // Only redirect if count INCREASED (new message arrived), not for existing unread messages
                if (count > previousUnreadCount && previousUnreadCount >= 0) {
                    hasRedirectedForNewMessage = false; // Reset flag when new message arrives
                    redirectToChat();
                }
                previousUnreadCount = count;
            });
        } else {
            // Reset count when on chat page
            currentUnreadCount = 0;
            previousUnreadCount = 0;
            hasRedirectedForNewMessage = false;
        }
    }, 3000);
    
    // Also listen to real-time events if Echo is available
    if (typeof Echo !== 'undefined') {
        try {
            const adminChatGlobalChannel = Echo.channel('admin-chat-global');
            
            adminChatGlobalChannel.listen('.message.sent', (data) => {
                // Update unread count when new message arrives
                if (data.sender_type === 'customer') {
                    checkUnreadCount(function(count) {
                        // If not on chat page and there are unread messages, redirect to chat
                        if (!isOnAdminChatPage() && count > 0) {
                            hasRedirectedForNewMessage = false; // Reset flag for new message
                            redirectToChat();
                        }
                    });
                }
            });
        } catch (error) {
            console.log('Echo not available, using polling only');
        }
    }
});
</script>

<style>
/* Cải thiện giao diện thông báo */
.dropdown-messages-box {
    transition: all 0.3s ease;
}

.dropdown-messages-box:hover {
    background-color: #f8f9fa;
    transform: translateX(5px);
}

/* Nút "Đã đọc" */
.btn-mark-read {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #28a745 !important;
    color: white !important;
    border: none !important;
    border-radius: 4px;
    padding: 4px 8px;
    font-size: 11px;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 10;
    white-space: nowrap;
}

.btn-mark-read:hover {
    background: #218838 !important;
    transform: scale(1.05);
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
}

.btn-mark-read:active {
    transform: scale(0.95);
}

.btn-mark-read:disabled {
    background: #6c757d !important;
    cursor: not-allowed;
    opacity: 0.7;
}

.btn-mark-read i {
    margin-right: 4px;
}

.notification-item-wrapper {
    position: relative;
}

.notification-item-wrapper.read {
    opacity: 0.6;
}

.label {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Hiệu ứng cho icon thông báo */
#mail-notification i, #bell-notification i {
    transition: all 0.3s ease;
}

#mail-notification:hover i, #bell-notification:hover i {
    transform: scale(1.1);
}

/* Cải thiện dropdown */
.dropdown-menu {
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    border: none;
    border-radius: 8px;
}

/* ✅ THÊM SCROLL CHO DROPDOWN NOTIFICATION - CHỈ PHẦN CONTENT */
/* Dropdown alerts/messages có chiều cao tối đa nhưng KHÔNG có scroll */
.dropdown-alerts, .dropdown-messages {
    max-height: 550px;
    overflow: visible;
}

/* CHỈ phần content có scroll, footer cố định bên ngoài */
.notification-scrollable-content,
.dropdown-messages #mail-content {
    max-height: 450px;
    overflow-y: auto;
    overflow-x: hidden;
}

/* Custom scrollbar cho phần content */
.notification-scrollable-content::-webkit-scrollbar,
.dropdown-messages #mail-content::-webkit-scrollbar {
    width: 6px;
}

.notification-scrollable-content::-webkit-scrollbar-track,
.dropdown-messages #mail-content::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.notification-scrollable-content::-webkit-scrollbar-thumb,
.dropdown-messages #mail-content::-webkit-scrollbar-thumb {
    background: #72ACD6;
    border-radius: 10px;
}

.notification-scrollable-content::-webkit-scrollbar-thumb:hover,
.dropdown-messages #mail-content::-webkit-scrollbar-thumb:hover {
    background: #5a8bb8;
}

/* Footer cố định - không bị cuộn */
.notification-footer {
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
    position: sticky;
    bottom: 0;
    z-index: 10;
}

.notification-footer a {
    color: #72ACD6;
    transition: color 0.2s;
}

.notification-footer a:hover {
    color: #5a8bb8;
    text-decoration: none;
    background: #e9ecef;
}

/* Responsive - Mobile */
@media (max-width: 768px) {
    .notification-scrollable-content,
    .dropdown-messages #mail-content {
        max-height: 350px;
    }
    
    .dropdown-alerts, .dropdown-messages {
        max-height: 450px;
    }
}

.dropdown-menu li {
    border-bottom: 1px solid #f0f0f0;
}

.dropdown-menu li:last-child {
    border-bottom: none;
}

/* Loading animation */
.fa-spin {
    animation: fa-spin 1s infinite linear;
}

@keyframes fa-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Sidebar Toggle Button Improvements */
.navbar-minimalize {
    transition: all 0.3s ease;
    cursor: pointer;
}

.navbar-minimalize:hover {
    transform: scale(1.1);
    opacity: 0.9;
}

.navbar-minimalize i {
    transition: transform 0.3s ease;
}

/* Smooth sidebar transitions */
.navbar-default.navbar-static-side {
    transition: width 0.3s ease, left 0.3s ease;
}

body.mini-navbar .navbar-default.navbar-static-side {
    transition: width 0.3s ease;
}

/* Mobile Sidebar Toggle */
@media (max-width: 767px) {
    .navbar-minimalize {
        display: block !important;
        z-index: 1001;
    }
    
    /* Ensure sidebar overlay is visible */
    .sidebar-overlay {
        transition: opacity 0.3s ease;
    }
}
</style>

<script>
// Enhanced Sidebar Toggle with localStorage support
$(document).ready(function() {
    // Create overlay element if it doesn't exist
    if ($('.sidebar-overlay').length === 0) {
        $('body').append('<div class="sidebar-overlay"></div>');
    }
    
    const sidebar = $('.navbar-default.navbar-static-side');
    const overlay = $('.sidebar-overlay');
    const minimalizeBtn = $('.navbar-minimalize');
    
    // Check localStorage support
    function localStorageSupport() {
        try {
            return 'localStorage' in window && window['localStorage'] !== null;
        } catch (e) {
            return false;
        }
    }
    
    // Save sidebar state to localStorage (using same key as inspinia.js)
    function saveSidebarState(isCollapsed) {
        if (localStorageSupport()) {
            localStorage.setItem('collapse_menu', isCollapsed ? 'on' : 'off');
        }
    }
    
    // Load sidebar state from localStorage
    function loadSidebarState() {
        if (localStorageSupport() && $(window).width() > 767) {
            const savedState = localStorage.getItem('collapse_menu');
            if (savedState === 'on' && !$('body').hasClass('body-small')) {
                $('body').addClass('mini-navbar');
                // Trigger SmoothlyMenu if it exists
                if (typeof SmoothlyMenu === 'function') {
                    SmoothlyMenu();
                }
            }
        }
    }
    
    // Toggle sidebar on mobile
    function toggleMobileSidebar() {
        const isOpen = sidebar.hasClass('mobile-open');
        if (isOpen) {
            sidebar.removeClass('mobile-open');
            overlay.removeClass('active');
            $('body').removeClass('sidebar-open').css('overflow', '');
        } else {
            sidebar.addClass('mobile-open');
            overlay.addClass('active');
            $('body').addClass('sidebar-open').css('overflow', 'hidden');
            // Ensure #side-menu is visible (SmoothlyMenu may have hidden it on body-small)
            $('#side-menu').show().removeAttr('style');
        }
    }
    
    // Handle minimalize button click
    // Note: inspinia.js also handles this, so we add our handler that runs after
    minimalizeBtn.on('click', function(e) {
        if ($(window).width() <= 767) {
            // Mobile behavior - prevent default and handle ourselves
            e.preventDefault();
            e.stopPropagation();
            toggleMobileSidebar();
        } else {
            // Desktop behavior - let inspinia.js handle it, then save state
            setTimeout(function() {
                const isCollapsed = $('body').hasClass('mini-navbar');
                saveSidebarState(isCollapsed);
            }, 150);
        }
    });
    
    // Close sidebar when clicking overlay
    overlay.on('click', function() {
        if ($(window).width() <= 767) {
            toggleMobileSidebar();
        }
    });
    
    // Close sidebar when clicking outside on mobile
    $(document).on('click', function(e) {
        if ($(window).width() <= 767) {
            if (!$(e.target).closest('.navbar-default.navbar-static-side').length && 
                !$(e.target).closest('.navbar-minimalize').length &&
                sidebar.hasClass('mobile-open')) {
                toggleMobileSidebar();
            }
        }
    });
    
    // Handle window resize with debounce
    let resizeTimer;
    $(window).on('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            const windowWidth = $(window).width();
            if (windowWidth > 767) {
                // Close mobile sidebar when switching to desktop/tablet
                sidebar.removeClass('mobile-open');
                overlay.removeClass('active');
                $('body').removeClass('sidebar-open').css('overflow', '');
                
                // Restore sidebar state for desktop
                if (windowWidth > 992) {
                    loadSidebarState();
                }
            } else {
                // On mobile, always start with sidebar closed
                sidebar.removeClass('mobile-open');
                overlay.removeClass('active');
                $('body').removeClass('sidebar-open').css('overflow', '');
            }
        }, 250);
    });
    
    // Load saved sidebar state on page load
    loadSidebarState();
    
    // Override the default inspinia.js minimalize handler to include localStorage
    // This ensures compatibility with existing code
    $(document).on('click', '.navbar-minimalize', function(e) {
        // Our handler above will take care of it, but we prevent default inspinia behavior
        // if it's already handled
    });

    // Fix: Dọn sạch modal/backdrop/body khi trang bị khóa không thao tác được
    window.forceModalCleanup = function() {
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.cursor = '';
        document.querySelectorAll('.modal-backdrop').forEach(function(el) { el.remove(); });
        document.querySelectorAll('.modal.show').forEach(function(m) {
            m.classList.remove('show');
            m.style.display = 'none';
            m.setAttribute('aria-hidden', 'true');
        });
        document.querySelectorAll('.loading-overlay-modern, #notification-loading-overlay, #message-loading-overlay').forEach(function(o) {
            if (o) o.style.display = 'none';
        });
    };
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var openModals = document.querySelectorAll('.modal.show, .modal[style*="display: block"]');
            if (openModals.length > 0 || document.querySelector('.modal-backdrop') || document.body.classList.contains('modal-open')) {
                window.forceModalCleanup && window.forceModalCleanup();
            }
        }
    });
    // Dọn dẹp khi load trang (trường hợp trang được cache với modal đang mở)
    if (document.body.classList.contains('modal-open') || document.querySelector('.modal-backdrop')) {
        setTimeout(window.forceModalCleanup, 100);
    }
});
</script><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/script.blade.php ENDPATH**/ ?>