<?php
   $segment = request()->segment(1);
   if (!function_exists('admin_route')) {
       function admin_route($route) {
           return strpos($route, 'admin/') === 0 ? url($route) : url('admin/' . ltrim($route, '/'));
       }
   }
   
   // Helper function: Check nếu user có permission
   if (!function_exists('userHasPermission')) {
       function userHasPermission($permissionCanonical) {
           if ($permissionCanonical === null) {
               return true; // Null permission = tất cả đều thấy
           }
           
           $currentUser = currentAdminUser();
           if (!$currentUser) {
               return false;
           }
           
           // Nếu là admin chính (ID 1), có tất cả quyền
           if ($currentUser->id === 1) {
               return true;
           }
           
           // Load permissions nếu chưa load
           if (!$currentUser->relationLoaded('user_catalogues')) {
               $currentUser->load('user_catalogues.permissions');
           }
           
           // Kiểm tra permissions
           if (get_class($currentUser) === 'App\Models\Customer') {
               // Customer: many-to-many user_catalogues
               foreach ($currentUser->user_catalogues as $catalogue) {
                   foreach ($catalogue->permissions as $permission) {
                       if ($permission->canonical === $permissionCanonical) {
                           return true;
                       }
                   }
               }
           } else {
               // User: belongs-to user_catalogues (single)
               if ($currentUser->user_catalogues) {
                   foreach ($currentUser->user_catalogues->permissions as $permission) {
                       if ($permission->canonical === $permissionCanonical) {
                           return true;
                       }
                   }
               }
           }
           
           return false;
       }
   }
?>
<nav class="navbar-default navbar-static-side" role="navigation">
    <div class="sidebar-collapse">
        <ul class="nav metismenu" id="side-menu">
            <li class="nav-header">
                <div class="dropdown profile-element"> <span>
                        <img alt="image" class="img-circle" src="<?php echo e(asset('backend/img/profile_small.jpg')); ?>" />
                         </span>
                         
                    <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                        <span class="clear"> <span class="block m-t-xs"> 
                            <strong class="font-bold">
                                <?php
                                    $currentUser = currentAdminUser();
                                    $userName = $currentUser ? $currentUser->name : 'Admin';
                                    $userRole = '';
                                    
                                    if($currentUser) {
                                        // Lấy nhóm quyền đầu tiên
                                        if(get_class($currentUser) === 'App\Models\Customer') {
                                            // Customer: lấy từ user_catalogues (many-to-many)
                                            if(!$currentUser->relationLoaded('user_catalogues')) {
                                                $currentUser->load('user_catalogues');
                                            }
                                            $firstRole = $currentUser->user_catalogues->first();
                                            $userRole = $firstRole ? ' (' . $firstRole->name . ')' : '';
                                        } else {
                                            // User: lấy từ user_catalogues (belongs-to)
                                            if(!$currentUser->relationLoaded('user_catalogues')) {
                                                $currentUser->load('user_catalogues');
                                            }
                                            $userRole = $currentUser->user_catalogues ? ' (' . $currentUser->user_catalogues->name . ')' : '';
                                        }
                                    }
                                ?>
                                <?php echo e($userName); ?><?php echo e($userRole); ?>

                            </strong>
                         </span> <span class="text-muted text-xs block"><?php echo e(__('admin.settings')); ?> <b class="caret"></b></span> </span> </a>
                    <ul class="dropdown-menu animated fadeInRight m-t-xs">
                        <li><a href=""><?php echo e(__('admin.profile')); ?></a></li>
                        
                        <li class="divider"></li>
                        <li><a href="<?php echo e(route('auth.logout')); ?>"><?php echo e(__('admin.logout')); ?></a></li>
                    </ul>
                </div>
                <div class="logo-element">
                    IN+
                </div>
            </li>
            <?php
                $lastGroup = null;
                $isFirstItem = true;
            ?>
            <?php $__currentLoopData = __('sidebar.module'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    // ✅ CHECK PERMISSION: Chỉ hiện menu nếu user có quyền
                    $hasMainPermission = userHasPermission($val['permission'] ?? null);
                    
                    // Filter subModules theo permission
                    $visibleSubModules = [];
                    if (isset($val['subModule']) && is_array($val['subModule'])) {
                        foreach ($val['subModule'] as $subModule) {
                            if (userHasPermission($subModule['permission'] ?? null)) {
                                $visibleSubModules[] = $subModule;
                            }
                        }
                    }
                    
                    // Chỉ hiện menu nếu:
                    // - Có permission chính HOẶC
                    // - Có ít nhất 1 submenu visible
                    $shouldShow = $hasMainPermission || !empty($visibleSubModules);
                    
                    // Lấy group hiện tại
                    $currentGroup = $val['group'] ?? null;
                    
                    // Thêm divider nếu group thay đổi và không phải item đầu tiên
                    $showDivider = !$isFirstItem && $currentGroup !== null && $currentGroup !== $lastGroup && $lastGroup !== null;
                ?>
                
                <?php if($shouldShow): ?>
                    <?php if($showDivider): ?>
                        <li class="divider"></li>
                    <?php endif; ?>
                    <li class=" <?php echo e((isset($val['class'])) ? $val['class'] : ''); ?> <?php echo e((in_array($segment, $val['name'])) ? 'active' : ''); ?>">
                        <a href="<?php echo e(isset($val['route']) ? admin_route($val['route']) : ''); ?>">
                            <i class="<?php echo e($val['icon']); ?>"></i> 
                            <span class="nav-label"><?php echo e($val['title']); ?></span> 
                            <?php if(!empty($visibleSubModules)): ?>
                            <span class="fa arrow"></span>
                            <?php endif; ?>
                        </a>
                        <?php if(!empty($visibleSubModules)): ?>
                        <ul class="nav nav-second-level">
                            <?php $__currentLoopData = $visibleSubModules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><a href="<?php echo e(admin_route($module['route'])); ?>"><?php echo e($module['title']); ?></a></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                        <?php endif; ?>
                    </li>
                    <?php
                        $lastGroup = $currentGroup;
                        $isFirstItem = false;
                    ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
</nav><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/sidebar.blade.php ENDPATH**/ ?>