<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\NewsletterPromotionMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class NewsletterController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Hiển thị danh sách đăng ký newsletter
     */
    public function index(Request $request)
    {
        $config = [
            'seo' => [
                'meta_title' => __('newsletter.seo_title'),
                'meta_description' => __('newsletter.seo_description')
            ]
        ];

        $query = NewsletterSubscription::query();

        // Filter theo trạng thái
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where('email', 'like', '%' . $request->search . '%');
        }

        $subscriptions = $query->orderBy('created_at', 'desc')->paginate(20);

        // Thống kê
        $stats = [
            'total' => NewsletterSubscription::count(),
            'active' => NewsletterSubscription::where('is_active', true)->count(),
            'inactive' => NewsletterSubscription::where('is_active', false)->count(),
        ];

        return view('backend.newsletter.index', compact('config', 'subscriptions', 'stats'));
    }

    /**
     * Export danh sách email
     */
    public function export(Request $request)
    {
        $query = NewsletterSubscription::where('is_active', true);

        if ($request->has('format') && $request->input('format') === 'csv') {
            $subscriptions = $query->select('email', 'subscribed_at')->get();
            
            $filename = 'newsletter_subscriptions_' . date('Y-m-d') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function() use ($subscriptions) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Email', __('newsletter.export_col_subscribed_at')]);
                
                foreach ($subscriptions as $subscription) {
                    fputcsv($file, [
                        $subscription->email,
                        $subscription->subscribed_at->format('Y-m-d H:i:s')
                    ]);
                }
                
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // Default: JSON
        $subscriptions = $query->select('email')->get();
        return response()->json($subscriptions->pluck('email'));
    }

    /**
     * Gửi email khuyến mãi hàng loạt
     */
    public function sendPromotion(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
        ], [
            'subject.required' => __('newsletter.validation_subject_required'),
            'content.required' => __('newsletter.validation_content_required'),
        ]);

        try {
            $subscriptions = NewsletterSubscription::where('is_active', true)->get();
            $sentCount = 0;
            $failedCount = 0;

            foreach ($subscriptions as $subscription) {
                try {
                    $token = md5($subscription->email . $subscription->created_at);
                    Mail::to($subscription->email)->send(
                        new NewsletterPromotionMail(
                            $subscription->email,
                            $request->input('subject'),
                            $request->input('content'),
                            $token
                        )
                    );
                    $sentCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    Log::error('Failed to send newsletter email', [
                        'email' => $subscription->email,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('Newsletter promotion sent', [
                'total' => $subscriptions->count(),
                'sent' => $sentCount,
                'failed' => $failedCount
            ]);

            return response()->json([
                'success' => true,
                'message' => $failedCount > 0
                    ? __('newsletter.send_success_with_failed', ['sent' => $sentCount, 'failed' => $failedCount])
                    : __('newsletter.send_success', ['sent' => $sentCount]),
                'sent' => $sentCount,
                'failed' => $failedCount
            ]);

        } catch (\Exception $e) {
            Log::error('Error sending newsletter promotion', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('newsletter.send_error', ['error' => $e->getMessage()])
            ], 500);
        }
    }

    /**
     * Hủy đăng ký (từ admin)
     */
    public function unsubscribe($id)
    {
        try {
            $subscription = NewsletterSubscription::findOrFail($id);
            $subscription->unsubscribe();

            return response()->json([
                'success' => true,
                'message' => __('newsletter.unsubscribe_success')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('newsletter.error_generic')
            ], 500);
        }
    }

    /**
     * Kích hoạt lại đăng ký
     */
    public function resubscribe($id)
    {
        try {
            $subscription = NewsletterSubscription::findOrFail($id);
            $subscription->resubscribe();

            return response()->json([
                'success' => true,
                'message' => __('newsletter.resubscribe_success')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('newsletter.error_generic')
            ], 500);
        }
    }
}
