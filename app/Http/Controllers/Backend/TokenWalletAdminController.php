<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TokenWalletService;
use App\Models\TokenWallet;
use App\Models\TokenTransaction;
use App\Models\TokenPromotion;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * @deprecated Đã chuyển sang dùng AccumulatedFundAdminController
 * Class này chỉ giữ lại để redirect và tương thích với dữ liệu cũ
 * Tất cả các methods đều redirect sang accumulated fund admin
 */
class TokenWalletAdminController extends Controller
{
    protected $tokenService;

    public function __construct(TokenWalletService $tokenService)
    {
        $this->tokenService = $tokenService;
        $this->middleware('auth');
    }

    /**
     * Hiển thị dashboard quản lý ví token - Redirect sang quỹ tích lũy
     * @deprecated Đã chuyển sang dùng quỹ tích lũy, method này chỉ redirect
     */
    public function index()
    {
        return redirect()->route('admin.accumulated-fund.index');
    }

    /**
     * Hiển thị danh sách giao dịch
     */
    public function transactions(Request $request)
    {
        $query = TokenTransaction::with(['customer', 'promotion', 'approver']);

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $transactions = $query->orderBy('created_at', 'desc')->paginate(20);
        
        // OPTIMIZATION: Cache customers dropdown để tránh load tất cả mỗi request
        $customers = Cache::remember('customers_dropdown_list', 3600, function() {
            return Customer::select('id', 'name', 'email', 'code')
                ->orderBy('name')
                ->get();
        });

        return view('backend.token-wallet.transactions', compact('transactions', 'customers'));
    }

    /**
     * Hiển thị danh sách ví token
     */
    public function wallets(Request $request)
    {
        $query = TokenWallet::with(['customer'])
                    ->where('is_deleted', false)
                    ->whereNull('deleted_at');

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by balance range
        if ($request->filled('min_balance')) {
            $query->where('balance', '>=', $request->min_balance * 1000); // Convert to VND
        }

        if ($request->filled('max_balance')) {
            $query->where('balance', '<=', $request->max_balance * 1000); // Convert to VND
        }

        $wallets = $query->orderBy('balance', 'desc')->paginate(20);
        
        // OPTIMIZATION: Cache customers dropdown
        $customers = Cache::remember('customers_dropdown_list', 3600, function() {
            return Customer::select('id', 'name', 'email', 'code')
                ->orderBy('name')
                ->get();
        });

        return view('backend.token-wallet.wallets', compact('wallets', 'customers'));
    }

    /**
     * Phê duyệt giao dịch nạp tiền
     */
    public function approveDeposit(Request $request, $id)
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:500'
        ]);

        $result = $this->tokenService->approveDeposit(
            $id,
            Auth::id(),
            $request->admin_note
        );

        if ($result['success']) {
            // Gửi mail Nạp VNĐ thành công
            try {
                $transaction = $result['transaction'];
                $customer = $transaction->customer;
                if ($customer && $customer->email) {
                    Mail::to($customer->email)->send(new \App\Mail\DepositSuccessMail($transaction, $customer));
                }
            } catch (\Exception $e) {
                Log::error('Gửi mail Nạp VNĐ thành công thất bại: ' . $e->getMessage());
            }
            return redirect()->back()->with('success', __('messages.success.accumulated_fund_approved'));
        } else {
            return redirect()->back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * Từ chối giao dịch nạp tiền
     */
    public function rejectDeposit(Request $request, $id)
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:500'
        ]);

        $result = $this->tokenService->rejectDeposit(
            $id,
            Auth::id(),
            $request->admin_note
        );

        if ($result['success']) {
            return redirect()->back()->with('success', __('messages.success.accumulated_fund_rejected'));
        } else {
            return redirect()->back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * Hiển thị chi tiết giao dịch
     */
    public function showTransaction($id)
    {
        $transaction = TokenTransaction::with(['customer', 'promotion', 'approver'])
            ->findOrFail($id);

        return view('backend.token-wallet.transaction-detail', compact('transaction'));
    }

    /**
     * Hiển thị danh sách khuyến mãi
     */
    public function promotions()
    {
        $promotions = TokenPromotion::with(['creator'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('backend.token-wallet.promotions', compact('promotions'));
    }

    /**
     * Hiển thị form tạo khuyến mãi
     */
    public function createPromotion()
    {
        return view('backend.token-wallet.create-promotion');
    }

    /**
     * Lưu khuyến mãi mới
     */
    public function storePromotion(Request $request)
    {
        $request->validate([
            'code' => 'required|string|unique:token_promotions,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:percentage,fixed',
            'value' => ['required', 'regex:/^[0-9]+$/', 'min:1'],
            'min_amount' => ['required', 'regex:/^[0-9]+$/', 'min:0'],
            'max_discount' => ['nullable', 'regex:/^[0-9]+$/', 'min:0'],
            'max_usage' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean'
        ], [
            'code.required' => 'Mã khuyến mãi là bắt buộc',
            'code.unique' => 'Mã khuyến mãi đã tồn tại',
            'name.required' => 'Tên khuyến mãi là bắt buộc',
            'type.required' => 'Loại khuyến mãi là bắt buộc',
            'value.required' => 'Giá trị khuyến mãi là bắt buộc',
            'value.regex' => 'Chỉ được nhập số nguyên dương, không nhập số thập phân hoặc ký tự đặc biệt',
            'value.min' => 'Giá trị khuyến mãi phải lớn hơn 0',
            'min_amount.required' => 'Số tiền tối thiểu là bắt buộc',
            'min_amount.regex' => 'Chỉ được nhập số nguyên dương',
            'min_amount.min' => 'Số tiền tối thiểu phải lớn hơn hoặc bằng 0',
            'max_discount.regex' => 'Chỉ được nhập số nguyên dương',
            'max_discount.min' => 'Giảm giá tối đa phải lớn hơn hoặc bằng 0',
            'max_usage.min' => 'Số lần sử dụng tối đa phải lớn hơn 0',
            'end_date.after' => 'Ngày kết thúc phải sau ngày bắt đầu'
        ]);

        // Chuẩn hóa số liệu: chỉ lấy số nguyên
        $value = intval(str_replace(['.', ',', ' '], '', $request->value));
        $min_amount = intval(str_replace(['.', ',', ' '], '', $request->min_amount));
        $max_discount = $request->max_discount ? intval(str_replace(['.', ',', ' '], '', $request->max_discount)) : null;

        TokenPromotion::create([
            'code' => strtoupper($request->code),
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'value' => $value,
            'min_amount' => $min_amount,
            'max_discount' => $max_discount,
            'max_usage' => $request->max_usage,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $request->has('is_active'),
            'created_by' => Auth::id()
        ]);

        return redirect()->route('admin.token-wallet.promotions')
            ->with('success', __('messages.success.promotion_created'));
    }

    /**
     * Hiển thị form chỉnh sửa khuyến mãi
     */
    public function editPromotion($id)
    {
        $promotion = TokenPromotion::findOrFail($id);
        return view('backend.token-wallet.edit-promotion', compact('promotion'));
    }

    /**
     * Cập nhật khuyến mãi
     */
    public function updatePromotion(Request $request, $id)
    {
        $promotion = TokenPromotion::findOrFail($id);

        $request->validate([
            'code' => 'required|string|unique:token_promotions,code,' . $id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'min_amount' => 'required|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'max_usage' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean'
        ]);

        // Chuẩn hóa số liệu: chỉ lấy số nguyên
        $value = intval(str_replace(['.', ',', ' '], '', $request->value));
        $min_amount = intval(str_replace(['.', ',', ' '], '', $request->min_amount));
        $max_discount = $request->max_discount ? intval(str_replace(['.', ',', ' '], '', $request->max_discount)) : null;

        $promotion->update([
            'code' => strtoupper($request->code),
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'value' => $value,
            'min_amount' => $min_amount,
            'max_discount' => $max_discount,
            'max_usage' => $request->max_usage,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $request->has('is_active')
        ]);

        return redirect()->route('admin.token-wallet.promotions')
            ->with('success', __('messages.success.promotion_updated'));
    }

    /**
     * Xóa khuyến mãi
     */
    public function deletePromotion($id)
    {
        $promotion = TokenPromotion::findOrFail($id);
        $promotion->forceDelete();

        return redirect()->route('admin.token-wallet.promotions')
            ->with('success', __('messages.success.promotion_deleted'));
    }

    /**
     * Hiển thị báo cáo thống kê
     */
    public function reports(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $stats = [
            'total_deposits' => TokenTransaction::where('type', 'deposit')
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_payments' => TokenTransaction::where('type', 'payment')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_bonus' => TokenTransaction::where('type', 'bonus')
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_admin_net' => TokenTransaction::where('type', 'admin_add')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount')
                - TokenTransaction::where('type', 'admin_subtract')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'completed_deposits' => TokenTransaction::where('type', 'deposit')
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count(),
            'pending_deposits' => TokenTransaction::where('type', 'deposit')
                ->where('status', 'pending')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count()
        ];

        // Chart data
        $dailyStats = TokenTransaction::selectRaw('DATE(created_at) as date, type, SUM(amount) as total')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->get();

        return view('backend.token-wallet.reports', compact('stats', 'dailyStats', 'dateFrom', 'dateTo'));
    }

    /**
     * Xuất báo cáo Excel
     */
    public function exportReports(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $stats = [
            'total_deposits' => TokenTransaction::where('type', 'deposit')
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_payments' => TokenTransaction::where('type', 'payment')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_bonus' => TokenTransaction::where('type', 'bonus')
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_admin_net' => TokenTransaction::where('type', 'admin_add')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount')
                - TokenTransaction::where('type', 'admin_subtract')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'completed_deposits' => TokenTransaction::where('type', 'deposit')
                ->where('status', 'completed')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count(),
            'pending_deposits' => TokenTransaction::where('type', 'deposit')
                ->where('status', 'pending')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count()
        ];

        // Chart data
        $dailyStats = TokenTransaction::selectRaw('DATE(created_at) as date, type, SUM(amount) as total')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->get();

        $filename = 'bao_cao_vi_vnd_' . date('Y-m-d_H-i-s') . '.xlsx';

        return response()->streamDownload(function() use ($stats, $dailyStats, $dateFrom, $dateTo) {
            $this->generateReportsExcel($stats, $dailyStats, $dateFrom, $dateTo);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Tạo file Excel báo cáo
     */
    private function generateReportsExcel($stats, $dailyStats, $dateFrom, $dateTo)
    {
        $startDateFormatted = $dateFrom instanceof \Carbon\Carbon ? $dateFrom->format('d/m/Y') : date('d/m/Y', strtotime($dateFrom));
        $endDateFormatted = $dateTo instanceof \Carbon\Carbon ? $dateTo->format('d/m/Y') : date('d/m/Y', strtotime($dateTo));

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Sheet 1: Tổng quan
        echo '<Worksheet ss:Name="Tổng quan">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="200"/><Column ss:Width="200"/>' . "\n";
        
        // Title
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">BÁO CÁO quỹ tích lũy</Data></Cell></Row>' . "\n";
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Subtitle"><Data ss:Type="String">Từ ngày: ' . $startDateFormatted . ' - Đến ngày: ' . $endDateFormatted . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        // Thống kê
        echo '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">Chỉ tiêu</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Giá trị</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Tổng nạp (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_deposits'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Tổng thanh toán (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_payments'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Tổng thưởng (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_bonus'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Tổng admin cộng/trừ (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_admin_net'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Giao dịch hoàn thành</Data></Cell><Cell><Data ss:Type="Number">' . $stats['completed_deposits'] . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Giao dịch chờ xử lý</Data></Cell><Cell><Data ss:Type="Number">' . $stats['pending_deposits'] . '</Data></Cell></Row>' . "\n";
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        // Sheet 2: Chi tiết theo ngày
        echo '<Worksheet ss:Name="Chi tiết theo ngày">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="120"/><Column ss:Width="120"/><Column ss:Width="150"/>' . "\n";
        
        // Title
        echo '<Row><Cell ss:MergeAcross="2" ss:StyleID="Title"><Data ss:Type="String">CHI TIẾT GIAO DỊCH THEO NGÀY</Data></Cell></Row>' . "\n";
        echo '<Row><Cell ss:MergeAcross="2" ss:StyleID="Subtitle"><Data ss:Type="String">Từ ngày: ' . $startDateFormatted . ' - Đến ngày: ' . $endDateFormatted . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        // Headers
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Ngày</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Loại</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Tổng tiền (VNĐ)</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Group by date
        $groupedByDate = [];
        foreach ($dailyStats as $stat) {
            $date = $stat->date;
            if (!isset($groupedByDate[$date])) {
                $groupedByDate[$date] = [
                    'date' => $date,
                    'deposit' => 0,
                    'payment' => 0,
                    'bonus' => 0,
                    'admin_add' => 0,
                    'admin_subtract' => 0,
                ];
            }
            $groupedByDate[$date][$stat->type] = $stat->total;
        }
        
        // Data rows
        foreach ($groupedByDate as $dateData) {
            $typeLabels = [
                'deposit' => 'Nạp tiền',
                'payment' => 'Thanh toán',
                'bonus' => 'Thưởng',
                'admin_add' => 'Admin cộng',
                'admin_subtract' => 'Admin trừ',
            ];
            
            foreach ($typeLabels as $type => $label) {
                if (isset($dateData[$type]) && $dateData[$type] > 0) {
                    echo '<Row>' . "\n";
                    echo '<Cell><Data ss:Type="String">' . date('d/m/Y', strtotime($dateData['date'])) . '</Data></Cell>' . "\n";
                    echo '<Cell><Data ss:Type="String">' . $label . '</Data></Cell>' . "\n";
                    echo '<Cell><Data ss:Type="Number">' . number_format($dateData[$type], 0, '.', '') . '</Data></Cell>' . "\n";
                    echo '</Row>' . "\n";
                }
            }
        }
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        // Styles
        echo '<Styles>' . "\n";
        echo '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="14"/><Alignment ss:Horizontal="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Subtitle"><Alignment ss:Horizontal="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#CCCCCC" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center"/></Style>' . "\n";
        echo '</Styles>' . "\n";
        echo '</Workbook>';
    }

    /**
     * Hiển thị chi tiết ví token cho modal
     */
    public function walletDetails($id)
    {
        $wallet = TokenWallet::with('customer')->findOrFail($id);
        return view('backend.token-wallet.wallet-details-modal', compact('wallet'));
    }

    /**
     * Trả về view partial chi tiết giao dịch cho modal popup
     */
    public function transactionDetailPopup($id)
    {
        $transaction = TokenTransaction::with(['customer', 'promotion', 'approver'])->findOrFail($id);
        return view('backend.token-wallet.transaction-detail-modal', compact('transaction'));
    }

    /**
     * Hiển thị trang quản lý ví token của khách hàng
     */
    public function customerWallets(Request $request)
    {
        $search = $request->get('search');
        $customers = $this->tokenService->getCustomersWithWallets($search);

        return view('backend.token-wallet.customer-wallets', compact('customers', 'search'));
    }

    /**
     * Hiển thị form cộng/trừ tiền cho khách hàng
     */
    public function showBalanceForm($customerId)
    {
        $customer = Customer::with('wallet')->findOrFail($customerId);
        return view('backend.token-wallet.balance-form', compact('customer'));
    }

    /**
     * Cộng tiền cho khách hàng
     */
    public function addBalance(Request $request, $customerId)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'reason' => 'required|string|max:500'
        ], [
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.numeric' => 'Số tiền không hợp lệ',
            'amount.min' => 'Số tiền tối thiểu là 1,000 VNĐ',
            'reason.required' => 'Vui lòng nhập lý do',
            'reason.max' => 'Lý do không được quá 500 ký tự'
        ]);

        $result = $this->tokenService->adminAddBalance(
            $customerId,
            $request->amount,
            $request->reason,
            Auth::id()
        );

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return redirect()->route('admin.token-wallet.customer-wallets')
                ->with('success', $result['message']);
        } else {
            return back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * Trừ tiền của khách hàng
     */
    public function subtractBalance(Request $request, $customerId)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'reason' => 'required|string|max:500'
        ], [
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.numeric' => 'Số tiền không hợp lệ',
            'amount.min' => 'Số tiền tối thiểu là 1,000 VNĐ',
            'reason.required' => 'Vui lòng nhập lý do',
            'reason.max' => 'Lý do không được quá 500 ký tự'
        ]);

        $result = $this->tokenService->adminSubtractBalance(
            $customerId,
            $request->amount,
            $request->reason,
            Auth::id()
        );

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return redirect()->route('admin.token-wallet.customer-wallets')
                ->with('success', $result['message']);
        } else {
            return back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * API: Lấy thông tin ví của khách hàng
     */
    public function getCustomerWallet($customerId)
    {
        $customer = Customer::with('wallet')->findOrFail($customerId);
        
        return response()->json([
            'success' => true,
            'customer' => $customer,
            'wallet' => $customer->wallet
        ]);
    }

    /**
     * API: Lấy danh sách khách hàng chưa có ví token
     */
    public function getCustomersWithoutWallets()
    {
        $customers = $this->tokenService->getCustomersWithoutWallets();
        
        return response()->json([
            'success' => true,
            'customers' => $customers
        ]);
    }

    /**
     * Tạo ví mới cho khách hàng
     */
    public function createWallet(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'initial_balance' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500'
        ], [
            'customer_id.required' => 'Vui lòng chọn khách hàng',
            'customer_id.exists' => 'Khách hàng không tồn tại',
            'initial_balance.numeric' => 'Số dư ban đầu phải là số',
            'initial_balance.min' => 'Số dư ban đầu không được âm',
            'reason.max' => 'Lý do không được quá 500 ký tự'
        ]);

        $result = $this->tokenService->createWalletForCustomer(
            $request->customer_id,
            $request->initial_balance ?? 0,
            $request->reason,
            Auth::id()
        );

        return response()->json($result);
    }

    /**
     * Xóa ví token của khách hàng
     */
    public function deleteWallet(Request $request)
    {
        $request->validate([
            'wallet_id' => 'required|exists:token_wallets,id',
            'reason' => 'required|string|max:500'
        ], [
            'wallet_id.required' => 'ID ví không được để trống',
            'wallet_id.exists' => 'Ví không tồn tại',
            'reason.required' => 'Vui lòng nhập lý do xóa ví',
            'reason.max' => 'Lý do không được quá 500 ký tự'
        ]);

        try {
            $result = $this->tokenService->deleteWallet(
                $request->wallet_id,
                $request->reason,
                Auth::id()
            );

            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('Lỗi xóa ví: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xóa ví: ' . $e->getMessage()
            ], 500);
        }
    }

    // Chuẩn hóa số liệu kiểu Việt Nam: chỉ loại dấu ngăn cách hàng nghìn, giữ lại dấu chấm thập phân
    private function parseVnNumber($number) {
        $number = str_replace([' ', ','], '', $number);
        return floatval($number);
    }
} 