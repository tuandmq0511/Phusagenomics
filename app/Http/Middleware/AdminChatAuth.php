<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Middleware đơn giản cho admin-chat routes
 * Chỉ check xem user đã login chưa (web hoặc customer guard)
 */
class AdminChatAuth
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Kiểm tra web guard (Admin/User)
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            if ($user && $user->publish == 2) {
                return $next($request);
            }
        }
        
        // Kiểm tra customer guard
        if (Auth::guard('customer')->check()) {
            $customer = Auth::guard('customer')->user();
            if ($customer && $customer->publish == 2) {
                return $next($request);
            }
        }
        
        // Không có guard nào authenticated -> redirect về login
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        
        return redirect()->route('auth.admin')->with('error', 'Vui lòng đăng nhập để tiếp tục');
    }
}

