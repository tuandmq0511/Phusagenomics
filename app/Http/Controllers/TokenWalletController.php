<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\TokenWalletService;
use App\Models\TokenWallet;
use App\Models\TokenTransaction;
use App\Models\TokenPromotion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Language;
use App\Models\System;

/**
 * @deprecated Đã chuyển sang dùng AccumulatedFundController
 * Class này chỉ giữ lại để redirect và tương thích với dữ liệu cũ
 * Tất cả các methods đều redirect sang accumulated fund
 */
class TokenWalletController extends FrontendController
{
    protected $tokenService;

    public function __construct(TokenWalletService $tokenService)
    {
        parent::__construct();
        $this->tokenService = $tokenService;
        $this->middleware('auth:customer');
    }

    /**
     * Hiển thị trang ví token - Redirect sang quỹ tích lũy
     */
    public function index()
    {
        return redirect()->route('accumulated-fund.index.html');
    }

    /**
     * API: Lấy số dư token - Redirect sang accumulated fund
     * @deprecated Đã chuyển sang dùng accumulated fund, giữ lại để tương thích với code cũ
     */
    public function getBalance()
    {
        try {
            $customer = Auth::guard('customer')->user();
            
            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy thông tin khách hàng.'
                ], 401);
            }
            
            // Lấy số dư từ accumulated fund thay vì token wallet
            $accumulatedFundService = new \App\Services\AccumulatedFundService();
            $fund = $accumulatedFundService->getOrCreateFund($customer->id);
            $balance = $accumulatedFundService->getBalance($customer->id);

            return response()->json([
                'success' => true,
                'balance' => $balance,
                'balance_vnd' => $balance,
                'total_deposited' => $fund->total_deposited ?? 0,
                'total_spent' => $fund->total_spent ?? 0,
                'total_bonus' => $fund->total_bonus ?? 0
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting accumulated fund balance', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Không lấy được số dư quỹ tích lũy.'
            ], 500);
        }
    }

    /**
     * Hiển thị trang nạp tiền - Redirect sang quỹ tích lũy
     * @deprecated Đã chuyển sang dùng quỹ tích lũy
     */
    public function deposit()
    {
        return redirect()->route('accumulated-fund.index.html');
    }

    /**
     * Xử lý nạp tiền
     * @deprecated Đã chuyển sang dùng accumulated fund, giữ lại để tương thích với dữ liệu cũ
     */
    public function processDeposit(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'promotion_code' => 'nullable|string',
        ], [
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.numeric' => 'Số tiền không hợp lệ',
            'amount.min' => 'Số tiền tối thiểu là 1,000 VNĐ',
        ]);

        $customer = Auth::guard('customer')->user();
        $amount = $request->amount;
        $promotionCode = $request->promotion_code;
        
        // Debug: Log request data
        Log::info('Process deposit request debug', [
            'amount' => $amount,
            'amount_type' => gettype($amount),
            'request_data' => $request->all()
        ]);

        // Tạo thông tin thanh toán tạm thời (không lưu vào database)
        $tempTransactionCode = TokenTransaction::generateTransactionCode();
        $promotion = null;
        $bonusAmount = 0;
        
        if ($promotionCode) {
            $promotion = TokenPromotion::where('code', $promotionCode)
                ->where('is_active', true)
                ->first();
            
            if ($promotion && $promotion->isValid()) {
                $bonusAmount = $promotion->calculateBonus($amount);
            }
        }

        // Tạo QR code thanh toán động
        $tempQrData = $this->tokenService->generateTempPaymentQrCode($amount, $tempTransactionCode);

        if ($request->expectsJson() || $request->isJson()) {
            // Kiểm tra nếu không tạo được QR code
            if (!$tempQrData) {
                Log::error('Failed to generate temp QR code', [
                    'amount' => $amount,
                    'temp_transaction_code' => $tempTransactionCode
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể tạo QR code thanh toán. Vui lòng kiểm tra quyền ghi file hoặc liên hệ quản trị viên.',
                    'error' => 'QR_CODE_GENERATION_FAILED'
                ], 500);
            }
            
            return response()->json([
                'success' => true,
                'temp_transaction_code' => $tempTransactionCode,
                'qr_data' => $tempQrData,
                'amount' => $amount,
                'promotion_code' => $promotionCode,
                'bonus_amount' => $bonusAmount,
                'message' => 'Thông tin thanh toán đã được tạo!'
            ]);
        }

        return back()->withErrors(['error' => 'Invalid request']);
    }

    /**
     * Xác nhận thanh toán và tạo giao dịch
     * @deprecated Đã chuyển sang dùng accumulated fund, giữ lại để tương thích với dữ liệu cũ
     */
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'promotion_code' => 'nullable|string',
            'temp_transaction_code' => 'required|string',
        ], [
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.numeric' => 'Số tiền không hợp lệ',
            'amount.min' => 'Số tiền tối thiểu là 1,000 VNĐ',
            'temp_transaction_code.required' => 'Mã giao dịch không hợp lệ',
        ]);

        $customer = Auth::guard('customer')->user();
        $amount = $request->amount;
        $promotionCode = $request->promotion_code;
        $tempTransactionCode = $request->temp_transaction_code;
        $paymentProof = null;
        
        // Debug: Log request data
        Log::info('Confirm payment request debug', [
            'amount' => $amount,
            'temp_transaction_code' => $tempTransactionCode,
            'request_data' => $request->all()
        ]);

        // Validate transaction code format
        if (!preg_match('/^TXN\d{8}[A-F0-9]{8}$/i', $tempTransactionCode)) {
            Log::warning('Invalid transaction code format', [
                'temp_transaction_code' => $tempTransactionCode,
                'customer_id' => $customer->id
            ]);
            
            if ($request->expectsJson() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã giao dịch không hợp lệ. Vui lòng thử lại từ đầu.'
                ], 400);
            }
            
            return back()->withErrors(['error' => 'Mã giao dịch không hợp lệ. Vui lòng thử lại từ đầu.']);
        }

        // Kiểm tra xem transaction code đã được sử dụng chưa
        $existingTransaction = TokenTransaction::where('transaction_code', $tempTransactionCode)
            ->where('customer_id', $customer->id)
            ->first();
            
        if ($existingTransaction) {
            Log::warning('Transaction code already used', [
                'temp_transaction_code' => $tempTransactionCode,
                'existing_transaction_id' => $existingTransaction->id,
                'customer_id' => $customer->id
            ]);
            
            if ($request->expectsJson() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã giao dịch đã được sử dụng. Vui lòng thử lại từ đầu.'
                ], 400);
            }
            
            return back()->withErrors(['error' => 'Mã giao dịch đã được sử dụng. Vui lòng thử lại từ đầu.']);
        }

        $result = $this->tokenService->deposit(
            $customer->id,
            $amount,
            $promotionCode,
            $paymentProof
        );

        if ($request->expectsJson() || $request->isJson()) {
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'transaction_id' => $result['transaction']->id,
                    'transaction_code' => $result['transaction']->transaction_code,
                    'message' => __('messages.success.payment_confirmed')
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Có lỗi xảy ra khi xác nhận thanh toán.'
                ], 400);
            }
        }

        if ($result['success']) {
            return redirect()->route('accumulated-fund.index.html')
                ->with('success', __('messages.success.payment_confirmed'));
        } else {
            return back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * Hiển thị lịch sử giao dịch - Redirect sang quỹ tích lũy
     * @deprecated Đã chuyển sang dùng quỹ tích lũy
     */
    public function history(Request $request)
    {
        return redirect()->route('accumulated-fund.history.html');
    }

    /**
     * Kiểm tra mã khuyến mãi
     * @deprecated Đã chuyển sang dùng accumulated fund, giữ lại để tương thích với dữ liệu cũ
     */
    public function checkPromotion(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'amount' => 'nullable|numeric|min:200000'
        ]);

        $result = $this->tokenService->checkPromotion($request->code, $request->amount);

        return response()->json($result);
    }

    /**
     * Hiển thị chi tiết giao dịch
     */
    public function showTransaction($id)
    {
        $customer = Auth::guard('customer')->user();
        $transaction = TokenTransaction::where('id', $id)
            ->where('customer_id', $customer->id)
            ->with(['promotion', 'approver'])
            ->firstOrFail();

        return view('token-wallet.transaction-detail', compact('transaction'));
    }

    /**
     * Validate mã khuyến mãi với số tiền cụ thể
     * @deprecated Đã chuyển sang dùng accumulated fund, giữ lại để tương thích với dữ liệu cũ
     */
    public function validatePromotion(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'amount' => 'required|numeric|min:200000'
        ]);

        $result = $this->tokenService->checkPromotion($request->code, $request->amount);

        return response()->json($result);
    }

    /**
     * Lấy QR code thanh toán cho giao dịch
     * @deprecated Đã chuyển sang dùng quỹ tích lũy, giữ lại để xem giao dịch cũ
     */
    public function getPaymentQr($transactionId)
    {
        $customer = Auth::guard('customer')->user();
        $transaction = TokenTransaction::where('id', $transactionId)
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        $qrData = $this->tokenService->generatePaymentQrCode($transaction);

        if ($qrData) {
            return response()->json([
                'success' => true,
                'qr_data' => $qrData
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tạo QR code'
            ], 500);
        }
    }

    /**
     * Phục vụ QR code image
     * @deprecated Đã chuyển sang dùng quỹ tích lũy, giữ lại để xem giao dịch cũ
     */
    public function getQrImage($transactionId)
    {
        $customer = Auth::guard('customer')->user();
        $transaction = TokenTransaction::where('id', $transactionId)
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        $qrPath = public_path("qrcodes/token-payments/transaction_{$transactionId}.svg");
        
        if (!file_exists($qrPath)) {
            // Tạo QR code nếu chưa có
            $qrData = $this->tokenService->generatePaymentQrCode($transaction);
            if (!$qrData) {
                abort(404, 'QR Code not found');
            }
        }

        $content = file_get_contents($qrPath);
        
        return response($content, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600'
        ]);
    }
} 