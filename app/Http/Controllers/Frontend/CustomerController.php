<?php

namespace App\Http\Controllers\Frontend;
use App\Models\Province; // Make sure to import the Province model

use App\Http\Controllers\FrontendController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\Customer\EditProfileRequest;
use App\Http\Requests\Customer\RecoverCustomerPasswordRequest;
use App\Services\Interfaces\CustomerServiceInterface  as CustomerService;
use App\Services\Interfaces\ConstructServiceInterface  as ConstructService;
use App\Repositories\Interfaces\ConstructRepositoryInterface  as ConstructRepository;
use App\Services\CartService;
use App\Mail\ResetPasswordMail;
use App\Mail\EmailChangeVerificationMail;
use App\Models\EmailChangeRequest;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;


class CustomerController extends FrontendController
{
    
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required',
            'email' => 'required|email|unique:customers,email',
            'password' => 'required|min:6|confirmed',
            'terms' => 'accepted',

        ]);

        // xử lý lưu user ...
    }
    public function sendResetLink(Request $request)
{
    // Xác thực email và tạo token
    $token = Str::random(60); // Hoặc sử dụng phương thức tạo token của bạn
    // Gửi email
    Mail::to($request->email)->send(new ResetPasswordMail($token));
    // Trả về phản hồi
    return back()->with('status', __('messages.success.password_reset_sent'));
}
    protected $customerService;
    protected $constructRepository;
    protected $constructService;
    protected $customer;
    protected $cartService;

    public function __construct(
        CustomerService $customerService,
        ConstructRepository $constructRepository,
        ConstructService $constructService,
        CartService $cartService

    ){

        $this->customerService = $customerService;
        $this->constructService = $constructService;
        $this->constructRepository = $constructRepository;
        $this->cartService = $cartService;

        parent::__construct();
    
    }

  
    public function profile(){

        // Load cả customer_catalogues (nhóm khách hàng) và user_catalogues.permissions (nhóm quyền + permissions)
        $customer = Auth::guard('customer')->user()->load([
            'customer_catalogues',
            'user_catalogues.permissions'
        ]);
       
        $system = $this->system;
        $seo = [
            'meta_title' => 'Trang quản lý tài khoản khách hàng'.$customer['name'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.profile')
        ];
        return view('frontend.auth.customer.profile', compact(
            'seo',
            'system',
            'customer',
        ));
    }

    public function editProfile(){
        $customer = Auth::guard('customer')->user()->load('customer_catalogues');
        
        // Load provinces data
        $provinces = \App\Models\Province::all();
        
        // Load wards nếu customer có province_id
        $wards = [];
        if ($customer->province_id) {
            $wards = \App\Models\Ward::where('province_code', $customer->province_id)->get();
        }
        
        // ✅ Kiểm tra xem có email change request đang chờ xác nhận không
        $pendingEmailChange = EmailChangeRequest::where('customer_id', $customer->id)
            ->where('verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->latest()
            ->first();
        
        // ✅ Kiểm tra xem có email đã được verified nhưng chưa cập nhật vào customer không
        $verifiedEmailChange = EmailChangeRequest::where('customer_id', $customer->id)
            ->where('email_verified', true)
            ->where('verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->latest()
            ->first();
       
        $system = $this->system;
        $seo = [
            'meta_title' => 'Chỉnh sửa thông tin khách hàng'.$customer['name'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.edit-profile')
        ];
        return view('frontend.auth.customer.edit-profile', compact(
            'seo',
            'system',
            'customer',
            'provinces',
            'wards',
            'pendingEmailChange',
            'verifiedEmailChange',
        ))->with('errors', new \Illuminate\Support\MessageBag());
    }

    public function updateProfile(EditProfileRequest $request){
        $customer = Auth::guard('customer')->user();
        $oldEmail = $customer->email;
        
        // Kiểm tra mật khẩu hiện tại
        if (!Hash::check($request->current_password, $customer->password)) {
            return redirect()->back()->with('error', __('messages.error.password_confirm_wrong'));
        }
        
        // Xử lý upload avatar
        if ($request->hasFile('avatar')) {
            $avatar = $request->file('avatar');
            
            // Validate file
            $request->validate([
                'avatar' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
            ], [
                'avatar.image' => __('messages.error.file_must_be_image'),
                'avatar.mimes' => __('messages.error.image_format_invalid'),
                'avatar.max' => __('messages.error.file_size_too_large')
            ]);
            
            // Xóa avatar cũ nếu có
            if ($customer->image && \Storage::disk('public')->exists($customer->image)) {
                \Storage::disk('public')->delete($customer->image);
            }
            
            // Upload avatar mới
            $avatarPath = $avatar->store('avatars', 'public');
            $request->merge(['image' => $avatarPath]);
        }
        
        $customerId = $customer->id;
        $newEmail = $request->input('email');
        // ✅ So sánh case-insensitive để nhất quán với logic kiểm tra email khác
        $emailChanged = ($newEmail && strtolower(trim($newEmail)) !== strtolower(trim($oldEmail)));
        
        // ✅ Nếu email thay đổi, kiểm tra email đã được xác nhận chưa
        if ($emailChanged) {
            // Kiểm tra xem có email change request với email này đã được verified chưa
            // ✅ Sử dụng LOWER() để so sánh case-insensitive (nhất quán với các chỗ khác)
            $verifiedEmailChange = EmailChangeRequest::where('customer_id', $customerId)
                ->whereRaw('LOWER(new_email) = LOWER(?)', [$newEmail])
                ->where('email_verified', true)
                ->where('verified', false)
                ->where('expires_at', '>', Carbon::now())
                ->first();
            
            if (!$verifiedEmailChange) {
                return redirect()->back()
                    ->with('error', 'Email mới chưa được xác nhận. Vui lòng nhấn nút "Xác nhận email" và kiểm tra email để xác nhận trước khi cập nhật.')
                    ->withInput($request->except('current_password'));
            }
            
            // Email đã được verified, cập nhật email vào customer
            DB::beginTransaction();
            try {
                // Cập nhật email cho customer
                $customer->email = $newEmail;
                $customer->save();
                
                // Đánh dấu email change request đã được hoàn tất (verified = true)
                $verifiedEmailChange->verified = true;
                $verifiedEmailChange->verified_at = Carbon::now();
                $verifiedEmailChange->save();
                
                // Xóa các email change request khác của customer này
                EmailChangeRequest::where('customer_id', $customerId)
                    ->where('id', '!=', $verifiedEmailChange->id)
                    ->where('verified', false)
                    ->delete();
                
                DB::commit();
                
                Log::info('Email updated successfully after verification', [
                    'customer_id' => $customerId,
                    'old_email' => $oldEmail,
                    'new_email' => $newEmail,
                ]);
                
                // Cập nhật các thông tin khác
                if($this->customerService->update($customerId, $request)){
                    // Lưu giỏ hàng trước khi logout
                    try {
                        $this->cartService->persistCartForCustomerId($customerId);
                    } catch (\Exception $e) {
                        Log::error('Error persisting cart on email change: ' . $e->getMessage());
                    }
                    
                    // Đăng xuất để vô hiệu hóa session cũ
                    Auth::guard('customer')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    
                    return redirect()->route('fe.auth.login')
                        ->with('success', 'Email đã được cập nhật thành công. Vui lòng đăng nhập lại bằng email mới: ' . $newEmail)
                        ->withInput(['email' => $newEmail]);
                }
                
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Email update error after verification: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Không thể cập nhật email. Vui lòng thử lại.');
            }
        } else {
            // Email không thay đổi, cập nhật bình thường
            if($this->customerService->update($customerId, $request)){
                return redirect()->route('customer.profile')->with('success', __('messages.success.profile_updated'));
            }
        }
        
        return redirect()->back()->with('error', __('messages.error.update_profile_failed'));
    }
    
    /**
     * Gửi email xác nhận (AJAX)
     */
    public function sendEmailVerification(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        $newEmail = $request->input('email');
        
        if (!$newEmail) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng nhập email'
            ], 400);
        }
        
        // Validate email format
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'Email không đúng định dạng'
            ], 400);
        }
        
        // Kiểm tra email mới có khác email hiện tại không
        if ($newEmail === $customer->email) {
            return response()->json([
                'success' => false,
                'message' => 'Email mới phải khác email hiện tại'
            ], 400);
        }
        
        // Kiểm tra email đã được sử dụng bởi customer khác chưa (chỉ kiểm tra customers chưa bị xóa)
        // SoftDeletes tự động loại trừ các record đã bị xóa
        // Sử dụng LOWER() để so sánh không phân biệt hoa thường
        $existingCustomer = \App\Models\Customer::whereRaw('LOWER(email) = LOWER(?)', [$newEmail])
            ->where('id', '!=', $customer->id)
            ->first();
        
        if ($existingCustomer) {
            Log::warning('Email already used by another customer', [
                'requested_email' => $newEmail,
                'existing_customer_id' => $existingCustomer->id,
                'current_customer_id' => $customer->id,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Email này đã được sử dụng bởi tài khoản khác'
            ], 400);
        }
        
        // Kiểm tra email có đang được yêu cầu đổi bởi customer khác không (đang chờ xác nhận)
        $pendingEmailChangeByOther = EmailChangeRequest::whereRaw('LOWER(new_email) = LOWER(?)', [$newEmail])
            ->where('customer_id', '!=', $customer->id)
            ->where('email_verified', false)
            ->where('verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->first();
        
        if ($pendingEmailChangeByOther) {
            Log::warning('Email pending change by another customer', [
                'requested_email' => $newEmail,
                'pending_customer_id' => $pendingEmailChangeByOther->customer_id,
                'current_customer_id' => $customer->id,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Email này đang được yêu cầu đổi bởi tài khoản khác. Vui lòng chọn email khác.'
            ], 400);
        }
        
        DB::beginTransaction();
        try {
            // Xóa các email change request cũ của customer này (chưa được xác nhận)
            EmailChangeRequest::where('customer_id', $customer->id)
                ->where('verified', false)
                ->delete();
            
            // Tạo token xác nhận
            $verificationToken = Str::random(64);
            $verificationUrl = route('customer.email-change.verify', ['token' => $verificationToken]);
            
            // Tạo email change request
            $emailChangeRequest = EmailChangeRequest::create([
                'customer_id' => $customer->id,
                'old_email' => $customer->email,
                'new_email' => $newEmail,
                'verification_token' => $verificationToken,
                'expires_at' => Carbon::now()->addHours(24), // Token hết hạn sau 24 giờ
            ]);
            
            // Gửi email xác nhận đến email mới
            try {
                Mail::to($newEmail)->send(new EmailChangeVerificationMail([
                    'name' => $customer->name,
                    'old_email' => $customer->email,
                    'new_email' => $newEmail,
                    'verification_url' => $verificationUrl,
                ]));
                
                Log::info('Email change verification sent via AJAX', [
                    'customer_id' => $customer->id,
                    'old_email' => $customer->email,
                    'new_email' => $newEmail,
                ]);
                
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Email xác nhận đã được gửi đến ' . $newEmail . '. Vui lòng kiểm tra email và xác nhận.',
                    'email' => $newEmail
                ]);
                
            } catch (\Exception $mailException) {
                DB::rollBack();
                Log::error('Email change verification send error via AJAX', [
                    'customer_id' => $customer->id,
                    'new_email' => $newEmail,
                    'error' => $mailException->getMessage(),
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể gửi email xác nhận. Vui lòng thử lại sau.'
                ], 500);
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Email change request creation error via AJAX: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra. Vui lòng thử lại sau.'
            ], 500);
        }
    }
    
    /**
     * Xác nhận đổi email (chỉ đánh dấu email_verified, chưa cập nhật customer)
     */
    public function verifyEmailChange($token)
    {
        $emailChangeRequest = EmailChangeRequest::where('verification_token', $token)->first();
        
        if (!$emailChangeRequest) {
            return redirect()->route('customer.profile')
                ->with('error', 'Link xác nhận không hợp lệ hoặc đã hết hạn.');
        }
        
        // Kiểm tra token có hết hạn không
        if ($emailChangeRequest->isExpired()) {
            $emailChangeRequest->delete();
            return redirect()->route('customer.profile')
                ->with('error', 'Link xác nhận đã hết hạn (24 giờ). Vui lòng yêu cầu đổi email lại.');
        }
        
        // Kiểm tra đã được xác nhận chưa
        if ($emailChangeRequest->verified) {
            return redirect()->route('customer.profile')
                ->with('info', 'Email này đã được xác nhận trước đó.');
        }
        
        // Kiểm tra email mới đã được sử dụng bởi customer khác chưa
        $existingCustomer = \App\Models\Customer::whereRaw('LOWER(email) = LOWER(?)', [$emailChangeRequest->new_email])
            ->where('id', '!=', $emailChangeRequest->customer_id)
            ->first();
        
        if ($existingCustomer) {
            $emailChangeRequest->delete();
            return redirect()->route('customer.profile')
                ->with('error', 'Email mới đã được sử dụng bởi tài khoản khác. Vui lòng chọn email khác.');
        }
        
        DB::beginTransaction();
        try {
            // ✅ CHỈ đánh dấu email đã được xác nhận, CHƯA cập nhật vào customer
            // Customer sẽ cập nhật email khi submit form với mật khẩu
            $emailChangeRequest->email_verified = true;
            $emailChangeRequest->email_verified_at = Carbon::now();
            $emailChangeRequest->save();
            
            // Xóa các email change request khác của customer này (chưa được xác nhận)
            EmailChangeRequest::where('customer_id', $emailChangeRequest->customer_id)
                ->where('id', '!=', $emailChangeRequest->id)
                ->where('email_verified', false)
                ->delete();
            
            DB::commit();
            
            Log::info('Email verified successfully (pending customer update)', [
                'customer_id' => $emailChangeRequest->customer_id,
                'old_email' => $emailChangeRequest->old_email,
                'new_email' => $emailChangeRequest->new_email,
            ]);
            
            return redirect()->route('customer.edit-profile')
                ->with('success', 'Email đã được xác nhận thành công! Vui lòng điền mật khẩu và nhấn "Cập nhật" để hoàn tất việc đổi email.')
                ->with('email_verified', true);
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Email verification error: ' . $e->getMessage());
            return redirect()->route('customer.profile')
                ->with('error', 'Không thể xác nhận email. Vui lòng thử lại hoặc liên hệ hỗ trợ.');
        }
    }

    public function passwordForgot(){

        $customer = Auth::guard('customer')->user();
        $system = $this->system;
        $seo = [
            'meta_title' => 'Trang thay đổi mật khẩu'.$customer['name'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.profile')
        ];
        return view('frontend.auth.customer.password', compact(
            'seo',
            'system',
            'customer',
        ));
    }

    public function recovery(RecoverCustomerPasswordRequest $request){
        $customer = Auth::guard('customer')->user();

        if (!Hash::check($request->password, $customer->password)) {
            return redirect()->back()->with('error', __('messages.error.password_wrong'));
        }
        // Thay đổi mật khẩu
        $customer->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()->route('customer.profile')->with('success', __('messages.success.password_update'));
    }

    public function logout(Request $request){
        // ✅ Lưu giỏ hàng vào database trước khi logout để giữ lại giỏ hàng cho lần đăng nhập sau
        try {
            $customerId = auth()->guard('customer')->id();
            if ($customerId) {
                $this->cartService->persistCartForCustomerId($customerId);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error persisting cart on logout: ' . $e->getMessage());
        }
        
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('home.index')->with('success', __('messages.success.logout'));
    }

    public function construction(Request $request){
        $customer = Auth::guard('customer')->user();
        $condition = [
            'keyword' => $request->input('keyword'),
            'confirm' => $request->input('confirm')
        ];
        $constructs = $this->constructRepository->findConstructByCustomer($customer->id, $condition);
        $system = $this->system;
        $seo = [
            'meta_title' => 'Trang quản lý danh sách công trình của '.$customer['name'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.profile')
        ];
    
        return view('frontend.auth.customer.construction', compact(
            'seo',
            'system',
            'customer',
            'constructs',
        ));
    }
    

    public function constructionProduct($id){
        $customer = Auth::guard('customer')->user();

        $construction = $this->constructRepository->findById($id, ['*'], ['products']);

        $system = $this->system;
        $seo = [
            'meta_title' => 'Chi tiết sản phẩm công trình '.$construction->name.' của '.$customer['name'],
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.profile')
        ];
        return view('frontend.auth.customer.product', compact(
            'seo',
            'system',
            'customer',
            'construction',
        ));
    }

    public function warranty(Request $request){
        $customer = Auth::guard('customer')->user();

        $condition = [
            'keyword' => $request->input('keyword'),
            'confirm' => $request->input('status')
        ];

        $warranty = $this->constructRepository->warranty($customer->id, $condition);


        $system = $this->system;
        $seo = [
            'meta_title' => 'Thông tin kích hoạt bảo hành',
            'meta_keyword' => '',
            'meta_description' => '',
            'meta_image' => '',
            'canonical' => route('customer.profile')
        ];
        return view('frontend.auth.customer.warranty', compact(
            'seo',
            'system',
            'customer',
            'warranty',
        ));
    }

    
    public function active(Request $request){
        $response = $this->constructService->activeWarranty($request, 'active');
        return response()->json($response); 

    }

   

}
