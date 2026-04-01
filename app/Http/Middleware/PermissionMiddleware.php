<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $permission = null): Response
    {
        // ✅ HỖ TRỢ CẢ USER (web) VÀ CUSTOMER (customer)
        
        // Kiểm tra cả 2 guards
        $webUser = Auth::guard('web')->user();
        $customer = Auth::guard('customer')->user();
        
        // Nếu không có ai login → redirect về login
        if (!$webUser && !$customer) {
            return redirect()->route('auth.admin')->with('error', __('messages.error.must_login'));
        }
        
        // Ưu tiên customer guard nếu cả 2 đều login
        $user = $customer ?: $webUser;
        $currentGuard = $customer ? 'customer' : 'web';

        // Kiểm tra trạng thái publish = 2 (ACTIVE)
        if ($user->publish != 2) {
            return redirect()->route('auth.admin')->with('error', __('messages.error.account_locked'));
        }

        // ✅ CUSTOMER: Kiểm tra có user_catalogues
        if ($currentGuard === 'customer') {
            // Load user_catalogues nếu chưa load
            if (!$user->relationLoaded('user_catalogues')) {
                $user->load('user_catalogues.permissions');
            }
            
            if ($user->user_catalogues->isEmpty()) {
                return redirect()->route('auth.admin')->with('error', 'Tài khoản chưa được phân quyền.');
            }
        }
        
        // ✅ USER (web): Kiểm tra user_catalogue_id
        if ($currentGuard === 'web') {
            if (!$user->user_catalogue_id) {
                return redirect()->route('auth.admin')->with('error', __('messages.error.account_not_permission'));
            }

            if (!$user->user_catalogues) {
                return redirect()->route('auth.admin')->with('error', __('messages.error.group_not_exist'));
            }
        }

        // Nếu có yêu cầu kiểm tra permission cụ thể
        if ($permission) {
            // Gate::allows sẽ tự động sử dụng user đã authenticated
            if (!Gate::forUser($user)->allows('modules', $permission)) {
                return response()->view('backend.errors.403', [], 403);
            }
        }

        return $next($request);
    }
} 