@extends('backend.dashboard.layout')

@section('title')
    {{ $seo['meta_title'] ?? __('content.admin_chat.title') }}
@endsection

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('content.admin_chat.title')])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>{{ $seo['meta_title'] ?? __('content.admin_chat.title') }}</h5>
                    <div class="ibox-tools">
                        <span class="badge badge-primary" id="unread-count">{{ $unreadCount }}</span>
                        <a class="collapse-link">
                            <i class="fa fa-chevron-up"></i>
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <!-- Statistics Row -->
                    @if(isset($stats))
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-icon bg-primary">
                                    <i class="fa fa-comments"></i>
                                </div>
                                <div class="stat-content">
                                    <h3>{{ $stats['total_messages'] }}</h3>
                                    <p>{{ __('content.admin_chat.total_messages') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-icon bg-warning">
                                    <i class="fa fa-envelope"></i>
                                </div>
                                <div class="stat-content">
                                    <h3>{{ $stats['unread_messages'] }}</h3>
                                    <p>{{ __('content.admin_chat.unread') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-icon bg-success">
                                    <i class="fa fa-users"></i>
                                </div>
                                <div class="stat-content">
                                    <h3>{{ $stats['total_conversations'] }}</h3>
                                    <p>{{ __('content.admin_chat.conversations') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-icon bg-info">
                                    <i class="fa fa-clock-o"></i>
                                </div>
                                <div class="stat-content">
                                    <h3>{{ $stats['avg_response_time'] }}p</h3>
                                    <p>{{ __('content.admin_chat.avg_response_time') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    <div class="row">
                        <!-- Conversations List -->
                        <div class="col-md-3">
                            <div class="chat-users">
                                <div class="ibox-title">
                                    <h5>{{ __('content.admin_chat.conversation_list') }} <span class="badge badge-success" id="conversation-count">{{ $conversations->count() }}</span></h5>
                                </div>
                                <div class="ibox-content" style="padding: 0; max-height: 600px; overflow-y: auto;">
                                    <div id="conversations-list">
                                        @if($conversations->count() > 0)
                                            @foreach($conversations as $conversation)
                                                <div class="chat-user conversation-item" data-session-id="{{ $conversation->session_id }}">
                                                    <div class="chat-user-name">
                                                        <strong>{{ $conversation->customer_name ?? __('content.admin_chat.anonymous_customer') }}</strong>
                                                        @if($conversation->unread_count > 0)
                                                            <span class="badge badge-danger">{{ $conversation->unread_count }}</span>
                                                        @endif
                                                        <br>
                                                        <small class="text-muted">
                                                            {{ \Carbon\Carbon::parse($conversation->last_message_at)->diffForHumans() }} - {{ __('content.admin_chat.messages_count', ['count' => $conversation->message_count]) }}
                                                        </small>
                                                        @if($conversation->customer_code)
                                                            <br><small class="text-info"><strong>{{ __('content.admin_chat.customer_code') }}:</strong> {{ $conversation->customer_code }}</small>
                                                        @endif
                                                        @if($conversation->customer_email)
                                                            <br><small class="text-info">{{ $conversation->customer_email }}</small>
                                                        @endif
                                                        @if($conversation->customer_phone)
                                                            <br><small class="text-info">{{ $conversation->customer_phone }}</small>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="text-center text-muted" style="padding: 20px;">
                                                <i class="fa fa-comments-o fa-3x"></i>
                                                <p>{{ __('content.admin_chat.no_conversations') }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Chat Window -->
                        <div class="col-md-9">
                            <div class="chat-view">
                                <div class="ibox-title">
                                    <h5 id="chat-title">{{ __('content.admin_chat.select_conversation') }}</h5>
                                </div>
                                <div class="ibox-content" style="padding: 0; position: relative;">
                                    <div id="chat-messages" style="height: 550px; overflow-y: auto; padding: 15px; position: relative;">
                                        <div class="text-center text-muted" style="padding: 50px;">
                                            <i class="fa fa-comments fa-3x"></i>
                                            <p>{{ __('content.admin_chat.select_conversation_hint') }}</p>
                                        </div>
                                    </div>
                                    <!-- Scroll to bottom button - Đặt ngoài chat-messages để không bị xóa khi clear -->
                                    <button id="admin-chat-scroll-to-bottom" class="scroll-to-bottom-btn" onclick="scrollToBottomAdminChat()" title="{{ __('content.admin_chat.new_message_title') }}" style="display: none;">
                                        <i class="fa fa-chevron-down"></i>
                                    </button>
                                    <div id="chat-input" style="display: none; padding: 16px 20px; background: white; border-top: 2px solid #e7eaec;">
                                        <!-- Attachment preview area -->
                                        <div id="admin-chat-attachments-preview" style="display: none; padding: 10px; background: #f5f5f5; border-bottom: 1px solid #ddd; margin-bottom: 10px; border-radius: 8px;">
                                            <div id="admin-chat-attachments-list" style="display: flex; flex-wrap: wrap; gap: 8px;"></div>
                                        </div>
                                        
                                        <!-- Input Wrapper giống customer chat -->
                                        <div class="input-wrapper" style="position: relative;">
                                            <div class="input-actions-left">
                                                <button onclick="toggleEmojiPicker()" class="action-btn" id="emoji-btn" title="Emoji" type="button" aria-label="{{ __('content.admin_chat.choose_emoji') }}">
                                                    <i class="fa fa-smile-o"></i>
                                                </button>
                                                <input type="file" id="admin-chat-file-input" multiple accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.txt" style="display: none;" onchange="handleFileSelect(event)">
                                                <button onclick="document.getElementById('admin-chat-file-input').click()" class="action-btn" title="{{ __('content.admin_chat.send_file') }}" type="button" aria-label="{{ __('content.admin_chat.send_file') }}">
                                                    <i class="fa fa-paperclip"></i>
                                                </button>
                                        </div>
                                            <input type="text" id="message-input" placeholder="{{ __('content.admin_chat.input_placeholder') }}" maxlength="5000" autocomplete="off" aria-label="{{ __('content.admin_chat.input_placeholder') }}">
                                            <button class="send-btn" id="send-button" aria-label="{{ __('content.admin_chat.send_message') }}" type="button">
                                                <i class="fa fa-paper-plane" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Emoji picker -->
                                        <div id="admin-chat-emoji-picker" style="display: none; position: absolute; bottom: 60px; left: 20px; background: white; border: 1px solid #ddd; border-radius: 8px; padding: 10px; width: 280px; max-height: 250px; overflow-y: auto; overflow-x: hidden; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.chat-users .ibox-content {
    scrollbar-width: thin;
    scrollbar-color: #72ACD6 transparent;
}

.chat-users .ibox-content::-webkit-scrollbar {
    width: 6px;
}

.chat-users .ibox-content::-webkit-scrollbar-track {
    background: transparent;
}

.chat-users .ibox-content::-webkit-scrollbar-thumb {
    background: #72ACD6;
    border-radius: 3px;
}

.chat-users .ibox-content::-webkit-scrollbar-thumb:hover {
    background: #0D0C55;
}

.chat-user {
    padding: 8px 12px;
    border-bottom: 1px solid #e7eaec;
    cursor: pointer;
    transition: background-color 0.3s;
}

.chat-user:hover {
    background-color: #f5f5f5;
}

.chat-user.active {
    background-color: #e3f2fd;
    border-left: 3px solid #2196f3;
}

.chat-user-name {
    font-size: 13px;
}

.chat-user-name strong {
    font-size: 14px;
}

.chat-user-name small {
    font-size: 11px;
}

.conversation-item {
    position: relative;
}

.conversation-item.has-new-message {
    border-left: 3px solid #ffc107;
    background-color: #fff3cd;
}

@keyframes pulseHighlight {
    0% {
        background-color: #fff3cd;
        box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7);
    }
    50% {
        background-color: #ffe69c;
        box-shadow: 0 0 0 10px rgba(255, 193, 7, 0);
    }
    100% {
        background-color: #fff3cd;
        box-shadow: 0 0 0 0 rgba(255, 193, 7, 0);
    }
}

.badge {
    font-size: 10px;
    padding: 3px 6px;
}

.chat-message {
    margin-bottom: 15px;
    display: flex;
    align-items: flex-start;
    clear: both;
    animation: fadeInUp 0.3s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.chat-message .message-bubble {
    position: relative;
    z-index: 1;
}

.chat-message.admin {
    justify-content: flex-end;
}

.chat-message.customer {
    justify-content: flex-start;
}

.message-bubble {
    max-width: 70%;
    min-width: 50px;
    min-height: 20px;
    padding: 10px 15px;
    border-radius: 18px;
    word-wrap: break-word;
    display: inline-block;
}

.chat-message.admin .message-bubble {
    background-color: #007bff;
    color: white;
    border-bottom-right-radius: 5px;
    box-shadow: 0 2px 4px rgba(0,123,255,0.3);
    position: relative;
}

.chat-message.admin .message-bubble::after {
    content: '';
    position: absolute;
    right: -8px;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-left: 8px solid #007bff;
    border-top: 8px solid transparent;
    border-bottom: 8px solid transparent;
}

.chat-message.customer .message-bubble {
    background-color: #f1f3f4;
    color: #333;
    border-bottom-left-radius: 5px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    position: relative;
}

.chat-message.customer .message-bubble::before {
    content: '';
    position: absolute;
    left: -8px;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-right: 8px solid #f1f3f4;
    border-top: 8px solid transparent;
    border-bottom: 8px solid transparent;
}

.message-time {
    font-size: 11px;
    color: #999;
    margin-top: 5px;
}

.chat-message.admin .message-time {
    text-align: right;
}

.chat-message.customer .message-time {
    text-align: left;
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
    background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
    color: white;
    border: none;
    cursor: pointer;
    display: none; /* Mặc định ẩn, sẽ được hiển thị bằng JavaScript */
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
    transition: all 0.3s ease;
    z-index: 1000; /* Tăng z-index để đảm bảo hiển thị trên cùng */
    font-size: 18px;
}

.scroll-to-bottom-btn:hover {
    transform: translateX(-50%) translateY(-2px);
    box-shadow: 0 6px 16px rgba(13, 12, 85, 0.4);
    background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
}

.scroll-to-bottom-btn:active {
    transform: translateX(-50%) translateY(0);
}

#chat-messages {
    background-color: #fafafa;
    scrollbar-width: thin;
    scrollbar-color: #72ACD6 transparent;
    position: relative;
}

#chat-messages::-webkit-scrollbar {
    width: 6px;
}

#chat-messages::-webkit-scrollbar-track {
    background: transparent;
}

#chat-messages::-webkit-scrollbar-thumb {
    background: #72ACD6;
    border-radius: 3px;
}

#chat-messages::-webkit-scrollbar-thumb:hover {
    background: #0D0C55;
}

/* Input Wrapper - giống customer chat */
.input-wrapper {
    display: flex;
    gap: 8px;
    align-items: center;
    background: #EEFFFF;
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
    color: #0D0C55;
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
    border-color: #72ACD6;
    background: white;
    box-shadow: 0 0 0 3px rgba(114, 172, 214, 0.15);
}

#message-input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    font-size: 14px;
    color: #0D0C55;
    padding: 4px 0;
}

#message-input::placeholder {
    color: rgba(13, 12, 85, 0.5);
}

.send-btn {
    background: linear-gradient(135deg, #0D0C55, #72ACD6);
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
}

.send-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
    background: linear-gradient(135deg, #72ACD6, #0D0C55);
}

.send-btn:active {
    transform: translateY(0);
}

.send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}
</style>

<script>
let currentSessionId = null;
let chatAttachments = []; // Array chứa attachments đang được upload
let isEmojiPickerOpen = false; // Flag để track emoji picker state
let lastSeenMessageIdInMemory = 0; // Track last seen message ID from customer
const adminChatI18n = @json(trans('content.admin_chat'));
const acT = function(key, fallback) {
    const value = adminChatI18n[key];
    return (value === undefined || value === null || value === '') ? fallback : value;
};

// Kiểm tra session_id từ URL parameter khi trang load
$(document).ready(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const sessionIdFromUrl = urlParams.get('session_id');
    
    if (sessionIdFromUrl) {
        // Đợi một chút để đảm bảo conversations đã load
        setTimeout(function() {
            // Kiểm tra xem conversation có tồn tại không
            const conversationItem = $(`.conversation-item[data-session-id="${sessionIdFromUrl}"]`);
            if (conversationItem.length > 0) {
                // Conversation đã có trong list, chọn nó
                selectConversation(sessionIdFromUrl);
            } else {
                // Conversation chưa có trong list, load messages trực tiếp
                currentSessionId = sessionIdFromUrl;
                loadMessages(sessionIdFromUrl);
                $('#chat-input').show();
            }
        }, 500);
    }
});
let refreshInterval = null;
let adminChatEcho = null;
let adminChatGlobalChannel = null;
let messagePollingInterval = null; // Polling interval cho messages

$(document).ready(function() {
    // Load conversations on page load
    loadConversations();
    
    // Initialize real-time broadcasting
    initAdminChatBroadcasting();
    
    // Set up event handlers
    $('.conversation-item').on('click', function() {
        const sessionId = $(this).data('session-id');
        selectConversation(sessionId);
    });
    
    $('#send-button').on('click', function() {
        sendMessage();
    });
    
    $('#message-input').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            sendMessage();
        }
    });
    
    // Auto refresh conversations every 5 seconds để tự động hiển thị tin nhắn mới
    refreshInterval = setInterval(function() {
        console.log('🔄 Auto refreshing conversations list...');
        loadConversations();
        updateUnreadCount();
    }, 5000); // ✅ Refresh mỗi 5 giây để cập nhật danh sách conversations và unread count
    
    console.log('✅ Conversations auto-refresh started (interval: 5s)');
    
    // Start message polling for current session (if any)
    startMessagePolling();
    
    // Request notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        $(document).one('click', function() {
            Notification.requestPermission();
        });
    }
});

function initAdminChatBroadcasting() {
    // Check if Laravel Echo is available
    if (typeof Echo !== 'undefined') {
        try {
            // Listen to global channel for all new messages
            adminChatGlobalChannel = Echo.channel('admin-chat-global');
            
            adminChatGlobalChannel.listen('.message.sent', (data) => {
                handleRealTimeMessage(data);
            });
            
            adminChatGlobalChannel.listen('.message.read', (data) => {
                // Update read status if needed
                if (data.session_id === currentSessionId) {
                    loadMessages(currentSessionId);
                }
            });
            
            console.log('Admin chat broadcasting initialized');
        } catch (error) {
            console.error('Error initializing Echo:', error);
        }
    } else {
        console.log('Laravel Echo not available, using polling only');
    }
}

function handleRealTimeMessage(data) {
    // Play notification sound
    playNotificationSound();
    
    // If message is for current session
    if (data.session_id === currentSessionId) {
        const messagesContainer = $('#chat-messages');
        
        // Nếu là tin nhắn từ customer, kiểm tra xem có phải tin nhắn chưa đọc không
        if (data.sender_type === 'customer') {
            const container = messagesContainer[0];
            if (container) {
                const currentScroll = messagesContainer.scrollTop();
                const scrollHeight = container.scrollHeight;
                const clientHeight = container.clientHeight;
                const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
                
                // Kiểm tra xem tin nhắn này có phải chưa đọc không
                const lastSeenId = lastSeenMessageIdInMemory || loadLastSeenMessageId(currentSessionId) || 0;
                const isUnread = parseInt(data.id) > parseInt(lastSeenId);
                
                // Chỉ hiển thị nút nếu có tin nhắn chưa đọc VÀ không ở gần bottom
                if (isUnread && distanceFromBottom > 100) {
                    // Dùng appendMode để chỉ load tin nhắn mới, không reload toàn bộ
                    // Điều này giữ nguyên scroll position và không tự động cập nhật lastSeenMessageId
                    loadMessages(currentSessionId, true); // true = appendMode
                    setTimeout(function() {
                        checkAndShowScrollButtonAdmin();
                    }, 300);
                } else if (distanceFromBottom <= 100) {
                    // Nếu đang ở bottom, tự động đánh dấu là đã đọc
                    lastSeenMessageIdInMemory = parseInt(data.id);
                    saveLastSeenMessageId(currentSessionId, data.id);
                    // Reload messages để có đầy đủ data
                    loadMessages(currentSessionId, true); // Dùng appendMode để chỉ load tin nhắn mới
                    // Ẩn nút nếu đang hiển thị
                    setTimeout(function() {
                        checkAndShowScrollButtonAdmin();
                    }, 300);
                } else {
                    // Reload messages để có đầy đủ data (appendMode để không scroll)
                    loadMessages(currentSessionId, true);
                }
            } else {
                loadMessages(currentSessionId);
            }
        } else {
            // Tin nhắn từ admin, chỉ reload
            loadMessages(currentSessionId);
        }
    }
    
    // Always reload conversations to update unread count
    loadConversations();
    updateUnreadCount();
    
    // Show browser notification if permission granted
    if ('Notification' in window && Notification.permission === 'granted') {
        const senderName = data.sender_type === 'customer' 
            ? (data.customer_name || acT('anonymous_customer', 'Customer')) 
            : 'Admin';
        new Notification(acT('new_message_title', 'New message') + ' - ' + senderName, {
            body: data.message.length > 50 ? data.message.substring(0, 50) + '...' : data.message,
            icon: '/favicon.ico',
            tag: 'admin-chat-' + data.session_id
        });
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

function loadConversations() {
    console.log('📋 Loading conversations...');
    $.get('{{ route("admin-chat.conversations") }}')
        .done(function(response) {
            if (response.success) {
                console.log('✅ Conversations loaded:', {
                    count: response.data.length,
                    conversations: response.data.map(c => ({
                        session_id: c.session_id,
                        customer_name: c.customer_name,
                        unread_count: c.unread_count
                    }))
                });
                updateConversationsList(response.data);
                updateUnreadCount();
            } else {
                console.warn('⚠️ Conversations response not successful:', response);
            }
        })
        .fail(function(xhr, status, error) {
            console.error('❌ Failed to load conversations:', {
                status: status,
                error: error,
                xhr: xhr
            });
        });
}

function updateConversationsList(conversations) {
    const container = $('#conversations-list');
    
    // Lưu session ID đang active trước khi update
    const activeSessionId = currentSessionId;
    
    // Lưu danh sách conversation cũ để so sánh unread count
    const oldConversations = {};
    container.find('.conversation-item').each(function() {
        const sessionId = $(this).data('session-id');
        const oldUnreadCount = parseInt($(this).find('.badge-danger').text()) || 0;
        oldConversations[sessionId] = oldUnreadCount;
    });
    
    container.empty();
    
    if (conversations.length === 0) {
        container.html(`
            <div class="text-center text-muted" style="padding: 20px;">
                <i class="fa fa-comments-o fa-3x"></i>
                <p>${acT('no_conversations', 'No conversations yet')}</p>
            </div>
        `);
        return;
    }
    
    conversations.forEach(function(conversation) {
        const unreadBadge = conversation.unread_count > 0 ? 
            `<span class="badge badge-danger">${conversation.unread_count}</span>` : '';
        
        const customerCode = conversation.customer_code ? 
            `<br><small class="text-info"><strong>${acT('customer_code', 'Customer code')}:</strong> ${conversation.customer_code}</small>` : '';
        
        const email = conversation.customer_email ? 
            `<br><small class="text-info">${conversation.customer_email}</small>` : '';
        
        const phone = conversation.customer_phone ? 
            `<br><small class="text-info">${conversation.customer_phone}</small>` : '';
        
        const timeAgo = new Date(conversation.last_message_at).toLocaleString('vi-VN');
        
        // Kiểm tra xem có tin nhắn mới không (unread count tăng lên)
        const oldUnreadCount = oldConversations[conversation.session_id] || 0;
        const hasNewMessage = conversation.unread_count > oldUnreadCount && conversation.session_id !== activeSessionId;
        
        // Luôn thêm class 'has-new-message' nếu có unread_count > 0 và không phải conversation đang active
        // Điều này đảm bảo conversation có tin nhắn chưa đọc sẽ luôn được highlight
        const hasUnread = conversation.unread_count > 0 && conversation.session_id !== activeSessionId;
        const unreadClass = hasUnread ? ' has-new-message' : '';
        const activeClass = conversation.session_id === activeSessionId ? ' active' : '';
        
        const item = $(`
            <div class="chat-user conversation-item${activeClass}${unreadClass}" data-session-id="${conversation.session_id}">
                <div class="chat-user-name">
                    <strong>${conversation.customer_name || acT('anonymous_customer', 'Anonymous customer')}</strong>
                    ${unreadBadge}
                    <br>
                    <small class="text-muted">
                        ${timeAgo} - ${acT('messages_count', ':count messages').replace(':count', conversation.message_count)}
                    </small>
                    ${customerCode}
                    ${email}
                    ${phone}
                </div>
            </div>
        `);
        
        container.append(item);
        
        // Nếu có tin nhắn mới (unread_count tăng), thêm animation pulse để làm nổi bật
        if (hasNewMessage) {
            // Thêm animation pulse để highlight khi có tin nhắn mới
            item.css({
                'animation': 'pulseHighlight 2s ease-in-out'
            });
            
            // Sau animation, vẫn giữ highlight nếu vẫn còn unread (class has-new-message đã được thêm ở trên)
            setTimeout(function() {
                item.css('animation', ''); // Xóa animation nhưng giữ class và CSS từ class has-new-message
            }, 2000);
        }
    });
    
    // Re-bind click events
    $('.conversation-item').on('click', function() {
        const sessionId = $(this).data('session-id');
        selectConversation(sessionId);
    });
    
    // Cập nhật conversation count
    $('#conversation-count').text(conversations.length);
}

function selectConversation(sessionId) {
    currentSessionId = sessionId;
    
    // Load lastSeenMessageId vào memory khi chọn conversation
    lastSeenMessageIdInMemory = loadLastSeenMessageId(sessionId);
    
    // Update active conversation
    $('.conversation-item').removeClass('active');
    $(`.conversation-item[data-session-id="${sessionId}"]`).addClass('active');
    
    // Load messages for this conversation (this will also mark as read)
    loadMessages(sessionId);
    
    // Cập nhật trạng thái unread cho conversation này
    updateConversationUnreadStatus(sessionId);
    
    // Show chat input
    $('#chat-input').show();
    
    // Thêm event listener cho scroll để kiểm tra và hiển thị/ẩn nút scroll to bottom
    const messagesContainer = $('#chat-messages');
    if (messagesContainer.length) {
        messagesContainer.off('scroll', checkAndShowScrollButtonAdmin); // Remove old listener
        messagesContainer.on('scroll', checkAndShowScrollButtonAdmin);
        // Kiểm tra lần đầu
        setTimeout(checkAndShowScrollButtonAdmin, 100);
    }
    
    // Start polling for new messages in this conversation
    startMessagePolling();
}

function loadMessages(sessionId, appendMode = false) {
    $.get('{{ route("admin-chat.messages") }}', { session_id: sessionId })
        .done(function(response) {
            if (response.success) {
                // Nếu là append mode, chỉ append tin nhắn mới (chưa có trong DOM)
                if (appendMode) {
                    const container = $('#chat-messages');
                    const existingIds = new Set();
                    container.find('[data-message-id]').each(function() {
                        const id = $(this).attr('data-message-id');
                        if (id && !id.toString().startsWith('temp_')) {
                            existingIds.add(parseInt(id));
                        }
                    });
                    
                    // Chỉ lấy tin nhắn mới
                    const newMessages = response.data.filter(msg => !existingIds.has(parseInt(msg.id)));
                    if (newMessages.length > 0) {
                        console.log('Polling: Found', newMessages.length, 'new messages', {
                            messageIds: newMessages.map(m => m.id),
                            customerMessages: newMessages.filter(m => m.sender_type === 'customer').length
                        });
                        displayMessages(newMessages, true);
                        // Kiểm tra và hiển thị nút scroll to bottom sau khi có tin nhắn mới
                        setTimeout(function() {
                            checkAndShowScrollButtonAdmin();
                        }, 300);
                    } else {
                        // Không có tin nhắn mới, vẫn kiểm tra nút (có thể đã scroll xuống)
                        setTimeout(function() {
                            checkAndShowScrollButtonAdmin();
                        }, 100);
                    }
                } else {
                    displayMessages(response.data, false);
                }
                updateUnreadCount();
            }
        })
        .fail(function() {
            console.error('Failed to load messages');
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

function formatFileSize(bytes) {
    if (!bytes || bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function displayMessages(messages, appendMode = false) {
    const container = $('#chat-messages');
    
    // Lưu scroll position trước khi thay đổi content (cho append mode)
    const containerElement = container[0];
    let scrollTopBefore = 0;
    let scrollHeightBefore = 0;
    let isNearBottom = false;
    
    if (appendMode && containerElement) {
        scrollTopBefore = container.scrollTop();
        scrollHeightBefore = containerElement.scrollHeight;
        const clientHeight = containerElement.clientHeight;
        const distanceFromBottom = scrollHeightBefore - scrollTopBefore - clientHeight;
        isNearBottom = distanceFromBottom < 150; // Trong vòng 150px từ bottom
    }
    
    // Nếu không phải append mode, clear container trước
    if (!appendMode) {
        container.empty();
        
        if (messages.length === 0) {
            container.html(`
                <div class="text-center text-muted" style="padding: 50px;">
                    <i class="fa fa-comments fa-3x"></i>
                    <p>${acT('no_messages', 'No messages yet')}</p>
                </div>
            `);
            return;
        }
    } else {
        // Append mode: xóa placeholder nếu có
        container.find('.text-center.text-muted').remove();
    }
    
    messages.forEach(function(message) {
        const messageClass = message.sender_type === 'admin' ? 'admin' : 'customer';
        const time = new Date(message.created_at).toLocaleTimeString('vi-VN', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        // Escape HTML để tránh XSS
        const escapedMessage = escapeHtml(message.message || '');
        
        // Hiển thị badge đơn hàng nếu message có order_id trong metadata
        let orderBadge = '';
        if (message.metadata && message.metadata.order_id) {
            const orderCode = message.metadata.order_code || ('#' + message.metadata.order_id);
            orderBadge = `<span class="badge badge-info" style="margin-bottom: 5px; font-size: 11px; padding: 3px 8px;">
                <i class="fa fa-shopping-bag"></i> ${acT('order', 'Order')} ${orderCode}
            </span><br>`;
        }
        
        // Pinned badge
        let pinnedBadge = '';
        if (message.is_pinned) {
            pinnedBadge = `<span class="badge badge-warning" style="margin-bottom: 5px; font-size: 11px; padding: 3px 8px; background: #ffc107; color: #000;">
                <i class="fa fa-thumb-tack"></i> ${acT('pinned', 'Pinned')}
            </span><br>`;
        }
        
        // Mentions
        let mentionsHtml = '';
        if (message.mentions && message.mentions.length > 0) {
            mentionsHtml = '<div style="margin-bottom: 5px;">';
            message.mentions.forEach(mention => {
                mentionsHtml += `<span class="badge badge-primary" style="font-size: 10px; padding: 2px 6px; margin-right: 4px; background: #e3f2fd; color: #1976d2;">
                    @${escapeHtml(mention.name || mention.username)}
                </span>`;
            });
            mentionsHtml += '</div>';
        }
        
        // Attachments
        let attachmentsHtml = '';
        if (message.attachments && message.attachments.length > 0) {
            message.attachments.forEach(att => {
                if (att.type === 'image') {
                    attachmentsHtml += `<div style="margin-top: 8px;">
                        <img src="${att.url}" alt="${escapeHtml(att.name)}" style="max-width: 300px; max-height: 300px; border-radius: 8px; cursor: pointer; border: 1px solid #ddd;" onclick="window.open('${att.url}', '_blank')">
                    </div>`;
                } else {
                    const fileSize = att.size ? formatFileSize(att.size) : '';
                    attachmentsHtml += `<div style="margin-top: 8px; padding: 8px; background: #f5f5f5; border-radius: 8px; display: flex; align-items: center; gap: 8px; max-width: 300px;">
                        <i class="fa fa-file" style="font-size: 24px; color: #666;"></i>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 600; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${escapeHtml(att.name)}</div>
                            ${fileSize ? `<div style="font-size: 10px; color: #666;">${fileSize}</div>` : ''}
                        </div>
                        <a href="${att.url}" target="_blank" style="color: #007bff; text-decoration: none;"><i class="fa fa-download"></i></a>
                    </div>`;
                }
            });
        }
        
        // Kiểm tra xem message đã tồn tại chưa (tránh duplicate)
        const existingMessage = container.find(`[data-message-id="${message.id}"]`);
        if (existingMessage.length > 0) {
            return; // Skip nếu đã có
        }
        
        // Lấy tên admin nếu là tin nhắn từ admin - đặt vào trong message bubble
        // Ưu tiên sử dụng admin_name từ database (đã được lưu khi tạo message)
        let adminNameHtml = '';
        if (messageClass === 'admin') {
            // Ưu tiên admin_name từ database, fallback về message.admin.name
            const adminName = message.admin_name || (message.admin && message.admin.name) || (message.admin && message.admin.email) || 'Admin';
            adminNameHtml = `<div style="font-size: 12px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">
                ${escapeHtml(adminName)}
            </div>`;
        }
        
        const messageHtml = $(`
            <div class="chat-message ${messageClass}" data-message-id="${message.id}">
                <div class="message-bubble">
                    ${pinnedBadge}
                    ${orderBadge}
                    ${mentionsHtml}
                    ${adminNameHtml}
                    ${escapedMessage ? `<div>${escapedMessage.replace(/\n/g, '<br>')}</div>` : ''}
                    ${attachmentsHtml}
                    <div class="message-time">${time}</div>
                </div>
            </div>
        `);
        
        container.append(messageHtml);
    });
    
    // Smart scrolling: chỉ scroll nếu đang ở gần bottom hoặc là initial load
    if (containerElement) {
        if (!appendMode) {
            // Initial load: luôn scroll xuống bottom
            requestAnimationFrame(function() {
                container.scrollTop(containerElement.scrollHeight);
            });
            
            // Cập nhật lastSeenMessageId nếu đang ở bottom
            setTimeout(function() {
                const customerMessages = messages.filter(m => m.sender_type === 'customer');
                if (customerMessages.length > 0) {
                    const latestCustomerMessage = customerMessages[customerMessages.length - 1];
                    const latestId = parseInt(latestCustomerMessage.id);
                    if (latestId > (lastSeenMessageIdInMemory || 0)) {
                        lastSeenMessageIdInMemory = latestId;
                        saveLastSeenMessageId(currentSessionId, latestId);
                    }
                }
            }, 100);
        } else if (isNearBottom) {
            // Append mode và đang ở gần bottom: scroll xuống
            requestAnimationFrame(function() {
                container.scrollTop(containerElement.scrollHeight);
            });
            
            // Cập nhật lastSeenMessageId khi scroll xuống bottom
            setTimeout(function() {
                const customerMessages = messages.filter(m => m.sender_type === 'customer');
                if (customerMessages.length > 0) {
                    const latestCustomerMessage = customerMessages[customerMessages.length - 1];
                    const latestId = parseInt(latestCustomerMessage.id);
                    if (latestId > (lastSeenMessageIdInMemory || 0)) {
                        lastSeenMessageIdInMemory = latestId;
                        saveLastSeenMessageId(currentSessionId, latestId);
                    }
                }
                // Kiểm tra và ẩn nút sau khi đánh dấu đã đọc
                checkAndShowScrollButtonAdmin();
            }, 100);
        } else {
            // Append mode nhưng đang đọc tin nhắn cũ: giữ nguyên vị trí scroll
            const scrollHeightAfter = containerElement.scrollHeight;
            const diff = scrollHeightAfter - scrollHeightBefore;
            if (diff > 0) {
                requestAnimationFrame(function() {
                    container.scrollTop(scrollTopBefore + diff);
                });
            }
            // Kiểm tra và hiển thị nút nếu có tin nhắn chưa đọc
            setTimeout(function() {
                checkAndShowScrollButtonAdmin();
            }, 100);
        }
    }
    
    // Load lastSeenMessageId vào memory (chỉ khi chưa có hoặc là initial load)
    if (currentSessionId && (!lastSeenMessageIdInMemory || !appendMode)) {
        const loadedId = loadLastSeenMessageId(currentSessionId);
        if (loadedId > (lastSeenMessageIdInMemory || 0)) {
            lastSeenMessageIdInMemory = loadedId;
        }
    }
    
    // Kiểm tra và hiển thị/ẩn nút scroll to bottom (chỉ khi không phải append mode hoặc đã xử lý ở trên)
    if (!appendMode) {
        setTimeout(function() {
            checkAndShowScrollButtonAdmin();
        }, 100);
    }
}

// Kiểm tra và hiển thị/ẩn nút scroll to bottom (chỉ khi có tin nhắn chưa đọc từ customer)
function checkAndShowScrollButtonAdmin() {
    const messagesContainer = $('#chat-messages');
    const scrollButton = $('#admin-chat-scroll-to-bottom');
    
    if (!messagesContainer.length || !scrollButton.length || !currentSessionId) {
        console.log('checkAndShowScrollButtonAdmin: Missing elements', {
            hasContainer: messagesContainer.length > 0,
            hasButton: scrollButton.length > 0,
            sessionId: currentSessionId
        });
        return;
    }
    
    // Kiểm tra xem có messages nào trong container không
    const allMessages = messagesContainer.find('.chat-message[data-message-id]');
    if (allMessages.length === 0) {
        console.log('checkAndShowScrollButtonAdmin: No messages in DOM');
        scrollButton.css('display', 'none');
        return;
    }
    
    const container = messagesContainer[0];
    const currentScroll = messagesContainer.scrollTop();
    const scrollHeight = container.scrollHeight;
    const clientHeight = container.clientHeight;
    const distanceFromBottom = scrollHeight - currentScroll - clientHeight;
    
    // Lấy tin nhắn cuối cùng trong container (chỉ tin nhắn từ customer)
    // Dùng jQuery selector để đảm bảo tìm đúng
    const customerMessages = messagesContainer.find('.chat-message.customer[data-message-id]');
    let lastCustomerMessageId = 0;
    customerMessages.each(function() {
        const msgId = parseInt($(this).attr('data-message-id'));
        // Chỉ lấy ID không phải temp_ (tin nhắn thật từ server)
        if (!isNaN(msgId) && !msgId.toString().startsWith('temp_') && msgId > lastCustomerMessageId) {
            lastCustomerMessageId = msgId;
        }
    });
    
    // Lấy lastSeenMessageId (từ memory hoặc localStorage)
    if (!lastSeenMessageIdInMemory) {
        lastSeenMessageIdInMemory = loadLastSeenMessageId(currentSessionId);
    }
    const lastSeenId = lastSeenMessageIdInMemory || 0;
    
    // Kiểm tra xem có tin nhắn chưa đọc không
    const hasUnreadMessages = lastCustomerMessageId > lastSeenId;
    
    // Debug: Log tất cả customer message IDs để kiểm tra
    const allCustomerIds = [];
    customerMessages.each(function() {
        const msgId = parseInt($(this).attr('data-message-id'));
        if (!isNaN(msgId) && !msgId.toString().startsWith('temp_')) {
            allCustomerIds.push(msgId);
        }
    });
    
    // Debug: Log tất cả message types để kiểm tra
    const adminMessages = messagesContainer.find('.chat-message.admin[data-message-id]');
    const allMessageTypes = {
        customer: customerMessages.length,
        admin: adminMessages.length,
        total: allMessages.length
    };
    
    console.log('checkAndShowScrollButtonAdmin:', {
        lastCustomerMessageId,
        lastSeenId,
        hasUnreadMessages,
        distanceFromBottom,
        shouldShow: hasUnreadMessages && distanceFromBottom > 100,
        messageTypes: allMessageTypes,
        allCustomerIds: allCustomerIds.sort((a, b) => b - a).slice(0, 10), // Top 10 IDs
        currentSessionId: currentSessionId
    });
    
    // Chỉ hiển thị nút nếu có tin nhắn chưa đọc VÀ không ở gần bottom
    if (hasUnreadMessages && distanceFromBottom > 100) {
        scrollButton.css('display', 'flex'); // Dùng flex để hiển thị đúng (giống CSS)
        console.log('✅ Scroll button SHOWN');
    } else {
        scrollButton.css('display', 'none'); // Dùng css thay vì hide() để đảm bảo
        // Nếu đã ở bottom, tự động đánh dấu tất cả tin nhắn là đã đọc
        if (distanceFromBottom <= 100 && lastCustomerMessageId > 0) {
            lastSeenMessageIdInMemory = lastCustomerMessageId;
            saveLastSeenMessageId(currentSessionId, lastCustomerMessageId);
        }
        console.log('❌ Scroll button HIDDEN', {
            reason: !hasUnreadMessages ? 'no unread messages' : 'at bottom'
        });
    }
}

// Scroll xuống bottom khi click nút (admin chat)
function scrollToBottomAdminChat() {
    const messagesContainer = $('#chat-messages');
    if (messagesContainer.length) {
        messagesContainer.animate({
            scrollTop: messagesContainer[0].scrollHeight
        }, 300);
        
        // Lấy tin nhắn cuối cùng từ customer và đánh dấu là đã đọc
        setTimeout(function() {
            const customerMessages = messagesContainer.find('.chat-message.customer[data-message-id]');
            let lastCustomerMessageId = 0;
            customerMessages.each(function() {
                const msgId = parseInt($(this).attr('data-message-id'));
                // Chỉ lấy ID không phải temp_ (tin nhắn thật từ server)
                if (!isNaN(msgId) && !msgId.toString().startsWith('temp_') && msgId > lastCustomerMessageId) {
                    lastCustomerMessageId = msgId;
                }
            });
            
            if (lastCustomerMessageId > 0) {
                lastSeenMessageIdInMemory = lastCustomerMessageId;
                saveLastSeenMessageId(currentSessionId, lastCustomerMessageId);
                console.log('Marked messages as read, lastCustomerMessageId:', lastCustomerMessageId);
            }
            
            // Ẩn nút sau khi scroll
            checkAndShowScrollButtonAdmin();
        }, 500);
    }
}

// Load last seen message ID từ localStorage
function loadLastSeenMessageId(sessionId) {
    if (!sessionId) return 0;
    try {
        const key = 'admin_chat_last_seen_message_id_' + sessionId;
        const value = localStorage.getItem(key);
        return value ? parseInt(value) : 0;
    } catch (e) {
        console.error('Error loading last seen message ID:', e);
        return 0;
    }
}

// Save last seen message ID vào localStorage
function saveLastSeenMessageId(sessionId, messageId) {
    if (!sessionId || !messageId) return;
    try {
        const key = 'admin_chat_last_seen_message_id_' + sessionId;
        localStorage.setItem(key, messageId.toString());
    } catch (e) {
        console.error('Error saving last seen message ID:', e);
    }
}

function sendMessage() {
    const message = $('#message-input').val().trim();
    
    // Kiểm tra: phải có message hoặc attachments
    if ((!message || message === '') && (!chatAttachments || chatAttachments.length === 0)) {
        return;
    }
    
    if (!currentSessionId) return;
    
    // Disable send button during sending
    const sendButton = $('#send-button');
    const originalText = sendButton.html();
    sendButton.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
    
    // Prepare attachments data
    const attachmentsData = chatAttachments.map(att => ({
        url: att.url,
        name: att.name,
        size: att.size,
        type: att.type,
        mime_type: att.mime_type
    }));
    
    const requestData = {
        session_id: currentSessionId,
        message: message || null,
        _token: '{{ csrf_token() }}'
    };
    
    // Chỉ thêm attachments nếu có
    if (attachmentsData.length > 0) {
        requestData.attachments = attachmentsData;
    }
    
    $.post('{{ route("admin-chat.send-message") }}', requestData)
    .done(function(response) {
        // Debug: Log response để kiểm tra admin data
        console.log('Send message response:', {
            success: response.success,
            hasData: !!response.data,
            hasAdmin: !!(response.data && response.data.admin),
            adminData: response.data && response.data.admin ? {
                id: response.data.admin.id,
                name: response.data.admin.name,
                email: response.data.admin.email
            } : null,
            senderType: response.data && response.data.sender_type,
            messageId: response.data && response.data.id
        });
        
        if (response.success) {
            $('#message-input').val('');
            
            // Clear attachments after sending
            chatAttachments = [];
            const attachmentsList = $('#admin-chat-attachments-list');
            if (attachmentsList) {
                attachmentsList.empty();
            }
            const previewContainer = $('#admin-chat-attachments-preview');
            if (previewContainer) {
                previewContainer.hide();
            }
            
            // Thêm message mới vào UI ngay lập tức từ response (optimistic update)
            if (response.data) {
                const messages = [response.data];
                console.log('Displaying message with admin data:', {
                    messageId: response.data.id,
                    hasAdmin: !!(response.data.admin),
                    adminName: response.data.admin ? response.data.admin.name : null
                });
                displayMessages(messages, true); // true = append mode
            }
            
            // Reload conversations async (không block UI)
            setTimeout(function() {
            loadConversations();
            }, 300);
            
            // Scroll to bottom immediately
            setTimeout(function() {
                const chatContainer = $('#chat-messages');
                chatContainer.scrollTop(chatContainer[0].scrollHeight);
            }, 50);
        } else {
            alert(acT('error_send_prefix', 'Error:') + ' ' + response.message);
        }
    })
    .fail(function() {
        alert(acT('error_send', 'An error occurred while sending message'));
    })
    .always(function() {
        // Re-enable send button
        sendButton.prop('disabled', false).html(originalText);
    });
}

function updateUnreadCount() {
    $.get('{{ route("admin-chat.unread-count") }}', { _: new Date().getTime() })
        .done(function(response) {
            if (response.success) {
                $('#unread-count').text(response.count);
                // Cập nhật stat box unread count
                $('.stat-box .stat-content h3').eq(1).text(response.count);
                console.log('Updated unread count:', response.count);
            }
        })
        .fail(function() {
            console.error('Failed to update unread count');
        });
}

function updateConversationUnreadStatus(sessionId) {
    // Xóa badge unread cho conversation được chọn ngay lập tức
    $(`.conversation-item[data-session-id="${sessionId}"] .badge`).remove();
    
    // Cập nhật lại danh sách conversations để có số đếm chính xác
    setTimeout(function() {
        loadConversations();
        updateUnreadCount(); // Cập nhật tổng số unread
    }, 200); // Delay nhỏ để đảm bảo database đã được cập nhật
}


// File upload functions
function handleFileSelect(event) {
    const files = event.target.files;
    if (!files || files.length === 0) return;
    
    Array.from(files).forEach(file => {
        // Validate file size (10MB max)
        if (file.size > 10 * 1024 * 1024) {
            alert(acT('error_file_size', 'File ":name" exceeds 10MB. Please choose a smaller file.').replace(':name', file.name));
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
            alert(acT('error_file_type', 'File ":name" has invalid format. Allowed: jpg, png, gif, webp, pdf, doc, docx, xls, xlsx, txt').replace(':name', file.name));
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
                alert(acT('error_upload_prefix', 'File upload error:') + ' ' + (response.message || acT('error_upload', 'An error occurred while uploading file')));
            }
        },
        error: function(xhr, status, error) {
            console.error('Error uploading file:', error);
            removeAttachmentPreview(previewId);
            alert(acT('error_upload', 'An error occurred while uploading file'));
        }
    });
}

function addAttachmentPreview(file, previewId) {
    const previewContainer = $('#admin-chat-attachments-preview');
    const attachmentsList = $('#admin-chat-attachments-list');
    
    if (!previewContainer.length || !attachmentsList.length) return;
    
    previewContainer.show();
    
    const previewDiv = $('<div></div>')
        .attr('id', previewId)
        .css({
            'position': 'relative',
            'width': '80px',
            'height': '80px',
            'border-radius': '8px',
            'overflow': 'hidden',
            'background': '#f0f0f0',
            'display': 'flex',
            'align-items': 'center',
            'justify-content': 'center'
        });
    
    if (file.type.startsWith('image/')) {
        const img = $('<img>')
            .attr('src', URL.createObjectURL(file))
            .css({
                'max-width': '100%',
                'max-height': '100%',
                'object-fit': 'cover'
            });
        previewDiv.append(img);
    } else {
        const icon = $('<i></i>')
            .addClass('fa fa-file')
            .css({
                'font-size': '32px',
                'color': '#666'
            });
        previewDiv.append(icon);
    }
    
    const removeBtn = $('<button></button>')
        .html('<i class="fa fa-times"></i>')
        .css({
            'position': 'absolute',
            'top': '4px',
            'right': '4px',
            'background': 'rgba(0,0,0,0.6)',
            'color': 'white',
            'border': 'none',
            'border-radius': '50%',
            'width': '20px',
            'height': '20px',
            'cursor': 'pointer',
            'font-size': '10px',
            'display': 'flex',
            'align-items': 'center',
            'justify-content': 'center',
            'padding': '0'
        })
        .on('click', function() {
            removeAttachmentPreview(previewId);
        });
    previewDiv.append(removeBtn);
    
    attachmentsList.append(previewDiv);
}

function updateAttachmentPreview(previewId, attachmentData) {
    const preview = $('#' + previewId);
    if (preview.length && attachmentData.url) {
        // Update với URL từ server
        const img = preview.find('img');
        if (img.length) {
            img.attr('src', attachmentData.url);
        }
    }
}

function removeAttachmentPreview(previewId) {
    const preview = $('#' + previewId);
    if (preview.length) {
        preview.remove();
        
        // Remove from chatAttachments array
        chatAttachments = chatAttachments.filter(att => att.previewId !== previewId);
        
        // Hide preview container if no attachments
        const attachmentsList = $('#admin-chat-attachments-list');
        if (attachmentsList.length && attachmentsList.children().length === 0) {
            const previewContainer = $('#admin-chat-attachments-preview');
            if (previewContainer.length) {
                previewContainer.hide();
            }
        }
    }
}

// Emoji picker functions
function toggleEmojiPicker() {
    const picker = $('#admin-chat-emoji-picker');
    if (picker.length) {
        isEmojiPickerOpen = !isEmojiPickerOpen;
        picker.css('display', isEmojiPickerOpen ? 'block' : 'none');
    }
}

function insertEmoji(emoji) {
    const input = $('#message-input');
    if (input.length) {
        const inputElement = input[0];
        const cursorPos = inputElement.selectionStart || inputElement.value.length;
        const textBefore = inputElement.value.substring(0, cursorPos);
        const textAfter = inputElement.value.substring(cursorPos);
        inputElement.value = textBefore + emoji + textAfter;
        input.focus();
        inputElement.setSelectionRange(cursorPos + emoji.length, cursorPos + emoji.length);
    }
    // Close emoji picker
    toggleEmojiPicker();
}

// Close emoji picker when clicking outside
$(document).on('click', function(event) {
    const picker = $('#admin-chat-emoji-picker');
    const emojiBtn = $('#emoji-btn');
    
    if (picker.length && isEmojiPickerOpen && 
        !picker.is(event.target) && 
        picker.has(event.target).length === 0 &&
        !emojiBtn.is(event.target) && 
        emojiBtn.has(event.target).length === 0) {
        toggleEmojiPicker();
    }
});

// Start polling for new messages (poll every 5 seconds)
function startMessagePolling() {
    // Stop existing polling first
    stopMessagePolling();
    
    // Poll every 5 seconds for new messages in current conversation
    messagePollingInterval = setInterval(function() {
        if (currentSessionId) {
            // Use append mode để chỉ load tin nhắn mới, không reload toàn bộ
            loadMessages(currentSessionId, true);
        }
    }, 5000); // ✅ Poll mỗi 5 giây để tự động hiển thị tin nhắn mới
    
    console.log('Message polling started (interval: 5s)');
}

// Stop polling for messages
function stopMessagePolling() {
    if (messagePollingInterval) {
        clearInterval(messagePollingInterval);
        messagePollingInterval = null;
        console.log('Message polling stopped');
    }
}

// Clean up interval and channels on page unload
$(window).on('beforeunload', function() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
    
    stopMessagePolling();
    
    // Leave Echo channels
    if (adminChatGlobalChannel && typeof Echo !== 'undefined') {
        try {
            Echo.leave('admin-chat-global');
        } catch (error) {
            console.error('Error leaving channels:', error);
        }
    }
});

</script>
@endsection