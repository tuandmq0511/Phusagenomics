<!-- PHUSA Admin Chat Widget -->
<div id="phusa-admin-chat" class="phusa-admin-chat-widget">
    <div class="admin-chat-toggle" onclick="toggleAdminChat()" role="button" tabindex="0" aria-label="<?php echo e(__('messages.chat.toggle_label')); ?>" onkeydown="handleAdminChatToggleKeydown(event)">
        <div class="admin-chat-icon">
            <i class="fa fa-comments" aria-hidden="true"></i>
            <div class="notification-badge" id="admin-chat-badge" style="display: none;" aria-label="<?php echo e(__('messages.chat.new_message_badge')); ?>">1</div>
        </div>
    </div>
    
    <div class="admin-chat-container" id="admin-chat-container">
        <div class="admin-chat-header">
            <div class="admin-chat-title">
                <div class="admin-avatar">
                    <i class="fa fa-user-md"></i>
                </div>
                <div class="title-info">
                    <span class="admin-name">PHUSA Support</span>
                    <span class="admin-status"><?php echo e(__('messages.chat.admin_status')); ?></span>
                </div>
            </div>
            <div class="admin-chat-actions">
                <button class="admin-chat-action-btn" onclick="toggleChatExpand()" id="admin-chat-expand-btn" title="<?php echo e(__('messages.chat.expand')); ?>" aria-label="<?php echo e(__('messages.chat.expand_aria')); ?>">
                    <i class="fa fa-expand" aria-hidden="true"></i>
                </button>
                <button class="admin-chat-action-btn" onclick="closeAdminChat()" title="<?php echo e(__('messages.chat.close')); ?>" aria-label="<?php echo e(__('messages.chat.close_aria')); ?>">
                    <i class="fa fa-times" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        
        <div class="admin-chat-body">
            <!-- Order Selection Screen -->
            <div id="admin-chat-order-selection" style="display: none; padding: 20px;">
                <div style="margin-bottom: 15px;">
                    <button onclick="closeOrderSelection()" class="order-back-btn" style="background: none; border: none; color: #0D0C55; cursor: pointer; font-size: 12px; padding: 3px; transition: all 0.2s ease; border-radius: 4px;">
                        <i class="fa fa-arrow-left"></i> <?php echo e(__('messages.chat.back')); ?>

                    </button>
                </div>
                <h4 style="color: #0D0C55; margin-bottom: 15px; font-family: 'Montserrat', sans-serif;"><?php echo e(__('messages.chat.select_order_support')); ?></h4>
                <div id="admin-chat-orders-list" style="max-height: 400px; overflow-y: auto;">
                    <div style="text-align: center; padding: 20px; color: #666;">
                        <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('messages.chat.loading_orders')); ?>

                    </div>
                </div>
            </div>
            
            <div class="admin-chat-messages" id="admin-chat-messages">
                <!-- Welcome message will be inserted at the bottom by JavaScript -->
            </div>
            <!-- Scroll to bottom button - đặt bên ngoài messages container để tránh bị scroll -->
            <button id="admin-chat-scroll-to-bottom" class="scroll-to-bottom-btn" onclick="scrollToBottomCustomerChat()" title="Có tin nhắn mới" style="display: none;">
                <i class="fa fa-chevron-down"></i>
            </button>
            
            <div class="admin-chat-input-container">
                <!-- Attachment preview area -->
                <div id="admin-chat-attachments-preview" style="display: none; padding: 10px; background: #f5f5f5; border-bottom: 1px solid #ddd;">
                    <div id="admin-chat-attachments-list" style="display: flex; flex-wrap: wrap; gap: 8px;"></div>
                </div>
                
                <div class="admin-chat-input">
                    <div class="input-wrapper">
                        <div class="input-actions-left">
                            <button onclick="toggleEmojiPicker()" class="action-btn" id="emoji-btn" title="Emoji" type="button" aria-label="Chọn emoji">
                                <i class="fa fa-smile-o"></i>
                            </button>
                            <input type="file" id="admin-chat-file-input" multiple accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.txt" style="display: none;" onchange="handleFileSelect(event)">
                            <button onclick="document.getElementById('admin-chat-file-input').click()" class="action-btn" title="Gửi file" type="button" aria-label="Gửi file">
                                <i class="fa fa-paperclip"></i>
                            </button>
                        </div>
                        <input type="text" id="admin-chat-input" placeholder="<?php echo e(__('messages.chat.input_placeholder')); ?>" onkeypress="handleAdminChatKeyPress(event)" autocomplete="off" aria-label="<?php echo e(__('messages.chat.input_aria')); ?>">
                        <button onclick="sendAdminChatMessage()" class="send-btn" id="admin-chat-send-btn" aria-label="Gửi tin nhắn" type="button">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Emoji picker -->
                <div id="admin-chat-emoji-picker" style="display: none; position: absolute; bottom: 60px; right: 0; background: white; border: 1px solid #ddd; border-radius: 8px; padding: 10px; width: 280px; max-height: 250px; overflow-y: auto; overflow-x: hidden; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                    <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 5px; width: 100%;">
                        <!-- Common emojis -->
                        <span onclick="insertEmoji('😀')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😀</span>
                        <span onclick="insertEmoji('😃')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😃</span>
                        <span onclick="insertEmoji('😄')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😄</span>
                        <span onclick="insertEmoji('😁')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😁</span>
                        <span onclick="insertEmoji('😅')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😅</span>
                        <span onclick="insertEmoji('😂')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😂</span>
                        <span onclick="insertEmoji('🤣')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤣</span>
                        <span onclick="insertEmoji('😊')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😊</span>
                        <span onclick="insertEmoji('😇')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😇</span>
                        <span onclick="insertEmoji('🙂')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🙂</span>
                        <span onclick="insertEmoji('🙃')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🙃</span>
                        <span onclick="insertEmoji('😉')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😉</span>
                        <span onclick="insertEmoji('😌')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😌</span>
                        <span onclick="insertEmoji('😍')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😍</span>
                        <span onclick="insertEmoji('🥰')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥰</span>
                        <span onclick="insertEmoji('😘')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😘</span>
                        <span onclick="insertEmoji('😗')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😗</span>
                        <span onclick="insertEmoji('😙')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😙</span>
                        <span onclick="insertEmoji('😚')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😚</span>
                        <span onclick="insertEmoji('😋')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😋</span>
                        <span onclick="insertEmoji('😛')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😛</span>
                        <span onclick="insertEmoji('😝')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😝</span>
                        <span onclick="insertEmoji('😜')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😜</span>
                        <span onclick="insertEmoji('🤪')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤪</span>
                        <span onclick="insertEmoji('🤨')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤨</span>
                        <span onclick="insertEmoji('🧐')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🧐</span>
                        <span onclick="insertEmoji('🤓')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤓</span>
                        <span onclick="insertEmoji('😎')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😎</span>
                        <span onclick="insertEmoji('🤩')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤩</span>
                        <span onclick="insertEmoji('🥳')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥳</span>
                        <span onclick="insertEmoji('😏')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😏</span>
                        <span onclick="insertEmoji('😒')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😒</span>
                        <span onclick="insertEmoji('😞')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😞</span>
                        <span onclick="insertEmoji('😔')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😔</span>
                        <span onclick="insertEmoji('😟')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😟</span>
                        <span onclick="insertEmoji('😕')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😕</span>
                        <span onclick="insertEmoji('🙁')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🙁</span>
                        <span onclick="insertEmoji('😣')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😣</span>
                        <span onclick="insertEmoji('😖')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😖</span>
                        <span onclick="insertEmoji('😫')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😫</span>
                        <span onclick="insertEmoji('😩')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😩</span>
                        <span onclick="insertEmoji('🥺')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥺</span>
                        <span onclick="insertEmoji('😢')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😢</span>
                        <span onclick="insertEmoji('😭')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😭</span>
                        <span onclick="insertEmoji('😤')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😤</span>
                        <span onclick="insertEmoji('😠')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😠</span>
                        <span onclick="insertEmoji('😡')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😡</span>
                        <span onclick="insertEmoji('🤬')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤬</span>
                        <span onclick="insertEmoji('🤯')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤯</span>
                        <span onclick="insertEmoji('😳')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😳</span>
                        <span onclick="insertEmoji('🥵')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥵</span>
                        <span onclick="insertEmoji('🥶')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥶</span>
                        <span onclick="insertEmoji('😱')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😱</span>
                        <span onclick="insertEmoji('😨')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😨</span>
                        <span onclick="insertEmoji('😰')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😰</span>
                        <span onclick="insertEmoji('😥')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😥</span>
                        <span onclick="insertEmoji('😓')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😓</span>
                        <span onclick="insertEmoji('🤗')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤗</span>
                        <span onclick="insertEmoji('🤔')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤔</span>
                        <span onclick="insertEmoji('🤭')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤭</span>
                        <span onclick="insertEmoji('🤫')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤫</span>
                        <span onclick="insertEmoji('🤥')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤥</span>
                        <span onclick="insertEmoji('😶')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😶</span>
                        <span onclick="insertEmoji('😐')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😐</span>
                        <span onclick="insertEmoji('😑')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😑</span>
                        <span onclick="insertEmoji('😬')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😬</span>
                        <span onclick="insertEmoji('🙄')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🙄</span>
                        <span onclick="insertEmoji('😯')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😯</span>
                        <span onclick="insertEmoji('😦')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😦</span>
                        <span onclick="insertEmoji('😧')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😧</span>
                        <span onclick="insertEmoji('😮')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😮</span>
                        <span onclick="insertEmoji('😲')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😲</span>
                        <span onclick="insertEmoji('🥱')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥱</span>
                        <span onclick="insertEmoji('😴')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😴</span>
                        <span onclick="insertEmoji('🤤')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤤</span>
                        <span onclick="insertEmoji('😪')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😪</span>
                        <span onclick="insertEmoji('😵')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😵</span>
                        <span onclick="insertEmoji('🤐')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤐</span>
                        <span onclick="insertEmoji('🥴')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🥴</span>
                        <span onclick="insertEmoji('🤢')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤢</span>
                        <span onclick="insertEmoji('🤮')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤮</span>
                        <span onclick="insertEmoji('🤧')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤧</span>
                        <span onclick="insertEmoji('😷')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😷</span>
                        <span onclick="insertEmoji('🤒')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤒</span>
                        <span onclick="insertEmoji('🤕')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤕</span>
                        <span onclick="insertEmoji('🤑')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤑</span>
                        <span onclick="insertEmoji('🤠')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤠</span>
                        <span onclick="insertEmoji('😈')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😈</span>
                        <span onclick="insertEmoji('👿')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">👿</span>
                        <span onclick="insertEmoji('👹')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">👹</span>
                        <span onclick="insertEmoji('👺')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">👺</span>
                        <span onclick="insertEmoji('🤡')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤡</span>
                        <span onclick="insertEmoji('💩')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">💩</span>
                        <span onclick="insertEmoji('👻')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">👻</span>
                        <span onclick="insertEmoji('💀')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">💀</span>
                        <span onclick="insertEmoji('☠️')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">☠️</span>
                        <span onclick="insertEmoji('👽')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">👽</span>
                        <span onclick="insertEmoji('👾')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">👾</span>
                        <span onclick="insertEmoji('🤖')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🤖</span>
                        <span onclick="insertEmoji('🎃')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🎃</span>
                        <span onclick="insertEmoji('😺')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😺</span>
                        <span onclick="insertEmoji('😸')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😸</span>
                        <span onclick="insertEmoji('😹')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😹</span>
                        <span onclick="insertEmoji('😻')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😻</span>
                        <span onclick="insertEmoji('😼')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😼</span>
                        <span onclick="insertEmoji('😽')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😽</span>
                        <span onclick="insertEmoji('🙀')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">🙀</span>
                        <span onclick="insertEmoji('😿')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center;">😿</span>
                        <span onclick="insertEmoji('😾')" style="cursor: pointer; font-size: 20px; padding: 5px; text-align: center; display: flex; align-items: center; justify-content: center;">😾</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Import Fonts */
@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap');
@font-face {
    font-family: 'SVN-Shape';
    src: url('<?php echo e(asset("frontend/fonts/SVN-Shape.woff2")); ?>') format('woff2'),
         url('<?php echo e(asset("frontend/fonts/SVN-Shape.woff")); ?>') format('woff');
    font-weight: normal;
    font-style: normal;
}

/* Color Variables */
:root {
    --admin-chat-primary: #0D0C55;
    --admin-chat-secondary: #72ACD6;
    --admin-chat-accent-1: #EEFFFF;
    --admin-chat-accent-2: #F4763E;
}

/* Admin Chat Widget Styles */
.phusa-admin-chat-widget {
    position: fixed;
    bottom: 80px; /* Đặt cao hơn một chút */
    right: 2rem; /* Đồng bộ với phusaSocialToggle */
    z-index: 9998; /* Thấp hơn nút topup một chút */
    font-family: 'SVN-Shape', sans-serif;
}

.admin-chat-toggle {
    background: linear-gradient(135deg, var(--admin-chat-primary) 0%, var(--admin-chat-secondary) 100%);
    color: white;
    padding: 0;
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 10px 25px rgba(13, 12, 85, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    transition: all 0.3s ease;
    border: none;
    width: 50px;
    height: 50px;
    font-family: 'Montserrat', sans-serif;
}

.admin-chat-toggle:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 30px rgba(13, 12, 85, 0.4);
    background: linear-gradient(135deg, var(--admin-chat-secondary) 0%, var(--admin-chat-primary) 100%);
}

.admin-chat-icon {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
}

.admin-chat-icon i {
    font-size: 18px;
}

.notification-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    background: var(--admin-chat-accent-2);
    color: white;
    border-radius: 50%;
    min-width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 600;
    padding: 0 5px;
    border: 2px solid white;
    font-family: 'Montserrat', sans-serif;
}


.admin-chat-container {
    position: fixed;
    bottom: 90px; /* Vị trí cố định, độc lập với nút mở chat */
    right: 2rem; /* Đồng bộ với widget */
    width: 400px;
    height: 550px;
    max-height: 85vh;
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(13, 12, 85, 0.2);
    display: none;
    flex-direction: column;
    overflow: hidden;
    border: 2px solid var(--admin-chat-accent-1);
    transition: all 0.3s ease;
    z-index: 9999;
}

.admin-chat-container.show {
    display: flex;
    animation: slideUp 0.3s ease;
}

.admin-chat-container.expanded {
    width: 90vw;
    max-width: 1200px;
    height: calc(100vh - 120px); /* Giảm chiều cao để không che header */
    max-height: calc(100vh - 120px);
    bottom: 20px;
    right: 5vw;
    border-radius: 20px;
    box-shadow: 0 30px 80px rgba(13, 12, 85, 0.3);
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.admin-chat-header {
    background: linear-gradient(135deg, var(--admin-chat-primary) 0%, var(--admin-chat-secondary) 100%);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.admin-chat-title {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
}

.admin-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.title-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.admin-name {
    font-size: 16px;
    font-weight: 700;
    font-family: 'Montserrat', sans-serif;
}

.admin-status {
    font-size: 12px;
    opacity: 0.9;
    font-family: 'SVN-Shape', sans-serif;
}

.admin-chat-actions {
    display: flex;
    gap: 8px;
}

.admin-chat-action-btn {
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    font-family: 'Montserrat', sans-serif;
}

.admin-chat-action-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.05);
}

.admin-chat-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: var(--admin-chat-accent-1);
    position: relative; /* Cần để button scroll to bottom có thể position absolute */
    min-height: 0; /* Đảm bảo flex child có thể shrink */
}

.admin-chat-messages {
    flex: 1;
    padding: 24px 20px;
    overflow-y: auto;
    background: var(--admin-chat-accent-1);
    scrollbar-width: thin;
    scrollbar-color: var(--admin-chat-secondary) transparent;
    position: relative;
}

/* Scroll to bottom button */
.scroll-to-bottom-btn {
    position: absolute;
    bottom: 80px; /* Đặt trên input area */
    left: 50%;
    transform: translateX(-50%);
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: white;
    color: var(--admin-chat-primary);
    border: 2px solid var(--admin-chat-primary);
    cursor: pointer;
    display: none; /* Mặc định ẩn, sẽ được hiển thị bằng JavaScript */
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
    transition: all 0.3s ease;
    z-index: 1000; /* Đảm bảo hiển thị trên các element khác */
    font-size: 18px;
}

.scroll-to-bottom-btn:hover {
    transform: translateX(-50%) translateY(-2px);
    box-shadow: 0 6px 16px rgba(13, 12, 85, 0.4);
    background: var(--admin-chat-primary);
    color: white;
}

.scroll-to-bottom-btn:active {
    transform: translateX(-50%) translateY(0);
}

.admin-chat-messages::-webkit-scrollbar {
    width: 6px;
}

.admin-chat-messages::-webkit-scrollbar-track {
    background: transparent;
}

.admin-chat-messages::-webkit-scrollbar-thumb {
    background: var(--admin-chat-secondary);
    border-radius: 3px;
}

.admin-chat-messages::-webkit-scrollbar-thumb:hover {
    background: var(--admin-chat-primary);
}

.message {
    display: flex;
    margin-bottom: 16px;
    animation: messageSlideIn 0.3s ease;
}

@keyframes messageSlideIn {
    from {
        opacity: 0;
        transform: translateX(-10px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.bot-message {
    justify-content: flex-start;
}

.user-message {
    justify-content: flex-end;
    flex-direction: row-reverse;
    align-items: flex-end;
    margin-left: auto;
}

.message-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    flex-shrink: 0;
    font-size: 14px;
}

.bot-message .message-avatar {
    background: linear-gradient(135deg, var(--admin-chat-primary) 0%, var(--admin-chat-secondary) 100%);
    color: white;
}

.user-message .message-avatar {
    background: var(--admin-chat-accent-2);
    color: white;
    margin-right: 0;
    margin-left: 12px;
}

.message-content {
    background: white;
    padding: 12px 16px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(13, 12, 85, 0.1);
    max-width: 75%;
    word-wrap: break-word;
    border: 1px solid rgba(114, 172, 214, 0.2);
    font-family: 'SVN-Shape', sans-serif;
}

.bot-message .message-content {
    border-top-left-radius: 4px;
    background: white;
    color: var(--admin-chat-primary);
    border-left: 3px solid var(--admin-chat-secondary);
}

.user-message .message-content {
    background: linear-gradient(135deg, var(--admin-chat-primary) 0%, var(--admin-chat-secondary) 100%);
    color: white;
    border-top-right-radius: 4px;
    border: none;
    box-shadow: 0 2px 8px rgba(13, 12, 85, 0.2);
    margin-left: auto;
    margin-right: 0;
}

.message-content p {
    margin: 4px 0;
    font-size: 14px;
    line-height: 1.6;
    font-family: 'SVN-Shape', sans-serif;
}

.message-content ul {
    margin: 8px 0;
    padding-left: 18px;
}

.message-content li {
    margin: 6px 0;
    font-size: 13px;
    font-family: 'SVN-Shape', sans-serif;
}

.admin-chat-input-container {
    flex-shrink: 0;
    padding: 16px 20px;
    background: white;
    border-top: 2px solid var(--admin-chat-accent-1);
    position: relative;
    z-index: 10;
    margin-top: auto; /* Đẩy input xuống dưới cùng */
}

.input-wrapper {
    display: flex;
    gap: 8px;
    align-items: center;
    background: var(--admin-chat-accent-1);
    border-radius: 12px;
    padding: 8px 12px;
    border: 2px solid rgba(114, 172, 214, 0.3);
    transition: all 0.2s ease;
    position: relative;
}

.input-actions-left {
    display: flex;
    gap: 4px;
    align-items: center;
}

.action-btn {
    background: transparent;
    border: none;
    color: var(--admin-chat-primary);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    font-size: 16px;
    padding: 0;
}

.action-btn:hover {
    background: rgba(13, 12, 85, 0.1);
    transform: scale(1.1);
}

.input-wrapper:focus-within {
    border-color: var(--admin-chat-secondary);
    background: white;
    box-shadow: 0 0 0 3px rgba(114, 172, 214, 0.15);
}

.admin-chat-input input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    font-size: 14px;
    color: var(--admin-chat-primary);
    padding: 4px 0;
    font-family: 'SVN-Shape', sans-serif;
}

.admin-chat-input input::placeholder {
    color: rgba(13, 12, 85, 0.5);
    font-family: 'SVN-Shape', sans-serif;
}

.send-btn {
    background: linear-gradient(135deg, var(--admin-chat-primary), var(--admin-chat-secondary));
    border: none;
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    font-family: 'Montserrat', sans-serif;
}

.send-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
    background: linear-gradient(135deg, var(--admin-chat-secondary), var(--admin-chat-primary));
}

.send-btn:active {
    transform: translateY(0);
}

.send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

@media (max-width: 768px) {
    .phusa-admin-chat-widget {
        bottom: 80px; /* Đặt cao hơn trên mobile */
        right: 0.5rem; /* Đồng bộ với phusaSocialToggle trên mobile */
    }
    
    .admin-chat-container {
        width: calc(100vw - 32px);
        height: calc(100vh - 200px);
        right: 16px; /* Vị trí cố định, độc lập với nút mở chat */
        bottom: 90px; /* Vị trí cố định trên mobile */
    }
    
    .admin-chat-container.expanded {
        width: calc(100vw - 20px);
        height: calc(100vh - 120px); /* Giảm chiều cao để không che header */
        max-width: none;
        max-height: calc(100vh - 120px);
        right: 10px;
        bottom: 20px;
    }
}

@media (max-width: 480px) {
    .phusa-admin-chat-widget {
        bottom: 80px; /* Đặt cao hơn trên mobile nhỏ */
        right: 0.5rem; /* Đồng bộ với phusaSocialToggle trên mobile nhỏ */
    }
    
    .admin-chat-container {
        right: 8px; /* Vị trí cố định, độc lập với nút mở chat */
        bottom: 90px; /* Vị trí cố định trên mobile nhỏ */
    }
    
    .admin-chat-container.expanded {
        width: calc(100vw - 10px);
        height: calc(100vh - 120px); /* Giảm chiều cao để không che header */
        max-height: calc(100vh - 120px);
        right: 5px;
        bottom: 10px;
    }
}

.order-back-btn:hover {
    background: rgba(13, 12, 85, 0.1) !important;
    color: #72ACD6 !important;
    transform: translateX(-2px);
}

.order-back-btn:hover i {
    transform: translateX(-2px);
}
</style>

<script>
// Pass PHP data to JavaScript
window.isUserLoggedIn = <?php echo json_encode(auth()->guard('customer')->check()); ?>;
window.currentCustomer = <?php echo json_encode(auth()->guard('customer')->user()); ?>;
window.adminChatI18n = {
    loginRequired: <?php echo json_encode(__('messages.chat.login_required'), 15, 512) ?>,
    loginRequiredSend: <?php echo json_encode(__('messages.chat.login_required_send'), 15, 512) ?>,
    expand: <?php echo json_encode(__('messages.chat.expand'), 15, 512) ?>,
    expandAria: <?php echo json_encode(__('messages.chat.expand_aria'), 15, 512) ?>,
    collapse: <?php echo json_encode(__('messages.chat.collapse'), 15, 512) ?>,
    collapseAria: <?php echo json_encode(__('messages.chat.collapse_aria'), 15, 512) ?>,
    loadingOrders: <?php echo json_encode(__('messages.chat.loading_orders'), 15, 512) ?>,
    orderPrefix: <?php echo json_encode(__('messages.chat.order_prefix'), 15, 512) ?>,
    noOrders: <?php echo json_encode(__('messages.chat.no_orders'), 15, 512) ?>,
    loadOrdersError: <?php echo json_encode(__('messages.chat.load_orders_error'), 15, 512) ?>,
    statusNew: <?php echo json_encode(__('messages.chat.status_new'), 15, 512) ?>,
    statusCancelled: <?php echo json_encode(__('messages.chat.status_cancelled'), 15, 512) ?>,
    statusConfirmed: <?php echo json_encode(__('messages.chat.status_confirmed'), 15, 512) ?>,
    statusPaid: <?php echo json_encode(__('messages.chat.status_paid'), 15, 512) ?>,
    orderSupportTitle: <?php echo json_encode(__('messages.chat.order_support_title'), 15, 512) ?>,
    orderCodeLabel: <?php echo json_encode(__('messages.chat.order_code_label'), 15, 512) ?>,
    orderSupportMessage: <?php echo json_encode(__('messages.chat.order_support_message'), 15, 512) ?>,
    fileMax10Mb: <?php echo json_encode(__('messages.chat.file_max_10mb'), 15, 512) ?>,
    fileInvalidType: <?php echo json_encode(__('messages.chat.file_invalid_type'), 15, 512) ?>,
    uploadErrorPrefix: <?php echo json_encode(__('messages.chat.upload_error_prefix'), 15, 512) ?>,
    uploadErrorGeneric: <?php echo json_encode(__('messages.chat.upload_error_generic'), 15, 512) ?>,
    errorCsrf: <?php echo json_encode(__('messages.chat.error_csrf'), 15, 512) ?>,
    sendFailed: <?php echo json_encode(__('messages.chat.send_failed'), 15, 512) ?>,
};

let isAdminChatOpen = false;
let adminChatSessionId = null;
let adminChatInterval = null;
let adminChatClosedPollingInterval = null; // Polling khi chat đóng
let isChatExpanded = false;
let isChatManuallyClosed = false; // Flag để track xem người dùng đã đóng chat thủ công hay chưa
let chatAttachments = []; // Array chứa attachments đang được upload
let isEmojiPickerOpen = false;
let lastSeenMessageIdInMemory = null; // ID của tin nhắn cuối cùng đã đọc (trong memory)
let currentOrderId = null; // Lưu order_id hiện tại để load lại lịch sử chat
let isFirstTimeOpeningChat = true; // Flag để track xem đây có phải là lần mở chat đầu tiên không

// Load session ID from localStorage on page load
function loadAdminChatSessionId() {
    try {
        // Get current customer ID/email to verify session belongs to this customer
        const currentCustomerId = window.isUserLoggedIn && window.currentCustomer ? 
            (window.currentCustomer.id || window.currentCustomer.email) : null;
        
        if (!currentCustomerId) {
            // Not logged in, don't load session
            return;
        }
        
        const savedData = localStorage.getItem('phusa_admin_chat_session');
        if (savedData) {
            const data = JSON.parse(savedData);
            // Only use saved session if it belongs to current customer
            if (data.customerId === currentCustomerId && data.sessionId) {
                adminChatSessionId = data.sessionId;
                console.log('Loaded session ID from localStorage:', adminChatSessionId);
            } else {
                // Different customer, clear old session
                localStorage.removeItem('phusa_admin_chat_session');
                console.log('Cleared session for different customer');
            }
        }
    } catch (error) {
        console.log('Could not load session ID from localStorage:', error);
    }
}

// Save session ID to localStorage
function saveAdminChatSessionId(sessionId) {
    try {
        // Get current customer ID/email to associate session with customer
        const currentCustomerId = window.isUserLoggedIn && window.currentCustomer ? 
            (window.currentCustomer.id || window.currentCustomer.email) : null;
        
        if (!currentCustomerId) {
            // Not logged in, don't save session
            return;
        }
        
        const data = {
            sessionId: sessionId,
            customerId: currentCustomerId,
            timestamp: Date.now()
        };
        
        localStorage.setItem('phusa_admin_chat_session', JSON.stringify(data));
        console.log('Saved session ID to localStorage:', sessionId);
    } catch (error) {
        console.log('Could not save session ID to localStorage:', error);
    }
}

// Load flag isChatManuallyClosed from localStorage
function loadChatManuallyClosedFlag() {
    try {
        const savedFlag = localStorage.getItem('phusa_admin_chat_manually_closed');
        if (savedFlag === 'true') {
            isChatManuallyClosed = true;
        }
    } catch (error) {
        console.log('Could not load chat manually closed flag:', error);
    }
}

// Save flag isChatManuallyClosed to localStorage
function saveChatManuallyClosedFlag() {
    try {
        localStorage.setItem('phusa_admin_chat_manually_closed', 'true');
    } catch (error) {
        console.log('Could not save chat manually closed flag:', error);
    }
}

// Remove flag isChatManuallyClosed from localStorage
function removeChatManuallyClosedFlag() {
    try {
        localStorage.removeItem('phusa_admin_chat_manually_closed');
    } catch (error) {
        console.log('Could not remove chat manually closed flag:', error);
    }
}

// Initialize session ID on page load
document.addEventListener('DOMContentLoaded', function() {
    loadAdminChatSessionId();
    loadChatManuallyClosedFlag();
});

function toggleAdminChat() {
    const container = document.getElementById('admin-chat-container');
    if (isAdminChatOpen) {
        closeAdminChat();
    } else {
        openAdminChat();
    }
}

function openAdminChat() {
    // Kiểm tra đăng nhập trước
    if (!window.isUserLoggedIn) {
        // Hiển thị thông báo yêu cầu đăng nhập
        if (confirm(window.adminChatI18n.loginRequired)) {
            // Redirect to customer login page
            window.location.href = '<?php echo e(route("fe.auth.login.template")); ?>';
        }
        return;
    }
    
    const container = document.getElementById('admin-chat-container');
    container.classList.add('show');
    isAdminChatOpen = true;
    
    // Reset flag khi người dùng mở chat (có thể là tự động hoặc thủ công)
    isChatManuallyClosed = false;
    removeChatManuallyClosedFlag();
    
    // Lưu flag để biết đây có phải là lần mở chat đầu tiên không
    const isFirstOpen = isFirstTimeOpeningChat;
    if (isFirstTimeOpeningChat) {
        isFirstTimeOpeningChat = false;
    }
    
    // Reset expanded state when opening
    isChatExpanded = false;
    container.classList.remove('expanded');
    updateExpandButton();
    
    // Initialize session if not exists - try to load from localStorage first
    if (!adminChatSessionId) {
        loadAdminChatSessionId();
    }
    
    // If still no session ID, create a new one
    if (!adminChatSessionId) {
        adminChatSessionId = 'admin_chat_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        saveAdminChatSessionId(adminChatSessionId);
    }
    
    // Focus on input
    const input = document.getElementById('admin-chat-input');
    if (input) {
        input.focus();
    }
    
    // Initialize real-time broadcasting
    initAdminChatBroadcasting();
    
    // Load existing messages
    loadAdminMessages();
    
    // Load lastSeenMessageId vào memory khi mở chat
    lastSeenMessageIdInMemory = loadLastSeenMessageId();
    
    // Request notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
    
    // Reset badge khi mở chat (lastSeenMessageId sẽ được cập nhật trong displayAdminMessages)
    updateBadge(0);
    
    // Dừng polling khi chat đóng (nếu đang chạy)
    stopAdminChatClosedPolling();
    
    // Start polling for new messages
    startAdminMessagePolling();
    
    // Thêm event listener cho scroll để kiểm tra và hiển thị/ẩn nút scroll to bottom
    const messagesContainer = document.getElementById('admin-chat-messages');
    if (messagesContainer) {
        messagesContainer.addEventListener('scroll', checkAndShowScrollButton);
        // Kiểm tra lần đầu
        setTimeout(checkAndShowScrollButton, 100);
    }
}

function closeAdminChat() {
    const container = document.getElementById('admin-chat-container');
    container.classList.remove('show');
    container.classList.remove('expanded');
    isAdminChatOpen = false;
    isChatExpanded = false;
    
    // Đánh dấu là người dùng đã đóng chat thủ công
    isChatManuallyClosed = true;
    saveChatManuallyClosedFlag();
    
    stopAdminMessagePolling();
    cleanupAdminChatBroadcasting();
    updateExpandButton();
    
    // Bắt đầu polling khi chat đóng để kiểm tra tin nhắn mới
    startAdminChatClosedPolling();
}

function toggleChatExpand() {
    const container = document.getElementById('admin-chat-container');
    isChatExpanded = !isChatExpanded;
    
    if (isChatExpanded) {
        container.classList.add('expanded');
    } else {
        container.classList.remove('expanded');
    }
    
    updateExpandButton();
}

function updateExpandButton() {
    const expandBtn = document.getElementById('admin-chat-expand-btn');
    if (expandBtn) {
        const icon = expandBtn.querySelector('i');
        if (isChatExpanded) {
            icon.className = 'fa fa-compress';
            expandBtn.title = window.adminChatI18n.collapse;
            expandBtn.setAttribute('aria-label', window.adminChatI18n.collapseAria);
        } else {
            icon.className = 'fa fa-expand';
            expandBtn.title = window.adminChatI18n.expand;
            expandBtn.setAttribute('aria-label', window.adminChatI18n.expandAria);
        }
    }
}

function handleAdminChatToggleKeydown(event) {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggleAdminChat();
    }
}

function handleAdminChatKeyPress(event) {
    if (event.key === 'Enter') {
        event.preventDefault();
        sendAdminChatMessage();
    }
}

// ✅ Debounce timer to prevent spam clicking send button
let sendMessageDebounceTimer = null;

function sendAdminChatMessage() {
    // ✅ Debounce: Prevent spam clicking (300ms delay)
    if (sendMessageDebounceTimer) {
        return; // Already sending, ignore this call
    }
    
    // Kiểm tra đăng nhập trước khi gửi
    if (!window.isUserLoggedIn) {
        if (confirm(window.adminChatI18n.loginRequiredSend)) {
            window.location.href = '<?php echo e(route("fe.auth.login.template")); ?>';
        }
        return;
    }
    
    const input = document.getElementById('admin-chat-input');
    const sendBtn = document.getElementById('admin-chat-send-btn');
    const message = input.value.trim();
    
    // Kiểm tra: phải có message hoặc attachments
    if (!message && (!chatAttachments || chatAttachments.length === 0)) {
        return;
    }
    
    // ✅ Set debounce flag
    sendMessageDebounceTimer = true;
    
    // Disable send button
    if (sendBtn) {
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
    }
    
    // Clear input immediately for better UX
    input.value = '';
    
    // Store message temporarily to add after server confirms
    const tempMessageId = 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    
    // Add user message to chat with temporary ID (will be replaced when server responds)
    // Không truyền senderName cho customer message
    // ✅ Tin nhắn từ customer gửi luôn là từ session_id hiện tại
    addAdminChatMessage(message, 'user', tempMessageId, null, false, null, null, true);
    
    // Khi user vừa gửi, luôn cuộn xuống ngay để thấy tin nhắn vừa gửi
    const messagesContainer = document.getElementById('admin-chat-messages');
    if (messagesContainer) {
        requestAnimationFrame(function() {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
            checkAndShowScrollButton();
        });
    }
    
    // Send to server
    const customerName = window.isUserLoggedIn && window.currentCustomer ? window.currentCustomer.name : null;
    const customerEmail = window.isUserLoggedIn && window.currentCustomer ? window.currentCustomer.email : null;
    const customerPhone = window.isUserLoggedIn && window.currentCustomer ? window.currentCustomer.phone : null;
    
    // Get CSRF token - support both meta tag and cookie
    let csrfToken = null;
    const csrfMeta = document.querySelector('meta[name=csrf-token]');
    if (csrfMeta) {
        csrfToken = csrfMeta.getAttribute('content');
    } else {
        // Fallback: get from cookie
        const cookies = document.cookie.split(';');
        for (let cookie of cookies) {
            const [name, value] = cookie.trim().split('=');
            if (name === 'XSRF-TOKEN') {
                csrfToken = decodeURIComponent(value);
                break;
            }
        }
    }
    
    // If still no token, try to get from Laravel's default cookie name
    if (!csrfToken) {
        const laravelCookie = document.cookie.split(';').find(c => c.trim().startsWith('XSRF-TOKEN='));
        if (laravelCookie) {
            csrfToken = decodeURIComponent(laravelCookie.split('=')[1]);
        }
    }
    
    const headers = {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    };
    
    // Add CSRF token if available
    if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }
    
    // Prepare attachments data
    const attachmentsData = chatAttachments.map(att => ({
        url: att.url,
        name: att.name,
        size: att.size,
        type: att.type,
        mime_type: att.mime_type
    }));
    
    // Kiểm tra session_id trước khi gửi
    if (!adminChatSessionId) {
        console.error('sendAdminChatMessage: No session ID');
        // Tạo session ID nếu chưa có
        adminChatSessionId = 'admin_chat_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        saveAdminChatSessionId(adminChatSessionId);
    }
    
    const requestBody = {
        message: message || null,
        session_id: adminChatSessionId,
        customer_name: customerName,
        customer_email: customerEmail,
        customer_phone: customerPhone,
        page_url: window.location.href
    };
    
    // Chỉ thêm attachments nếu có
    if (attachmentsData.length > 0) {
        requestBody.attachments = attachmentsData;
    }
    
    fetch('/ajax/chat/send-message', {
        method: 'POST',
        headers: headers,
        body: JSON.stringify(requestBody)
    })
    .then(response => {
        if (response.status === 401) {
            // Unauthorized - chưa đăng nhập
            return response.json().then(data => {
                console.error('Unauthorized:', data);
                throw new Error('UNAUTHORIZED');
            });
        }
        if (response.status === 422) {
            // Validation error - trả về JSON với errors
            return response.json().then(data => {
                console.error('Validation error:', data);
                return { success: false, ...data };
            });
        }
        if (!response.ok) {
            // Other errors
            return response.json().then(data => {
                console.error('Error response:', data);
                return { success: false, message: data.message || 'Có lỗi xảy ra', ...data };
            }).catch(err => {
                console.error('Error parsing error response:', err);
                return { success: false, message: 'Có lỗi xảy ra khi gửi tin nhắn (HTTP ' + response.status + ')' };
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Clear attachments after sending
            chatAttachments = [];
            const attachmentsList = document.getElementById('admin-chat-attachments-list');
            if (attachmentsList) {
                attachmentsList.innerHTML = '';
            }
            const previewContainer = document.getElementById('admin-chat-attachments-preview');
            if (previewContainer) {
                previewContainer.style.display = 'none';
            }
            
            // Reload messages immediately to show the actual message from server
            // This ensures the message appears right away even if real-time is slow
            // The displayAdminMessages function will automatically replace the temporary message
            // with the actual one from the server, preventing any flicker
            setTimeout(() => {
                loadAdminMessages();
            }, 200); // Small delay to ensure server has processed the message
        } else {
            console.error('Failed to send message:', data);
            // Remove temporary message on error
            const tempMessage = document.querySelector(`[data-message-id="${tempMessageId}"]`);
            if (tempMessage) {
                tempMessage.remove();
            }
            
            // Hiển thị lỗi chi tiết hơn
            let errorMessage = '❌ Có lỗi xảy ra khi gửi tin nhắn.';
            if (data.message) {
                errorMessage += ' ' + data.message;
            }
            if (data.errors) {
                const errorList = Object.values(data.errors).flat().join(', ');
                if (errorList) {
                    errorMessage += ' ' + errorList;
                }
            }
            addAdminChatMessage(errorMessage, 'bot', null, null, false, null, null);
        }
    })
    .catch(error => {
        console.error('Error sending message:', error);
        
        // Remove temporary message on error
        const tempMessage = document.querySelector(`[data-message-id="${tempMessageId}"]`);
        if (tempMessage) {
            tempMessage.remove();
        }
        
        // Check if it's an authentication error
        if (error.message === 'UNAUTHORIZED' || (error.message && error.message.includes('401'))) {
            if (confirm(window.adminChatI18n.loginRequiredSend)) {
                window.location.href = '<?php echo e(route("fe.auth.login.template")); ?>';
            }
            return;
        }
        
        // Check if it's a CSRF token error
        if (error.message && (error.message.includes('419') || error.message.includes('CSRF'))) {
            // Try to get CSRF token from a fresh page load or cookie
            addAdminChatMessage('⚠️ ' + window.adminChatI18n.errorCsrf, 'bot', null, null, false, null, null);
        } else {
            addAdminChatMessage('❌ ' + window.adminChatI18n.sendFailed, 'bot', null, null, false, null, null);
        }
    })
    .finally(() => {
        // Re-enable send button
        if (sendBtn) {
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="fa fa-paper-plane"></i>';
        }
        
        // ✅ Reset debounce timer after 300ms
        setTimeout(() => {
            sendMessageDebounceTimer = null;
        }, 300);
    });
}

function addAdminChatMessage(content, type, messageId = null, attachments = null, isPinned = false, mentions = null, senderInfo = null, isCurrentSessionMessage = false) {
    const messagesContainer = document.getElementById('admin-chat-messages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}-message`;
    
    // Add message ID for duplicate detection
    if (messageId) {
        messageDiv.setAttribute('data-message-id', messageId);
    }
    
    const avatar = document.createElement('div');
    avatar.className = 'message-avatar';
    avatar.innerHTML = type === 'bot' ? '<i class="fa fa-user-md"></i>' : '<i class="fa fa-user"></i>';
    
    const messageContent = document.createElement('div');
    messageContent.className = 'message-content';
    
    let contentHtml = '';
    
    // Tên admin sẽ được hiển thị bên trong message bubble
    // Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
    if (type === 'bot' && senderInfo) {
        // Ưu tiên admin_name từ database, fallback về senderInfo
        const adminName = senderInfo.name || senderInfo.email || 'Admin';
        contentHtml += `<div style="font-size: 12px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">
            <i class="fa fa-user-md" style="margin-right: 4px;"></i>${escapeHtml(adminName)}
        </div>`;
    }
    
    // Pinned badge
    if (isPinned) {
        contentHtml += '<span style="display: inline-block; background: #ffc107; color: #000; padding: 2px 6px; border-radius: 4px; font-size: 10px; margin-bottom: 5px; font-weight: 600;"><i class="fa fa-thumb-tack"></i> Đã ghim</span><br>';
    }
    
    // Process mentions - create a copy of content to avoid mutating the parameter
    let processedContent = content || '';
    
    // Mentions
    if (mentions && mentions.length > 0) {
        mentions.forEach(mention => {
            processedContent = processedContent.replace(new RegExp('@' + mention.username, 'g'), 
                `<span style="background: #e3f2fd; color: #1976d2; padding: 2px 6px; border-radius: 4px; font-weight: 600;">@${escapeHtml(mention.name)}</span>`);
        });
    }
    
    // Message text
    if (processedContent) {
        contentHtml += `<p>${escapeHtml(processedContent).replace(/\n/g, '<br>')}</p>`;
    }
    
    // Attachments
    if (attachments && attachments.length > 0) {
        attachments.forEach(att => {
            if (att.type === 'image') {
                contentHtml += `<div style="margin-top: 8px;"><img src="${att.url}" alt="${att.name}" style="max-width: 400px; max-height: 350px; width: auto; height: auto; border-radius: 8px; cursor: pointer; display: block;" onclick="window.open('${att.url}', '_blank')"></div>`;
            } else {
                contentHtml += `<div style="margin-top: 8px; padding: 8px; background: #f5f5f5; border-radius: 8px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa fa-file" style="font-size: 24px; color: #666;"></i>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; font-size: 13px;">${escapeHtml(att.name)}</div>
                        <div style="font-size: 11px; color: #666;">${formatFileSize(att.size)}</div>
                    </div>
                    <a href="${att.url}" target="_blank" style="color: var(--admin-chat-primary);"><i class="fa fa-download"></i></a>
                </div>`;
            }
        });
    }
    
    messageContent.innerHTML = contentHtml;
    
    messageDiv.appendChild(avatar);
    messageDiv.appendChild(messageContent);
    
    // Lưu thông tin session_id vào data attribute để phân biệt
    if (isCurrentSessionMessage !== undefined) {
        messageDiv.setAttribute('data-current-session', isCurrentSessionMessage ? 'true' : 'false');
    }
    
    // Tìm tin nhắn chào mừng (nếu có)
    const welcomeMessage = messagesContainer.querySelector('.bot-message:not([data-message-id])');
    
    if (welcomeMessage) {
        if (isCurrentSessionMessage) {
            // Tin nhắn từ session_id hiện tại → thêm vào SAU tin nhắn chào mừng
            // Tìm tin nhắn cuối cùng từ session hiện tại (nếu có) để thêm vào sau nó
            const currentSessionMessages = messagesContainer.querySelectorAll('[data-current-session="true"]');
            if (currentSessionMessages.length > 0) {
                // Thêm vào sau tin nhắn cuối cùng từ session hiện tại
                const lastCurrentMessage = currentSessionMessages[currentSessionMessages.length - 1];
                if (lastCurrentMessage.nextSibling) {
                    messagesContainer.insertBefore(messageDiv, lastCurrentMessage.nextSibling);
                } else {
                    messagesContainer.appendChild(messageDiv);
                }
            } else {
                // Chưa có tin nhắn nào từ session hiện tại, thêm vào sau tin nhắn chào mừng
                if (welcomeMessage.nextSibling) {
                    messagesContainer.insertBefore(messageDiv, welcomeMessage.nextSibling);
                } else {
                    messagesContainer.appendChild(messageDiv);
                }
            }
        } else {
            // Tin nhắn từ session_id cũ → thêm vào TRƯỚC tin nhắn chào mừng
            messagesContainer.insertBefore(messageDiv, welcomeMessage);
        }
    } else {
        // Không có tin nhắn chào mừng, thêm vào cuối như bình thường
        messagesContainer.appendChild(messageDiv);
    }
    
    // Đảm bảo tin nhắn chào mừng luôn ở đúng vị trí sau khi thêm tin nhắn mới
    const welcomeMsg = messagesContainer.querySelector('.bot-message:not([data-message-id])');
    if (welcomeMsg) {
        // Tìm tin nhắn đầu tiên từ session hiện tại (nếu có)
        const firstCurrentSessionMessage = messagesContainer.querySelector('[data-current-session="true"]');
        
        if (firstCurrentSessionMessage) {
            // Có tin nhắn từ session hiện tại → tin nhắn chào mừng phải ở trước tin nhắn đầu tiên
            if (welcomeMsg !== firstCurrentSessionMessage && welcomeMsg.nextSibling !== firstCurrentSessionMessage) {
                messagesContainer.insertBefore(welcomeMsg, firstCurrentSessionMessage);
            }
        } else {
            // Không có tin nhắn từ session hiện tại → tin nhắn chào mừng ở sau tin nhắn cũ cuối cùng
            const oldSessionMessages = Array.from(messagesContainer.children).filter(child => {
                if (child === welcomeMsg || !child.hasAttribute('data-message-id')) return false;
                const isCurrent = child.getAttribute('data-current-session');
                return isCurrent === 'false' || isCurrent === null;
            });
            
            if (oldSessionMessages.length > 0) {
                const lastOldMessage = oldSessionMessages[oldSessionMessages.length - 1];
                if (welcomeMsg !== lastOldMessage.nextSibling) {
                    if (lastOldMessage.nextSibling) {
                        messagesContainer.insertBefore(welcomeMsg, lastOldMessage.nextSibling);
                    } else {
                        messagesContainer.appendChild(welcomeMsg);
                    }
                }
            }
        }
    }
    
    // Scroll to bottom chỉ khi user đang ở gần bottom (đang xem tin nhắn mới)
    if (messagesContainer) {
        const currentScroll = messagesContainer.scrollTop;
        const scrollHeight = messagesContainer.scrollHeight;
        const clientHeight = messagesContainer.clientHeight;
        const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
        
        // Chỉ scroll nếu đang ở gần bottom (trong vòng 150px)
        const isNearBottom = distanceFromBottom < 150;
        
        if (isNearBottom) {
            // Sử dụng requestAnimationFrame để scroll mượt
            requestAnimationFrame(function() {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            });
        }
        
        // Kiểm tra và hiển thị/ẩn nút scroll to bottom
        setTimeout(function() {
            checkAndShowScrollButton();
        }, 100);
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Real-time broadcasting setup
let adminChatEcho = null;
let adminChatChannel = null;

function initAdminChatBroadcasting() {
    // Check if Laravel Echo is available
    if (typeof Echo !== 'undefined') {
        try {
            // Listen to session-specific channel
            if (adminChatSessionId) {
                console.log('initAdminChatBroadcasting: Initializing Echo for session', adminChatSessionId);
                adminChatChannel = Echo.channel('admin-chat.' + adminChatSessionId);
                
                adminChatChannel.listen('.message.sent', (data) => {
                    console.log('Echo: Received message on session channel', data);
                    handleRealTimeMessage(data);
                });
                
                adminChatChannel.listen('.message.read', (data) => {
                    // Handle read status if needed
                    console.log('Message read:', data);
                });
            }
            
            // Also listen to global channel for new conversations
            Echo.channel('admin-chat-global')
                .listen('.message.sent', (data) => {
                    console.log('Echo: Received message on global channel', data);
                    // Only handle if it's for current session
                    if (data.session_id === adminChatSessionId) {
                        handleRealTimeMessage(data);
                    }
                });
        } catch (error) {
            console.error('Error initializing Echo:', error);
            // Fallback to polling if Echo fails
            startAdminMessagePolling();
        }
    } else {
        // Fallback to polling if Echo is not available
        console.log('Laravel Echo not available, using polling');
        startAdminMessagePolling();
    }
}

function handleRealTimeMessage(data) {
    // Only add message if it's not already displayed
    const messagesContainer = document.getElementById('admin-chat-messages');
    if (!messagesContainer) {
        console.log('handleRealTimeMessage: No messages container');
        return;
    }
    
    // Check if message already exists by ID (so sánh cả string và number)
    const messageIdStr = String(data.id);
    const existingMessageById = messagesContainer.querySelector(`[data-message-id="${messageIdStr}"]`);
    if (existingMessageById) {
        console.log('handleRealTimeMessage: Message already displayed, ID:', messageIdStr);
        return; // Message already displayed
    }
    
    // Nếu là tin nhắn từ admin và chat đang mở, đánh dấu có tin nhắn mới
    if (data.sender_type === 'admin' && isAdminChatOpen) {
        const currentScroll = messagesContainer.scrollTop;
        const scrollHeight = messagesContainer.scrollHeight;
        const clientHeight = messagesContainer.clientHeight;
        const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
        
        // Chỉ đánh dấu có tin nhắn mới nếu không ở gần bottom
        if (distanceFromBottom > 100) {
            hasNewMessage = true;
            checkAndShowScrollButton();
        }
    }
    
    // Also check for temporary messages with same content (within last 5 seconds)
    // This prevents duplicate when real-time arrives before temporary message is removed
    const recentMessages = messagesContainer.querySelectorAll('.user-message[data-message-id^="temp_"]');
    const now = Date.now();
    for (let msg of recentMessages) {
        const msgContent = msg.querySelector('.message-content p')?.textContent?.trim();
        const msgTime = parseInt(msg.getAttribute('data-message-id').split('_')[1]);
        if (msgContent === data.message && (now - msgTime) < 5000) {
            // Replace temporary message with actual one
            msg.setAttribute('data-message-id', messageIdStr);
            console.log('handleRealTimeMessage: Replaced temp message with ID:', messageIdStr);
            return;
        }
    }
    
    // Add message based on sender type
    if (data.sender_type === 'admin') {
        // Đảm bảo có nội dung tin nhắn hoặc attachments
        if (data.message || (data.attachments && data.attachments.length > 0)) {
            // ✅ Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
            // Fallback về data.admin nếu admin_name chưa có (cho messages cũ)
            const adminInfo = data.admin_name ? {
                id: data.admin_id,
                name: data.admin_name,
                email: null
            } : (data.admin ? {
                id: data.admin.id,
                name: data.admin.name || data.admin.email,
                email: data.admin.email
            } : null);
            // ✅ Tin nhắn từ admin qua real-time luôn là từ session_id hiện tại
            const isCurrentSession = data.session_id === adminChatSessionId;
            addAdminChatMessage(data.message || '', 'bot', data.id, data.attachments, data.is_pinned, data.mentions, adminInfo, isCurrentSession);
            playNotificationSound();
            
            // Show notification if chat is closed
            if (!isAdminChatOpen) {
                showChatNotification(data.message || 'Có tin nhắn mới', data.id);
            } else {
                // Nếu chat đang mở, kiểm tra xem có phải tin nhắn chưa đọc không
                // KHÔNG cập nhật lastSeenMessageId ngay, chỉ cập nhật khi scroll xuống bottom
                const currentScroll = messagesContainer.scrollTop;
                const scrollHeight = messagesContainer.scrollHeight;
                const clientHeight = messagesContainer.clientHeight;
                const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
                
                // Kiểm tra xem tin nhắn này có phải chưa đọc không
                const lastSeenId = lastSeenMessageIdInMemory || loadLastSeenMessageId() || 0;
                const isUnread = parseInt(data.id) > parseInt(lastSeenId);
                
                // Chỉ hiển thị nút nếu có tin nhắn chưa đọc VÀ không ở gần bottom
                if (isUnread && distanceFromBottom > 100) {
                    checkAndShowScrollButton();
                } else if (distanceFromBottom <= 100) {
                    // Nếu đang ở bottom, tự động đánh dấu là đã đọc
                    lastSeenMessageIdInMemory = parseInt(data.id);
                    saveLastSeenMessageId(data.id);
                    checkAndShowScrollButton(); // Ẩn nút nếu đang hiển thị
                }
            }
        } else {
            console.warn('handleRealTimeMessage: Admin message has no content or attachments, ID:', messageIdStr);
        }
    } else if (data.sender_type === 'customer' && data.session_id === adminChatSessionId) {
        // Only show customer's own messages if they match current session
        console.log('handleRealTimeMessage: Adding customer message, id=', messageIdStr);
        // Không truyền senderName cho customer message
        // ✅ Tin nhắn từ customer qua real-time luôn là từ session_id hiện tại
        const isCurrentSession = data.session_id === adminChatSessionId;
        addAdminChatMessage(data.message || '', 'user', data.id, data.attachments, data.is_pinned, data.mentions, null, isCurrentSession);
    }
}

function playNotificationSound() {
    try {
        // Create audio element for notification sound
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIG2m98OSfTQ8OUKfi8LZjHAY4kdfyzHksBSR3x/DdkEAKFF606euoVRQKRp/g8r5sIQUrgc7y2Yk2CBtpvfDkn00PDlCn4vC2YxwGOJHX8sx5LAUkd8fw3ZBAC');
        audio.volume = 0.3;
        audio.play().catch(e => console.log('Could not play notification sound:', e));
    } catch (error) {
        console.log('Notification sound not available');
    }
}

function showChatNotification(message, messageId = null) {
    // Chỉ cập nhật badge nếu đã đăng nhập
    if (!window.isUserLoggedIn) {
        console.log('showChatNotification: User not logged in');
        return;
    }
    
    // Nếu có messageId và chat đang đóng, cập nhật badge ngay lập tức
    if (messageId && !isAdminChatOpen) {
        const lastSeenId = loadLastSeenMessageId();
        console.log('showChatNotification: messageId=', messageId, 'lastSeenId=', lastSeenId);
        if (messageId > lastSeenId) {
            // Tăng số tin nhắn chưa đọc lên 1
            const badge = document.getElementById('admin-chat-badge');
            if (badge) {
                const currentCount = parseInt(badge.textContent) || 0;
                const newCount = currentCount + 1;
                console.log('showChatNotification: Updating badge from', currentCount, 'to', newCount);
                updateBadge(newCount);
            }
        } else {
            console.log('showChatNotification: Message already seen, not updating badge');
        }
    } else {
        // Nếu không có messageId, cập nhật từ server
        console.log('showChatNotification: No messageId, updating from server');
        updateUnreadMessageCount();
    }
    
    // Show browser notification if permission granted
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('PHUSA Support', {
            body: message.length > 50 ? message.substring(0, 50) + '...' : message,
            icon: '/favicon.ico',
            tag: 'admin-chat-' + adminChatSessionId
        });
    }
}

// Lưu ID tin nhắn cuối cùng đã xem
function saveLastSeenMessageId(messageId) {
    try {
        if (adminChatSessionId) {
            localStorage.setItem('phusa_admin_chat_last_seen_' + adminChatSessionId, messageId.toString());
        }
    } catch (error) {
        console.log('Could not save last seen message ID:', error);
    }
}

// Load ID tin nhắn cuối cùng đã xem
function loadLastSeenMessageId() {
    try {
        if (adminChatSessionId) {
            const savedId = localStorage.getItem('phusa_admin_chat_last_seen_' + adminChatSessionId);
            return savedId ? parseInt(savedId) : 0;
        }
    } catch (error) {
        console.log('Could not load last seen message ID:', error);
    }
    return 0;
}

// Tính và cập nhật số tin nhắn chưa đọc
function updateUnreadMessageCount() {
    if (!window.isUserLoggedIn || !adminChatSessionId) {
        updateBadge(0);
        return;
    }
    
    const lastSeenId = loadLastSeenMessageId();
    
    // Chat thông thường - không cần filter theo order_id
    fetch(`/ajax/chat/get-messages?session_id=${adminChatSessionId}`, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
    })
            .then(response => {
                if (!response.ok || response.status === 401) return null;
                const ct = response.headers.get('content-type');
                if (!ct || !ct.includes('application/json')) return null;
                return response.json();
            })
            .then(data => {
                if (!data) return;
                if (data.success && data.data) {
                    const unreadMessages = data.data.filter(msg => 
                    msg.sender_type === 'admin' && msg.id > lastSeenId
                );
                updateBadge(unreadMessages.length);
            }
        })
        .catch(error => {
            console.error('Error updating unread count:', error);
        });
}

// Cập nhật badge với số tin nhắn chưa đọc
function updateBadge(count) {
    const badge = document.getElementById('admin-chat-badge');
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'flex';
        } else {
            badge.style.display = 'none';
            badge.textContent = '0';
        }
    }
}

// Reset số tin nhắn chưa đọc (khi mở chat)
function resetUnreadMessageCount() {
    // Chỉ reset badge, lastSeenMessageId sẽ được cập nhật trong displayAdminMessages
    updateBadge(0);
}

function startAdminMessagePolling() {
    if (adminChatInterval) {
        clearInterval(adminChatInterval);
    }
    
    // ✅ Poll every 5 seconds để đồng bộ với admin chat và đảm bảo tin nhắn hiển thị nhanh
    // Đồng bộ với admin chat (5s) để cả 2 phía nhận tin nhắn với tốc độ tương đương
    adminChatInterval = setInterval(function() {
        if (isAdminChatOpen && adminChatSessionId) {
            loadAdminMessages();
        }
    }, 5000); // ✅ Poll mỗi 5 giây để đồng bộ với admin chat
    
    // Load messages immediately
    if (isAdminChatOpen && adminChatSessionId) {
        loadAdminMessages();
    }
}

// Polling để kiểm tra tin nhắn mới khi chat đóng
function startAdminChatClosedPolling() {
    // Chỉ bắt đầu polling nếu đã đăng nhập
    if (!window.isUserLoggedIn) {
        return;
    }
    
    if (adminChatClosedPollingInterval) {
        clearInterval(adminChatClosedPollingInterval);
    }
    
    // ✅ Tăng polling interval từ 15s lên 20s để giảm thêm 25% requests khi chat đóng
    // Poll mỗi 20 giây khi chat đóng để kiểm tra tin nhắn mới
    adminChatClosedPollingInterval = setInterval(function() {
        if (!isAdminChatOpen && adminChatSessionId && window.isUserLoggedIn) {
            checkNewMessagesWhenClosed();
        }
    }, 20000); // ✅ Tăng từ 15000ms lên 20000ms (từ 4 requests/phút xuống 3 requests/phút)
}

function stopAdminChatClosedPolling() {
    if (adminChatClosedPollingInterval) {
        clearInterval(adminChatClosedPollingInterval);
        adminChatClosedPollingInterval = null;
    }
}

// Kiểm tra tin nhắn mới khi chat đóng
function checkNewMessagesWhenClosed() {
    // Chỉ kiểm tra nếu đã đăng nhập và có session ID
    if (!window.isUserLoggedIn || !adminChatSessionId) {
        console.log('checkNewMessagesWhenClosed: Not logged in or no session ID');
        return;
    }
    
    console.log('checkNewMessagesWhenClosed: Checking for new messages');
    // Cập nhật số tin nhắn chưa đọc
    updateUnreadMessageCount();
}

function stopAdminMessagePolling() {
    if (adminChatInterval) {
        clearInterval(adminChatInterval);
        adminChatInterval = null;
    }
}

function cleanupAdminChatBroadcasting() {
    if (adminChatChannel) {
        try {
            Echo.leave('admin-chat.' + adminChatSessionId);
            Echo.leave('admin-chat-global');
        } catch (error) {
            console.error('Error leaving channels:', error);
        }
        adminChatChannel = null;
    }
}

function loadAdminMessages() {
    // Load messages theo session_id (chat thông thường)
    if (!adminChatSessionId) {
        console.log('loadAdminMessages: No session ID');
        return;
    }
    
    console.log('loadAdminMessages: Loading messages for session:', adminChatSessionId, 'order_id:', currentOrderId);
    
    // Nếu có order_id, gửi kèm để load lại lịch sử chat cũ
    let url = `/ajax/chat/get-messages?session_id=${adminChatSessionId}`;
    if (currentOrderId) {
        url += `&order_id=${currentOrderId}`;
    }
    
    fetch(url, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
    })
        .then(response => {
            if (response.status === 401) {
                console.warn('Not authenticated, stopping chat polling');
                if (typeof stopAdminMessagePolling === 'function') stopAdminMessagePolling();
                if (typeof stopAdminChatClosedPolling === 'function') stopAdminChatClosedPolling();
                return null;
            }
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const ct = response.headers.get('content-type');
            if (!ct || !ct.includes('application/json')) {
                console.error('Received non-JSON response');
                return null;
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;
            console.log('loadAdminMessages: Received response:', {
                success: data.success,
                messageCount: data.data ? data.data.length : 0,
                hasData: !!data.data
            });
            
            if (data.success && data.data) {
                const adminMessages = data.data.filter(m => m.sender_type === 'admin');
                const customerMessages = data.data.filter(m => m.sender_type === 'customer');
                console.log('loadAdminMessages: Message breakdown:', {
                    total: data.data.length,
                    admin: adminMessages.length,
                    customer: customerMessages.length
                });
                
                displayAdminMessages(data.data);
            } else {
                console.warn('loadAdminMessages: No data in response:', data);
            }
        })
        .catch(error => {
            console.error('Error loading admin messages:', error);
            // Không hiển thị lỗi cho user để tránh làm phiền, chỉ log
        });
}

function displayAdminMessages(messages) {
    const messagesContainer = document.getElementById('admin-chat-messages');
    if (!messagesContainer) return;
    
    // Tìm tin nhắn chào mừng hiện tại (nếu có)
    let welcomeMessage = messagesContainer.querySelector('.bot-message:not([data-message-id])');
    
    // Luôn đảm bảo tin nhắn chào mừng có mặt và ở cuối cùng
    if (!welcomeMessage) {
        const welcomeHtml = `
            <div class="message bot-message">
                <div class="message-avatar">
                    <i class="fa fa-user-md"></i>
                </div>
                <div class="message-content">
                    <p><?php echo e(__('messages.chat.welcome_message')); ?></p>
                    <p><?php echo e(__('messages.chat.support_topics')); ?></p>
                    <ul>
                        <li>• <?php echo e(__('messages.chat.support_product')); ?></li>
                        <li>• <?php echo e(__('messages.chat.support_order')); ?></li>
                        <li>• <?php echo e(__('messages.chat.support_technical')); ?></li>
                        <li>• <?php echo e(__('messages.chat.support_other')); ?></li>
                    </ul>
                    <p style="margin-top: 15px;">
                        <button onclick="showOrderSelection()" style="background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; width: 100%;">
                            <i class="fa fa-shopping-bag" style="margin-right: 8px;"></i>
                            <?php echo e(__('messages.chat.select_order_support')); ?>

                        </button>
                    </p>
                    <p><?php echo e(__('messages.chat.input_message_below')); ?></p>
                </div>
            </div>
        `;
        messagesContainer.insertAdjacentHTML('beforeend', welcomeHtml);
        welcomeMessage = messagesContainer.querySelector('.bot-message:not([data-message-id])');
    }
    
    // Nếu không có messages từ server, chỉ hiển thị tin nhắn chào mừng
    if (!messages || messages.length === 0) {
        const hasOtherMessages = messagesContainer.querySelectorAll('[data-message-id]').length > 0;
        if (!hasOtherMessages) {
            // Chỉ có tin nhắn chào mừng, scroll xuống bottom (tin nhắn chào mừng vẫn ở đầu trong DOM)
            requestAnimationFrame(function() {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            });
        }
        return;
    }
    
    // Lưu scroll position trước khi thêm messages mới
    const scrollHeightBefore = messagesContainer.scrollHeight;
    const scrollTopBefore = messagesContainer.scrollTop;
    const clientHeight = messagesContainer.clientHeight;
    const wasAtBottom = scrollHeightBefore > 0 && (scrollHeightBefore - scrollTopBefore - clientHeight) < 50;
    // isFirstLoad: kiểm tra xem có messages từ server chưa (không tính tin nhắn chào mừng)
    const isFirstLoad = messagesContainer.querySelectorAll('[data-message-id]').length === 0;
    
    // Get existing message IDs to avoid duplicates
    const existingMessageIds = new Set();
    messagesContainer.querySelectorAll('[data-message-id]').forEach(msg => {
        const msgId = msg.getAttribute('data-message-id');
        if (msgId && !msgId.startsWith('temp_')) {
            existingMessageIds.add(msgId);
        }
    });
    
    // Also track messages by content to avoid duplicates from temporary messages
    const existingMessagesByContent = new Map();
    messagesContainer.querySelectorAll('.message').forEach(msg => {
        const content = msg.querySelector('.message-content p')?.textContent?.trim();
        const msgId = msg.getAttribute('data-message-id');
        if (content && msgId) {
            existingMessagesByContent.set(content, msgId);
        }
    });
    
    // Track if there's a new admin message
    let hasNewAdminMessage = false;
    
    // Add new messages that don't exist yet
    messages.forEach(function(message) {
        // Hiển thị tin nhắn nếu có message text HOẶC có attachments
        const hasMessage = message.message && message.message.trim() !== '';
        const hasAttachments = message.attachments && Array.isArray(message.attachments) && message.attachments.length > 0;
        
        if (hasMessage || hasAttachments) {
            // Đảm bảo message.id được chuyển thành string để so sánh chính xác
            const messageId = String(message.id || '');
            const messageContent = message.message ? message.message.trim() : '';
            
            // Skip if message already exists by ID (so sánh cả string và number)
            if (existingMessageIds.has(messageId) || existingMessageIds.has(String(parseInt(messageId)))) {
                console.log('displayAdminMessages: Skipping duplicate message ID:', messageId);
                return;
            }
            
            // Check if there's a temporary message with same content (for customer messages only)
            if (message.sender_type === 'customer' && hasMessage) {
                const tempMsgId = existingMessagesByContent.get(messageContent);
                if (tempMsgId && tempMsgId.startsWith('temp_')) {
                    // Replace temporary message with actual one
                    const tempMsg = messagesContainer.querySelector(`[data-message-id="${tempMsgId}"]`);
                    if (tempMsg) {
                        tempMsg.setAttribute('data-message-id', messageId);
                        existingMessageIds.add(messageId);
                        console.log('displayAdminMessages: Replaced temp message with ID:', messageId);
                        return;
                    }
                }
            }
            
            // Kiểm tra xem tin nhắn này thuộc session_id hiện tại hay session_id cũ
            const messageSessionId = message.session_id || message.sessionId;
            const isCurrentSessionMessage = messageSessionId === adminChatSessionId;
            
            // Add new message - đảm bảo tin nhắn từ admin luôn được thêm
            if (message.sender_type === 'admin') {
                // ✅ Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
                // Fallback về message.admin nếu admin_name chưa có (cho messages cũ)
                const adminInfo = message.admin_name ? {
                    id: message.admin_id,
                    name: message.admin_name,
                    email: null
                } : (message.admin ? {
                    id: message.admin.id,
                    name: message.admin.name || message.admin.email,
                    email: message.admin.email
                } : null);
                addAdminChatMessage(messageContent, 'bot', message.id, message.attachments, message.is_pinned, message.mentions, adminInfo, isCurrentSessionMessage);
                hasNewAdminMessage = true;
                // Thêm vào existingMessageIds ngay để tránh duplicate
                existingMessageIds.add(messageId);
            } else if (message.sender_type === 'customer') {
                addAdminChatMessage(messageContent, 'user', message.id, message.attachments, message.is_pinned, message.mentions, null, isCurrentSessionMessage); // No senderName for customer
                // Thêm vào existingMessageIds ngay để tránh duplicate
                existingMessageIds.add(messageId);
            }
        }
    });
    
    // Đảm bảo tin nhắn chào mừng luôn ở đúng vị trí: sau tin nhắn session_id cũ, trước tin nhắn session_id hiện tại
    const welcomeMsg = messagesContainer.querySelector('.bot-message:not([data-message-id])');
    if (welcomeMsg) {
        // Tìm tin nhắn đầu tiên từ session hiện tại (nếu có)
        const firstCurrentSessionMessage = messagesContainer.querySelector('[data-current-session="true"]');
        
        if (firstCurrentSessionMessage) {
            // Có tin nhắn từ session hiện tại → tin nhắn chào mừng phải ở trước tin nhắn đầu tiên
            if (welcomeMsg !== firstCurrentSessionMessage && welcomeMsg.nextSibling !== firstCurrentSessionMessage) {
                messagesContainer.insertBefore(welcomeMsg, firstCurrentSessionMessage);
            }
        } else {
            // Không có tin nhắn từ session hiện tại → tin nhắn chào mừng ở sau tin nhắn cũ cuối cùng (hoặc ở cuối nếu không có tin nhắn cũ)
            // Tìm tin nhắn cũ cuối cùng (có data-current-session="false" hoặc không có attribute này)
            const oldSessionMessages = Array.from(messagesContainer.children).filter(child => {
                if (child === welcomeMsg || !child.hasAttribute('data-message-id')) return false;
                const isCurrent = child.getAttribute('data-current-session');
                return isCurrent === 'false' || isCurrent === null;
            });
            
            if (oldSessionMessages.length > 0) {
                // Có tin nhắn cũ, đảm bảo tin nhắn chào mừng ở sau tin nhắn cũ cuối cùng
                const lastOldMessage = oldSessionMessages[oldSessionMessages.length - 1];
                if (welcomeMsg !== lastOldMessage.nextSibling) {
                    if (lastOldMessage.nextSibling) {
                        messagesContainer.insertBefore(welcomeMsg, lastOldMessage.nextSibling);
                    } else {
                        messagesContainer.appendChild(welcomeMsg);
                    }
                }
            } else if (welcomeMsg !== messagesContainer.lastChild) {
                // Không có tin nhắn cũ nào, tin nhắn chào mừng ở cuối
                messagesContainer.appendChild(welcomeMsg);
            }
        }
    }
    
    // Nếu chat đang mở, cập nhật lastSeenMessageId với ID của tin nhắn mới nhất từ admin
    // CHỈ khi đang ở bottom (đã xem tất cả tin nhắn)
    if (isAdminChatOpen && window.isUserLoggedIn) {
        const messagesContainer = document.getElementById('admin-chat-messages');
        if (messagesContainer) {
            const currentScroll = messagesContainer.scrollTop;
            const scrollHeight = messagesContainer.scrollHeight;
            const clientHeight = messagesContainer.clientHeight;
            const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
            
            // Chỉ cập nhật lastSeenMessageId nếu đang ở bottom
            if (distanceFromBottom <= 100) {
                const adminMessages = messages.filter(m => m.sender_type === 'admin');
                if (adminMessages.length > 0) {
                    const latestAdminMessage = adminMessages[adminMessages.length - 1];
                    const latestId = parseInt(latestAdminMessage.id);
                    if (latestId > (lastSeenMessageIdInMemory || 0)) {
                        lastSeenMessageIdInMemory = latestId;
                        saveLastSeenMessageId(latestId);
                    }
                    updateBadge(0); // Reset badge khi đang mở chat
                }
            }
        }
    }
    // Nếu chat đang đóng, số tin nhắn chưa đọc sẽ được cập nhật bởi updateUnreadMessageCount() trong polling
    
    // Xử lý scroll thông minh
    if (messagesContainer) {
        // Nếu là lần load đầu tiên, luôn scroll xuống bottom để hiển thị tin nhắn mới nhất
        if (isFirstLoad) {
            requestAnimationFrame(function() {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            });
        } else if (wasAtBottom) {
            // Nếu đang ở bottom trước khi load, scroll xuống bottom sau khi load
            requestAnimationFrame(function() {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            });
        } else {
            // Nếu đang đọc tin nhắn cũ, giữ nguyên vị trí scroll tương đối
            const scrollHeightAfter = messagesContainer.scrollHeight;
            const diff = scrollHeightAfter - scrollHeightBefore;
            if (diff > 0) {
                requestAnimationFrame(function() {
                    messagesContainer.scrollTop = scrollTopBefore + diff;
                });
            }
        }
        
        // Load lastSeenMessageId vào memory
        if (isAdminChatOpen) {
            lastSeenMessageIdInMemory = loadLastSeenMessageId();
        }
        
        // Kiểm tra và hiển thị/ẩn nút scroll to bottom
        checkAndShowScrollButton();
    }
}

// Kiểm tra và hiển thị/ẩn nút scroll to bottom (chỉ khi có tin nhắn chưa đọc)
function checkAndShowScrollButton() {
    const messagesContainer = document.getElementById('admin-chat-messages');
    const scrollButton = document.getElementById('admin-chat-scroll-to-bottom');
    
    if (!messagesContainer || !scrollButton) return;
    
    const currentScroll = messagesContainer.scrollTop;
    const scrollHeight = messagesContainer.scrollHeight;
    const clientHeight = messagesContainer.clientHeight;
    const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
    
    // Lấy tin nhắn cuối cùng trong container (chỉ tin nhắn từ admin)
    // Tìm tất cả message có class bot-message
    const botMessages = messagesContainer.querySelectorAll('.bot-message[data-message-id]');
    let lastAdminMessageId = 0;
    botMessages.forEach(msg => {
        const msgId = parseInt(msg.getAttribute('data-message-id'));
        // Chỉ lấy ID không phải temp_ (tin nhắn thật từ server)
        if (!isNaN(msgId) && !msgId.toString().startsWith('temp_') && msgId > lastAdminMessageId) {
            lastAdminMessageId = msgId;
        }
    });
    
    // Lấy lastSeenMessageId (từ memory hoặc localStorage)
    if (!lastSeenMessageIdInMemory) {
        lastSeenMessageIdInMemory = loadLastSeenMessageId();
    }
    const lastSeenId = lastSeenMessageIdInMemory || 0;
    
    // Kiểm tra xem có tin nhắn chưa đọc không
    const hasUnreadMessages = lastAdminMessageId > lastSeenId;
    
    // Chỉ hiển thị nút nếu có tin nhắn chưa đọc VÀ không ở gần bottom
    if (hasUnreadMessages && distanceFromBottom > 100) {
        scrollButton.style.display = 'flex';
    } else {
        scrollButton.style.display = 'none';
        // Nếu đã ở bottom, tự động đánh dấu tất cả tin nhắn là đã đọc
        if (distanceFromBottom <= 100 && lastAdminMessageId > 0) {
            lastSeenMessageIdInMemory = lastAdminMessageId;
            saveLastSeenMessageId(lastAdminMessageId);
        }
    }
}

// Scroll xuống bottom khi click nút
function scrollToBottomCustomerChat() {
    const messagesContainer = document.getElementById('admin-chat-messages');
    if (messagesContainer) {
        messagesContainer.scrollTo({
            top: messagesContainer.scrollHeight,
            behavior: 'smooth'
        });
        
        // Lấy tin nhắn cuối cùng từ admin và đánh dấu là đã đọc
        setTimeout(function() {
            const botMessages = messagesContainer.querySelectorAll('.bot-message[data-message-id]');
            let lastAdminMessageId = 0;
            botMessages.forEach(msg => {
                const msgId = parseInt(msg.getAttribute('data-message-id'));
                // Chỉ lấy ID không phải temp_ (tin nhắn thật từ server)
                if (!isNaN(msgId) && !msgId.toString().startsWith('temp_') && msgId > lastAdminMessageId) {
                    lastAdminMessageId = msgId;
                }
            });
            
            if (lastAdminMessageId > 0) {
                lastSeenMessageIdInMemory = lastAdminMessageId;
                saveLastSeenMessageId(lastAdminMessageId);
            }
            
            // Ẩn nút sau khi scroll
            checkAndShowScrollButton();
        }, 500);
    }
}

// Order selection functions
function showOrderSelection() {
    const messagesContainer = document.getElementById('admin-chat-messages');
    const orderSelection = document.getElementById('admin-chat-order-selection');
    
    if (messagesContainer) messagesContainer.style.display = 'none';
    if (orderSelection) orderSelection.style.display = 'block';
    
    // Load orders
    loadCustomerOrders();
}

function closeOrderSelection() {
    const messagesContainer = document.getElementById('admin-chat-messages');
    const orderSelection = document.getElementById('admin-chat-order-selection');
    
    if (messagesContainer) messagesContainer.style.display = 'block';
    if (orderSelection) orderSelection.style.display = 'none';
}

function loadCustomerOrders() {
    const ordersList = document.getElementById('admin-chat-orders-list');
    if (!ordersList) return;
    
    ordersList.innerHTML = `<div style="text-align: center; padding: 20px; color: #666;"><i class="fa fa-spinner fa-spin"></i> ${window.adminChatI18n.loadingOrders}</div>`;
    
    fetch('/ajax/chat/get-orders', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
    })
        .then(response => {
            if (!response.ok || response.status === 401) return null;
            const ct = response.headers.get('content-type');
            if (!ct || !ct.includes('application/json')) return null;
            return response.json();
        })
        .then(data => {
            if (!data) return;
            if (data.success && data.data && data.data.length > 0) {
                let html = '<div style="display: flex; flex-direction: column; gap: 10px;">';
                data.data.forEach(order => {
                    const statusBadge = getOrderStatusBadge(order.status, order.payment);
                    html += `
                        <div onclick="selectOrder(${order.id}, '${order.code}')" style="padding: 8px 15px; background: white; border: 2px solid #EEFFFF; border-radius: 8px; cursor: pointer; transition: all 0.3s ease; width: 96%; max-width: 96%; margin: 0 auto; box-sizing: border-box;" onmouseover="this.style.borderColor='#72ACD6'; this.style.transform='translateX(5px)'" onmouseout="this.style.borderColor='#EEFFFF'; this.style.transform='translateX(0)'">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                                <strong style="color: #0D0C55; font-size: 15px;">${window.adminChatI18n.orderPrefix}${order.code}</strong>
                                ${statusBadge}
                            </div>
                            <div style="font-size: 13px; color: #666;">
                                <i class="fa fa-calendar" style="margin-right: 5px;"></i>${order.created_at}
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                ordersList.innerHTML = html;
            } else {
                ordersList.innerHTML = `<div style="text-align: center; padding: 20px; color: #666;"><i class="fa fa-shopping-bag" style="font-size: 48px; color: #ddd; margin-bottom: 10px;"></i><p>${window.adminChatI18n.noOrders}</p></div>`;
            }
        })
        .catch(error => {
            console.error('Error loading orders:', error);
            ordersList.innerHTML = `<div style="text-align: center; padding: 20px; color: #e74c3c;"><i class="fa fa-exclamation-triangle"></i> ${window.adminChatI18n.loadOrdersError}</div>`;
        });
}

function getOrderStatusBadge(status, payment) {
    let badgeClass = 'badge-primary';
    let badgeText = window.adminChatI18n.statusNew;
    
    if (status === 'cancle') {
        badgeClass = 'badge-danger';
        badgeText = window.adminChatI18n.statusCancelled;
    } else if (status === 'confirm') {
        badgeClass = 'badge-warning';
        badgeText = window.adminChatI18n.statusConfirmed;
    } else if (payment === 'paid') {
        badgeClass = 'badge-success';
        badgeText = window.adminChatI18n.statusPaid;
    }
    
    return `<span class="badge ${badgeClass}" style="padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;">${badgeText}</span>`;
}

function selectOrder(orderId, orderCode) {
    // Initialize session if not exists
    if (!adminChatSessionId) {
        adminChatSessionId = 'admin_chat_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        saveAdminChatSessionId(adminChatSessionId);
    }
    
    // Lưu order_id để load lại lịch sử chat
    currentOrderId = orderId;
    
    // Close order selection and show chat
    closeOrderSelection();
    
    // Load lại messages với order_id để hiển thị lịch sử chat cũ
    loadAdminMessages();
    
    // Format tin nhắn chỉ hiển thị ID đơn hàng
    const displayOrderCode = orderCode || '#' + orderId;
    let orderMessage = `📦 ${window.adminChatI18n.orderSupportTitle}\n\n`;
    orderMessage += `🔹 ${window.adminChatI18n.orderCodeLabel}: ${displayOrderCode}\n\n`;
    orderMessage += `${window.adminChatI18n.orderSupportMessage}`;
    
    // Store message temporarily to add after server confirms
    const tempMessageId = 'temp_order_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    
    // Thêm tin nhắn vào UI với temp ID (sẽ được replace khi server trả về)
    // Giữ nguyên lịch sử chat hiện tại để không phá vị trí "xin chào" giữa tin cũ/tin mới
    // và đánh dấu đây là tin nhắn của session hiện tại.
    addAdminChatMessage(orderMessage, 'user', tempMessageId, null, false, null, null, true);
    
    // Khi user chọn hỗ trợ đơn hàng, cuộn xuống ngay để thấy tin nhắn vừa gửi
    const orderMessagesContainer = document.getElementById('admin-chat-messages');
    if (orderMessagesContainer) {
        requestAnimationFrame(function() {
            orderMessagesContainer.scrollTop = orderMessagesContainer.scrollHeight;
            checkAndShowScrollButton();
        });
    }
    
    // Gửi tin nhắn đến server
    const customerEmail = window.isUserLoggedIn && window.currentCustomer ? window.currentCustomer.email : null;
    const customerPhone = window.isUserLoggedIn && window.currentCustomer ? window.currentCustomer.phone : null;
    
    // Get CSRF token
    let csrfToken = null;
    const csrfMeta = document.querySelector('meta[name=csrf-token]');
    if (csrfMeta) {
        csrfToken = csrfMeta.getAttribute('content');
    } else {
        const cookies = document.cookie.split(';');
        for (let cookie of cookies) {
            const [name, value] = cookie.trim().split('=');
            if (name === 'XSRF-TOKEN') {
                csrfToken = decodeURIComponent(value);
                break;
            }
        }
    }
    
    const headers = {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    };
    
    if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }
    
    fetch('/ajax/chat/send-message', {
        method: 'POST',
        headers: headers,
        body: JSON.stringify({
            message: orderMessage,
            session_id: adminChatSessionId,
            customer_name: customerName,
            customer_email: customerEmail,
            customer_phone: customerPhone,
            page_url: window.location.href,
            order_id: orderId // Gửi order_id trong metadata để admin biết
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Message sent successfully - reload messages để hiển thị tin nhắn mới và lịch sử
            setTimeout(() => {
                loadAdminMessages();
            }, 200);
        } else {
            console.error('Error sending order chat message:', data.message);
            // Remove temporary message on error
            const tempMessage = document.querySelector(`[data-message-id="${tempMessageId}"]`);
            if (tempMessage) {
                tempMessage.remove();
            }
        }
    })
    .catch(error => {
        console.error('Error sending order chat message:', error);
        // Remove temporary message on error
        const tempMessage = document.querySelector(`[data-message-id="${tempMessageId}"]`);
        if (tempMessage) {
            tempMessage.remove();
        }
    });
}

// Emoji picker functions
function toggleEmojiPicker() {
    const picker = document.getElementById('admin-chat-emoji-picker');
    if (picker) {
        isEmojiPickerOpen = !isEmojiPickerOpen;
        picker.style.display = isEmojiPickerOpen ? 'block' : 'none';
    }
}

function insertEmoji(emoji) {
    const input = document.getElementById('admin-chat-input');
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

// File upload functions
function handleFileSelect(event) {
    const files = event.target.files;
    if (!files || files.length === 0) return;
    
    Array.from(files).forEach(file => {
        // Validate file size (10MB max)
        if (file.size > 10 * 1024 * 1024) {
            alert(`${window.adminChatI18n.fileMax10Mb} (${file.name})`);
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
            alert(`${window.adminChatI18n.fileInvalidType} (${file.name})`);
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
    
    // Get CSRF token
    let csrfToken = null;
    const csrfMeta = document.querySelector('meta[name=csrf-token]');
    if (csrfMeta) {
        csrfToken = csrfMeta.getAttribute('content');
    }
    
    const headers = {
        'X-Requested-With': 'XMLHttpRequest'
    };
    
    if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }
    
    // Show preview
    const previewId = 'preview_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    addAttachmentPreview(file, previewId);
    
    fetch('/ajax/chat/upload-attachment', {
        method: 'POST',
        headers: headers,
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update preview with server data
            chatAttachments.push(data.data);
            updateAttachmentPreview(previewId, data.data);
        } else {
            // Remove preview on error
            removeAttachmentPreview(previewId);
            alert(window.adminChatI18n.uploadErrorPrefix + (data.message || window.adminChatI18n.uploadErrorGeneric));
        }
    })
    .catch(error => {
        console.error('Error uploading file:', error);
        removeAttachmentPreview(previewId);
        alert(window.adminChatI18n.uploadErrorGeneric);
    });
}

function addAttachmentPreview(file, previewId) {
    const previewContainer = document.getElementById('admin-chat-attachments-preview');
    const attachmentsList = document.getElementById('admin-chat-attachments-list');
    
    if (!previewContainer || !attachmentsList) return;
    
    previewContainer.style.display = 'block';
    
    const previewDiv = document.createElement('div');
    previewDiv.id = previewId;
    previewDiv.style.cssText = 'position: relative; width: 80px; height: 80px; border-radius: 8px; overflow: hidden; background: #f0f0f0; display: flex; align-items: center; justify-content: center;';
    
    if (file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.style.cssText = 'max-width: 100%; max-height: 100%; object-fit: cover;';
        previewDiv.appendChild(img);
    } else {
        const icon = document.createElement('i');
        icon.className = 'fa fa-file';
        icon.style.cssText = 'font-size: 32px; color: #666;';
        previewDiv.appendChild(icon);
    }
    
    const removeBtn = document.createElement('button');
    removeBtn.innerHTML = '<i class="fa fa-times"></i>';
    removeBtn.style.cssText = 'position: absolute; top: 4px; right: 4px; background: rgba(0,0,0,0.6); color: white; border: none; border-radius: 50%; width: 20px; height: 20px; cursor: pointer; font-size: 10px; display: flex; align-items: center; justify-content: center;';
    removeBtn.onclick = () => removeAttachmentPreview(previewId);
    previewDiv.appendChild(removeBtn);
    
    attachmentsList.appendChild(previewDiv);
}

function updateAttachmentPreview(previewId, attachmentData) {
    const preview = document.getElementById(previewId);
    if (preview && attachmentData.url) {
        // Update với URL từ server
        const img = preview.querySelector('img');
        if (img) {
            img.src = attachmentData.url;
        }
    }
}

function removeAttachmentPreview(previewId) {
    const preview = document.getElementById(previewId);
    if (preview) {
        preview.remove();
        
        // Remove from chatAttachments array
        chatAttachments = chatAttachments.filter(att => att.previewId !== previewId);
        
        // Hide preview container if no attachments
        const attachmentsList = document.getElementById('admin-chat-attachments-list');
        if (attachmentsList && attachmentsList.children.length === 0) {
            const previewContainer = document.getElementById('admin-chat-attachments-preview');
            if (previewContainer) {
                previewContainer.style.display = 'none';
            }
        }
    }
}

// Close emoji picker when clicking outside
document.addEventListener('click', function(event) {
    const picker = document.getElementById('admin-chat-emoji-picker');
    const emojiBtn = document.getElementById('emoji-btn');
    
    if (picker && isEmojiPickerOpen && 
        !picker.contains(event.target) && 
        !emojiBtn.contains(event.target)) {
        toggleEmojiPicker();
    }
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Load session ID from localStorage
    loadAdminChatSessionId();
    
    // Load flag isChatManuallyClosed from localStorage
    loadChatManuallyClosedFlag();
    
    // Cập nhật số tin nhắn chưa đọc từ server
    if (window.isUserLoggedIn) {
        setTimeout(function() {
            if (adminChatSessionId) {
                updateUnreadMessageCount();
            }
        }, 500);
    }
    
    // Request notification permission on page load
    if ('Notification' in window && Notification.permission === 'default') {
        // Don't request immediately, wait for user interaction
        // Notification.requestPermission();
    }
    
    // Bắt đầu polling để kiểm tra tin nhắn mới khi chat đóng
    // Chỉ chạy nếu đã đăng nhập, có session ID và chat đang đóng
    // Sử dụng setTimeout để đảm bảo loadAdminChatSessionId() đã hoàn thành
    setTimeout(function() {
        if (window.isUserLoggedIn && adminChatSessionId && !isAdminChatOpen) {
            startAdminChatClosedPolling();
        }
    }, 100);
});
</script>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/admin-chat-widget.blade.php ENDPATH**/ ?>