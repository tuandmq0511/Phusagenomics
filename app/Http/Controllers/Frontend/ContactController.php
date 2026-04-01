<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class ContactController extends FrontendController
{
    protected $language;
    protected $system;

    public function __construct()
    {
        parent::__construct(); 
    }

    public function index(Request $request){
        $config = $this->config();
        $system = $this->system;
        $seo = [
            'meta_title' => 'Trang Thông tin liên hệ',
            'meta_description' => 'Thông tin liên hệ của '.$system['homepage_company'],
            'meta_keyword' => '',
            'meta_image' => '',
            'canonical' => write_url('lien-he')
        ];
        return view('frontend.contact.index', compact(
            'config',
            'seo',
            'system',
        ));
    }

    /**
     * Xử lý submit form liên hệ
     */
    public function store(Request $request)
    {
        try {
            // Rate limiting - tối đa 3 lần/10 phút cho mỗi IP
            $key = 'contact_form:' . $request->ip();
            if (RateLimiter::tooManyAttempts($key, 3)) {
                $seconds = RateLimiter::availableIn($key);
                return response()->json([
                    'success' => false,
                    'message' => "Bạn đã gửi quá nhiều tin nhắn. Vui lòng thử lại sau " . ceil($seconds / 60) . " phút.",
                    'retry_after' => $seconds
                ], 429);
            }

            RateLimiter::hit($key, 600); // 10 phút

            // Validation
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|min:2',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|string|regex:/^0[0-9]{9,10}$/',
                'subject' => 'nullable|string|max:255',
                'message' => 'required|string|min:10|max:2000|regex:/^[^<>]*$/',
            ], [
                'name.required' => 'Vui lòng nhập tên của bạn',
                'name.min' => 'Tên phải có ít nhất 2 ký tự',
                'email.required' => 'Vui lòng nhập email',
                'email.email' => 'Email không hợp lệ',
                'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số',
                'message.required' => 'Vui lòng nhập nội dung tin nhắn',
                'message.min' => 'Nội dung tin nhắn phải có ít nhất 10 ký tự',
                'message.max' => 'Nội dung tin nhắn không được vượt quá 2000 ký tự',
                'message.regex' => 'Nội dung chứa ký tự không hợp lệ',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng kiểm tra lại thông tin',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Tạo contact
            $contact = Contact::create([
                'name' => trim($request->input('name')),
                'email' => trim($request->input('email')),
                'phone' => $request->input('phone') ? trim($request->input('phone')) : null,
                'subject' => $request->input('subject') ? trim($request->input('subject')) : null,
                'message' => trim($request->input('message')),
                'is_read' => false,
            ]);

            Log::info('Contact form submitted:', [
                'contact_id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm nhất có thể.',
                'data' => [
                    'id' => $contact->id
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error submitting contact form:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại sau.'
            ], 500);
        }
    }

    private function config(){
        return [
            'language' => $this->language,
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'backend/library/location.js',
                'frontend/core/library/cart.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
            ]
        ];
    }
}
