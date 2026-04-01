<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class SetAuthenticatedUserMiddleware
{
    /**
     * Handle an incoming request.
     * 
     * ✅ QUAN TRỌNG: Set default authentication driver để Auth::user() trả về đúng user
     * 
     * Vấn đề:
     * - Customer login bằng guard 'customer'
     * - Controller dùng $this->authorize() → gọi Gate với Auth::user()
     * - Auth::user() mặc định lấy từ guard 'web' → NULL!
     * - Gate không có user → 403 FORBIDDEN!
     * 
     * Giải pháp:
     * - Set default guard = 'customer' khi customer đang login
     * - Auth::user() sẽ trả về customer thay vì null
     * - Gate nhận được user đúng → authorize thành công!
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Kiểm tra customer có đang login không
        if (Auth::guard('customer')->check()) {
            // Set default guard thành 'customer'
            Auth::shouldUse('customer');
        }
        // Nếu không có customer, giữ nguyên default guard 'web'
        
        return $next($request);
    }
}

