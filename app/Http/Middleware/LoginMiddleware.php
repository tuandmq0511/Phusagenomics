<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class LoginMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ✅ HỖ TRỢ CẢ USER VÀ CUSTOMER
        // Kiểm tra nếu đã login (bất kỳ guard nào), redirect về dashboard
        if (Auth::guard('web')->check() || Auth::guard('customer')->check()) {
            return redirect()->route('dashboard.index');
        }

        return $next($request);
    }
}
