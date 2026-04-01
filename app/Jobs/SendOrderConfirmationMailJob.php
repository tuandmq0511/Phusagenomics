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
 * Gửi email xác nhận đơn hàng online trong background (queue).
 * Tránh giữ kết nối HTTP trong lúc SMTP + Excel attachment chậm (timeout 60s).
 */
class SendOrderConfirmationMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;

    /** Số lần retry nếu SMTP lỗi tạm thời */
    public int $tries = 3;

    /** Cho phép SMTP + Excel generation mất tối đa 5 phút */
    public int $timeout = 300;

    /** Chờ 30s trước khi retry */
    public int $backoff = 30;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
        $this->onQueue('mail');
    }

    public function handle(CartService $cartService): void
    {
        // Excel + SMTP + nhiều attachment có thể > 60s; reset giới hạn thời gian (web + queue worker).
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        $order = Order::with(['products', 'productions'])->find($this->orderId);

        if (! $order) {
            Log::warning('SendOrderConfirmationMailJob: order not found', ['order_id' => $this->orderId]);
            return;
        }

        if ($order->method !== 'online') {
            return;
        }

        // $system = [] → getOrderConfirmationEmailCC fallback về getSystemConfig() tự động
        $cartService->sendOrderConfirmationMail($order, []);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendOrderConfirmationMailJob failed permanently', [
            'order_id' => $this->orderId,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
    }
}
