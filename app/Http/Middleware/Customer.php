<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Customer
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
		if(Auth::guard('customer')->id() == null){
            // ✅ Nếu là AJAX/JSON request, trả về JSON thay vì redirect
            if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error.must_login'),
                    'redirect' => route('fe.auth.login.template')
                ], 401);
            }
            
            // Log để debug intended URL
            Log::info('Customer Middleware - Redirecting to login', [
                'current_url' => $request->fullUrl(),
                'path' => $request->path(),
                'will_save_as_intended' => true
            ]);
            
			return redirect()->guest(route('fe.auth.login.template'))->with('error', __('messages.error.must_login'));
		}

        // Load user_catalogues relationships để sử dụng trong permission checking
        /** @var \App\Models\Customer|null $customer */
        $customer = Auth::guard('customer')->user();
        
        // Kiểm tra trạng thái tài khoản (publish = 2 là kích hoạt)
        if ($customer && $customer->publish != 2) {
            Auth::guard('customer')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            // ✅ Nếu là AJAX/JSON request, trả về JSON thay vì redirect
            if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản của bạn đã bị tắt. Vui lòng liên hệ quản trị viên để được hỗ trợ.',
                    'redirect' => route('fe.auth.login.template')
                ], 403);
            }
            
            return redirect()->route('fe.auth.login.template')
                ->with('error', 'Tài khoản của bạn đã bị tắt. Vui lòng liên hệ quản trị viên để được hỗ trợ.');
        }
        
        if ($customer && !$customer->relationLoaded('user_catalogues')) {
            $customer->load('user_catalogues.permissions');
        }

        return $next($request);
    }
}
