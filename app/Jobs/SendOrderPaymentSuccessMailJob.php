<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\CartService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Gửi email thanh toán thành công trong background (queue).
 * Tránh giữ kết nối HTTP trong lúc sinh Excel + SMTP (có thể > 60s).
 * Dành cho phương thức: debt, accumulated_fund, promotional_account, internal.
 */
class SendOrderPaymentSuccessMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;
    public string $paymentMethod;

    /** Số lần retry nếu SMTP lỗi tạm thời */
    public int $tries = 3;

    /** Cho phép SMTP + Excel generation mất tối đa 5 phút */
    public int $timeout = 300;

    /** Chờ 30s trước khi retry */
    public int $backoff = 30;

    public function __construct(int $orderId, string $paymentMethod)
    {
        $this->orderId = $orderId;
        $this->paymentMethod = $paymentMethod;
        $this->onQueue('mail');
    }

    public function handle(CartService $cartService): void
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        $order = Order::with(['products', 'customer'])->find($this->orderId);

        if (! $order) {
            Log::warning('SendOrderPaymentSuccessMailJob: order not found', ['order_id' => $this->orderId]);
            return;
        }

        // $system = [] → getOrderEmailCC sẽ fallback về getSystemConfig() tự động
        $cartService->sendPaymentSuccessMail($order, [], $this->paymentMethod);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendOrderPaymentSuccessMailJob failed permanently', [
            'order_id'       => $this->orderId,
            'payment_method' => $this->paymentMethod,
            'error'          => $e->getMessage(),
            'trace'          => $e->getTraceAsString(),
        ]);
    }
}
