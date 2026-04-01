<?php

namespace App\Services;

use App\Models\AccumulatedFund;
use App\Models\AccumulatedFundTransaction;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PromotionalAccountTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AccumulatedFundService
{
    /**
     * Lấy hoặc tạo quỹ tích lũy cho khách hàng
     */
    public function getOrCreateFund($customerId)
    {
        $fund = AccumulatedFund::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->first();

        if (!$fund) {
            $fund = AccumulatedFund::create([
                'customer_id' => $customerId,
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'total_bonus' => 0,
            ]);
        }

        return $fund;
    }

    /**
     * Lấy số dư quỹ tích lũy
     */
    public function getBalance($customerId)
    {
        $fund = AccumulatedFund::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->first();

        return $fund ? (float)$fund->balance : 0;
    }

    /**
     * Thanh toán đơn hàng bằng quỹ tích lũy
     * @param int $customerId ID khách hàng
     * @param int $orderId ID đơn hàng
     * @param float $amount Số tiền cần thanh toán
     * @param bool $useTransaction Có sử dụng transaction riêng hay không (mặc định true, false nếu đã có transaction bên ngoài)
     * @return array
     */
    public function payForOrder($customerId, $orderId, $amount, $useTransaction = true)
    {
        $transactionStarted = false;
        
        try {
            // Chỉ tạo transaction nếu được yêu cầu
            if ($useTransaction) {
                DB::beginTransaction();
                $transactionStarted = true;
            }

            $customer = Customer::findOrFail($customerId);
            $order = Order::findOrFail($orderId);
            $fund = $this->getOrCreateFund($customerId);

            // Kiểm tra số dư
            if ((float)$fund->balance + 0.0001 < (float)$amount) {
                throw new \Exception(__('messages.error.accumulated_fund_insufficient_balance_with_amount', [
                    'balance' => number_format($fund->balance),
                ]));
            }

            $balanceBefore = $fund->balance;
            $balanceAfter = $balanceBefore - $amount;

            // Tạo giao dịch thanh toán
            $transaction = AccumulatedFundTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => AccumulatedFundTransaction::generateTransactionCode(),
                'type' => 'payment',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => "Thanh toán đơn hàng #{$order->code}: " . number_format($amount) . " VNĐ",
                'order_id' => $orderId
            ]);

            // Cập nhật quỹ tích lũy
            $fund->update([
                'balance' => $balanceAfter,
                'total_spent' => $fund->total_spent + $amount
            ]);

            // Cập nhật notes của đơn hàng để ghi nhận thanh toán (cho quản lý sản phẩm)
            $logs = $order->notes ?? [];
            if (!is_array($logs)) {
                $logs = $logs ? json_decode($logs, true) : [];
            }
            
            // Thêm giao dịch thanh toán vào notes
            $logs[] = [
                'type' => 'payment',
                'date' => now()->format('m/d/Y'),
                'amount' => (float)$amount,
                'method' => 'accumulated_fund',
                'content' => 'Thanh toán bằng quỹ tích lũy - Mã GD: ' . $transaction->transaction_code,
                'collector' => 'Hệ thống',
                'by' => 'Hệ thống'
            ];
            
            // Tính tổng tiền đã thanh toán sau khi thêm giao dịch mới
            $payments = collect($logs)->where('type', 'payment')->values();
            $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
            
            // Tính tổng phải trả
            $cartTotal = (int)($order->cart['cartTotal'] ?? 0);
            $shippingFee = (int)($order->shipping ?? 0);
            $vatAmount = (float)($order->vat_amount ?? 0);
            // Tổng thanh toán = cartTotal (đã trừ discount) + VAT + Phí giao hàng
            $totalPayable = max($cartTotal + $vatAmount + $shippingFee, 0);
            
            // Cập nhật notes và trạng thái thanh toán vào đơn hàng
            $updateData = [
                'notes' => $logs
            ];
            
            // Cập nhật trạng thái thanh toán nếu đã thanh toán đủ
            if ($paidAmount >= $totalPayable) {
                $updateData['payment'] = 'paid';
            }
            
            $order->update($updateData);

            // Chỉ commit nếu transaction được tạo trong method này
            if ($transactionStarted) {
                DB::commit();
            }

            Log::info('Accumulated fund payment successful', [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'fund' => $fund->fresh()
            ];

        } catch (\Exception $e) {
            // Chỉ rollback nếu transaction được tạo trong method này
            if ($transactionStarted) {
                DB::rollBack();
            }
            
            Log::error('Accumulated fund payment failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Thanh toán booking bằng quỹ tích lũy
     * @param int $customerId ID khách hàng
     * @param string $bookingGroup Mã nhóm booking
     * @param float $amount Số tiền cần thanh toán
     * @param bool $useTransaction Có sử dụng transaction riêng hay không (mặc định true, false nếu đã có transaction bên ngoài)
     * @return array
     */
    public function payForBooking($customerId, $bookingGroup, $amount, $useTransaction = true)
    {
        $transactionStarted = false;
        
        try {
            // Chỉ tạo transaction nếu được yêu cầu
            if ($useTransaction) {
                DB::beginTransaction();
                $transactionStarted = true;
            }

            $customer = Customer::findOrFail($customerId);
            $fund = $this->getOrCreateFund($customerId);

            // Kiểm tra số dư
            if ((float)$fund->balance + 0.0001 < (float)$amount) {
                throw new \Exception(__('messages.error.accumulated_fund_insufficient_balance_with_amount', [
                    'balance' => number_format($fund->balance),
                ]));
            }

            $balanceBefore = $fund->balance;
            $balanceAfter = $balanceBefore - $amount;

            // Tạo giao dịch thanh toán
            $transaction = AccumulatedFundTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => AccumulatedFundTransaction::generateTransactionCode(),
                'type' => 'payment',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => "Thanh toán đặt lịch #{$bookingGroup}: " . number_format($amount) . " VNĐ",
                'booking_group' => $bookingGroup
            ]);

            // Cập nhật quỹ tích lũy
            $fund->update([
                'balance' => $balanceAfter,
                'total_spent' => $fund->total_spent + $amount
            ]);

            // Cập nhật trạng thái booking
            \App\Models\BookingSlot::where('booking_group', $bookingGroup)
                ->update([
                    'status' => 'paid',
                    'payment_method' => 'accumulated_fund',
                    'accumulated_fund_transaction_id' => $transaction->id
                ]);

            // Chỉ commit nếu transaction được tạo trong method này
            if ($transactionStarted) {
                DB::commit();
            }

            Log::info('Accumulated fund booking payment successful', [
                'customer_id' => $customerId,
                'booking_group' => $bookingGroup,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'fund' => $fund->fresh()
            ];

        } catch (\Exception $e) {
            // Chỉ rollback nếu transaction được tạo trong method này
            if ($transactionStarted) {
                DB::rollBack();
            }
            
            Log::error('Accumulated fund booking payment failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'booking_group' => $bookingGroup,
                'amount' => $amount,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Hoàn tiền khi hủy booking
     */
    public function refundBooking($customerId, $bookingGroup, $amount, $reason = null)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $fund = $this->getOrCreateFund($customerId);

            $balanceBefore = $fund->balance;
            $balanceAfter = $balanceBefore + $amount;

            // Tạo giao dịch hoàn tiền
            $transaction = AccumulatedFundTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => AccumulatedFundTransaction::generateTransactionCode(),
                'type' => 'refund',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => "Hoàn tiền đặt lịch #{$bookingGroup}: " . number_format($amount) . " VNĐ" . ($reason ? " - Lý do: {$reason}" : ''),
                'booking_group' => $bookingGroup
            ]);

            // Cập nhật quỹ tích lũy
            $fund->update([
                'balance' => $balanceAfter,
                'total_refunded' => (float)$fund->total_refunded + $amount
            ]);

            DB::commit();

            Log::info('Accumulated fund booking refund successful', [
                'customer_id' => $customerId,
                'booking_group' => $bookingGroup,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'fund' => $fund->fresh()
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accumulated fund booking refund failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'booking_group' => $bookingGroup,
                'amount' => $amount
            ]);

            return [
                'success' => false,
                'message' => __('messages.error.accumulated_fund_refund_failed') . ': ' . $e->getMessage()
            ];
        }
    }

    /**
     * Hoàn tiền khi hủy đơn hàng
     */
    public function refundOrder($customerId, $orderId, $amount, $reason = null)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $order = Order::findOrFail($orderId);
            $fund = $this->getOrCreateFund($customerId);

            $balanceBefore = $fund->balance;
            $balanceAfter = $balanceBefore + $amount;

            // Tạo giao dịch hoàn tiền
            $transaction = AccumulatedFundTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => AccumulatedFundTransaction::generateTransactionCode(),
                'type' => 'refund',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => "Hoàn tiền đơn hàng #{$order->code}: " . number_format($amount) . " VNĐ" . ($reason ? " - Lý do: {$reason}" : ''),
                'order_id' => $orderId
            ]);

            // Cập nhật quỹ tích lũy
            $fund->update([
                'balance' => $balanceAfter,
                'total_refunded' => (float)$fund->total_refunded + $amount
            ]);

            DB::commit();

            Log::info('Accumulated fund refund successful', [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'fund' => $fund->fresh()
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accumulated fund refund failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount
            ]);

            return [
                'success' => false,
                'message' => __('messages.error.accumulated_fund_refund_failed') . ': ' . $e->getMessage()
            ];
        }
    }

    /**
     * Lấy lịch sử giao dịch
     */
    public function getTransactionHistory($customerId, $type = null, $limit = 20)
    {
        $query = AccumulatedFundTransaction::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->with(['order', 'approver'])
            ->orderBy('created_at', 'desc');

        if ($type) {
            $query->where('type', $type);
        }

        if ($limit && $limit <= 100) {
            return $query->paginate($limit);
        }
        
        return $query->paginate(20);
    }

    /**
     * Tạo QR code thanh toán tạm thời (không lưu vào database)
     * Sử dụng VietQR API để tạo QR code động với số tiền và nội dung
     */
    public function generateTempPaymentQrCode($amount, $tempTransactionCode, $customerName = null)
    {
        try {
            // Lấy thông tin ngân hàng từ config
            $bankName = config('bank_transfer.bank_name', env('BANK_TRANSFER_NAME', 'Ngân hàng TMCP Ngoại thương Việt Nam (Vietcombank)'));
            $accountNumber = config('bank_transfer.account_number', env('BANK_TRANSFER_ACCOUNT', '1234567890'));
            $accountHolder = config('bank_transfer.account_holder', env('BANK_TRANSFER_HOLDER', 'CONG TY TNHH ABC'));
            
            $amountFormatted = number_format((float)$amount, 0, ',', '.') . ' VNĐ';
            
            // Tạo nội dung chuyển khoản: "Tên khách hàng nộp tiền quỹ tích lũy #[Mã GD]"
            $normalizedCustomerName = trim((string) $customerName);
            if ($normalizedCustomerName === '') {
                $normalizedCustomerName = 'Khach hang';
            }
            $displayTransactionCode = preg_match('/^QTL/i', (string) $tempTransactionCode)
                ? (string) $tempTransactionCode
                : 'QTL' . (string) $tempTransactionCode;
            $content = $normalizedCustomerName . ' nộp tiền quỹ tích lũy #' . $displayTransactionCode;

            // ƯU TIÊN: Sử dụng VietQR API nếu được cấu hình
            if (config('bank_transfer.qr_code.use_vietqr', false)) {
                try {
                    // Sử dụng PaymentQrCodeHelper để tạo QR code động với VietQR
                    $orderInfo = [
                        'code' => $tempTransactionCode,
                        'id' => $tempTransactionCode
                    ];
                    
                    $qrUrl = \App\Helpers\PaymentQrCodeHelper::getDynamicVietQrUrlFromOrderInfo(
                        $orderInfo,
                        $amount,
                        $content,
                        300
                    );
                    
                    if ($qrUrl) {
                        Log::info('VietQR QR Code generated for accumulated fund', [
                            'amount' => $amount,
                            'transaction_code' => $tempTransactionCode,
                            'qr_url' => $qrUrl
                        ]);
                        
                        return [
                            'qr_url' => $qrUrl,
                            'bank_name' => $bankName,
                            'account_number' => $accountNumber,
                            'account_holder' => $accountHolder,
                            'amount' => $amountFormatted,
                            'content' => $content
                        ];
                    }
                } catch (\Exception $e) {
                    Log::warning('VietQR generation failed, falling back to old method: ' . $e->getMessage());
                }
            }

            // Fallback: Sử dụng phương thức cũ
            // Kiểm tra cách tạo QR code
            $useApi = config('bank_transfer.qr_code.use_api', false);
            $qrUrl = '';
            
            if ($useApi) {
                // Sử dụng API để tạo QR
                $apiUrl = config('bank_transfer.qr_code.api_url', 'https://api.qrserver.com/v1/create-qr-code/');
                $qrContent = "Bank: {$bankName}\nAccount: {$accountNumber}\nAmount: {$amountFormatted}\nContent: {$content}";
                $qrUrl = $apiUrl . '?size=300x300&data=' . urlencode($qrContent);
                
                Log::info('QR Code generated via API', [
                    'api_url' => $apiUrl,
                    'amount' => $amount,
                    'transaction_code' => $tempTransactionCode
                ]);
            } else {
                // Sử dụng QR image tĩnh hoặc generate local
                $qrImage = config('bank_transfer.qr_code.image_path', '/images/qr-payment.png');
                
                if ($qrImage && file_exists(public_path($qrImage))) {
                    // Dùng QR tĩnh
                    $qrUrl = url($qrImage);
                    
                    Log::info('Using static QR image', [
                        'qr_image' => $qrImage,
                        'amount' => $amount
                    ]);
                } else {
                    // Generate QR local nếu không có image tĩnh
                    $qrData = "Bank: {$bankName}\nAccount: {$accountNumber}\nAmount: {$amountFormatted}\nContent: {$content}";
                    
                    $qrCode = QrCode::size(300)
                        ->margin(2)
                        ->errorCorrection('M')
                        ->format('svg')
                        ->encoding('UTF-8')
                        ->generate($qrData);

                    $timestamp = time();
                    $tempQrPath = public_path("qrcodes/accumulated-fund/temp_{$timestamp}.svg");
                    $directory = dirname($tempQrPath);
                    if (!file_exists($directory)) {
                        mkdir($directory, 0755, true);
                    }
                    file_put_contents($tempQrPath, $qrCode);
                    
                    $qrUrl = url("qrcodes/accumulated-fund/temp_{$timestamp}.svg");
                    
                    Log::info('QR Code generated locally', [
                        'qr_path' => $tempQrPath,
                        'amount' => $amount
                    ]);
                }
            }

            return [
                'qr_url' => $qrUrl,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'account_holder' => $accountHolder,
                'amount' => $amountFormatted,
                'content' => $content
            ];

        } catch (\Exception $e) {
            Log::error('Temp QR Code generation failed: ' . $e->getMessage(), [
                'amount' => $amount,
                'transaction_code' => $tempTransactionCode,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }


    /**
     * Nạp tiền vào quỹ tích lũy (tạo transaction với status pending)
     * @param int $customerId ID khách hàng
     * @param float $amount Số tiền nạp
     * @param string|null $paymentProof Ảnh chứng minh thanh toán
     * @param string|null $adminNote Ghi chú của admin
     * @param string|null $promotionCode Mã khuyến mãi (nếu có)
     * @return array
     */
    public function deposit($customerId, $amount, $paymentProof = null, $adminNote = null, $promotionCode = null)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $fund = $this->getOrCreateFund($customerId);

            // Kiểm tra khuyến mãi nếu có
            $promotion = null;
            if ($promotionCode) {
                $promotion = \App\Models\AccumulatedFundPromotion::where('code', strtoupper($promotionCode))
                    ->where('is_active', true)
                    ->first();

                if ($promotion && $promotion->isValid() && $amount >= $promotion->min_amount) {
                    // Promotion hợp lệ
                    Log::info('Accumulated fund promotion applied on deposit', [
                        'customer_id' => $customerId,
                        'promotion_code' => $promotionCode,
                        'amount' => $amount,
                        'promotion_id' => $promotion->id
                    ]);
                } else {
                    $promotion = null; // Promotion không hợp lệ
                }
            }

            // Tạo giao dịch nạp tiền với status pending (chờ admin phê duyệt)
            $transaction = AccumulatedFundTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => AccumulatedFundTransaction::generateTransactionCode(),
                'type' => 'deposit',
                'amount' => $amount,
                'balance_before' => $fund->balance,
                'balance_after' => $fund->balance, // Chưa cộng vào, chờ phê duyệt
                'status' => 'pending',
                'description' => "Nạp tiền vào quỹ tích lũy: " . number_format($amount) . " VNĐ" . ($promotion ? " (KM: {$promotion->code})" : ''),
                'admin_note' => $adminNote,
                'promotion_id' => $promotion?->id
            ]);

            // Chuẩn hóa mã giao dịch theo ID để dễ đối soát
            $transaction->update([
                'transaction_code' => (string) $transaction->id
            ]);
            $transaction->refresh();

            DB::commit();

            Log::info('Accumulated fund deposit transaction created', [
                'customer_id' => $customerId,
                'transaction_id' => $transaction->id,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code,
                'promotion_id' => $promotion?->id
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'fund' => $fund->fresh(),
                'promotion_applied' => $promotion ? $promotion->name : null
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accumulated fund deposit failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.error.accumulated_fund_deposit_failed') . ': ' . $e->getMessage()
            ];
        }
    }

    /**
     * Phê duyệt giao dịch nạp tiền
     */
    public function approveDeposit($transactionId, $adminId, $adminNote = null)
    {
        try {
            DB::beginTransaction();

            $transaction = AccumulatedFundTransaction::findOrFail($transactionId);
            
            if ($transaction->type !== 'deposit') {
                throw new \Exception(__('messages.error.accumulated_fund_transaction_not_deposit'));
            }

            if ($transaction->status !== 'pending') {
                throw new \Exception(__('messages.error.accumulated_fund_transaction_not_pending'));
            }

            $fund = $this->getOrCreateFund($transaction->customer_id);
            $balanceBefore = $fund->balance;
            
            // Tính toán bonus từ promotion nếu có (chỉ để trả về, KHÔNG cộng vào Quỹ tích lũy)
            $promotionBonus = 0;
            $promotion = $transaction->promotion_id ? \App\Models\AccumulatedFundPromotion::find($transaction->promotion_id) : null;
            if ($promotion && $promotion->isValid()) {
                $promotionBonus = $promotion->calculateBonus($transaction->amount);
                
                // Tăng used_count của promotion
                $promotion->increment('used_count');
                
                Log::info('Accumulated fund promotion bonus calculated', [
                    'promotion_id' => $promotion->id,
                    'promotion_code' => $promotion->code,
                    'deposit_amount' => $transaction->amount,
                    'bonus_amount' => $promotionBonus
                ]);
            }
            
            // QUỸ TÍCH LŨY: Chỉ cộng số tiền nạp gốc (KHÔNG bao gồm bonus)
            $balanceAfter = $balanceBefore + $transaction->amount;

            // Cập nhật transaction
            $transaction->update([
                'status' => 'completed',
                'balance_after' => $balanceAfter,
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $adminNote
            ]);

            // Cập nhật quỹ tích lũy (CHỈ cộng số tiền nạp gốc)
            $fund->update([
                'balance' => $balanceAfter,
                'total_deposited' => (float)$fund->total_deposited + $transaction->amount
                // KHÔNG cộng promotionBonus vào total_bonus vì bonus sẽ vào TK Khuyến mãi
            ]);
            
            // Lưu promotionBonus vào transaction để controller có thể cộng vào TK Khuyến mãi
            // (Không tạo transaction bonus ở đây)

            DB::commit();

            Log::info('Accumulated fund deposit approved', [
                'transaction_id' => $transactionId,
                'admin_id' => $adminId,
                'amount' => $transaction->amount
            ]);

            return [
                'success' => true,
                'transaction' => $transaction->fresh(),
                'fund' => $fund->fresh(),
                'promotion_bonus' => $promotionBonus // Trả về để controller cộng vào TK Khuyến mãi
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accumulated fund deposit approval failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.error.accumulated_fund_approve_failed') . ': ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cộng bonus vào tài khoản khuyến mãi cho giao dịch nạp quỹ đã duyệt.
     * Dùng chung cho cả admin duyệt tay và webhook tự động.
     */
    public function applyPromotionalBonusForDeposit(AccumulatedFundTransaction $transaction, $promotionBonus = 0, $adminId = null)
    {
        $promotionBonus = (float) $promotionBonus;
        $autoBonus = round((float) $transaction->amount * 0.05, 2);
        $totalPromotionalBonus = $promotionBonus + $autoBonus;

        if ($totalPromotionalBonus <= 0) {
            return [
                'applied' => false,
                'promotion_bonus' => $promotionBonus,
                'auto_bonus' => $autoBonus,
                'total_bonus' => 0,
                'transaction_id' => null,
            ];
        }

        $promotionalAccountService = app(\App\Services\PromotionalAccountService::class);
        $promotionalAccount = $promotionalAccountService->getOrCreateAccount($transaction->customer_id);
        $balanceBefore = (float) $promotionalAccount->balance;
        $balanceAfter = $balanceBefore + $totalPromotionalBonus;

        $bonusTransaction = PromotionalAccountTransaction::create([
            'customer_id' => $transaction->customer_id,
            'transaction_code' => PromotionalAccountTransaction::generateTransactionCode(),
            'type' => 'bonus',
            'amount' => $totalPromotionalBonus,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'status' => 'completed',
            'description' => 'Hoàn tiền khuyến mãi từ nạp quỹ tích lũy'
                . ($promotionBonus > 0
                    ? ' (Mã KM: ' . number_format($promotionBonus) . ' VNĐ + Auto 5%: ' . number_format($autoBonus) . ' VNĐ)'
                    : ' (Auto 5%: ' . number_format($autoBonus) . ' VNĐ)'),
            'related_transaction_id' => $transaction->id,
            'approved_by' => $adminId,
            'approved_at' => now(),
        ]);

        $promotionalAccount->update([
            'balance' => $balanceAfter,
            'total_bonus' => (float) $promotionalAccount->total_bonus + $totalPromotionalBonus,
        ]);

        Log::info('Promotional account bonus added for deposit', [
            'customer_id' => $transaction->customer_id,
            'deposit_transaction_id' => $transaction->id,
            'bonus_transaction_id' => $bonusTransaction->id,
            'promotion_bonus' => $promotionBonus,
            'auto_bonus_5_percent' => $autoBonus,
            'total_bonus' => $totalPromotionalBonus,
        ]);

        return [
            'applied' => true,
            'promotion_bonus' => $promotionBonus,
            'auto_bonus' => $autoBonus,
            'total_bonus' => $totalPromotionalBonus,
            'transaction_id' => $bonusTransaction->id,
        ];
    }

    /**
     * Từ chối giao dịch nạp tiền
     */
    public function rejectDeposit($transactionId, $adminId, $adminNote = null)
    {
        try {
            DB::beginTransaction();

            $transaction = AccumulatedFundTransaction::findOrFail($transactionId);
            
            if ($transaction->type !== 'deposit') {
                throw new \Exception(__('messages.error.accumulated_fund_transaction_not_deposit'));
            }

            if ($transaction->status !== 'pending') {
                throw new \Exception(__('messages.error.accumulated_fund_transaction_not_pending'));
            }

            // Cập nhật transaction status thành cancelled
            $transaction->update([
                'status' => 'cancelled',
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $adminNote
            ]);

            DB::commit();

            Log::info('Accumulated fund deposit rejected', [
                'transaction_id' => $transactionId,
                'admin_id' => $adminId
            ]);

            return [
                'success' => true,
                'transaction' => $transaction->fresh()
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accumulated fund deposit rejection failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.error.accumulated_fund_reject_failed') . ': ' . $e->getMessage()
            ];
        }
    }

    /**
     * Kiểm tra mã khuyến mãi có hợp lệ không
     */
    public function checkPromotion($code, $amount = null)
    {
        $promotion = \App\Models\AccumulatedFundPromotion::where('code', strtoupper($code))
            ->where('is_active', true)
            ->first();

        if (!$promotion) {
            return [
                'valid' => false,
                'message' => __('messages.validation.promotion_code_not_found')
            ];
        }

        if (!$promotion->isValid()) {
            return [
                'valid' => false,
                'message' => __('messages.validation.promotion_invalid_or_expired')
            ];
        }

        // Nếu có số tiền, kiểm tra điều kiện tối thiểu
        if ($amount !== null && $amount < $promotion->min_amount) {
            return [
                'valid' => false,
                'message' => __('messages.validation.promotion_min_amount_required', [
                    'amount' => number_format($promotion->min_amount),
                ])
            ];
        }

        // Tính toán bonus nếu có số tiền
        $bonusAmount = 0;
        if ($amount !== null) {
            $bonusAmount = $promotion->calculateBonus($amount);
        }

        return [
            'valid' => true,
            'promotion' => $promotion,
            'bonus_amount' => $bonusAmount,
            'description' => $promotion->description_text
        ];
    }

    /**
     * Cộng/trừ tiền vào quỹ tích lũy (thao tác của admin)
     * 
     * LƯU Ý: Khi admin cộng tiền vào quỹ tích lũy qua method này, 
     * KHÔNG tự động cộng khuyến mãi (5% tự động).
     * Logic tự động cộng khuyến mãi chỉ áp dụng khi duyệt nạp tiền từ khách hàng (approveDeposit).
     * 
     * @param int $customerId ID khách hàng
     * @param float $amount Số tiền (dương = cộng, âm = trừ)
     * @param string $type Loại điều chỉnh: 'add' hoặc 'subtract'
     * @param int $adminId ID admin thực hiện
     * @param string|null $reason Lý do điều chỉnh
     * @return array
     */
    public function adjustBalance($customerId, $amount, $type, $adminId, $reason = null)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $fund = $this->getOrCreateFund($customerId);

            // Xác định số tiền thực tế (dương = cộng, âm = trừ)
            $adjustmentAmount = $type === 'add' ? abs($amount) : -abs($amount);
            
            // Kiểm tra số dư khi trừ tiền
            if ($type === 'subtract' && (float)$fund->balance < abs($amount)) {
                throw new \Exception(__('messages.error.accumulated_fund_insufficient_balance_with_amount', [
                    'balance' => number_format($fund->balance, 0, ',', '.'),
                ]));
            }

            $balanceBefore = $fund->balance;
            $balanceAfter = $balanceBefore + $adjustmentAmount;

            // Lấy thông tin admin thực hiện
            $admin = \App\Models\User::find($adminId);
            $adminName = $admin ? $admin->name : 'Admin #' . $adminId;
            $adminEmail = $admin ? $admin->email : '';

            // Tạo mô tả với thông tin admin
            $description = ($type === 'add' ? 'Cộng tiền' : 'Trừ tiền') . ' vào quỹ tích lũy: ' . number_format(abs($amount), 0, ',', '.') . ' VNĐ';
            $description .= ' - Thực hiện bởi: ' . $adminName;
            if ($adminEmail) {
                $description .= ' (' . $adminEmail . ')';
            }
            if ($reason) {
                $description .= ' - Lý do: ' . $reason;
            }

            // Tạo giao dịch điều chỉnh
            $transaction = AccumulatedFundTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => AccumulatedFundTransaction::generateTransactionCode(),
                'type' => $type === 'add' ? 'deposit' : 'payment',
                'amount' => abs($amount),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => $description,
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $reason
            ]);

            // Cập nhật quỹ tích lũy
            // LƯU Ý: Khi admin điều chỉnh trực tiếp, KHÔNG tự động cộng khuyến mãi
            if ($type === 'add') {
                $fund->update([
                    'balance' => $balanceAfter,
                    'total_deposited' => (float)$fund->total_deposited + abs($amount)
                    // KHÔNG tự động cộng khuyến mãi (5% tự động chỉ áp dụng khi duyệt nạp tiền từ khách hàng)
                ]);
            } else {
                // Trừ tiền: cập nhật balance và total_spent
                $fund->update([
                    'balance' => $balanceAfter,
                    'total_spent' => (float)$fund->total_spent + abs($amount)
                ]);
            }

            DB::commit();

            Log::info('Accumulated fund balance adjusted', [
                'customer_id' => $customerId,
                'admin_id' => $adminId,
                'type' => $type,
                'amount' => abs($amount),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'transaction_code' => $transaction->transaction_code,
                'reason' => $reason
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'fund' => $fund->fresh(),
                'message' => $type === 'add'
                    ? __('messages.success.adjust_balance_add_success')
                    : __('messages.success.adjust_balance_subtract_success')
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accumulated fund balance adjustment failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'admin_id' => $adminId,
                'type' => $type,
                'amount' => $amount,
                'reason' => $reason
            ]);

            return [
                'success' => false,
                'message' => __('messages.error.generic_with_reason', ['reason' => $e->getMessage()])
            ];
        }
    }
}
