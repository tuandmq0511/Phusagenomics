<?php

namespace App\Http\Controllers\Backend\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\AuthRequest;
use Illuminate\Support\Facades\Auth;
use App\Services\CartService;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    protected $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    public function index()
    {
        // ✅ HỖ TRỢ CẢ USER VÀ CUSTOMER VÀO ADMIN
        // Kiểm tra guard 'web' (User)
        if (Auth::guard('web')->check()) {
            return redirect()->route('dashboard.index');
        }
        
        // Kiểm tra guard 'customer' (Customer)
        if (Auth::guard('customer')->check()) {
            $customer = Auth::guard('customer')->user();
            
            // Load permissions
            if (!$customer->relationLoaded('user_catalogues')) {
                $customer->load('user_catalogues.permissions');
            }
            
            // Kiểm tra có permission 'system.access' không
            $hasSystemAccess = false;
            foreach ($customer->user_catalogues as $catalogue) {
                foreach ($catalogue->permissions as $permission) {
                    if ($permission->canonical === 'system.access') {
                        $hasSystemAccess = true;
                        break 2;
                    }
                }
            }
            
            if ($hasSystemAccess) {
                return redirect()->route('dashboard.index');
            } else {
                return redirect()->route('home.index')->with('error', __('messages.error.account_not_permission'));
            }
        }
        
        // Không có guard nào login → Show login form
        return view('backend.auth.login');
    }

    public function login(AuthRequest $request)
    {
        $credentials = $request->only('email', 'password');
        // ✅ Luôn đặt remember = false cho admin để đảm bảo đăng xuất khi đóng trình duyệt
        $remember = false;
        
        // CHỈ sử dụng guard 'web' cho admin login
        if (Auth::guard('web')->attempt($credentials, $remember)) {
            $request->session()->regenerate();
            return redirect()->route('dashboard.index')->with('success', __('messages.success.login'));
        }
        
        return redirect()->route('auth.admin')->with('error', __('messages.error.login_failed'));
    }

    public function logout(Request $request)
    {
        // ✅ HỖ TRỢ LOGOUT CẢ USER VÀ CUSTOMER
        // Kiểm tra guard nào đang active và logout guard đó
        if (Auth::guard('customer')->check()) {
            // ✅ Lưu giỏ hàng vào database trước khi logout để giữ lại giỏ hàng cho lần đăng nhập sau
            try {
                $customerId = Auth::guard('customer')->id();
                if ($customerId) {
                    $this->cartService->persistCartForCustomerId($customerId);
                }
            } catch (\Exception $e) {
                Log::error('Error persisting cart on logout (admin panel): ' . $e->getMessage());
            }
            
            Auth::guard('customer')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('home.index');
        } elseif (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('auth.admin');
        }
        
        return redirect()->route('home.index');
    }
}