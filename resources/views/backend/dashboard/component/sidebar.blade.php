@php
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
@endphp
<nav class="navbar-default navbar-static-side" role="navigation">
    <div class="sidebar-collapse">
        <ul class="nav metismenu" id="side-menu">
            <li class="nav-header">
                <div class="dropdown profile-element"> <span>
                        <img alt="image" class="img-circle" src="{{ asset('backend/img/profile_small.jpg') }}" />
                         </span>
                         
                    <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                        <span class="clear"> <span class="block m-t-xs"> 
                            <strong class="font-bold">
                                @php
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
                                @endphp
                                {{ $userName }}{{ $userRole }}
                            </strong>
                         </span> <span class="text-muted text-xs block">{{ __('admin.settings') }} <b class="caret"></b></span> </span> </a>
                    <ul class="dropdown-menu animated fadeInRight m-t-xs">
                        <li><a href="">{{ __('admin.profile') }}</a></li>
                        
                        <li class="divider"></li>
                        <li><a href="{{ route('auth.logout') }}">{{ __('admin.logout') }}</a></li>
                    </ul>
                </div>
                <div class="logo-element">
                    IN+
                </div>
            </li>
            @php
                $lastGroup = null;
                $isFirstItem = true;
            @endphp
            @foreach(__('sidebar.module') as $key => $val)
                @php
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
                @endphp
                
                @if($shouldShow)
                    @if($showDivider)
                        <li class="divider"></li>
                    @endif
                    <li class=" {{ (isset($val['class'])) ? $val['class'] : '' }} {{ (in_array($segment, $val['name'])) ? 'active' : '' }}">
                        <a href="{{ isset($val['route']) ? admin_route($val['route']) : '' }}">
                            <i class="{{ $val['icon'] }}"></i> 
                            <span class="nav-label">{{ $val['title'] }}</span> 
                            @if(!empty($visibleSubModules))
                            <span class="fa arrow"></span>
                            @endif
                        </a>
                        @if(!empty($visibleSubModules))
                        <ul class="nav nav-second-level">
                            @foreach($visibleSubModules as $module)
                            <li><a href="{{ admin_route($module['route']) }}">{{ $module['title'] }}</a></li>
                            @endforeach
                        </ul>
                        @endif
                    </li>
                    @php
                        $lastGroup = $currentGroup;
                        $isFirstItem = false;
                    @endphp
                @endif
            @endforeach
        </ul>
    </div>
</nav>