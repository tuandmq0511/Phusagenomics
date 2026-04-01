<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Log để debug
        \Illuminate\Support\Facades\Log::info('============ Authenticate->redirectTo CALLED ============', [
            'path' => $request->path(),
            'url' => $request->fullUrl(),
            'web_check' => \Illuminate\Support\Facades\Auth::guard('web')->check(),
            'customer_check' => \Illuminate\Support\Facades\Auth::guard('customer')->check(),
        ]);
        
        if ($request->expectsJson()) {
            return null;
        }
        
        // Kiểm tra URL path để xác định context
        $path = $request->path();
        
        // Kiểm tra nếu route có prefix customer hoặc là route frontend
        // Nếu đang ở route customer (bắt đầu bằng customer/, accumulated-fund/, token-wallet/, etc)
        if (str_starts_with($path, 'customer/') || 
            str_starts_with($path, 'accumulated-fund/') || 
            str_starts_with($path, 'token-wallet/') ||
            str_starts_with($path, 'gio-hang') ||
            str_starts_with($path, 'thanh-toan') ||
            str_starts_with($path, 'lich-su-mua-hang') ||
            str_starts_with($path, 'lich-su-dat-lich') ||
            str_starts_with($path, 'agency/') ||
            $path === 'customer/login' ||
            $path === 'customer/register' ||
            $path === 'customer/password/forgot') {
            return route('fe.auth.login.template');
        }
        
        // Kiểm tra nếu đang ở route admin
        if (str_starts_with($path, 'admin/') || 
            str_starts_with($path, 'dashboard/') ||
            $path === 'login' ||
            $path === 'admin') {
            return route('auth.login.form');
        }
        
        // Mặc định: redirect đến customer login cho các route frontend khác
        return route('fe.auth.login.template');
    }
    
    /**
     * ✅ QUAN TRỌNG: Get the guards that should be used for authentication
     * Cho phép Laravel check CẢ 2 GUARDS: web (User) và customer (Customer)
     * 
     * Nếu không có method này, Laravel chỉ check default guard 'web'
     * → Customer (guard 'customer') sẽ bị coi là chưa login!
     */
    protected function guards(): array
    {
        return ['web', 'customer'];
    }
    
    /**
     * Handle an incoming request.
     * Skip authentication check for admin-chat routes (they use AdminChatAuth middleware)
     */
    public function handle($request, \Closure $next, ...$guards)
    {
        // Skip authentication check for admin-chat routes
        // These routes use AdminChatAuth middleware instead
        if (str_starts_with($request->path(), 'admin/admin-chat')) {
            return $next($request);
        }
        
        $this->authenticate($request, $guards);

        return $next($request);
    }
}
