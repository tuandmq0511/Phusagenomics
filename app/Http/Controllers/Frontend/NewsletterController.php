<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use App\Models\NewsletterSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NewsletterController extends FrontendController
{
    /**
     * Xử lý đăng ký nhận thông tin khuyến mãi
     */
    public function subscribe(Request $request)
    {
        try {
            // Rate limiting - tối đa 5 lần/10 phút cho mỗi IP
            $key = 'newsletter_subscribe:' . $request->ip();
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $seconds = RateLimiter::availableIn($key);
                return response()->json([
                    'success' => false,
                    'message' => __('messages.footer.subscribe_too_many_attempts', [
                        'minutes' => ceil($seconds / 60),
                    ]),
                    'retry_after' => $seconds
                ], 429);
            }

            RateLimiter::hit($key, 600); // 10 phút

            // Validation
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|max:255',
            ], [
                'email.required' => __('messages.footer.email_required'),
                'email.email' => __('messages.footer.invalid_email'),
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.footer.check_email_info'),
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = trim(strtolower($request->input('email')));

            DB::beginTransaction();
            try {
                // Kiểm tra email đã tồn tại chưa
                $existing = NewsletterSubscription::where('email', $email)->first();

                if ($existing) {
                    if ($existing->is_active) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => __('messages.footer.already_subscribed'),
                        ], 409);
                    } else {
                        // Đăng ký lại nếu đã hủy trước đó
                        $existing->resubscribe();
                        $existing->update([
                            'ip' => $request->ip(),
                            'user_agent' => $request->userAgent()
                        ]);
                        $subscription = $existing;
                    }
                } else {
                    // Tạo đăng ký mới
                    $subscription = NewsletterSubscription::create([
                        'email' => $email,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'is_active' => true,
                        'subscribed_at' => now(),
                    ]);
                }

                DB::commit();

                Log::info('Newsletter subscription created:', [
                    'subscription_id' => $subscription->id,
                    'email' => $subscription->email,
                    'ip' => $request->ip()
                ]);

                // Gửi email xác nhận đăng ký
                try {
                    Mail::to($subscription->email)->send(new \App\Mail\NewsletterConfirmationMail($subscription));
                    Log::info('Newsletter confirmation email sent', [
                        'subscription_id' => $subscription->id,
                        'email' => $subscription->email
                    ]);
                } catch (\Exception $mailEx) {
                    Log::error('Failed to send newsletter confirmation email', [
                        'subscription_id' => $subscription->id,
                        'email' => $subscription->email,
                        'error' => $mailEx->getMessage()
                    ]);
                    // Không throw error, vì đăng ký đã thành công
                }

                return response()->json([
                    'success' => true,
                    'message' => __('messages.footer.subscribe_success'),
                    'data' => [
                        'id' => $subscription->id,
                        'email' => $subscription->email
                    ]
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Illuminate\Database\QueryException $e) {
            // Xử lý lỗi duplicate email (unique constraint)
            if ($e->getCode() == 23000) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.footer.already_subscribed'),
                ], 409);
            }

            Log::error('Error subscribing to newsletter:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('messages.footer.subscribe_error')
            ], 500);

        } catch (\Exception $e) {
            Log::error('Error subscribing to newsletter:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('messages.footer.subscribe_error')
            ], 500);
        }
    }

    /**
     * Hủy đăng ký newsletter
     */
    public function unsubscribe(Request $request)
    {
        $email = $request->input('email');
        $token = $request->input('token');

        if (!$email || !$token) {
            return redirect()->route('home.index')->with('error', __('messages.footer.unsubscribe_invalid_info'));
        }

        try {
            $subscription = NewsletterSubscription::where('email', $email)->first();

            if (!$subscription) {
                return redirect()->route('home.index')->with('error', __('messages.footer.unsubscribe_email_not_found'));
            }

            // Verify token
            $expectedToken = md5($subscription->email . $subscription->created_at);
            if ($token !== $expectedToken) {
                return redirect()->route('home.index')->with('error', __('messages.footer.unsubscribe_invalid_token'));
            }

            $subscription->unsubscribe();

            Log::info('Newsletter unsubscribed', [
                'subscription_id' => $subscription->id,
                'email' => $subscription->email
            ]);

            return redirect()->route('home.index')->with('success', __('messages.footer.unsubscribe_success'));

        } catch (\Exception $e) {
            Log::error('Error unsubscribing newsletter', [
                'error' => $e->getMessage(),
                'email' => $email
            ]);

            return redirect()->route('home.index')->with('error', __('messages.footer.unsubscribe_error'));
        }
    }
}
