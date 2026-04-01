<!-- Modal Chat với khách hàng về đơn hàng -->
<div class="modal fade" id="orderChatModal" tabindex="-1" role="dialog" aria-labelledby="orderChatModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document" style="max-width: 800px;">
    <div class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%); color: white;">
        <h5 class="modal-title" id="orderChatModalLabel">
          <i class="fa fa-comments"></i> <?php echo e(__('order.backend.detail.chat_title')); ?> <span id="orderChatCode"></span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: white; opacity: 0.8;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" style="padding: 0;">
        <div id="orderChatMessages" style="height: 400px; overflow-y: auto; padding: 15px; background: #f5f5f5;">
          <div class="text-center text-muted" style="padding: 50px;">
            <i class="fa fa-spinner fa-spin fa-2x"></i>
            <p><?php echo e(__('order.backend.detail.chat_loading')); ?></p>
          </div>
        </div>
        <div style="padding: 15px; background: white; border-top: 2px solid #e0e0e0; position: relative;">
          <div id="orderChatAttachmentsPreview" style="display: none; margin-bottom: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 8px;">
            <div id="orderChatAttachmentsList" style="display: flex; flex-wrap: wrap; gap: 8px;"></div>
          </div>
          <div id="orderChatEmojiPicker" style="display: none; position: absolute; bottom: 60px; left: 20px; background: white; border: 1px solid #ddd; border-radius: 8px; padding: 10px; width: 280px; max-height: 250px; overflow-y: auto; overflow-x: hidden; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
            <div style="display: grid; grid-template-columns: repeat(8, 1fr); gap: 5px;">
              <?php
              $emojis = ['😀','😃','😄','😁','😆','😅','🤣','😂','🙂','🙃','😉','😊','😇','🥰','😍','🤩','😘','😗','😚','😙','🥲','😋','😛','😜','🤪','😝','🤑','🤗','🤭','🤫','🤔','🤐','🤨','😐','😑','😶','😏','😒','🙄','😬','🤥','😌','😔','😪','🤤','😴','😷','🤒','🤕','🤢','🤮','🤧','🥵','🥶','🥴','😵','🤯','🤠','🥳','🥸','😎','🤓','🧐','😕','😟','🙁','☹️','😮','😯','😲','😳','🥺','😦','😧','😨','😰','😥','😢','😭','😱','😖','😣','😞','😓','😩','😫','🥱','😤','😡','😠','🤬','😈','👿','💀','☠️','💩','🤡','👹','👺','👻','👽','👾','🤖','😺','😸','😹','😻','😼','😽','🙀','😿','😾','❤️','🧡','💛','💚','💙','💜','🖤','🤍','🤎','💔','❣️','💕','💞','💓','💗','💖','💘','💝','👍','👎','👊','✊','🤛','🤜','🤞','✌️','🤟','🤘','👌','🤌','🤏','👈','👉','👆','👇','☝️','✋','🤚','🖐️','🖖','👋','🤙','💪','🦾','🙏','✍️','💅','🤳','💃','🕺','👯','🧘','🛀','🛌','👨‍👩‍👧‍👦','👨‍👩‍👧','👨‍👩‍👦','👨‍👨‍👦','👩‍👩‍👧','👨‍👦','👨‍👦‍👦','👩‍👧','👩‍👧‍👦','👨‍👧','👨‍👧‍👦','🗣️','👤','👥','🫂','👣','🐵','🐶','🐺','🦊','🦝','🐱','🦁','🐯','🐴','🦄','🦓','🦌','🦬','🐮','🐷','🐗','🐽','🐏','🐑','🐐','🐪','🐫','🦙','🦒','🐘','🦣','🦏','🦛','🐭','🐹','🐰','🐇','🐿️','🦫','🦔','🦇','🐻','🐨','🐼','🦥','🦦','🦨','🦘','🦡','🐾','🦃','🐔','🐓','🐣','🐤','🐥','🐦','🐧','🕊️','🦅','🦆','🦢','🦉','🦤','🪶','🦩','🦚','🦜','🐸','🐊','🐢','🦎','🐍','🐲','🐉','🦕','🦖','🐳','🐋','🐬','🦭','🐟','🐠','🐡','🦈','🐙','🐚','🐌','🦋','🐛','🐜','🐝','🪲','🐞','🦗','🪳','🕷️','🕸️','🦂','🦟','🪰','🪱','🦠','💐','🌸','💮','🏵️','🌹','🥀','🌺','🌻','🌼','🌷','🌱','🪴','🌲','🌳','🌴','🌵','🌾','🌿','☘️','🍀','🍁','🍂','🍃','🍇','🍈','🍉','🍊','🍋','🍌','🍍','🥭','🍎','🍏','🍐','🍑','🍒','🍓','🫐','🥝'];
              ?>
              <?php $__currentLoopData = $emojis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $emoji): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" onclick="insertOrderChatEmoji('<?php echo e($emoji); ?>')" style="background: none; border: none; font-size: 20px; cursor: pointer; padding: 5px; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.3)'" onmouseout="this.style.transform='scale(1)'"><?php echo e($emoji); ?></button>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
          </div>
          <div class="input-group" style="display: flex; align-items: stretch; gap: 10px;">
            <input type="file" id="orderChatFileInput" multiple style="display: none;" onchange="handleOrderChatFileSelect(event)">
            <button class="btn btn-light" type="button" id="orderChatEmojiBtn" onclick="toggleOrderChatEmojiPicker()" title="<?php echo e(__('order.backend.detail.chat_emoji')); ?>" style="border: 1px solid #ced4da; border-radius: 4px;">
              <i class="fa fa-smile-o"></i>
            </button>
            <button class="btn btn-light" type="button" onclick="document.getElementById('orderChatFileInput').click()" title="<?php echo e(__('order.backend.detail.chat_attach')); ?>" style="border: 1px solid #ced4da; border-radius: 4px;">
              <i class="fa fa-paperclip"></i>
            </button>
            <input type="text" class="form-control" id="orderChatInput" placeholder="<?php echo e(__('order.backend.detail.chat_input_placeholder')); ?>" onkeypress="if(event.key === 'Enter') sendOrderChatMessage()" style="flex: 1; border-radius: 4px;">
            <div class="input-group-append" style="display: flex;">
              <button class="btn btn-primary" type="button" onclick="sendOrderChatMessage()" id="orderChatSendBtn" style="border-radius: 4px; white-space: nowrap;">
                <i class="fa fa-paper-plane"></i> <?php echo e(__('order.backend.detail.chat_send')); ?>

              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let currentOrderChatId = null;
let orderChatSessionId = null;
let orderChatInterval = null;
let orderChatAttachments = [];
let isOrderChatEmojiPickerOpen = false;

function openOrderChatModal(orderId, orderCode) {
    currentOrderChatId = orderId;
    $('#orderChatCode').text('#' + orderCode);
    $('#orderChatModal').modal('show');
    
    // Load messages của order này
    loadOrderChatMessages(orderId);
    
    // Start polling để cập nhật messages mới
    startOrderChatPolling();
}

function closeOrderChatModal() {
    $('#orderChatModal').modal('hide');
    stopOrderChatPolling();
    currentOrderChatId = null;
    orderChatSessionId = null;
    clearOrderChatAttachments();
    hideOrderChatEmojiPicker();
}

function loadOrderChatMessages(orderId) {
    // Tìm session_id từ order
    $.get('<?php echo e(route("order.get-customer-chat-session", ":id")); ?>'.replace(':id', orderId))
    .done(function(response) {
        if (response.success && response.session_id) {
            orderChatSessionId = response.session_id;
            
            // Luôn load messages, kể cả khi là session mới (để hiển thị messages nếu có)
            loadOrderChatMessagesWithSession(orderId, orderChatSessionId);
        } else {
            $('#orderChatMessages').html('<div class="text-center text-danger" style="padding: 50px;"><i class="fa fa-exclamation-triangle"></i> ' + (response.message || <?php echo json_encode(__('order.backend.detail.chat_error_load'), 15, 512) ?>) + '</div>');
        }
    })
    .fail(function(xhr, status, error) {
        console.error('Error loading chat session:', error, xhr.responseText);
        $('#orderChatMessages').html('<div class="text-center text-danger" style="padding: 50px;"><i class="fa fa-exclamation-triangle"></i> ' + <?php echo json_encode(__('order.backend.detail.chat_error_load'), 15, 512) ?> + ': ' + error + '</div>');
    });
}

function loadOrderChatMessagesWithSession(orderId, sessionId) {
    console.log('Loading messages for order:', orderId, 'session:', sessionId);
    
    $.get('<?php echo e(route("admin-chat.messages")); ?>', { 
        session_id: sessionId,
        order_id: orderId 
    })
    .done(function(response) {
        console.log('Messages response:', response);
        
        if (response.success) {
            if (response.data && response.data.length > 0) {
                console.log('Total messages:', response.data.length);
                console.log('Messages breakdown:', {
                    admin: response.data.filter(m => m.sender_type === 'admin').length,
                    customer: response.data.filter(m => m.sender_type === 'customer').length
                });
                displayOrderChatMessages(response.data);
            } else {
                // Không có messages, hiển thị thông báo
                $('#orderChatMessages').html('<div class="text-center text-muted" style="padding: 50px;"><i class="fa fa-comments fa-3x"></i><p>' + <?php echo json_encode(__('order.backend.detail.chat_no_messages'), 15, 512) ?> + '</p><p style="font-size: 12px; margin-top: 10px;">' + <?php echo json_encode(__('order.backend.detail.chat_start_hint'), 15, 512) ?> + '</p></div>');
            }
        } else {
            console.error('Response not successful:', response);
            $('#orderChatMessages').html('<div class="text-center text-muted" style="padding: 50px;"><i class="fa fa-comments fa-3x"></i><p>' + <?php echo json_encode(__('order.backend.detail.chat_no_messages'), 15, 512) ?> + '</p></div>');
        }
    })
    .fail(function(xhr, status, error) {
        console.error('Error loading messages:', error, xhr.responseText);
        $('#orderChatMessages').html('<div class="text-center text-danger" style="padding: 50px;"><i class="fa fa-exclamation-triangle"></i> ' + <?php echo json_encode(__('order.backend.detail.chat_error_load'), 15, 512) ?> + ': ' + error + '</div>');
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

function displayOrderChatMessages(messages) {
    const container = $('#orderChatMessages');
    container.empty();
    
    console.log('Displaying messages:', messages);
    console.log('Messages count:', messages ? messages.length : 0);
    
    if (!messages || messages.length === 0) {
        container.html('<div class="text-center text-muted" style="padding: 50px;"><i class="fa fa-comments fa-3x"></i><p>' + <?php echo json_encode(__('order.backend.detail.chat_no_messages'), 15, 512) ?> + '</p><p style="font-size: 12px; margin-top: 10px;">' + <?php echo json_encode(__('order.backend.detail.chat_start_hint'), 15, 512) ?> + '</p></div>');
        return;
    }
    
    messages.forEach(function(message) {
        console.log('Processing message:', message);
        const messageClass = message.sender_type === 'admin' ? 'admin' : 'customer';
        const time = new Date(message.created_at).toLocaleTimeString('vi-VN', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        const escapedMessage = escapeHtml(message.message || '');
        const attachments = Array.isArray(message.attachments) ? message.attachments : [];
        
        // Hiển thị tên người gửi
        const senderName = messageClass === 'admin' ? 'Admin' : (message.customer_name || <?php echo json_encode(__('order.backend.detail.chat_customer_fallback'), 15, 512) ?>);
        const senderIcon = messageClass === 'admin' ? 'fa-user-circle' : 'fa-user';
        const pinnedBadge = message.is_pinned ? `<span style="display: inline-block; background: #ffc107; color: #000; padding: 2px 6px; border-radius: 4px; font-size: 10px; margin-bottom: 5px; font-weight: 600;"><i class="fa fa-thumb-tack"></i> ${<?php echo json_encode(__('order.backend.detail.chat_pinned'), 15, 512) ?>}</span>` : '';
        const attachmentsHtml = attachments.map(function(att) {
            const attUrl = escapeHtml(att.url || '');
            const attName = escapeHtml(att.name || 'Attachment');
            const isImage = (att.type === 'image') || /\.(jpg|jpeg|png|gif|webp)$/i.test(attName);
            if (isImage) {
                return `<div style="margin-top: 8px;"><img src="${attUrl}" alt="${attName}" style="max-width: 280px; max-height: 220px; border-radius: 8px; cursor: pointer;" onclick="window.open('${attUrl}', '_blank')"></div>`;
            }
            return `<div style="margin-top: 8px; padding: 8px; background: ${messageClass === 'admin' ? 'rgba(255,255,255,0.15)' : '#f8f9fa'}; border-radius: 8px; display: flex; align-items: center; gap: 8px;">
                <i class="fa fa-file"></i>
                <a href="${attUrl}" target="_blank" style="${messageClass === 'admin' ? 'color:#fff;' : 'color:#007bff;'} text-decoration: underline;">${attName}</a>
            </div>`;
        }).join('');
        
        const messageHtml = $(`
            <div class="chat-message ${messageClass}" style="margin-bottom: 15px; display: flex; ${messageClass === 'admin' ? 'justify-content: flex-end;' : 'justify-content: flex-start;'}">
                <div class="message-bubble" style="max-width: 70%; padding: 10px 15px; border-radius: 12px; ${messageClass === 'admin' ? 'background: #007bff; color: white;' : 'background: white; color: #333; border: 1px solid #e0e0e0;'}">
                    <div style="font-size: 11px; opacity: 0.8; margin-bottom: 5px; font-weight: 600;"><i class="fa ${senderIcon}" style="margin-right: 4px;"></i>${senderName}</div>
                    ${pinnedBadge}
                    <div style="margin-bottom: 5px;">${escapedMessage}</div>
                    ${attachmentsHtml}
                    <div class="message-time" style="font-size: 11px; opacity: 0.7;">${time}</div>
                </div>
            </div>
        `);
        
        container.append(messageHtml);
    });
    
    // Scroll to bottom
    container.scrollTop(container[0].scrollHeight);
}

function sendOrderChatMessage() {
    const input = $('#orderChatInput');
    const message = input.val().trim();
    const sendBtn = $('#orderChatSendBtn');
    
    if (!message || !currentOrderChatId) return;
    
    // Nếu chưa có session_id, tạo mới
    if (!orderChatSessionId) {
        // Tạo session_id mới
        $.get('<?php echo e(route("order.get-customer-chat-session", ":id")); ?>'.replace(':id', currentOrderChatId))
        .done(function(response) {
            if (response.success && response.session_id) {
                orderChatSessionId = response.session_id;
                // Gửi tin nhắn sau khi có session_id
                sendOrderChatMessageWithSession();
            } else {
                alert(<?php echo json_encode(__('order.backend.detail.chat_error_create_session'), 15, 512) ?>);
            }
        })
        .fail(function() {
            alert(<?php echo json_encode(__('order.backend.detail.chat_error_create_session_generic'), 15, 512) ?>);
        });
        return;
    }
    
    sendOrderChatMessageWithSession();
}

function sendOrderChatMessageWithSession() {
    const input = $('#orderChatInput');
    const message = input.val().trim();
    const sendBtn = $('#orderChatSendBtn');
    
    const hasAttachments = orderChatAttachments.length > 0;
    if ((!message && !hasAttachments) || !currentOrderChatId || !orderChatSessionId) {
        if (!message && !hasAttachments) {
            alert(<?php echo json_encode(__('order.backend.detail.chat_input_required'), 15, 512) ?>);
        }
        return;
    }
    
    // Disable send button
    sendBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
    
    const formData = new FormData();
    formData.append('session_id', orderChatSessionId);
    formData.append('order_id', currentOrderChatId);
    formData.append('message', message);
    formData.append('_token', '<?php echo e(csrf_token()); ?>');
    orderChatAttachments.forEach(function(file, index) {
        formData.append(`attachments[${index}]`, file);
    });

    $.ajax({
        url: '<?php echo e(route("admin-chat.send-message")); ?>',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false
    })
    .done(function(response) {
        if (response.success) {
            input.val('');
            clearOrderChatAttachments();
            // Reload messages
            setTimeout(function() {
                loadOrderChatMessagesWithSession(currentOrderChatId, orderChatSessionId);
            }, 300);
        } else {
            alert(<?php echo json_encode(__('order.backend.detail.chat_error_prefix'), 15, 512) ?> + ' ' + (response.message || <?php echo json_encode(__('order.backend.detail.chat_error_send'), 15, 512) ?>));
        }
    })
    .fail(function() {
        alert(<?php echo json_encode(__('order.backend.detail.chat_error_send'), 15, 512) ?>);
    })
    .always(function() {
        sendBtn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> <?php echo e(__('order.backend.detail.chat_send')); ?>');
    });
}

function handleOrderChatFileSelect(event) {
    const files = Array.from((event.target && event.target.files) || []);
    if (!files.length) {
        return;
    }
    orderChatAttachments = orderChatAttachments.concat(files);
    renderOrderChatAttachmentPreview();
    $('#orderChatFileInput').val('');
}

function removeOrderChatAttachment(index) {
    orderChatAttachments.splice(index, 1);
    renderOrderChatAttachmentPreview();
}

function clearOrderChatAttachments() {
    orderChatAttachments = [];
    renderOrderChatAttachmentPreview();
}

function toggleOrderChatEmojiPicker() {
    const picker = document.getElementById('orderChatEmojiPicker');
    if (picker) {
        isOrderChatEmojiPickerOpen = !isOrderChatEmojiPickerOpen;
        picker.style.display = isOrderChatEmojiPickerOpen ? 'block' : 'none';
    }
}

function hideOrderChatEmojiPicker() {
    const picker = document.getElementById('orderChatEmojiPicker');
    if (picker) {
        picker.style.display = 'none';
    }
    isOrderChatEmojiPickerOpen = false;
}

function insertOrderChatEmoji(emoji) {
    const input = document.getElementById('orderChatInput');
    if (!input) return;
    const cursorPos = input.selectionStart || input.value.length;
    const textBefore = input.value.substring(0, cursorPos);
    const textAfter = input.value.substring(cursorPos);
    input.value = textBefore + emoji + textAfter;
    const nextCursorPos = cursorPos + emoji.length;
    input.focus();
    input.setSelectionRange(nextCursorPos, nextCursorPos);
    hideOrderChatEmojiPicker();
}

function renderOrderChatAttachmentPreview() {
    const preview = $('#orderChatAttachmentsPreview');
    const list = $('#orderChatAttachmentsList');
    list.empty();
    if (!orderChatAttachments.length) {
        preview.hide();
        return;
    }

    orderChatAttachments.forEach(function(file, index) {
        const item = $(`
            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 8px; background: white; border: 1px solid #dcdcdc; border-radius: 6px;">
                <i class="fa fa-paperclip text-muted"></i>
                <span style="font-size: 12px; max-width: 160px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${escapeHtml(file.name)}">${escapeHtml(file.name)}</span>
                <button type="button" onclick="removeOrderChatAttachment(${index})" style="border: none; background: transparent; color: #dc3545; font-size: 14px; line-height: 1;">&times;</button>
            </div>
        `);
        list.append(item);
    });
    preview.show();
}

function startOrderChatPolling() {
    if (orderChatInterval) {
        clearInterval(orderChatInterval);
    }
    
    orderChatInterval = setInterval(function() {
        if (currentOrderChatId && orderChatSessionId) {
            loadOrderChatMessagesWithSession(currentOrderChatId, orderChatSessionId);
        }
    }, 3000); // Poll every 3 seconds
}

function stopOrderChatPolling() {
    if (orderChatInterval) {
        clearInterval(orderChatInterval);
        orderChatInterval = null;
    }
}

// Close modal khi đóng
$('#orderChatModal').on('hidden.bs.modal', function() {
    closeOrderChatModal();
});

$(document).on('click', function(event) {
    if (!$(event.target).closest('#orderChatEmojiPicker, #orderChatEmojiBtn').length) {
        if (isOrderChatEmojiPickerOpen) {
            hideOrderChatEmojiPicker();
        }
    }
});
</script>

<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/detail-chat-modal.blade.php ENDPATH**/ ?>