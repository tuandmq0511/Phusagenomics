<?php

namespace App\Services;

use App\Models\TokenWallet;
use App\Models\TokenTransaction;
use App\Models\TokenPromotion;
use App\Models\TokenPromotionUsage;
use App\Models\Customer;
use App\Models\BookingSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\URL;

/**
 * @deprecated Đã chuyển sang dùng AccumulatedFundService
 * Class này chỉ giữ lại để tương thích với dữ liệu cũ trong database
 * Không nên sử dụng cho code mới
 */
class TokenWalletService
{
    /**
     * Tạo QR code thanh toán động cho token wallet
     */
    public function generatePaymentQrCode($transaction)
    {
        try {
            // Ưu tiên dùng BANK_TRANSFER_* để thống nhất, fallback về TOKEN_* nếu có
            $bankName = config('bank_transfer.bank_name', env('TOKEN_BANK_NAME', env('BANK_TRANSFER_NAME', 'HDBANK')));
            $accountNumber = config('bank_transfer.account_number', env('TOKEN_NUMBER', env('BANK_TRANSFER_ACCOUNT', '01234556711')));
            // Debug: Log transaction amount
            Log::info('Transaction amount debug', [
                'transaction_id' => $transaction->id,
                'amount' => $transaction->amount,
                'amount_type' => gettype($transaction->amount),
                'amount_raw' => $transaction->getRawOriginal('amount')
            ]);
            $amount = number_format((float)$transaction->amount, 0, ',', '.') . ' VNĐ';
            $content = $transaction->transaction_code;

            // Tạo nội dung QR code theo format VietQR
            $qrData = [
                'bankBin' => $this->getBankBin($bankName),
                'bankName' => $bankName,
                'accountNo' => $accountNumber,
                'amount' => $transaction->amount,
                'content' => $content
            ];

            // Tạo QR code
            $qrCode = QrCode::size(300)
                ->margin(2)
                ->errorCorrection('M')
                ->format('svg')
                ->encoding('UTF-8')
                ->generate($this->generateVietQrString($qrData));

            // Lưu QR code vào file
            $qrPath = public_path("qrcodes/token-payments/transaction_{$transaction->id}.svg");
            $directory = dirname($qrPath);
            
            // Kiểm tra và tạo thư mục với xử lý lỗi
            if (!file_exists($directory)) {
                if (!mkdir($directory, 0755, true)) {
                    Log::error('Failed to create directory for QR code', [
                        'directory' => $directory,
                        'transaction_id' => $transaction->id,
                        'permissions' => file_exists(dirname($directory)) ? substr(sprintf('%o', fileperms(dirname($directory))), -4) : 'N/A'
                    ]);
                    throw new \Exception('Không thể tạo thư mục lưu QR code. Vui lòng kiểm tra quyền ghi file.');
                }
            }
            
            // Kiểm tra quyền ghi
            if (!is_writable($directory)) {
                Log::error('Directory is not writable', [
                    'directory' => $directory,
                    'transaction_id' => $transaction->id,
                    'permissions' => substr(sprintf('%o', fileperms($directory)), -4)
                ]);
                throw new \Exception('Thư mục không có quyền ghi. Vui lòng kiểm tra quyền thư mục.');
            }
            
            // Ghi file và kiểm tra kết quả
            $writeResult = @file_put_contents($qrPath, $qrCode);
            if ($writeResult === false) {
                $error = error_get_last();
                Log::error('Failed to write QR code file', [
                    'path' => $qrPath,
                    'transaction_id' => $transaction->id,
                    'error' => $error,
                    'permissions' => file_exists($qrPath) ? substr(sprintf('%o', fileperms($qrPath)), -4) : 'N/A'
                ]);
                throw new \Exception('Không thể lưu file QR code. Vui lòng kiểm tra quyền ghi file.');
            }

            // Debug: Log the return data
            $returnData = [
                'qr_url' => route('token-wallet.qr-image', ['transactionId' => $transaction->id]),
                'qr_path' => "qrcodes/token-payments/transaction_{$transaction->id}.svg",
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'amount' => $amount,
                'content' => $content
            ];
            
            Log::info('QR Data return debug', [
                'transaction_id' => $transaction->id,
                'return_data' => $returnData
            ]);
            
            return $returnData;

        } catch (\Exception $e) {
            Log::error('QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Tạo QR code thanh toán tạm thời (không lưu vào database)
     */
    public function generateTempPaymentQrCode($amount, $tempTransactionCode)
    {
        try {
            // Ưu tiên dùng BANK_TRANSFER_* để thống nhất, fallback về TOKEN_* nếu có
            $bankName = config('bank_transfer.bank_name', env('TOKEN_BANK_NAME', env('BANK_TRANSFER_NAME', 'HDBANK')));
            $accountNumber = config('bank_transfer.account_number', env('TOKEN_NUMBER', env('BANK_TRANSFER_ACCOUNT', '01234556711')));
            
            $amountFormatted = number_format((float)$amount, 0, ',', '.') . ' VNĐ';
            $content = $tempTransactionCode;
            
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
                        Log::info('VietQR QR Code generated for token wallet', [
                            'amount' => $amount,
                            'transaction_code' => $tempTransactionCode,
                            'qr_url' => $qrUrl
                        ]);
                        
                        return [
                            'qr_url' => $qrUrl,
                            'bank_name' => $bankName,
                            'account_number' => $accountNumber,
                            'account_holder' => config('bank_transfer.account_holder', env('BANK_TRANSFER_HOLDER', '')),
                            'amount' => $amountFormatted,
                            'content' => $content
                        ];
                    }
                } catch (\Exception $e) {
                    Log::warning('VietQR generation failed for token wallet, falling back to old method: ' . $e->getMessage());
                }
            }

            // Tạo nội dung QR code theo format VietQR
            $qrData = [
                'bankBin' => $this->getBankBin($bankName),
                'bankName' => $bankName,
                'accountNo' => $accountNumber,
                'amount' => $amount,
                'content' => $content
            ];

            // Tạo QR code
            $qrCode = QrCode::size(300)
                ->margin(2)
                ->errorCorrection('M')
                ->format('svg')
                ->encoding('UTF-8')
                ->generate($this->generateVietQrString($qrData));

            // Tạo file tạm thời với timestamp
            $timestamp = time();
            $tempQrPath = public_path("qrcodes/token-payments/temp_{$timestamp}.svg");
            $directory = dirname($tempQrPath);
            
            // Kiểm tra và tạo thư mục với xử lý lỗi
            if (!file_exists($directory)) {
                if (!mkdir($directory, 0755, true)) {
                    Log::error('Failed to create directory for temp QR code', [
                        'directory' => $directory,
                        'permissions' => substr(sprintf('%o', fileperms(dirname($directory))), -4)
                    ]);
                    throw new \Exception('Không thể tạo thư mục lưu QR code. Vui lòng kiểm tra quyền ghi file.');
                }
            }
            
            // Kiểm tra quyền ghi
            if (!is_writable($directory)) {
                Log::error('Directory is not writable', [
                    'directory' => $directory,
                    'permissions' => substr(sprintf('%o', fileperms($directory)), -4)
                ]);
                throw new \Exception('Thư mục không có quyền ghi. Vui lòng kiểm tra quyền thư mục.');
            }
            
            // Ghi file và kiểm tra kết quả
            $writeResult = @file_put_contents($tempQrPath, $qrCode);
            if ($writeResult === false) {
                $error = error_get_last();
                Log::error('Failed to write QR code file', [
                    'path' => $tempQrPath,
                    'error' => $error,
                    'permissions' => file_exists($tempQrPath) ? substr(sprintf('%o', fileperms($tempQrPath)), -4) : 'N/A'
                ]);
                throw new \Exception('Không thể lưu file QR code. Vui lòng kiểm tra quyền ghi file.');
            }

            // Debug: Log the return data
            $returnData = [
                'qr_url' => url("qrcodes/token-payments/temp_{$timestamp}.svg"),
                'qr_path' => "qrcodes/token-payments/temp_{$timestamp}.svg",
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'amount' => $amountFormatted,
                'content' => $content
            ];
            
            Log::info('Temp QR Data return debug', [
                'temp_transaction_code' => $tempTransactionCode,
                'amount' => $amount,
                'return_data' => $returnData,
                'file_exists' => file_exists($tempQrPath),
                'file_size' => file_exists($tempQrPath) ? filesize($tempQrPath) : 0
            ]);
            
            return $returnData;

        } catch (\Exception $e) {
            Log::error('Temp QR Code generation failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'temp_transaction_code' => $tempTransactionCode ?? null,
                'amount' => $amount ?? null
            ]);
            return null;
        }
    }

    /**
     * Lấy Bank BIN cho VietQR
     */
    private function getBankBin($bankName)
    {
        $bankBins = [
            'HDBANK' => '970437',
            'VCB' => '970436',
            'TCB' => '970407',
            'MB' => '970422',
            'VPB' => '970432',
            'ACB' => '970416',
            'BIDV' => '970418',
            'VIB' => '970441',
            'STB' => '970403',
            'TPB' => '970423',
            'DAB' => '970425',
            'SHB' => '970443',
            'MSB' => '970426',
            'OCB' => '970448',
            'SCB' => '970429',
            'HDB' => '970437',
            'VIB' => '970441',
            'TPB' => '970423',
            'VPB' => '970432',
            'MSB' => '970426',
            'OCB' => '970448',
            'SCB' => '970429',
            'ACB' => '970416',
            'BIDV' => '970418',
            'STB' => '970403',
            'DAB' => '970425',
            'SHB' => '970443',
            'TCB' => '970407',
            'MB' => '970422',
            'VCB' => '970436',
        ];

        return $bankBins[strtoupper($bankName)] ?? '970437'; // Default to HDBANK
    }

    /**
     * Tạo chuỗi QR Code đơn giản cho thanh toán ngân hàng Việt Nam
     */
    private function generateVietQrString($data)
    {
        // Format đơn giản mà các ngân hàng Việt Nam có thể đọc được
        // Sử dụng format: Tên ngân hàng + Số tài khoản + Số tiền + Nội dung
        
        $bankName = $data['bankName'];
        $accountNo = $data['accountNo'];
        $amount = number_format($data['amount'], 0, '', '');
        $content = $data['content'];
        
        // Tạo chuỗi QR đơn giản
        $qrString = "{$bankName}|{$accountNo}|{$amount}|{$content}";
        
        // Debug: In ra QR string để kiểm tra
        Log::info('QR String generated: ' . $qrString);
        
        return $qrString;
    }

    /**
     * Nạp tiền vào ví token
     */
    public function deposit($customerId, $amount, $promotionCode = null, $paymentProof = null)
    {
        try {
            DB::beginTransaction();

            // Debug: Log deposit parameters
            Log::info('Deposit service debug', [
                'customer_id' => $customerId,
                'amount' => $amount,
                'amount_type' => gettype($amount),
                'promotion_code' => $promotionCode
            ]);

            $customer = Customer::findOrFail($customerId);
            $wallet = $customer->getOrCreateWallet();

            // Tính toán VNĐ và bonus
            $vndAmount = TokenWallet::vndToVnd($amount);
            $bonusAmount = 0;
            $promotion = null;

            // Kiểm tra khuyến mãi
            if ($promotionCode) {
                $promotion = TokenPromotion::where('code', $promotionCode)
                    ->where('is_active', true)
                    ->first();

                if ($promotion && $promotion->isValid()) {
                    $bonusAmount = $promotion->calculateBonus($amount);
                    Log::info('Promotion applied', [
                        'promotion_code' => $promotionCode,
                        'promotion_name' => $promotion->name,
                        'deposit_amount' => $amount,
                        'bonus_amount' => $bonusAmount,
                        'promotion_type' => $promotion->type,
                        'promotion_value' => $promotion->value
                    ]);
                } else {
                    Log::info('Promotion not valid or not found', [
                        'promotion_code' => $promotionCode,
                        'promotion' => $promotion ? $promotion->toArray() : null
                    ]);
                }
            }

            // Tính tổng VNĐ (VNĐ từ tiền nạp + VNĐ từ bonus)
            $bonusVndAmount = TokenWallet::vndToVnd($bonusAmount);
            $totalVndAmount = $vndAmount + $bonusVndAmount;

            // Tạo giao dịch nạp tiền (chỉ lưu, không cộng vào ví)
            $transaction = TokenTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => TokenTransaction::generateTransactionCode(),
                'type' => 'deposit',
                'amount' => $amount,
                'token_amount' => $totalVndAmount,
                'balance_before' => $wallet->balance,
                'balance_after' => $wallet->balance, // Không cộng ngay
                'status' => 'pending',
                'description' => "Nạp tiền: " . number_format($amount) . " VNĐ",
                'payment_proof' => $paymentProof,
                'promotion_id' => $promotion?->id
            ]);
            
            // Debug: Log created transaction
            Log::info('Created transaction debug', [
                'transaction_id' => $transaction->id,
                'amount' => $transaction->amount,
                'amount_type' => gettype($transaction->amount)
            ]);

            // KHÔNG cập nhật ví, KHÔNG cộng bonus ở đây
            // KHÔNG ghi lịch sử sử dụng khuyến mãi ở đây

            DB::commit();

            return [
                'success' => true,
                'transaction' => $transaction,
                'wallet' => $wallet->fresh(),
                'bonus_amount' => $bonusAmount,
                'promotion_applied' => $promotion ? $promotion->name : null,
                'total_vnd_amount' => $totalVndAmount,
                'base_vnd_amount' => $vndAmount,
                'bonus_vnd_amount' => $bonusVndAmount
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Token wallet deposit failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi nạp tiền: ' . $e->getMessage()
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

            $transaction = TokenTransaction::findOrFail($transactionId);
            if ($transaction->status !== 'pending') {
                throw new \Exception('Giao dịch không thể phê duyệt');
            }

            $customer = Customer::findOrFail($transaction->customer_id);
            $wallet = $customer->getOrCreateWallet();

            // Cộng VNĐ và bonus vào ví khi duyệt
            $vndAmount = TokenWallet::vndToVnd($transaction->amount);
            $bonusAmount = 0;
            $promotion = $transaction->promotion_id ? TokenPromotion::find($transaction->promotion_id) : null;
            if ($promotion && $promotion->isValid()) {
                $bonusAmount = $promotion->calculateBonus($transaction->amount);
            }
            // Tính tổng VNĐ (VNĐ từ tiền nạp + VNĐ từ bonus)
            $bonusVndAmount = TokenWallet::vndToVnd($bonusAmount);
            $totalVndAmount = $vndAmount + $bonusVndAmount;

            $balanceBefore = $wallet->balance;
            $wallet->update([
                'balance' => $wallet->balance + $totalVndAmount,
                'total_deposited' => $wallet->total_deposited + $transaction->amount,
                'total_bonus' => $wallet->total_bonus + $bonusAmount
            ]);

            // Ghi lịch sử sử dụng khuyến mãi nếu có
            if ($promotion && $bonusAmount > 0) {
                TokenPromotionUsage::create([
                    'customer_id' => $customer->id,
                    'promotion_id' => $promotion->id,
                    'transaction_id' => $transaction->id,
                    'discount_amount' => $bonusAmount,
                    'bonus_tokens' => TokenWallet::vndToVnd($bonusAmount)
                ]);
                $promotion->increment('used_count');

                // Tạo giao dịch bonus
                TokenTransaction::create([
                    'customer_id' => $customer->id,
                    'transaction_code' => TokenTransaction::generateTransactionCode(),
                    'type' => 'bonus',
                    'amount' => $bonusAmount,
                    'token_amount' => $bonusVndAmount,
                    'balance_before' => $balanceBefore + $vndAmount,
                    'balance_after' => $wallet->balance,
                    'status' => 'completed',
                    'description' => "Thưởng khuyến mãi: " . number_format($bonusAmount) . " VNĐ",
                    'promotion_id' => $promotion->id,
                    'approved_by' => $adminId,
                    'approved_at' => now(),
                ]);
            }

            // Cập nhật transaction
            $transaction->update([
                'status' => 'completed',
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $adminNote,
                'balance_before' => $balanceBefore,
                'balance_after' => $wallet->balance
            ]);

            DB::commit();

            return [
                'success' => true,
                'transaction' => $transaction
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Token wallet approval failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi phê duyệt: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Từ chối giao dịch nạp tiền
     */
    public function rejectDeposit($transactionId, $adminId, $adminNote = null)
    {
        try {
            DB::beginTransaction();

            $transaction = TokenTransaction::findOrFail($transactionId);
            
            if ($transaction->status !== 'pending') {
                throw new \Exception('Giao dịch không thể từ chối');
            }

            $transaction->update([
                'status' => 'failed',
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $adminNote
            ]);

            DB::commit();

            return [
                'success' => true,
                'transaction' => $transaction
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Token wallet rejection failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi từ chối: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Thanh toán bằng VNĐ
     * @deprecated Đã chuyển sang dùng AccumulatedFundService::payForBooking() cho bookings
     * Method này chỉ giữ lại để tương thích với dữ liệu cũ
     */
    public function payWithVnd($customerId, $bookingGroup, $amount)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $wallet = $customer->getOrCreateWallet();

            $vndAmount = TokenWallet::vndToVnd($amount);

            Log::info('VNĐ payment debug', [
                'balance' => $wallet->balance,
                'vndAmount' => $vndAmount,
                'customer_id' => $customerId,
                'bookingGroup' => $bookingGroup
            ]);

            if ((float)$wallet->balance + 0.0001 < (float)$vndAmount) {
                throw new \Exception('Số dư VNĐ không đủ');
            }

            // Tạo giao dịch thanh toán
            $transaction = TokenTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => TokenTransaction::generateTransactionCode(),
                'type' => 'payment',
                'amount' => $amount,
                'token_amount' => $vndAmount,
                'balance_before' => $wallet->balance,
                'balance_after' => $wallet->balance - $vndAmount,
                'status' => 'completed',
                'description' => "Thanh toán đặt lịch: " . number_format($amount) . " VNĐ",
                'booking_group' => $bookingGroup
            ]);

            // Cập nhật ví
            $wallet->update([
                'balance' => $wallet->balance - $vndAmount,
                'total_spent' => $wallet->total_spent + $amount
            ]);

            // Cập nhật trạng thái booking
            BookingSlot::where('booking_group', $bookingGroup)
                ->update([
                    'status' => 'paid',
                    'payment_method' => 'token_wallet',
                    'token_transaction_id' => $transaction->id
                ]);

            DB::commit();

            return [
                'success' => true,
                'transaction' => $transaction,
                'wallet' => $wallet->fresh()
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('VNĐ payment failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi thanh toán: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Lấy lịch sử giao dịch
     */
    public function getTransactionHistory($customerId, $type = null, $limit = 20)
    {
        $query = TokenTransaction::where('customer_id', $customerId)
            ->with(['promotion', 'approver', 'promotionUsage.promotion'])
            ->orderBy('created_at', 'desc');

        // Ẩn loại giao dịch thưởng
        $query->where('type', '!=', 'bonus');

        if ($type) {
            $query->where('type', $type);
        }

        return $query->paginate($limit);
    }

    /**
     * Lấy thống kê ví token
     */
    public function getWalletStats($customerId)
    {
        $wallet = TokenWallet::where('customer_id', $customerId)
                            ->where('is_deleted', false)
                            ->whereNull('deleted_at')
                            ->first();
        
        if (!$wallet) {
            return null;
        }

        // Tính lại tổng nạp chỉ tính deposit đã hoàn thành
        $total_deposited = $wallet->transactions()
            ->where('type', 'deposit')
            ->where('status', 'completed')
            ->sum('amount');
        $total_bonus = $wallet->transactions()->whereIn('type', ['bonus', 'admin_add'])->where('status', 'completed')->sum('amount');

        $stats = [
            'balance' => $wallet->balance,
            'vnd_balance' => $wallet->balance,
            'total_deposited' => $total_deposited,
            'total_spent' => $wallet->total_spent,
            'total_bonus' => $total_bonus,
            'total_transactions' => $wallet->transactions()->count(),
            'pending_deposits' => $wallet->transactions()
                ->where('type', 'deposit')
                ->where('status', 'pending')
                ->count()
        ];

        return $stats;
    }

    /**
     * Kiểm tra khuyến mãi
     */
    public function checkPromotion($code, $amount = null)
    {
        $promotion = TokenPromotion::where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$promotion) {
            return [
                'valid' => false,
                'message' => 'Mã khuyến mãi không tồn tại'
            ];
        }

        if (!$promotion->isValid()) {
            return [
                'valid' => false,
                'message' => 'Mã khuyến mãi không hợp lệ hoặc đã hết hạn'
            ];
        }

        // Nếu có số tiền, kiểm tra điều kiện tối thiểu
        if ($amount !== null && $amount < $promotion->min_amount) {
            return [
                'valid' => false,
                'message' => 'Số tiền nạp tối thiểu để áp dụng khuyến mãi này là ' . number_format($promotion->min_amount) . ' VNĐ'
            ];
        }

        // Tính toán bonus nếu có số tiền
        $bonusAmount = 0;
        $bonusVndAmount = 0;
        if ($amount !== null) {
            $bonusAmount = $promotion->calculateBonus($amount);
            $bonusVndAmount = TokenWallet::vndToVnd($bonusAmount);
        }

        return [
            'valid' => true,
            'promotion' => $promotion,
            'bonus_amount' => $bonusAmount,
            'bonus_vnd_amount' => $bonusVndAmount,
            'description' => $promotion->description_text
        ];
    }

    /**
     * Admin cộng tiền trực tiếp vào ví token của khách hàng
     */
    public function adminAddBalance($customerId, $amount, $reason, $adminId)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $wallet = $customer->getOrCreateWallet();

            $vndAmount = TokenWallet::vndToVnd($amount);
            $balanceBefore = $wallet->balance;

            // Tạo giao dịch admin cộng tiền
            $transaction = TokenTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => TokenTransaction::generateTransactionCode(),
                'type' => 'admin_add',
                'amount' => $amount,
                'token_amount' => $vndAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore + $vndAmount,
                'status' => 'completed',
                'description' => "Admin cộng tiền: " . number_format($amount) . " VNĐ - " . $reason,
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $reason
            ]);

            // Cập nhật ví ngay lập tức
            $wallet->update([
                'balance' => $wallet->balance + $vndAmount,
                'total_bonus' => $wallet->total_bonus + $amount // Chỉ cộng vào tổng thưởng
            ]);

            DB::commit();

            Log::info('Admin added balance to wallet', [
                'admin_id' => $adminId,
                'customer_id' => $customerId,
                'amount' => $amount,
                'vnd_amount' => $vndAmount,
                'reason' => $reason
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'wallet' => $wallet->fresh(),
                'message' => 'Đã cộng ' . number_format($amount) . ' VNĐ vào ví thành công'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Admin add balance failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cộng tiền: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Admin trừ tiền trực tiếp từ ví token của khách hàng
     */
    public function adminSubtractBalance($customerId, $amount, $reason, $adminId)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $wallet = $customer->getOrCreateWallet();

            $vndAmount = TokenWallet::vndToVnd($amount);
            $balanceBefore = $wallet->balance;

            // Kiểm tra số dư
            if ((float)$wallet->balance < (float)$vndAmount) {
                throw new \Exception('Số dư VNĐ không đủ để trừ');
            }

            // Tạo giao dịch admin trừ tiền
            $transaction = TokenTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => TokenTransaction::generateTransactionCode(),
                'type' => 'admin_subtract',
                'amount' => $amount,
                'token_amount' => $vndAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $vndAmount,
                'status' => 'completed',
                'description' => "Admin trừ tiền: " . number_format($amount) . " VNĐ - " . $reason,
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $reason
            ]);

            // Cập nhật ví ngay lập tức
            $wallet->update([
                'balance' => $wallet->balance - $vndAmount,
                'total_spent' => $wallet->total_spent + $amount
            ]);

            DB::commit();

            Log::info('Admin subtracted balance from wallet', [
                'admin_id' => $adminId,
                'customer_id' => $customerId,
                'amount' => $amount,
                'vnd_amount' => $vndAmount,
                'reason' => $reason
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'wallet' => $wallet->fresh(),
                'message' => 'Đã trừ ' . number_format($amount) . ' VNĐ từ ví thành công'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Admin subtract balance failed: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi trừ tiền: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Lấy danh sách khách hàng có ví token
     */
    public function getCustomersWithWallets($search = null, $limit = 20)
    {
        $query = Customer::whereHas('wallet')
            ->with(['wallet'])
            ->orderBy('created_at', 'desc');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        return $query->paginate($limit);
    }

    /**
     * Lấy danh sách khách hàng chưa có ví token
     */
    public function getCustomersWithoutWallets()
    {
        // Lấy khách hàng không có ví active (chưa bị xóa)
        $customersWithoutActiveWallets = Customer::whereDoesntHave('wallet')
            ->select('id', 'name', 'email', 'phone')
            ->orderBy('name', 'asc')
            ->get();
            
        // Lấy khách hàng có ví đã bị đánh dấu xóa (có thể tạo ví mới)
        $customersWithDeletedWallets = Customer::whereHas('tokenWallet', function($query) {
                $query->where(function($subQuery) {
                    $subQuery->where('is_deleted', true)
                            ->orWhereNotNull('deleted_at');
                });
            })
            ->whereDoesntHave('wallet') // Không có ví active
            ->select('id', 'name', 'email', 'phone')
            ->orderBy('name', 'asc')
            ->get();
            
        // Gộp hai danh sách và loại bỏ trùng lặp
        $allCustomers = $customersWithoutActiveWallets->concat($customersWithDeletedWallets);
        
        return $allCustomers->unique('id')->values();
    }

    /**
     * Tạo ví mới cho khách hàng
     */
    public function createWalletForCustomer($customerId, $initialBalance = 0, $reason = null, $adminId = null)
    {
        try {
            DB::beginTransaction();

            // Kiểm tra khách hàng tồn tại
            $customer = Customer::findOrFail($customerId);

            // Kiểm tra khách hàng đã có ví chưa (chỉ tính ví chưa bị xóa)
            $existingWallet = TokenWallet::where('customer_id', $customerId)
                                        ->where('is_deleted', false)
                                        ->whereNull('deleted_at')
                                        ->first();
            
            if ($existingWallet) {
                throw new \Exception('Khách hàng đã có ví token');
            }

            // Kiểm tra xem có ví đã bị đánh dấu xóa không (cả soft delete và is_deleted)
            $deletedWallet = TokenWallet::withTrashed()
                                        ->where('customer_id', $customerId)
                                        ->where(function($query) {
                                            $query->where('is_deleted', true)
                                                  ->orWhereNotNull('deleted_at');
                                        })
                                        ->first();
            
            if ($deletedWallet) {
                // Nếu có ví đã bị đánh dấu xóa, khôi phục ví đó
                $deletedWallet->update([
                    'is_deleted' => false,
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'delete_reason' => null,
                    'balance' => $initialBalance,
                    'total_deposited' => $initialBalance > 0 ? $initialBalance : 0,
                    'total_spent' => 0,
                    'total_bonus' => 0
                ]);
                // Khôi phục soft delete
                $deletedWallet->restore();
                $wallet = $deletedWallet;
            } else {
                // Tạo ví mới
                $wallet = TokenWallet::create([
                    'customer_id' => $customerId,
                    'balance' => $initialBalance,
                    'total_deposited' => $initialBalance > 0 ? $initialBalance : 0,
                    'total_spent' => 0,
                    'total_bonus' => 0
                ]);
            }

            // Tạo giao dịch khởi tạo nếu có số dư ban đầu
            if ($initialBalance > 0) {
                TokenTransaction::create([
                    'customer_id' => $customerId,
                    'transaction_code' => TokenTransaction::generateTransactionCode(),
                    'type' => 'admin_add',
                    'amount' => $initialBalance,
                    'token_amount' => $initialBalance,
                    'balance_before' => 0,
                    'balance_after' => $initialBalance,
                    'status' => 'completed',
                    'description' => 'Khởi tạo ví với số dư ban đầu' . ($reason ? ': ' . $reason : ''),
                    'admin_id' => $adminId,
                    'admin_note' => $reason
                ]);
            }

            DB::commit();

            $action = isset($deletedWallet) && $deletedWallet ? 'khôi phục' : 'tạo';
            return [
                'success' => true,
                'message' => 'Đã ' . $action . ' ví token cho khách hàng ' . $customer->name,
                'wallet' => $wallet
            ];

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Tạo ví token thất bại: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Xóa ví token của khách hàng
     */
    public function deleteWallet($walletId, $reason, $adminId)
    {
        try {
            DB::beginTransaction();

            $wallet = TokenWallet::with('customer')->findOrFail($walletId);
            $customer = $wallet->customer;

            // Kiểm tra quyền xóa (chỉ admin mới được xóa)
            if (!$adminId) {
                throw new \Exception('Không có quyền xóa ví');
            }

            // Kiểm tra ví có giao dịch nào không
            $hasTransactions = TokenTransaction::where('customer_id', $customer->id)->exists();
            
            if ($hasTransactions) {
                // Nếu có giao dịch, chỉ đánh dấu ví là bị xóa thay vì xóa thật
                $wallet->update([
                    'is_deleted' => true,
                    'deleted_at' => now(),
                    'deleted_by' => $adminId,
                    'delete_reason' => $reason
                ]);

                // Tạo giao dịch ghi nhận việc xóa ví
                TokenTransaction::create([
                    'customer_id' => $customer->id,
                    'transaction_code' => TokenTransaction::generateTransactionCode(),
                    'type' => 'admin_delete',
                    'amount' => 0,
                    'token_amount' => 0,
                    'balance_before' => $wallet->balance,
                    'balance_after' => 0,
                    'status' => 'completed',
                    'description' => 'Admin xóa ví token',
                    'admin_id' => $adminId,
                    'admin_note' => $reason
                ]);

                $message = 'Ví token của khách hàng ' . $customer->name . ' đã được đánh dấu xóa thành công.';
            } else {
                // Nếu không có giao dịch, xóa hoàn toàn
                $wallet->delete();
                $message = 'Ví token của khách hàng ' . $customer->name . ' đã được xóa hoàn toàn thành công.';
            }

            DB::commit();

            Log::info('Ví token đã được xóa', [
                'wallet_id' => $walletId,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'admin_id' => $adminId,
                'reason' => $reason,
                'has_transactions' => $hasTransactions
            ]);

            return [
                'success' => true,
                'message' => $message
            ];

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Xóa ví token thất bại: ' . $e->getMessage(), [
                'wallet_id' => $walletId,
                'admin_id' => $adminId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xóa ví: ' . $e->getMessage()
            ];
        }
    }
} 