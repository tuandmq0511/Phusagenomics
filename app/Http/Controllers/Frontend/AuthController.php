<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use App\Services\Interfaces\CustomerServiceInterface as CustomerService;
use App\Services\Interfaces\AgencyServiceInterface as AgencyService;
use App\Services\Interfaces\SlideServiceInterface as SlideService;
use App\Services\CartService;
use App\Http\Requests\AuthRegisterRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Mail\ResetPasswordMail;
use App\Mail\WelcomeRegisterMail;
use App\Models\Customer;
use App\Models\PendingRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Anhskohbo\NoCaptcha\Facades\NoCaptcha;

class AuthController extends FrontendController
{
    protected $customerService;
    protected $agencyService;
    protected $cartService;
    protected $slideService;

    public function __construct(
        CustomerService $customerService,
        AgencyService $agencyService,
        CartService $cartService,
        SlideService $slideService
    ) {
        $this->customerService = $customerService;
        $this->agencyService = $agencyService;
        $this->cartService = $cartService;
        $this->slideService = $slideService;
        parent::__construct();
    }

    public function index()
    {
        // Lấy slide banner-login-opce cho trang loginOPCE
        $slides = $this->slideService->getSlide(['banner-login-opce'], $this->language);
        
        $seo = [
            'meta_title' => 'Trang đăng nhập - Hệ thống website ' . $this->system['homepage_company'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('fe.auth.login'),
        ];
        return view('frontend.auth.index', [
            'seo' => $seo,
            'system' => $this->system,
            'slides' => $slides,
        ]);
    }

    public function indexTemplate()
    {
        // Lấy slide banner-login
        $slides = $this->slideService->getSlide(['banner-login'], $this->language);
        
        $seo = [
            'meta_title' => 'Trang đăng nhập (Giao diện 2) - ' . $this->system['homepage_company'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('fe.auth.login.template'),
        ];
        return view('frontend.auth.logintemplate', [
            'seo' => $seo,
            'system' => $this->system,
            'slides' => $slides,
        ]);
    }

    public function register()
    {
        $provinces = \App\Models\Province::all();
        $seo = [
            'meta_title' => __('messages.auth.register_title'),
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.profile'),
        ];
        return view('frontend.auth.customer.register', [
            'seo' => $seo,
            'system' => $this->system,
            'provinces' => $provinces,
        ]);
    }

    public function registerAccount(AuthRegisterRequest $request)
    {
        //Captcha validation commented out
        $request->validate([
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'g-recaptcha-response.required' => __('messages.customer_register.recaptcha_required'),
            'g-recaptcha-response.captcha' => __('messages.customer_register.recaptcha_invalid'),
        ]);
        
        DB::beginTransaction();
        try {
            // Kiểm tra xem email đã tồn tại trong customers chưa (double check sau validation)
            // Validation rule đã check unique nhưng kiểm tra thêm để có message rõ ràng hơn
            // Sử dụng LOWER() để so sánh case-insensitive (nhất quán với các chỗ khác)
            $existingCustomer = Customer::whereRaw('LOWER(email) = LOWER(?)', [$request->email])->first();
            if ($existingCustomer) {
                DB::rollBack();
                return redirect()->route('customer.register')
                    ->with('error', 'Email này đã được đăng ký. Vui lòng sử dụng email khác hoặc đăng nhập.')
                    ->withInput($request->except('password', 're_password'));
            }
            
            // Xóa pending registration cũ của email này (nếu có)
            PendingRegistration::where('email', $request->email)->delete();
            
            // Tạo verification token
            $verificationToken = Str::random(60);
            $verificationUrl = route('customer.verify.email', ['token' => $verificationToken]);
            
            // Xử lý ward_id: nếu là '0' hoặc rỗng thì chuyển thành null
            $wardId = $request->ward_id;
            if ($wardId == '0' || empty($wardId)) {
                $wardId = null;
            }
            
            // Lưu thông tin đăng ký vào bảng tạm
            $pendingRegistration = PendingRegistration::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password), // Hash password
                'phone' => $request->phone,
                'customer_type' => $request->customer_type,
                'company' => $request->company ?? '',
                'vat_company' => $request->vat_company,
                'tax_id' => $request->tax_id,
                'tax_address' => $request->tax_address,
                'address' => $request->address,
                'province_id' => $request->province_id,
                'ward_id' => $wardId,
                'verification_token' => $verificationToken,
                'customer_catalogue_id' => $request->customer_catalogue_id ?? 1,
                'expires_at' => Carbon::now()->addHours(24), // Token hết hạn sau 24 giờ
            ]);

            // Gửi email xác nhận
            try {
                Mail::to($request->email)->send(new \App\Mail\EmailVerificationMail([
                    'name' => $request->name,
                    'email' => $request->email,
                    'verification_url' => $verificationUrl,
                ]));
            } catch (\Exception $mailException) {
                // Log lỗi gửi email nhưng vẫn commit transaction
                // User có thể dùng chức năng resend email sau
                Log::error('Registration Email Send Error: ' . $mailException->getMessage(), [
                    'email' => $request->email,
                    'pending_registration_id' => $pendingRegistration->id ?? null,
                ]);
                // Không rollback vì pending registration đã được tạo
                // User có thể dùng chức năng resend email
            }
            
            DB::commit();

            return redirect()->route('fe.auth.login')
                ->with('success', 'Chúng tôi đã gửi email xác nhận đến ' . $request->email . '. Vui lòng kiểm tra hộp thư và nhấn vào link xác nhận để hoàn tất đăng ký. Link có hiệu lực trong 24 giờ.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Registration Error: ' . $e->getMessage(), [
                'email' => $request->email ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route('customer.register')
                ->with('error', 'Đã xảy ra lỗi khi đăng ký. Vui lòng thử lại.')
                ->withInput($request->except('password', 're_password'));
        }
    }

    public function forgotCustomerPassword()
    {
        $seo = [
            'meta_title' => __('messages.auth.forgot_password_title'),
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('forgot.customer.password'),
        ];
        $route = 'customer.password.email';
        return view('frontend.auth.components.forgotPassword', [
            'seo' => $seo,
            'system' => $this->system,
            'route' => $route,
        ]);
    }

    public function verifyCustomerEmail(Request $request)
    {
        $emailOrPhone = $request->input('email_or_phone');
        
        // Validate input
        $request->validate([
            'email_or_phone' => 'required|string',
        ], [
            'email_or_phone.required' => __('messages.auth.forgot_password_email_required'),
        ]);
        
        // Tìm customer bằng email hoặc số điện thoại
        $customer = Customer::where(function($query) use ($emailOrPhone) {
            $query->where('email', $emailOrPhone)
                  ->orWhere('phone', $emailOrPhone);
        })->first();

        if ($customer) {
            $token = Str::random(60);
            $customerEmail = $customer->email;
            
            // Xóa token cũ nếu có
            DB::table('customer_password_resets')->where('email', $customerEmail)->delete();
            
            // Lưu token mới vào DB
            DB::table('customer_password_resets')->insert([
                'email' => $customerEmail,
                'token' => $token,
                'created_at' => now(),
            ]);

            // Gửi email reset password
            Mail::to($customerEmail)->send(new ResetPasswordMail($token, $customerEmail));

            return redirect()->route('fe.auth.login')->with(
                'success',
                __('messages.auth.forgot_password_success', ['email' => $customerEmail])
            );
        }

        return redirect()->route('forgot.customer.password')->with(
            'error',
            __('messages.auth.forgot_password_not_found')
        );
    }

    public function updatePassword(Request $request)
    {
        $token = $request->query('token');
        $email = $request->query('email');
        // Kiểm tra token và email trong DB
        $reset = DB::table('customer_password_resets')
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if (!$reset) {
            return redirect()->route('fe.auth.login')->with('error', __('messages.error.token_expired'));
        }

        $seo = [
            'meta_title' => __('messages.auth.update_password'),
            'canonical' => url()->current(),
        ];
        $route = 'customer.password.update';

        return view('frontend.auth.components.updatePassword', [
            'seo' => $seo,
            'system' => $this->system,
            'route' => $route,
            'email' => $email,
            'token' => $token,
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:6',
            're_password' => 'required|same:password',
            'token' => 'required',
            'email' => 'required|email'
        ]);

        $email = $request->email;
        $token = $request->token;

        // Xác minh token trong bảng customer_password_resets
        $resetRecord = \Illuminate\Support\Facades\DB::table('customer_password_resets')
            ->where('email', $email)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$resetRecord || !\Illuminate\Support\Facades\Hash::check($token, $resetRecord->token)) {
            return redirect()->back()->with('error', __('messages.error.invalid_token'));
        }

        // Token hết hạn sau 60 phút
        if (\Illuminate\Support\Carbon\Carbon::parse($resetRecord->created_at)->addMinutes(60)->isPast()) {
            \Illuminate\Support\Facades\DB::table('customer_password_resets')->where('email', $email)->delete();
            return redirect()->back()->with('error', __('messages.error.token_expired'));
        }

        $customer = Customer::where('email', $email)->first();
        if (!$customer) {
            return redirect()->route('fe.auth.login')->with('error', __('messages.error.email_not_exist'));
        }

        $customer->password = bcrypt($request->password);
        $customer->save();

        // Xóa token sau khi đổi mật khẩu thành công
        \Illuminate\Support\Facades\DB::table('customer_password_resets')->where('email', $email)->delete();

        return redirect()->route('fe.auth.login')->with('success', __('messages.success.password_update'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ], [
            'email.required' => __('messages.auth.login_email_required'),
            'email.email' => __('messages.auth.login_email_invalid'),
            'password.required' => __('messages.auth.login_password_required'),
            'password.min' => __('messages.auth.login_password_min'),
        ]);

        $credentials = $request->only('email', 'password');

        // Kiểm tra thông tin đăng nhập
        if (Auth::guard('customer')->attempt($credentials)) {
            $customer = Auth::guard('customer')->user();
            
            // Kiểm tra email đã được xác nhận chưa
            if (!$customer->email_verified_at) {
                Auth::guard('customer')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return back()->withErrors([
                    'email' => __('messages.auth.login_unverified_email'),
                ])->withInput($request->only('email'))
                  ->with('unverified_email', $request->email);
            }
            
            // Kiểm tra trạng thái tài khoản (publish = 2 là kích hoạt)
            if ($customer->publish != 2) {
                Auth::guard('customer')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return back()->withErrors([
                    'email' => __('messages.auth.login_account_disabled'),
                ])->withInput($request->only('email'));
            }
            
            $request->session()->regenerate();

            $this->syncCustomerCart($customer);
            
            // Lấy intended URL, nhưng chỉ chấp nhận customer routes
            $intended = $request->session()->pull('url.intended', null);
            if ($intended && $this->isValidCustomerRoute($intended)) {
                return redirect($intended)->with('success', __('messages.success.login_redirect_wallet'));
            }
            
            return redirect()->route('accumulated-fund.index.html')->with('success', __('messages.success.login_redirect_wallet'));
        }

        return back()->withErrors([
            'email' => __('messages.auth.login_wrong_credentials'),
        ])->withInput($request->only('email'));
    }

    public function loginTemplate(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ], [
            'email.required' => __('messages.auth.login_email_required'),
            'email.email' => __('messages.auth.login_email_invalid'),
            'password.required' => __('messages.auth.login_password_required'),
            'password.min' => __('messages.auth.login_password_min'),
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::guard('customer')->attempt($credentials)) {
            $customer = Auth::guard('customer')->user();
            
            // Kiểm tra email đã được xác nhận chưa
            if (!$customer->email_verified_at) {
                Auth::guard('customer')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return back()->withErrors([
                    'email' => __('messages.auth.login_unverified_email'),
                ])->withInput($request->only('email'))
                  ->with('unverified_email', $request->email);
            }
            
            // Kiểm tra trạng thái tài khoản (publish = 2 là kích hoạt)
            if ($customer->publish != 2) {
                Auth::guard('customer')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return back()->withErrors([
                    'email' => __('messages.auth.login_account_disabled'),
                ])->withInput($request->only('email'));
            }
            
            $request->session()->regenerate();

            $this->syncCustomerCart($customer);
            
            // Lấy intended URL, nhưng chỉ chấp nhận customer routes
            $intended = $request->session()->pull('url.intended', null);
            
            // Log để debug
            Log::info('loginTemplate - Checking intended URL', [
                'intended' => $intended,
                'session_all' => $request->session()->all(),
                'is_valid' => $intended ? $this->isValidCustomerRoute($intended) : false
            ]);
            
            if ($intended && $this->isValidCustomerRoute($intended)) {
                Log::info('loginTemplate - Redirecting to intended URL', ['intended' => $intended]);
                return redirect($intended)->with('success', __('messages.success.login'));
            }
            
            Log::info('loginTemplate - No intended URL, redirecting to home');
            return redirect()->route('home.index')->with('success', __('messages.success.login'));
        }

        return back()->withErrors([
            'email' => __('messages.auth.login_wrong_credentials'),
        ])->withInput($request->only('email'));
    }

    protected function syncCustomerCart(Customer $customer): void
    {
        try {
            $customerId = (int) $customer->id;
            
            // ✅ OPTIMIZATION: Chỉ sync cart khi cần thiết
            // Kiểm tra nhanh: nếu guest cart rỗng, chỉ cần restore là đủ
            $guestCart = \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->content();
            $hasGuestCart = $guestCart->count() > 0;
            
            Log::info('syncCustomerCart - Start sync (optimized)', [
                'customer_id' => $customerId,
                'guest_cart_count' => $guestCart->count(),
                'needs_merge' => $hasGuestCart
            ]);
            
            // ✅ Fast path: Nếu không có guest cart, chỉ cần restore
            if (!$hasGuestCart) {
                \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->destroy();
                $this->cartService->restoreCartForCustomerId($customerId);
                
                Log::info('syncCustomerCart - Fast restore (no guest cart)');
                return;
            }
            
            // ✅ Slow path: Cần merge guest cart với user cart
            // Lưu guest cart trước khi clear
            $guestItems = $guestCart->toArray();
            
            // Clear và restore user cart
            \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->destroy();
            $this->cartService->restoreCartForCustomerId($customerId);
            
            // ✅ OPTIMIZATION: Build lookup map để giảm search operations
            $currentCart = \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->content();
            $cartItemsMap = [];
            foreach ($currentCart as $cartItem) {
                $key = $cartItem->id . '_' . ($cartItem->options->get('attribute_id') ?? 'none');
                $cartItemsMap[$key] = $cartItem;
            }
            
            // Merge guest items
            $mergeCount = 0;
            foreach ($guestItems as $item) {
                try {
                    $itemKey = $item['id'] . '_' . ($item['options']['attribute_id'] ?? 'none');
                    
                    if (isset($cartItemsMap[$itemKey])) {
                        // Item đã tồn tại - update qty
                        $existingItem = $cartItemsMap[$itemKey];
                        $newQty = $existingItem->qty + $item['qty'];
                        \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')
                            ->update($existingItem->rowId, $newQty);
                        $mergeCount++;
                    } else {
                        // Item mới - add
                        \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->add(
                            $item['id'],
                            $item['name'],
                            $item['qty'],
                            $item['price'],
                            $item['options']
                        );
                        $mergeCount++;
                    }
                } catch (\Throwable $e) {
                    Log::error('syncCustomerCart - Failed to merge item', [
                        'item_id' => $item['id'] ?? null,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            // Persist một lần cuối cùng
            $this->cartService->persistCartForCustomerId($customerId);
            
            Log::info('syncCustomerCart - Merge completed (optimized)', [
                'customer_id' => $customerId,
                'merged_items' => $mergeCount,
                'final_count' => \Gloudemans\Shoppingcart\Facades\Cart::instance('shopping')->count()
            ]);
            
        } catch (\Throwable $e) {
            Log::error('Failed to synchronize cart during login', [
                'customer_id' => $customer->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function verifyEmail($token)
    {
        // Tìm pending registration với token
        $pendingRegistration = PendingRegistration::where('verification_token', $token)->first();
        
        if (!$pendingRegistration) {
            return redirect()->route('fe.auth.login')
                ->with('error', 'Link xác nhận không hợp lệ hoặc đã hết hạn.');
        }
        
        // Kiểm tra token có hết hạn không
        if ($pendingRegistration->isExpired()) {
            $pendingRegistration->delete();
            return redirect()->route('customer.register')
                ->with('error', 'Link xác nhận đã hết hạn (24 giờ). Vui lòng đăng ký lại.');
        }
        
        // Kiểm tra email đã tồn tại trong customers chưa
        // Sử dụng LOWER() để so sánh case-insensitive (nhất quán với các chỗ khác)
        $existingCustomer = Customer::whereRaw('LOWER(email) = LOWER(?)', [$pendingRegistration->email])->first();
        if ($existingCustomer) {
            $pendingRegistration->delete();
            return redirect()->route('fe.auth.login')
                ->with('info', 'Email này đã được đăng ký. Vui lòng đăng nhập.');
        }
        
        DB::beginTransaction();
        try {
            // Tạo mã khách hàng với lock để tránh race condition
            // Sử dụng lockForUpdate để đảm bảo không có 2 customer cùng code
            $latestCustomer = DB::table('customers')
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();
            
            $nextId = $latestCustomer ? $latestCustomer->id + 1 : 1;
            $customerCode = str_pad($nextId, 5, '0', STR_PAD_LEFT);
            
            // Kiểm tra code đã tồn tại chưa (phòng trường hợp có gap trong ID hoặc code không theo ID)
            // Retry logic để đảm bảo tìm được code chưa dùng
            $maxRetries = 10;
            $retryCount = 0;
            while ($retryCount < $maxRetries) {
                $existingCode = Customer::where('code', $customerCode)->lockForUpdate()->first();
                if (!$existingCode) {
                    // Code chưa tồn tại, có thể sử dụng
                    break;
                }
                // Code đã tồn tại, tìm ID tiếp theo
                $nextId++;
                $customerCode = str_pad($nextId, 5, '0', STR_PAD_LEFT);
                $retryCount++;
            }
            
            // Nếu vẫn không tìm được code sau nhiều lần thử, dùng max ID + 1
            if ($retryCount >= $maxRetries) {
                $maxId = Customer::max('id') ?? 0;
                $nextId = $maxId + 1;
                $customerCode = str_pad($nextId, 5, '0', STR_PAD_LEFT);
            }
            
            // Xử lý ward_id: nếu là '0' hoặc rỗng thì chuyển thành null
            $wardId = $pendingRegistration->ward_id;
            if ($wardId == '0' || empty($wardId)) {
                $wardId = null;
            }
            
            // Tạo tài khoản customer thực sự từ pending registration
            $customer = Customer::create([
                'name' => $pendingRegistration->name,
                'email' => $pendingRegistration->email,
                'password' => $pendingRegistration->password, // Đã được hash
                'phone' => $pendingRegistration->phone,
                'customer_type' => $pendingRegistration->customer_type ?? 'personal',
                'vat_company' => $pendingRegistration->vat_company ?? $pendingRegistration->company ?? '',
                'tax_id' => $pendingRegistration->tax_id,
                'tax_address' => $pendingRegistration->tax_address,
                'address' => $pendingRegistration->address,
                'province_id' => $pendingRegistration->province_id,
                'ward_id' => $wardId,
                'customer_catalogue_id' => $pendingRegistration->customer_catalogue_id,
                'code' => $customerCode,
                'email_verified_at' => now(),
                'verification_token' => null,
                'publish' => 2, // Kích hoạt ngay
            ]);
            
            // Xóa pending registration
            $pendingRegistration->delete();
            
            // Dọn dẹp các pending registration đã hết hạn
            PendingRegistration::cleanupExpired();
            
            DB::commit();
            
            return redirect()->route('fe.auth.login')
                ->with('success', 'Xác nhận email thành công! Tài khoản của bạn đã được tạo. Bạn có thể đăng nhập ngay bây giờ.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Email Verification Error: ' . $e->getMessage());
            return redirect()->route('fe.auth.login')
                ->with('error', 'Đã xảy ra lỗi khi xác nhận email. Vui lòng thử lại hoặc liên hệ hỗ trợ.');
        }
    }
    
    public function resendVerificationEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
        ]);
        
        // Kiểm tra xem email đã là customer chưa
        $customer = Customer::where('email', $request->email)->first();
        if ($customer && $customer->email_verified_at) {
            return back()->with('info', 'Email này đã được xác nhận. Bạn có thể đăng nhập.');
        }
        
        // Tìm trong pending registrations
        $pendingRegistration = PendingRegistration::where('email', $request->email)->first();
        
        if (!$pendingRegistration) {
            return back()->with('error', 'Không tìm thấy yêu cầu đăng ký với email này. Vui lòng đăng ký lại.');
        }
        
        // Kiểm tra nếu đã hết hạn
        if ($pendingRegistration->isExpired()) {
            $pendingRegistration->delete();
            return back()->with('error', 'Yêu cầu đăng ký đã hết hạn. Vui lòng đăng ký lại.');
        }
        
        // Tạo token mới và cập nhật thời gian hết hạn
        $verificationToken = Str::random(60);
        $verificationUrl = route('customer.verify.email', ['token' => $verificationToken]);
        
        $pendingRegistration->update([
            'verification_token' => $verificationToken,
            'expires_at' => Carbon::now()->addHours(24), // Gia hạn thêm 24 giờ
        ]);
        
        // Gửi lại email
        Mail::to($pendingRegistration->email)->send(new \App\Mail\EmailVerificationMail([
            'name' => $pendingRegistration->name,
            'email' => $pendingRegistration->email,
            'verification_url' => $verificationUrl,
        ]));
        
        return back()->with('success', 'Email xác nhận đã được gửi lại đến ' . $request->email . '. Link có hiệu lực trong 24 giờ.');
    }

    public function showResetForm($token, Request $request)
    {
        $email = $request->query('email');
        $system = $this->system;
        $seo = [
            'meta_title' => __('messages.auth.reset_password_meta_title'),
            'meta_description' => '',
            'meta_keyword' => '',
            'meta_image' => '',
            'canonical' => url()->current(),
        ];
        $route = 'customer.password.update';
        return view('frontend.auth.components.updatePassword', compact('token', 'email', 'system', 'seo', 'route'));
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'token.required' => __('messages.auth.token_required'),
            'email.required' => __('messages.auth.login_email_required'),
            'email.email' => __('messages.auth.login_email_invalid'),
            'password.required' => __('messages.auth.login_password_required'),
            'password.min' => __('messages.auth.password_reset_min'),
            'password.confirmed' => __('messages.auth.password_reset_confirmed'),
        ]);

        $token = $request->token;
        $email = $request->email;

        // Kiểm tra token và email trong bảng customer_password_resets
        $reset = DB::table('customer_password_resets')
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if (!$reset) {
            return redirect()->route('fe.auth.login')->with('error', __('messages.error.token_invalid'));
        }

        $customer = Customer::where('email', $email)->first();
        if (!$customer) {
            return redirect()->route('fe.auth.login')->with('error', __('messages.error.email_not_exist'));
        }

        $customer->password = bcrypt($request->password);
        $customer->save();

        // Xóa token sau khi đổi mật khẩu
        DB::table('customer_password_resets')->where('email', $email)->delete();

        return redirect()->route('fe.auth.login')->with('success', __('messages.success.password_update'));
    }

    /**
     * Kiểm tra xem URL có phải là customer route hợp lệ không
     * Tránh redirect đến admin routes sau khi đăng nhập customer
     */
    private function isValidCustomerRoute($url)
    {
        // Parse URL
        $parsedUrl = parse_url($url);
        $path = $parsedUrl['path'] ?? '';
        
        // Loại bỏ slash đầu và cuối
        $path = trim($path, '/');
        
        // Danh sách các prefix và route không được phép (admin routes)
        $adminPrefixes = ['admin', 'dashboard', 'login', 'logout'];
        
        // Kiểm tra nếu path bắt đầu bằng admin prefix
        foreach ($adminPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return false;
            }
        }
        
        // Chỉ cho phép các route customer/frontend
        // Nếu là root hoặc frontend route, cho phép
        return true;
    }
}

