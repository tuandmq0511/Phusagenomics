<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticateMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ✅ HỖ TRỢ CẢ USER (web) VÀ CUSTOMER (customer) VÀO ADMIN PANEL
        
        // Kiểm tra cả 2 guards
        $webUser = Auth::guard('web')->user();
        $customer = Auth::guard('customer')->user();
        
        // Nếu không có ai login → redirect về login
        if (!$webUser && !$customer) {
            return redirect()->route('auth.admin')->with('error', __('messages.error.must_login'));
        }
        
        // Ưu tiên customer guard nếu cả 2 đều login
        $currentUser = $customer ?: $webUser;
        $currentGuard = $customer ? 'customer' : 'web';
        
        // ✅ Kiểm tra trạng thái publish = 2 (ACTIVE)
        // publish: 0 = inactive, 1 = pending, 2 = active
        if ($currentUser->publish != 2) {
            Auth::guard($currentGuard)->logout();
            return redirect()->route('auth.admin')->with('error', __('messages.error.account_locked'));
        }
        
        // ✅ CUSTOMER: Kiểm tra có user_catalogues và permission 'system.access'
        if ($currentGuard === 'customer') {
            // Cho phép customer vào trang chat admin ngay cả khi KHÔNG có full quyền system.access
            // Ví dụ: /admin/admin-chat/* chỉ cần đăng nhập + publish = 2, các điều kiện chi tiết hơn
            // sẽ được kiểm tra trong AdminChatController (distribution, v.v.)
            $isAdminChatRoute = $request->is('admin/admin-chat*');

            if (!$isAdminChatRoute) {
                // Các trang admin khác vẫn yêu cầu permission đầy đủ

                // Load user_catalogues nếu chưa load
                if (!$currentUser->relationLoaded('user_catalogues')) {
                    $currentUser->load('user_catalogues.permissions');
                }
                
                // Kiểm tra có user_catalogues không
                if ($currentUser->user_catalogues->isEmpty()) {
                    Auth::guard('customer')->logout();
                    return redirect()->route('auth.admin')->with('error', 'Tài khoản chưa được phân quyền. Vui lòng liên hệ admin.');
                }
                
                // Kiểm tra có permission 'system.access' không
                $hasSystemAccess = false;
                foreach ($currentUser->user_catalogues as $catalogue) {
                    foreach ($catalogue->permissions as $permission) {
                        if ($permission->canonical === 'system.access') {
                            $hasSystemAccess = true;
                            break 2;
                        }
                    }
                }
                
                if (!$hasSystemAccess) {
                    Auth::guard('customer')->logout();
                    return redirect()->route('home.index')->with('error', 'Bạn không có quyền truy cập trang quản trị.');
                }
            }
        }
        
        // ✅ USER (web): Kiểm tra user_catalogue_id và user_catalogues
        if ($currentGuard === 'web') {
            // Kiểm tra user_catalogue_id
            if (!$currentUser->user_catalogue_id) {
                Auth::guard('web')->logout();
                return redirect()->route('auth.admin')->with('error', __('messages.error.account_not_permission'));
            }
            
            // Kiểm tra user_catalogue có tồn tại
            if (!$currentUser->user_catalogues) {
                Auth::guard('web')->logout();
                return redirect()->route('auth.admin')->with('error', __('messages.error.group_not_exist'));
            }
        }
        
        return $next($request);
    }
}
