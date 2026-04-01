<div class="row border-bottom">
    <nav class="navbar navbar-static-top white-bg" role="navigation" style="margin-bottom: 0">
        <div class="navbar-header">
            <a class="navbar-minimalize minimalize-styl-2 btn btn-primary " href="#"><i class="fa fa-bars"></i> </a>
            <form role="search" class="navbar-form-custom" id="admin-search-form">
                <div class="form-group">
                    <input type="text" placeholder="<?php echo e(__('admin.search_placeholder')); ?>" class="form-control" name="keyword" id="top-search" autocomplete="off">
                </div>
            </form>
            <div id="search-results" class="search-results-dropdown" style="display: none;">
                <div class="search-results-content"></div>
            </div>
        </div>
        <ul class="nav navbar-top-links navbar-right">
            <li>
                <div class="uk-flex uk-flex-middle">
                    <?php $__currentLoopData = $languages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('language.switch', $val->id)); ?>" class="image img-cover language-item <?php echo e(($val->current == 1) ? 'active' : ''); ?>"><img src="<?php echo e(image($val->image)); ?>" alt=""></a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </li>
            <li class="dropdown">
                <a class="dropdown-toggle count-info" data-toggle="dropdown" href="#" id="mail-notification">
                    <i class="fa fa-envelope"></i>  
                    <span class="label label-warning" id="mail-count" style="<?php echo e(($unreadNotifications['messages'] ?? 0) > 0 ? '' : 'display: none;'); ?>"><?php echo e($unreadNotifications['messages'] ?? 0); ?></span>
                </a>
                <ul class="dropdown-menu dropdown-messages" id="mail-dropdown">
                    <li id="mail-loading" style="display: none;">
                        <div class="text-center">
                            <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('admin.loading')); ?>

                        </div>
                    </li>
                    <div id="mail-content">
                        <?php if(isset($messageNotifications) && count($messageNotifications) > 0): ?>
                            <?php $__currentLoopData = $messageNotifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <div class="dropdown-messages-box">
                                    <a href="<?php echo e($notification['url']); ?>" class="pull-left notification-link" 
                                       data-notification-type="<?php echo e($notification['type']); ?>" 
                                       data-notification-id="<?php echo e($notification['id']); ?>">
                                        <img alt="image" class="img-circle" src="<?php echo e($notification['avatar']); ?>" 
                                             onerror="this.src='<?php echo e(asset('backend/img/profile_small.jpg')); ?>'">
                                    </a>
                                    <div>
                                        <small class="pull-right"><?php echo e($notification['time']); ?></small>
                                        <strong><?php echo e($notification['title']); ?></strong><br>
                                        <small class="text-muted"><?php echo e($notification['message']); ?></small>
                                    </div>
                                </div>
                            </li>
                            <?php if(!$loop->last): ?>
                            <li class="divider"></li>
                            <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php else: ?>
                            <li>
                                <div class="text-center" style="padding: 20px;">
                                    <i class="fa fa-envelope-o" style="font-size: 24px; color: #ddd;"></i>
                                    <p style="margin-top: 10px; color: #999;"><?php echo e(__('admin.no_new_messages')); ?></p>
                                </div>
                            </li>
                        <?php endif; ?>
                    </div>
                </ul>
            </li>
            <li class="dropdown">
                <a class="dropdown-toggle count-info" data-toggle="dropdown" href="#" id="bell-notification">
                    <i class="fa fa-bell"></i>  
                    <span class="label label-primary" id="bell-count" style="<?php echo e((($unreadNotifications['system'] ?? 0) + ($unreadNotifications['chat'] ?? 0)) > 0 ? '' : 'display: none;'); ?>"><?php echo e(($unreadNotifications['system'] ?? 0) + ($unreadNotifications['chat'] ?? 0)); ?></span>
                </a>
                <ul class="dropdown-menu dropdown-alerts" id="bell-dropdown">
                    <li id="bell-loading" style="display: none;">
                        <div class="text-center">
                            <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('admin.loading')); ?>

                        </div>
                    </li>
                    <!-- Scrollable Content -->
                    <div id="bell-content" class="notification-scrollable-content">
                        <?php
                            $notificationService = new \App\Services\NotificationService();
                            $chatNotifications = $notificationService->getFilteredChatMessages(3);
                        ?>
                        
                        <?php if($chatNotifications->count() > 0): ?>
                            <?php $__currentLoopData = $chatNotifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if($chat->unread_count > 0): ?>
                                <li>
                                    <a href="<?php echo e($chat->url ?? route('admin-chat.index')); ?>">
                                        <div class="dropdown-messages-box">
                                            <div class="media-body">
                                                <i class="fa fa-comments" style="font-size: 20px; color: #2196f3; margin-right: 10px;"></i>
                                                <div class="media-body">
                                                    <strong><?php echo e($chat->title ?? __('admin.new_message_from', ['name' => $chat->customer_name ?: __('admin.customer_guest')])); ?></strong><br>
                                                    <?php if(!empty($chat->subtitle)): ?>
                                                        <small class="text-muted"><?php echo e($chat->subtitle); ?></small><br>
                                                    <?php endif; ?>
                                                    <?php if(!empty($chat->preview)): ?>
                                                        <small class="text-muted" style="display:block; max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                            <?php echo e($chat->preview); ?>

                                                        </small>
                                                    <?php endif; ?>
                                                    <small class="text-muted"><?php echo e(__('admin.chat_unread_messages', ['count' => $chat->unread_count])); ?></small>
                                                    <br>
                                                    <small class="text-muted pull-right"><?php echo e(\Carbon\Carbon::parse($chat->last_message_at)->diffForHumans()); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <?php if(!$loop->last): ?>
                                <li class="divider"></li>
                                <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        
                        <?php if(isset($systemNotifications) && count($systemNotifications) > 0): ?>
                            <?php if($chatNotifications->count() > 0): ?>
                            <li class="divider"></li>
                            <?php endif; ?>
                            <?php $__currentLoopData = $systemNotifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="notification-item-wrapper <?php echo e(($notification['is_read'] ?? false) ? 'read' : ''); ?>" 
                                data-notification-type="<?php echo e($notification['type']); ?>" 
                                data-notification-id="<?php echo e($notification['id']); ?>">
                                <div class="dropdown-messages-box" style="position: relative; padding-right: 50px; <?php echo e(($notification['is_read'] ?? false) ? 'opacity: 0.6; background: #f9f9f9;' : ''); ?>">
                                <a href="<?php echo e($notification['url']); ?>" class="notification-link" 
                                   data-notification-type="<?php echo e($notification['type']); ?>" 
                                   data-notification-id="<?php echo e($notification['id']); ?>"
                                   <?php if(isset($notification['metadata'])): ?>
                                   data-order-id="<?php echo e($notification['metadata']['order_id'] ?? ''); ?>"
                                   data-po-code="<?php echo e($notification['metadata']['po_code'] ?? ''); ?>"
                                   data-production-id="<?php echo e($notification['metadata']['production_id'] ?? ''); ?>"
                                       <?php endif; ?>
                                       style="text-decoration: none; color: inherit;">
                                        <div class="media-body">
                                            <img src="<?php echo e($notification['avatar']); ?>" onerror="this.src='<?php echo e(asset('backend/img/profile_small.jpg')); ?>'" alt="Avatar" class="img-circle" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                                            <div class="media-body">
                                                <strong><?php echo e($notification['title']); ?></strong> 
                                                <?php if($notification['is_read'] ?? false): ?>
                                                <span style="color: #999; font-size: 11px;"><i class="fa fa-check-circle"></i> <?php echo e(__('admin.read_label')); ?></span>
                                                <?php endif; ?>
                                                <br>
                                                <small class="text-muted"><?php echo e($notification['message']); ?></small>
                                                <br>
                                                <small class="text-muted pull-right"><?php echo e($notification['time']); ?></small>
                                            </div>
                                        </div>
                                    </a>
                                    <?php if(!($notification['is_read'] ?? false)): ?>
                                    <button class="btn-mark-read" 
                                            data-notification-type="<?php echo e($notification['type']); ?>" 
                                            data-notification-id="<?php echo e($notification['id']); ?>"
                                            title="<?php echo e(__('admin.mark_read_title')); ?>"
                                            style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; border: none; border-radius: 4px; padding: 4px 8px; font-size: 11px; cursor: pointer; transition: all 0.3s; z-index: 10;">
                                        <i class="fa fa-check"></i> <?php echo e(__('admin.mark_read')); ?>

                                    </button>
                                    <?php endif; ?>
                                    </div>
                            </li>
                            <?php if(!$loop->last): ?>
                            <li class="divider"></li>
                            <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        
                        <?php if($chatNotifications->count() == 0 && (!isset($systemNotifications) || count($systemNotifications) == 0)): ?>
                            <li>
                                <div class="text-center" style="padding: 20px;">
                                    <i class="fa fa-bell-o" style="font-size: 24px; color: #ddd;"></i>
                                    <p style="margin-top: 10px; color: #999;"><?php echo e(__('admin.no_new_notifications')); ?></p>
                                </div>
                            </li>
                        <?php endif; ?>
                    </div>
                    <!-- Fixed Footer - Xem tất cả thông báo -->
                    <li class="divider" style="margin: 0;"></li>
                    <li class="notification-footer">
                        <div class="text-center link-block">
                            <a href="<?php echo e(route('notification.notifications')); ?>" style="display: block; padding: 10px; font-weight: 600;">
                                <i class="fa fa-arrow-right"></i> <?php echo e(__('admin.view_all_notifications')); ?>

                            </a>
                        </div>
                    </li>
                </ul>
            </li>


            <li>
                <a href="<?php echo e(route('auth.logout')); ?>">
                    <i class="fa fa-sign-out"></i> <?php echo e(__('admin.logout')); ?>

                </a>
            </li>
            <li>
                <a class="right-sidebar-toggle">
                    <i class="fa fa-tasks"></i>
                </a>
            </li>
        </ul>
    </nav>
</div><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/nav.blade.php ENDPATH**/ ?>