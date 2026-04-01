<div class="row border-bottom">
    <nav class="navbar navbar-static-top white-bg" role="navigation" style="margin-bottom: 0">
        <div class="navbar-header">
            <a class="navbar-minimalize minimalize-styl-2 btn btn-primary " href="#"><i class="fa fa-bars"></i> </a>
            <form role="search" class="navbar-form-custom" id="admin-search-form">
                <div class="form-group">
                    <input type="text" placeholder="{{ __('admin.search_placeholder') }}" class="form-control" name="keyword" id="top-search" autocomplete="off">
                </div>
            </form>
            <div id="search-results" class="search-results-dropdown" style="display: none;">
                <div class="search-results-content"></div>
            </div>
        </div>
        <ul class="nav navbar-top-links navbar-right">
            <li>
                <div class="uk-flex uk-flex-middle">
                    @foreach($languages as $key => $val)
                    <a href="{{ route('language.switch', $val->id) }}" class="image img-cover language-item {{ ($val->current == 1) ? 'active' : '' }}"><img src="{{ image($val->image) }}" alt=""></a>
                    @endforeach
                </div>
            </li>
            <li class="dropdown">
                <a class="dropdown-toggle count-info" data-toggle="dropdown" href="#" id="mail-notification">
                    <i class="fa fa-envelope"></i>  
                    <span class="label label-warning" id="mail-count" style="{{ ($unreadNotifications['messages'] ?? 0) > 0 ? '' : 'display: none;' }}">{{ $unreadNotifications['messages'] ?? 0 }}</span>
                </a>
                <ul class="dropdown-menu dropdown-messages" id="mail-dropdown">
                    <li id="mail-loading" style="display: none;">
                        <div class="text-center">
                            <i class="fa fa-spinner fa-spin"></i> {{ __('admin.loading') }}
                        </div>
                    </li>
                    <div id="mail-content">
                        @if(isset($messageNotifications) && count($messageNotifications) > 0)
                            @foreach($messageNotifications as $notification)
                            <li>
                                <div class="dropdown-messages-box">
                                    <a href="{{ $notification['url'] }}" class="pull-left notification-link" 
                                       data-notification-type="{{ $notification['type'] }}" 
                                       data-notification-id="{{ $notification['id'] }}">
                                        <img alt="image" class="img-circle" src="{{ $notification['avatar'] }}" 
                                             onerror="this.src='{{ asset('backend/img/profile_small.jpg') }}'">
                                    </a>
                                    <div>
                                        <small class="pull-right">{{ $notification['time'] }}</small>
                                        <strong>{{ $notification['title'] }}</strong><br>
                                        <small class="text-muted">{{ $notification['message'] }}</small>
                                    </div>
                                </div>
                            </li>
                            @if(!$loop->last)
                            <li class="divider"></li>
                            @endif
                            @endforeach
                        @else
                            <li>
                                <div class="text-center" style="padding: 20px;">
                                    <i class="fa fa-envelope-o" style="font-size: 24px; color: #ddd;"></i>
                                    <p style="margin-top: 10px; color: #999;">{{ __('admin.no_new_messages') }}</p>
                                </div>
                            </li>
                        @endif
                    </div>
                </ul>
            </li>
            <li class="dropdown">
                <a class="dropdown-toggle count-info" data-toggle="dropdown" href="#" id="bell-notification">
                    <i class="fa fa-bell"></i>  
                    <span class="label label-primary" id="bell-count" style="{{ (($unreadNotifications['system'] ?? 0) + ($unreadNotifications['chat'] ?? 0)) > 0 ? '' : 'display: none;' }}">{{ ($unreadNotifications['system'] ?? 0) + ($unreadNotifications['chat'] ?? 0) }}</span>
                </a>
                <ul class="dropdown-menu dropdown-alerts" id="bell-dropdown">
                    <li id="bell-loading" style="display: none;">
                        <div class="text-center">
                            <i class="fa fa-spinner fa-spin"></i> {{ __('admin.loading') }}
                        </div>
                    </li>
                    <!-- Scrollable Content -->
                    <div id="bell-content" class="notification-scrollable-content">
                        @php
                            $notificationService = new \App\Services\NotificationService();
                            $chatNotifications = $notificationService->getFilteredChatMessages(3);
                        @endphp
                        
                        @if($chatNotifications->count() > 0)
                            @foreach($chatNotifications as $chat)
                                @if($chat->unread_count > 0)
                                <li>
                                    <a href="{{ $chat->url ?? route('admin-chat.index') }}">
                                        <div class="dropdown-messages-box">
                                            <div class="media-body">
                                                <i class="fa fa-comments" style="font-size: 20px; color: #2196f3; margin-right: 10px;"></i>
                                                <div class="media-body">
                                                    <strong>{{ $chat->title ?? __('admin.new_message_from', ['name' => $chat->customer_name ?: __('admin.customer_guest')]) }}</strong><br>
                                                    @if(!empty($chat->subtitle))
                                                        <small class="text-muted">{{ $chat->subtitle }}</small><br>
                                                    @endif
                                                    @if(!empty($chat->preview))
                                                        <small class="text-muted" style="display:block; max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                            {{ $chat->preview }}
                                                        </small>
                                                    @endif
                                                    <small class="text-muted">{{ __('admin.chat_unread_messages', ['count' => $chat->unread_count]) }}</small>
                                                    <br>
                                                    <small class="text-muted pull-right">{{ \Carbon\Carbon::parse($chat->last_message_at)->diffForHumans() }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                @if(!$loop->last)
                                <li class="divider"></li>
                                @endif
                                @endif
                            @endforeach
                        @endif
                        
                        @if(isset($systemNotifications) && count($systemNotifications) > 0)
                            @if($chatNotifications->count() > 0)
                            <li class="divider"></li>
                            @endif
                            @foreach($systemNotifications as $notification)
                            <li class="notification-item-wrapper {{ ($notification['is_read'] ?? false) ? 'read' : '' }}" 
                                data-notification-type="{{ $notification['type'] }}" 
                                data-notification-id="{{ $notification['id'] }}">
                                <div class="dropdown-messages-box" style="position: relative; padding-right: 50px; {{ ($notification['is_read'] ?? false) ? 'opacity: 0.6; background: #f9f9f9;' : '' }}">
                                <a href="{{ $notification['url'] }}" class="notification-link" 
                                   data-notification-type="{{ $notification['type'] }}" 
                                   data-notification-id="{{ $notification['id'] }}"
                                   @if(isset($notification['metadata']))
                                   data-order-id="{{ $notification['metadata']['order_id'] ?? '' }}"
                                   data-po-code="{{ $notification['metadata']['po_code'] ?? '' }}"
                                   data-production-id="{{ $notification['metadata']['production_id'] ?? '' }}"
                                       @endif
                                       style="text-decoration: none; color: inherit;">
                                        <div class="media-body">
                                            <img src="{{ $notification['avatar'] }}" onerror="this.src='{{ asset('backend/img/profile_small.jpg') }}'" alt="Avatar" class="img-circle" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                                            <div class="media-body">
                                                <strong>{{ $notification['title'] }}</strong> 
                                                @if($notification['is_read'] ?? false)
                                                <span style="color: #999; font-size: 11px;"><i class="fa fa-check-circle"></i> {{ __('admin.read_label') }}</span>
                                                @endif
                                                <br>
                                                <small class="text-muted">{{ $notification['message'] }}</small>
                                                <br>
                                                <small class="text-muted pull-right">{{ $notification['time'] }}</small>
                                            </div>
                                        </div>
                                    </a>
                                    @if(!($notification['is_read'] ?? false))
                                    <button class="btn-mark-read" 
                                            data-notification-type="{{ $notification['type'] }}" 
                                            data-notification-id="{{ $notification['id'] }}"
                                            title="{{ __('admin.mark_read_title') }}"
                                            style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; border: none; border-radius: 4px; padding: 4px 8px; font-size: 11px; cursor: pointer; transition: all 0.3s; z-index: 10;">
                                        <i class="fa fa-check"></i> {{ __('admin.mark_read') }}
                                    </button>
                                    @endif
                                    </div>
                            </li>
                            @if(!$loop->last)
                            <li class="divider"></li>
                            @endif
                            @endforeach
                        @endif
                        
                        @if($chatNotifications->count() == 0 && (!isset($systemNotifications) || count($systemNotifications) == 0))
                            <li>
                                <div class="text-center" style="padding: 20px;">
                                    <i class="fa fa-bell-o" style="font-size: 24px; color: #ddd;"></i>
                                    <p style="margin-top: 10px; color: #999;">{{ __('admin.no_new_notifications') }}</p>
                                </div>
                            </li>
                        @endif
                    </div>
                    <!-- Fixed Footer - Xem tất cả thông báo -->
                    <li class="divider" style="margin: 0;"></li>
                    <li class="notification-footer">
                        <div class="text-center link-block">
                            <a href="{{ route('notification.notifications') }}" style="display: block; padding: 10px; font-weight: 600;">
                                <i class="fa fa-arrow-right"></i> {{ __('admin.view_all_notifications') }}
                            </a>
                        </div>
                    </li>
                </ul>
            </li>


            <li>
                <a href="{{ route('auth.logout') }}">
                    <i class="fa fa-sign-out"></i> {{ __('admin.logout') }}
                </a>
            </li>
            <li>
                <a class="right-sidebar-toggle">
                    <i class="fa fa-tasks"></i>
                </a>
            </li>
        </ul>
    </nav>
</div>