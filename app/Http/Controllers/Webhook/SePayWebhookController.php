<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Mail\AccumulatedFundDepositSuccessMail;
use App\Models\AccumulatedFundTransaction;
use App\Models\Customer;
use App\Repositories\Interfaces\OrderRepositoryInterface as OrderRepository;
use App\Services\AccumulatedFundService;
use App\Services\Interfaces\OrderServiceInterface as OrderService;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Webhook nhận thông báo chuyển khoản từ SePay để tự động xác nhận thanh toán đơn hàng.
 * SePay gửi POST JSON với: gateway, transactionDate, accountNumber, transferType, transferAmount, content, ...
 * @see https://developer.sepay.vn/en/sepay-webhooks/lap-trinh-webhook
 */
class SePayWebhookController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderService $orderService,
        protected OrderNotificationService $orderNotificationService,
        protected AccumulatedFundService $accumulatedFundService,
    ) {}

    /**
     * Nhận webhook từ SePay (POST JSON).
     * Trả về 200 + { success: true } để SePay không gửi lại.
     */
    public function handle(Request $request): JsonResponse
    {
        if (!config('sepay.enabled', true)) {
            return response()->json(['success' => false, 'message' => 'Webhook disabled'], 200);
        }

        $apiKey = config('sepay.api_key');
        if ($apiKey) {
            $receivedKey = $request->header('X-Api-Key')
                ?? preg_replace('/^Apikey\s+/i', '', $request->header('Authorization', '') ?: '');
            if (trim($receivedKey) !== $apiKey) {
                Log::warning('SePay webhook: invalid or missing API key');
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
        }

        $data = $request->all();
        if (empty($data)) {
            $raw = $request->getContent();
            $data = json_decode($raw, true) ?? [];
        }
        if (!is_array($data)) {
            Log::warning('SePay webhook: invalid payload', ['raw' => substr($request->getContent(), 0, 500)]);
            return response()->json(['success' => false, 'message' => 'Invalid payload'], 200);
        }

        $transferType = $data['transferType'] ?? $data['transfer_type'] ?? null;
        if ($transferType !== config('sepay.transfer_type_in', 'in')) {
            return response()->json(['success' => true, 'message' => 'Ignored: not money in']); // 200 để SePay không retry
        }

        $amount = (float) ($data['transferAmount'] ?? $data['transfer_amount'] ?? 0);
        $content = (string) ($data['content'] ?? $data['transaction_content'] ?? $data['transactionContent'] ?? '');
        $transactionDate = $data['transactionDate'] ?? $data['transaction_date'] ?? now()->toIso8601String();
        $referenceCode = $data['referenceCode'] ?? $data['reference_code'] ?? '';

        $orderId = $this->parseOrderIdFromContent($content);

        // Nạp quỹ tích lũy: "Tên nộp tiền quỹ tích lũy #QTL..." hoặc format cũ #AF...
        $fundTransactionCode = $this->parseAccumulatedFundCodeFromContent($content);
        if ($fundTransactionCode !== null) {
            $fundResult = $this->handleAccumulatedFundDeposit($fundTransactionCode, $amount, $content, $transactionDate, $referenceCode);
            return $fundResult;
        }

        if ($orderId === null) {
            Log::info('SePay webhook: no order id in content', ['content' => $content]);
            return response()->json(['success' => true, 'message' => 'No order id in content']);
        }

        try {
            $order = $this->orderRepository->findById($orderId);
        } catch (\Throwable $e) {
            Log::warning('SePay webhook: order not found', ['order_id' => $orderId, 'content' => $content]);
            return response()->json(['success' => true, 'message' => 'Order not found']);
        }

        if (!$order) {
            return response()->json(['success' => true, 'message' => 'Order not found']);
        }

        if ($order->payment === 'paid') {
            Log::info('SePay webhook: order already paid', ['order_id' => $order->id]);
            return response()->json(['success' => true, 'message' => 'Order already paid']);
        }

        $cart = is_array($order->cart) ? $order->cart : (array) json_decode($order->cart ?? '{}', true);
        $cartTotal = (float) ($cart['cartTotal'] ?? 0);
        $shippingFee = (float) ($order->shipping ?? 0);
        $vatAmount = (float) ($order->vat_amount ?? 0);
        // Tổng thanh toán = cartTotal (đã trừ discount) + VAT + phí ship
        $totalPayable = max($cartTotal + $vatAmount + $shippingFee, 0);

        $tolerance = (float) config('sepay.amount_tolerance', 1000);
        if (abs($amount - $totalPayable) > $tolerance) {
            Log::warning('SePay webhook: amount mismatch', [
                'order_id' => $order->id,
                'expected' => $totalPayable,
                'received' => $amount,
                'content' => $content,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Amount mismatch',
                'expected' => $totalPayable,
                'received' => $amount,
            ], 200);
        }

        $logs = $order->notes;
        if (!is_array($logs)) {
            $logs = $logs ? (array) json_decode($logs, true) : [];
        }
        $payments = collect($logs)->where('type', 'payment')->values();
        $paidAmount = $payments->sum(fn ($i) => (float) ($i['amount'] ?? 0));
        $remainingAmount = max($totalPayable - $paidAmount, 0);

        $paymentEntry = [
            'type' => 'payment',
            'date' => now()->format('m/d/Y'),
            'amount' => (float) $amount,
            'method' => 'bank_transfer',
            'content' => 'SePay tự động xác nhận chuyển khoản',
            'collector' => 'SePay',
            'by' => 'SePay Webhook',
            'reference' => $referenceCode,
            'transaction_date' => $transactionDate,
        ];
        $logs[] = $paymentEntry;

        $logs[] = [
            'type' => 'payment_confirmed',
            'note' => 'SePay webhook: tự động xác nhận thanh toán chuyển khoản',
            'by' => 'SePay',
            'date' => now()->format('d/m/Y H:i'),
            'content' => $content,
            'amount' => $amount,
        ];

        $payload = [
            'payment' => 'paid',
            'payment_confirmed_at' => now(),
            'payment_method_detail' => 'bank_transfer_sepay',
            'notes' => $logs,
        ];

        try {
            $this->orderRepository->update($order->id, $payload);
        } catch (\Throwable $e) {
            Log::error('SePay webhook: update order failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['success' => false, 'message' => 'Update failed'], 500);
        }

        try {
            $this->orderService->transferToProduction($order->id);
        } catch (\Throwable $e) {
            Log::warning('SePay webhook: transferToProduction failed (non-blocking)', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }

        if ($order->customer_id) {
            try {
                $order->refresh();
                $this->orderNotificationService->notifyOrderPaid($order);
            } catch (\Throwable $e) {
                Log::warning('SePay webhook: notifyOrderPaid failed (non-blocking)', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('SePay webhook: order payment confirmed', [
            'order_id' => $order->id,
            'order_code' => $order->code,
            'amount' => $amount,
            'content' => $content,
        ]);

        return response()->json(['success' => true, 'message' => 'Payment confirmed', 'order_id' => $order->id]);
    }

    /**
     * Trích mã giao dịch nạp quỹ từ nội dung.
     * Format: "Tên nộp tiền quỹ tích lũy #QTL304", "Tên nộp tiền quỹ tích lũy #AF..." hoặc "quỹ tích lũy #..."
     */
    private function parseAccumulatedFundCodeFromContent(string $content): ?string
    {
        $content = trim($content);
        // Một số ngân hàng/SePay có thể loại bỏ dấu tiếng Việt trong "content"
        // Nên hỗ trợ cả: "quỹ tích lũy" và "quy tich luy"
        // Lưu ý: nhiều nội dung thực tế KHÔNG có dấu và KHÔNG có ký tự '#'
        // Ví dụ: "nop tien quy tich luy QTL113"
        if (preg_match('/quỹ\s*tích\s*lũy\s*#?\s*([A-Za-z0-9]+)/ui', $content, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/quy\s*tich\s*luy\s*#?\s*([A-Za-z0-9]+)/ui', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    /**
     * Sinh các biến thể mã giao dịch quỹ tích lũy để tương thích dữ liệu cũ/mới.
     * Nội dung: "Tên nộp tiền quỹ tích lũy #QTL304" -> DB lưu transaction_code = "304" (id).
     */
    private function buildAccumulatedFundCodeCandidates(string $transactionCode): array
    {
        $rawCode = trim($transactionCode);
        $upperCode = strtoupper($rawCode);
        $candidates = [$rawCode, $upperCode];

        // #QTL304 -> lấy 304 để khớp transaction_code trong DB (lưu theo id)
        if (preg_match('/^(?:QTL|AF)(\d+)$/i', $upperCode, $m)) {
            $candidates[] = $m[1];
        }

        // Bỏ tiền tố QTL để khớp mã dạng AF... (dữ liệu cũ) hoặc phần sau QTL
        if (preg_match('/^QTL(.+)$/i', $rawCode, $m)) {
            $candidates[] = trim($m[1]);
            $candidates[] = strtoupper(trim($m[1]));
        }

        // Nếu webhook gửi thẳng ID số, vẫn tương thích
        if (preg_match('/^\d+$/', $upperCode)) {
            $candidates[] = 'QTL' . $upperCode;
            $candidates[] = 'AF' . $upperCode;
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * Xử lý webhook cho nạp quỹ tích lũy: tìm giao dịch pending, kiểm tra số tiền, tự động duyệt.
     */
    private function handleAccumulatedFundDeposit(
        string $transactionCode,
        float $amount,
        string $content,
        string $transactionDate,
        string $referenceCode
    ): JsonResponse {
        $candidateCodes = $this->buildAccumulatedFundCodeCandidates($transactionCode);

        $transaction = AccumulatedFundTransaction::whereIn('transaction_code', $candidateCodes)
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->first();

        if (!$transaction) {
            Log::info('SePay webhook: accumulated fund transaction not found or not pending', [
                'transaction_code' => $transactionCode,
                'candidate_codes' => $candidateCodes,
                'content' => $content,
            ]);
            return response()->json(['success' => true, 'message' => 'Fund transaction not found or already processed']);
        }

        $tolerance = (float) config('sepay.amount_tolerance', 1000);
        $expectedAmount = (float) $transaction->amount;
        if (abs($amount - $expectedAmount) > $tolerance) {
            Log::warning('SePay webhook: fund deposit amount mismatch', [
                'transaction_code' => $transactionCode,
                'expected' => $expectedAmount,
                'received' => $amount,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Amount mismatch',
                'expected' => $expectedAmount,
                'received' => $amount,
            ], 200);
        }

        $result = null;
        try {
            DB::transaction(function () use ($transaction, $content, &$result) {
                // lockForUpdate tránh race condition khi SePay bắn webhook trùng lặp
                $locked = AccumulatedFundTransaction::where('id', $transaction->id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if (!$locked) {
                    throw new \RuntimeException('Fund transaction already processed (race condition)');
                }

                $result = $this->accumulatedFundService->approveDeposit(
                    $transaction->id,
                    null, // approved_by: null = hệ thống / webhook
                    'SePay webhook tự động duyệt. Nội dung: ' . $content
                );

                if (!($result['success'] ?? false)) {
                    throw new \RuntimeException($result['message'] ?? 'Approve failed');
                }

                // Áp dụng bonus khuyến mãi (mã KM + auto 5%) sau khi duyệt nạp quỹ
                $this->accumulatedFundService->applyPromotionalBonusForDeposit(
                    $transaction->fresh(),
                    (float) ($result['promotion_bonus'] ?? 0),
                    null
                );
            });
        } catch (\Throwable $e) {
            Log::error('SePay webhook: fund approveDeposit failed', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['success' => false, 'message' => 'Approve failed'], 500);
        }

        if (!($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Approve failed',
            ], 200);
        }

        // Gửi email "nạp quỹ thành công" sau khi transaction commit (không block webhook nếu gửi mail lỗi)
        try {
            $freshTransaction = AccumulatedFundTransaction::with(['customer'])->find($transaction->id);
            $customer = $freshTransaction?->customer ?: Customer::find($transaction->customer_id);
            $promotionBonus = (float) ($result['promotion_bonus'] ?? 0);
            if ($freshTransaction && $customer && $customer->email) {
                Mail::to($customer->email)->send(new AccumulatedFundDepositSuccessMail($freshTransaction, $customer, $promotionBonus));
                Log::info('SePay webhook: accumulated fund deposit success email sent', [
                    'transaction_id' => $transaction->id,
                    'customer_email' => $customer->email,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('SePay webhook: failed sending accumulated fund deposit success email (non-blocking)', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);
        }

        Log::info('SePay webhook: accumulated fund deposit approved', [
            'transaction_id' => $transaction->id,
            'transaction_code' => $transactionCode,
            'amount' => $amount,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Accumulated fund deposit confirmed',
            'transaction_code' => $transactionCode,
        ]);
    }

    /**
     * Trích mã đơn hàng từ nội dung chuyển khoản.
     * Ví dụ: "Nguyen Van A thanh toan don hang #ĐH65" -> 65
     *        "don hang #ĐH123" -> 123
     *        "Tên nộp tiền quỹ tích lũy #QTL..." -> bỏ qua (xử lý ở parseAccumulatedFundCodeFromContent)
     */
    private function parseOrderIdFromContent(string $content): ?int
    {
        $content = trim($content);
        if ($content === '') {
            return null;
        }
        // #ĐH65 hoặc #DH65 -> 65
        if (preg_match('/#(?:ĐH|DH)\s*(\d+)/ui', $content, $m)) {
            return (int) $m[1];
        }
        // "don hang #ĐH65" hoặc "don hang #65" hoặc "thanh toan don hang #65"
        if (preg_match('/don hang\s*#?\s*(?:ĐH|DH)?\s*(\d+)/ui', $content, $m)) {
            return (int) $m[1];
        }
        // "thanh toan #65" — chỉ match khi có từ "thanh toan" để tránh nhầm mã ngân hàng
        if (preg_match('/thanh\s*toan\s*#\s*(\d+)/ui', $content, $m)) {
            return (int) $m[1];
        }
        return null;
    }
}
