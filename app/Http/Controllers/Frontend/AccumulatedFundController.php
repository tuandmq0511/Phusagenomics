<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use App\Services\AccumulatedFundService;
use App\Services\PromotionalAccountService;
use App\Models\AccumulatedFundTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccumulatedFundDepositPendingMail;
use App\Models\Language;
use App\Models\System;

class AccumulatedFundController extends FrontendController
{
    protected $accumulatedFundService;
    protected $promotionalAccountService;

    public function __construct(
        AccumulatedFundService $accumulatedFundService,
        PromotionalAccountService $promotionalAccountService
    ) {
        parent::__construct();
        $this->accumulatedFundService = $accumulatedFundService;
        $this->promotionalAccountService = $promotionalAccountService;
        $this->middleware('auth:customer');
    }

    /**
     * Hiển thị trang quỹ tích lũy
     */
    public function index()
    {
        $customer = Auth::guard('customer')->user();
        
        // Lấy hoặc tạo accumulated fund
        $fund = $this->accumulatedFundService->getOrCreateFund($customer->id);
        
        // Lấy số dư accumulated fund
        $accumulatedBalance = $this->accumulatedFundService->getBalance($customer->id);
        
        // Lấy thống kê accumulated fund
        $accumulatedStats = [
            'balance' => $fund->balance ?? 0,
            'total_deposited' => $fund->total_deposited ?? 0,
            'total_spent' => $fund->total_spent ?? 0,
            'total_bonus' => $fund->total_bonus ?? 0,
            'total_refunded' => $fund->total_refunded ?? 0,
        ];
        
        // Lấy tất cả giao dịch của accumulated fund (cho timeline)
        $accumulatedTransactions = $this->accumulatedFundService->getTransactionHistory($customer->id, null, 50);
        
        // Lấy hoặc tạo promotional account
        $promotionalAccount = $this->promotionalAccountService->getOrCreateAccount($customer->id);
        
        // Lấy số dư promotional account
        $promotionalBalance = $this->promotionalAccountService->getBalance($customer->id);
        
        // Lấy thống kê promotional account
        $promotionalStats = [
            'balance' => $promotionalAccount->balance ?? 0,
            'total_deposited' => $promotionalAccount->total_deposited ?? 0,
            'total_spent' => $promotionalAccount->total_spent ?? 0,
            'total_bonus' => $promotionalAccount->total_bonus ?? 0,
        ];
        
        // Lấy tất cả giao dịch của promotional account (bonus + payment)
        // Các giao dịch bonus được tự động tạo khi admin duyệt deposit của accumulated fund
        $promotionalTransactions = \App\Models\PromotionalAccountTransaction::where('customer_id', $customer->id)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();
        
        $system = $this->system;
        
        return view('accumulated-fund.index', compact(
            'fund', 
            'accumulatedStats', 
            'accumulatedTransactions',
            'promotionalAccount',
            'promotionalStats',
            'promotionalTransactions',
            'system'
        ));
    }

    /**
     * Hiển thị lịch sử giao dịch
     */
    public function history(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        
        $type = $request->get('type'); // deposit, payment, bonus, refund
        $transactions = $this->accumulatedFundService->getTransactionHistory($customer->id, $type);
        
        // Lấy thống kê
        $fund = $this->accumulatedFundService->getOrCreateFund($customer->id);
        $stats = [
            'balance' => $fund->balance ?? 0,
            'total_deposited' => $fund->total_deposited ?? 0,
            'total_spent' => $fund->total_spent ?? 0,
            'total_bonus' => $fund->total_bonus ?? 0,
            'total_refunded' => $fund->total_refunded ?? 0,
        ];
        
        $system = $this->system;
        
        return view('accumulated-fund.history', compact('transactions', 'type', 'system', 'stats'));
    }

    /**
     * API: Lấy số dư
     */
    public function getBalance()
    {
        $customer = Auth::guard('customer')->user();
        $balance = $this->accumulatedFundService->getBalance($customer->id);
        
        $fund = $this->accumulatedFundService->getOrCreateFund($customer->id);
        
        return response()->json([
            'success' => true,
            'balance' => $balance,
            'total_deposited' => $fund->total_deposited ?? 0,
            'total_spent' => $fund->total_spent ?? 0,
            'total_bonus' => $fund->total_bonus ?? 0,
            'total_refunded' => $fund->total_refunded ?? 0,
        ]);
    }

    /**
     * Xử lý nạp tiền - Tạo QR code tạm thời
     */
    public function processDeposit(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:500000',
            'promotion_code' => 'nullable|string|max:50',
        ], [
            'amount.required' => __('messages.validation.amount_required'),
            'amount.numeric' => __('messages.validation.amount_numeric'),
            'amount.min' => __('messages.validation.amount_min_deposit'),
        ]);

        $customer = Auth::guard('customer')->user();
        $amount = $request->amount;
        $promotionCode = $request->promotion_code;

        // Tạo sẵn giao dịch pending để lấy transaction_code theo ID
        $result = $this->accumulatedFundService->deposit(
            $customer->id,
            $amount,
            null,
            null,
            $promotionCode
        );
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? __('messages.error.temp_transaction_create_failed')
            ], 400);
        }
        $tempTransactionCode = (string) $result['transaction']->transaction_code;
        
        // Log để debug
        Log::info('Creating temp payment QR for accumulated fund', [
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'amount' => $amount,
            'temp_transaction_code' => $tempTransactionCode,
            'transaction_id' => $result['transaction']->id
        ]);

        // Tạo QR code thanh toán động
        $tempQrData = $this->accumulatedFundService->generateTempPaymentQrCode($amount, $tempTransactionCode, $customer->name);

        if ($request->expectsJson() || $request->isJson()) {
            return response()->json([
                'success' => true,
                'temp_transaction_code' => $tempTransactionCode,
                'qr_data' => $tempQrData,
                'amount' => $amount,
                'message' => __('messages.success.payment_info_created')
            ]);
        }

        return back()->withErrors(['error' => __('messages.error.invalid_request')]);
    }

    /**
     * Xác nhận thanh toán và tạo giao dịch
     */
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:500000',
            'temp_transaction_code' => 'required|string',
            'promotion_code' => 'nullable|string|max:50',
        ], [
            'amount.required' => __('messages.validation.amount_required'),
            'amount.numeric' => __('messages.validation.amount_numeric'),
            'amount.min' => __('messages.validation.amount_min_deposit'),
            'temp_transaction_code.required' => __('messages.validation.temp_transaction_code_required'),
        ]);

        $customer = Auth::guard('customer')->user();
        $amount = $request->amount;
        $tempTransactionCode = $request->temp_transaction_code;
        $transaction = AccumulatedFundTransaction::where('customer_id', $customer->id)
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->where('transaction_code', $tempTransactionCode)
            ->where('amount', $amount)
            ->latest('id')
            ->first();
        if (!$transaction) {
            $result = [
                'success' => false,
                'message' => __('messages.error.deposit_transaction_not_found')
            ];
        } else {
            $result = [
                'success' => true,
                'transaction' => $transaction
            ];
        }

        // Gửi email xác nhận đã nhận yêu cầu nạp tiền
        if ($result['success']) {
            try {
                $transaction = $result['transaction'];
                if ($customer->email) {
                    Mail::to($customer->email)->send(new AccumulatedFundDepositPendingMail($transaction, $customer));
                    
                    Log::info('Accumulated fund deposit pending email sent', [
                        'transaction_id' => $transaction->id,
                        'customer_email' => $customer->email
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to send accumulated fund deposit pending email: ' . $e->getMessage());
                // Không throw exception, vẫn tiếp tục xử lý
            }
        }

        if ($request->expectsJson() || $request->isJson()) {
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'transaction_id' => $result['transaction']->id,
                    'transaction_code' => $result['transaction']->transaction_code,
                    'message' => __('messages.success.accumulated_fund_transaction_created_pending')
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? __('messages.error.payment_confirmation_failed')
                ], 400);
            }
        }

        if ($result['success']) {
            return redirect()->route('accumulated-fund.index')
                ->with('success', __('messages.success.accumulated_fund_transaction_created_pending'));
        } else {
            return back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * API: Kiểm tra mã khuyến mãi
     */
    public function checkPromotion(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50',
            'amount' => 'nullable|numeric|min:0'
        ]);

        $code = strtoupper(trim($request->code));
        $amount = $request->amount ? (float)$request->amount : null;

        $result = $this->accumulatedFundService->checkPromotion($code, $amount);

        return response()->json($result);
    }

    /**
     * API: Polling kiểm tra trạng thái giao dịch nạp quỹ để hiển thị "thanh toán thành công"
     * (tương tự trang thanh toán đơn hàng chuyển khoản).
     */
    public function checkDepositStatus(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'temp_transaction_code' => 'required|string',
        ]);

        $customer = Auth::guard('customer')->user();
        $amount = (float) $request->amount;
        $tempTransactionCode = (string) $request->temp_transaction_code;

        // Tìm theo customer + transaction_code (được chuẩn hóa theo id) + amount để tránh lộ thông tin
        $transaction = AccumulatedFundTransaction::where('customer_id', $customer->id)
            ->where('type', 'deposit')
            ->where('transaction_code', $tempTransactionCode)
            ->where('amount', $amount)
            ->latest('id')
            ->first();

        if (!$transaction) {
            return response()->json([
                'found' => false,
                'confirmed' => false,
            ]);
        }

        return response()->json([
            'found' => true,
            'confirmed' => $transaction->status === 'completed',
            'status' => $transaction->status,
            'transaction_id' => $transaction->id,
        ]);
    }
}
