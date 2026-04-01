<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AccumulatedFundService;
use App\Services\PromotionalAccountService;
use App\Models\AccumulatedFundTransaction;
use App\Models\AccumulatedFund;
use App\Models\AccumulatedFundPromotion;
use App\Models\PromotionalAccount;
use App\Models\Customer;
use App\Models\Language;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Mail\AccumulatedFundDepositSuccessMail;

class AccumulatedFundAdminController extends Controller
{
    protected $accumulatedFundService;
    protected $promotionalAccountService;
    protected $language;

    public function __construct(
        AccumulatedFundService $accumulatedFundService,
        PromotionalAccountService $promotionalAccountService
    ) {
        $this->accumulatedFundService = $accumulatedFundService;
        $this->promotionalAccountService = $promotionalAccountService;
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $locale = app()->getLocale();
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language?->id ?? 1;
            return $next($request);
        });
    }

    /**
     * Hiển thị dashboard quản lý quỹ tích lũy
     */
    public function index()
    {
        // Tính tổng nạp tiền từ khách hàng (loại trừ admin điều chỉnh)
        // Admin điều chỉnh có description chứa "Thực hiện bởi:" VÀ ("Cộng tiền vào quỹ tích lũy" HOẶC "Trừ tiền vào quỹ tích lũy")
        $totalDepositsQuery = AccumulatedFundTransaction::where('type', 'deposit')
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->whereNot(function($q) {
                // Loại trừ admin adjustment: description chứa "Thực hiện bởi:" VÀ ("Cộng tiền" HOẶC "Trừ tiền")
                $q->where('description', 'like', '%Thực hiện bởi:%')
                  ->where(function($q2) {
                      $q2->where('description', 'like', '%Cộng tiền vào quỹ tích lũy%')
                         ->orWhere('description', 'like', '%Trừ tiền vào quỹ tích lũy%');
                  });
            });
        
        $stats = [
            'total_funds' => AccumulatedFund::whereNull('deleted_at')->count(),
            'total_transactions' => AccumulatedFundTransaction::whereNull('deleted_at')->count(),
            'total_deposits' => (clone $totalDepositsQuery)->sum('amount'),
            'total_payments' => AccumulatedFundTransaction::where('type', 'payment')
                ->where('status', 'completed')
                ->whereNull('deleted_at')
                ->sum('amount'),
            'total_refunded' => AccumulatedFundTransaction::where('type', 'refund')
                ->where('status', 'completed')
                ->whereNull('deleted_at')
                ->sum('amount'),
            'total_balance' => AccumulatedFund::whereNull('deleted_at')->sum('balance'),
            'pending_deposits' => AccumulatedFundTransaction::where('type', 'deposit')
                ->where('status', 'pending')
                ->whereNull('deleted_at')
                ->count(),
            'total_promotions' => AccumulatedFundPromotion::whereNull('deleted_at')->count(),
            'active_promotions' => AccumulatedFundPromotion::where('is_active', true)
                ->whereNull('deleted_at')
                ->count(),
            'total_promotional_balance' => PromotionalAccount::whereNull('deleted_at')->sum('balance'),
        ];

        $recentTransactions = AccumulatedFundTransaction::with(['customer', 'promotion', 'approver'])
            ->where('type', '!=', 'bonus')
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $pendingDeposits = AccumulatedFundTransaction::with(['customer', 'promotion', 'approver'])
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('backend.accumulated-fund.dashboard', compact('stats', 'recentTransactions', 'pendingDeposits'));
    }

    /**
     * Hiển thị danh sách giao dịch quỹ tích lũy
     */
    public function transactions(Request $request)
    {
        $query = AccumulatedFundTransaction::with(['customer', 'order', 'approver', 'promotion'])
            ->whereNull('deleted_at');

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

        // Search by transaction code or customer name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', function($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $transactions = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 20));
        
        // OPTIMIZATION: Chỉ load customers khi cần (dùng cache)
        // Thay vì load tất cả customers mỗi request, dùng cache 1 giờ
        $customers = Cache::remember('customers_dropdown_list', 3600, function() {
            return Customer::select('id', 'name', 'email', 'code')
                ->orderBy('name')
                ->get();
        });

        return view('backend.accumulated-fund.transactions', compact('transactions', 'customers'));
    }

    /**
     * Hiển thị danh sách quỹ tích lũy
     */
    public function funds(Request $request)
    {
        $query = AccumulatedFund::with(['customer', 'customer.promotionalAccount'])
            ->whereNull('deleted_at');

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by balance range
        if ($request->filled('min_balance')) {
            $query->where('balance', '>=', $request->min_balance);
        }

        if ($request->filled('max_balance')) {
            $query->where('balance', '<=', $request->max_balance);
        }

        // Search by customer name or email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('customer', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $funds = $query->orderBy('balance', 'desc')->paginate(20);
        
        // OPTIMIZATION: Chỉ load customers khi cần (dùng cache)
        $customers = Cache::remember('customers_dropdown_list', 3600, function() {
            return Customer::select('id', 'name', 'email', 'code')
                ->orderBy('name')
                ->get();
        });

        return view('backend.accumulated-fund.funds', compact('funds', 'customers'));
    }

    /**
     * Hiển thị báo cáo thống kê
     */
    public function reports(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        // Tính tổng nạp tiền từ khách hàng (loại trừ admin điều chỉnh)
        // Admin điều chỉnh có description chứa "Thực hiện bởi:" VÀ ("Cộng tiền vào quỹ tích lũy" HOẶC "Trừ tiền vào quỹ tích lũy")
        $totalDepositsQuery = AccumulatedFundTransaction::where('type', 'deposit')
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where(function($q) {
                // Loại trừ: description chứa "Thực hiện bởi:" VÀ ("Cộng tiền vào quỹ tích lũy" HOẶC "Trừ tiền vào quỹ tích lũy")
                // Logic: NOT (chứa "Thực hiện bởi:" VÀ (chứa "Cộng tiền vào quỹ tích lũy" HOẶC "Trừ tiền vào quỹ tích lũy"))
                // = KHÔNG chứa "Thực hiện bởi:" HOẶC (KHÔNG chứa "Cộng tiền vào quỹ tích lũy" VÀ KHÔNG chứa "Trừ tiền vào quỹ tích lũy")
                $q->where('description', 'not like', '%Thực hiện bởi:%')
                  ->orWhere(function($q2) {
                      $q2->where('description', 'not like', '%Cộng tiền vào quỹ tích lũy%')
                         ->where('description', 'not like', '%Trừ tiền vào quỹ tích lũy%');
                  });
            });

        $stats = [
            'total_deposits' => (clone $totalDepositsQuery)->sum('amount'),
            'total_payments' => AccumulatedFundTransaction::where('type', 'payment')
                ->where('status', 'completed')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_refunded' => AccumulatedFundTransaction::where('type', 'refund')
                ->where('status', 'completed')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_promotional_balance' => PromotionalAccount::whereNull('deleted_at')->sum('balance'),
            'completed_deposits' => (clone $totalDepositsQuery)->count(),
            'pending_deposits' => AccumulatedFundTransaction::where('type', 'deposit')
                ->where('status', 'pending')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count(),
        ];

        // Chart data - Lấy dữ liệu từ AccumulatedFundTransaction cho deposit, payment và refund
        // Loại trừ admin adjustments cho deposit, chỉ lấy completed transactions
        $accumulatedStats = AccumulatedFundTransaction::selectRaw('DATE(created_at) as date, type, SUM(amount) as total')
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->whereIn('type', ['deposit', 'payment', 'refund'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where(function($q) {
                $q->whereIn('type', ['payment', 'refund'])
                  ->orWhere(function($q2) {
                      $q2->where('type', 'deposit')
                         ->whereNot(function($q3) {
                             // Loại trừ admin adjustments
                             $q3->where('description', 'like', '%Thực hiện bởi:%')
                                ->where(function($q4) {
                                    $q4->where('description', 'like', '%Cộng tiền vào quỹ tích lũy%')
                                       ->orWhere('description', 'like', '%Trừ tiền vào quỹ tích lũy%');
                                });
                         });
                  });
            })
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->get();

        // Lấy dữ liệu khuyến mãi từ PromotionalAccountTransaction
        $promotionalStats = \App\Models\PromotionalAccountTransaction::selectRaw('DATE(created_at) as date, "bonus" as type, SUM(amount) as total')
            ->whereNull('deleted_at')
            ->where('type', 'bonus')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Gộp dữ liệu
        $dailyStats = $accumulatedStats->concat($promotionalStats);

        return view('backend.accumulated-fund.reports', compact('stats', 'dailyStats', 'dateFrom', 'dateTo'));
    }

    /**
     * Xuất báo cáo Excel
     */
    public function exportReports(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        // Tính tổng nạp tiền từ khách hàng (loại trừ admin điều chỉnh)
        // Admin điều chỉnh có description chứa "Thực hiện bởi:" VÀ ("Cộng tiền vào quỹ tích lũy" HOẶC "Trừ tiền vào quỹ tích lũy")
        $totalDepositsQuery = AccumulatedFundTransaction::where('type', 'deposit')
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->whereNot(function($q) {
                // Loại trừ admin adjustment: description chứa "Thực hiện bởi:" VÀ ("Cộng tiền" HOẶC "Trừ tiền")
                $q->where('description', 'like', '%Thực hiện bởi:%')
                  ->where(function($q2) {
                      $q2->where('description', 'like', '%Cộng tiền vào quỹ tích lũy%')
                         ->orWhere('description', 'like', '%Trừ tiền vào quỹ tích lũy%');
                  });
            });

        $stats = [
            'total_deposits' => (clone $totalDepositsQuery)->sum('amount'),
            'total_payments' => AccumulatedFundTransaction::where('type', 'payment')
                ->where('status', 'completed')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_refunded' => AccumulatedFundTransaction::where('type', 'refund')
                ->where('status', 'completed')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->sum('amount'),
            'total_promotional_balance' => PromotionalAccount::whereNull('deleted_at')->sum('balance'),
            'completed_deposits' => (clone $totalDepositsQuery)->count(),
            'pending_deposits' => AccumulatedFundTransaction::where('type', 'deposit')
                ->where('status', 'pending')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count(),
        ];

        // Lấy dữ liệu chi tiết theo ngày
        // Loại trừ admin adjustments cho deposit, chỉ lấy completed transactions
        $accumulatedStats = AccumulatedFundTransaction::selectRaw('DATE(created_at) as date, type, SUM(amount) as total')
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->whereIn('type', ['deposit', 'payment', 'refund'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where(function($q) {
                $q->whereIn('type', ['payment', 'refund'])
                  ->orWhere(function($q2) {
                      $q2->where('type', 'deposit')
                         ->whereNot(function($q3) {
                             // Loại trừ admin adjustments
                             $q3->where('description', 'like', '%Thực hiện bởi:%')
                                ->where(function($q4) {
                                    $q4->where('description', 'like', '%Cộng tiền vào quỹ tích lũy%')
                                       ->orWhere('description', 'like', '%Trừ tiền vào quỹ tích lũy%');
                                });
                         });
                  });
            })
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->get();

        $promotionalStats = \App\Models\PromotionalAccountTransaction::selectRaw('DATE(created_at) as date, "bonus" as type, SUM(amount) as total')
            ->whereNull('deleted_at')
            ->where('type', 'bonus')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $filename = 'bao_cao_quy_tich_luy_' . date('Y-m-d_H-i-s') . '.xlsx';

        return response()->streamDownload(function() use ($stats, $accumulatedStats, $promotionalStats, $dateFrom, $dateTo) {
            $this->generateReportsExcel($stats, $accumulatedStats, $promotionalStats, $dateFrom, $dateTo);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Tạo file Excel báo cáo
     */
    private function generateReportsExcel($stats, $accumulatedStats, $promotionalStats, $dateFrom, $dateTo)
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
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">BÁO CÁO QUỸ TÍCH LŨY</Data></Cell></Row>' . "\n";
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Subtitle"><Data ss:Type="String">Từ ngày: ' . $startDateFormatted . ' - Đến ngày: ' . $endDateFormatted . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        // Thống kê
        echo '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">Chỉ tiêu</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Giá trị</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Tích lũy (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_deposits'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Thanh toán (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_payments'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Hoàn trả (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_refunded'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell><Data ss:Type="String">Khuyến mãi (VNĐ)</Data></Cell><Cell><Data ss:Type="Number">' . number_format($stats['total_promotional_balance'], 0, '.', '') . '</Data></Cell></Row>' . "\n";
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
        
        // Gộp dữ liệu
        $allStats = $accumulatedStats->concat($promotionalStats)->sortBy('date');
        
        // Group by date
        $groupedByDate = [];
        foreach ($allStats as $stat) {
            $date = $stat->date;
            if (!isset($groupedByDate[$date])) {
                $groupedByDate[$date] = [
                    'date' => $date,
                    'deposit' => 0,
                    'payment' => 0,
                    'refund' => 0,
                    'bonus' => 0,
                ];
            }
            $groupedByDate[$date][$stat->type] = $stat->total;
        }
        
        // Data rows
        foreach ($groupedByDate as $dateData) {
            if ($dateData['deposit'] > 0) {
                echo '<Row>' . "\n";
                echo '<Cell><Data ss:Type="String">' . date('d/m/Y', strtotime($dateData['date'])) . '</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="String">Tích lũy</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="Number">' . number_format($dateData['deposit'], 0, '.', '') . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            if ($dateData['payment'] > 0) {
                echo '<Row>' . "\n";
                echo '<Cell><Data ss:Type="String">' . date('d/m/Y', strtotime($dateData['date'])) . '</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="String">Thanh toán</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="Number">' . number_format($dateData['payment'], 0, '.', '') . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            if ($dateData['refund'] > 0) {
                echo '<Row>' . "\n";
                echo '<Cell><Data ss:Type="String">' . date('d/m/Y', strtotime($dateData['date'])) . '</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="String">Hoàn trả</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="Number">' . number_format($dateData['refund'], 0, '.', '') . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
            }
            if ($dateData['bonus'] > 0) {
                echo '<Row>' . "\n";
                echo '<Cell><Data ss:Type="String">' . date('d/m/Y', strtotime($dateData['date'])) . '</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="String">Khuyến mãi</Data></Cell>' . "\n";
                echo '<Cell><Data ss:Type="Number">' . number_format($dateData['bonus'], 0, '.', '') . '</Data></Cell>' . "\n";
                echo '</Row>' . "\n";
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
     * Phê duyệt giao dịch nạp tiền
     */
    public function approveDeposit(Request $request, $id)
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:500'
        ]);

        try {
            DB::beginTransaction();

            $transaction = AccumulatedFundTransaction::findOrFail($id);
            
            if ($transaction->type !== 'deposit') {
                throw new \Exception(__('messages.error.accumulated_fund_transaction_not_deposit'));
            }

            if ($transaction->status !== 'pending') {
                throw new \Exception(__('messages.error.accumulated_fund_transaction_not_pending'));
            }

            // Phê duyệt và cộng tiền vào accumulated fund (CHỈ số tiền nạp gốc)
            $result = $this->accumulatedFundService->approveDeposit(
                $id,
                Auth::id(),
                $request->admin_note
            );

            if (!$result['success']) {
                throw new \Exception($result['message']);
            }

            // Cộng bonus vào TK khuyến mãi bằng logic dùng chung
            $bonusResult = $this->accumulatedFundService->applyPromotionalBonusForDeposit(
                $transaction,
                $result['promotion_bonus'] ?? 0,
                Auth::id()
            );
            $promotionBonus = (float) ($bonusResult['promotion_bonus'] ?? 0);
            $autoBonus = (float) ($bonusResult['auto_bonus'] ?? 0);
            $totalPromotionalBonus = (float) ($bonusResult['total_bonus'] ?? 0);

            DB::commit();

            // Gửi mail thông báo nạp tiền thành công
            try {
                $customer = $transaction->customer;
                if ($customer && $customer->email) {
                    // Dùng promotionBonus đã tính từ applyPromotionalBonusForDeposit, không tính lại
                    $mailPromotionBonus = $promotionBonus;
                    
                    Mail::to($customer->email)->send(new AccumulatedFundDepositSuccessMail(
                        $transaction->fresh(), 
                        $customer,
                        $mailPromotionBonus
                    ));
                    
                    Log::info('Accumulated fund deposit success email sent', [
                        'transaction_id' => $transaction->id,
                        'customer_email' => $customer->email
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to send accumulated fund deposit success email: ' . $e->getMessage());
            }

            $bonusMessage = '';
            if ($totalPromotionalBonus > 0) {
                $parts = [];
                if ($promotionBonus > 0) {
                    $parts[] = __('messages.success.promotion_bonus_from_code', [
                        'amount' => number_format($promotionBonus),
                    ]);
                }
                if ($autoBonus > 0) {
                    $parts[] = __('messages.success.promotion_bonus_auto', [
                        'amount' => number_format($autoBonus),
                    ]);
                }
                $bonusMessage = __('messages.success.promotion_bonus_total', [
                    'parts' => implode(' + ', $parts),
                    'total' => number_format($totalPromotionalBonus),
                ]);
            }
            
            return redirect()->back()->with('success', __('messages.success.accumulated_fund_approved') . $bonusMessage);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Approve accumulated fund deposit failed: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => __('messages.error.occurred_with_detail', ['error' => $e->getMessage()])]);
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

        $result = $this->accumulatedFundService->rejectDeposit(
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
     * Hiển thị danh sách khuyến mãi
     */
    public function promotions()
    {
        $promotions = AccumulatedFundPromotion::query()
            ->leftJoin('accumulated_fund_promotion_language as afpl', function ($join) {
                $join->on('afpl.accumulated_fund_promotion_id', '=', 'accumulated_fund_promotions.id')
                    ->where('afpl.language_id', '=', $this->language);
            })
            ->select([
                'accumulated_fund_promotions.*',
                \DB::raw('COALESCE(afpl.name, accumulated_fund_promotions.name) as translated_name'),
                \DB::raw('COALESCE(afpl.description, accumulated_fund_promotions.description) as translated_description'),
            ])
            ->with(['creator', 'languages'])
            ->orderBy('accumulated_fund_promotions.created_at', 'desc')
            ->paginate(20);

        return view('backend.accumulated-fund.promotions', compact('promotions'));
    }

    /**
     * Hiển thị form tạo khuyến mãi
     */
    public function createPromotion()
    {
        return view('backend.accumulated-fund.create-promotion');
    }

    /**
     * Lưu khuyến mãi mới
     */
    public function storePromotion(Request $request)
    {
        $request->validate([
            'code' => 'required|string|unique:accumulated_fund_promotions,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:1',
            'min_amount' => 'required|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'max_usage' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean'
        ], [
            'code.required' => __('messages.validation.promotion_code_required'),
            'code.unique' => __('messages.validation.promotion_code_unique'),
            'name.required' => __('messages.validation.promotion_name_required'),
            'type.required' => __('messages.validation.promotion_type_required'),
            'value.required' => __('messages.validation.promotion_value_required'),
            'value.numeric' => __('messages.validation.promotion_value_numeric'),
            'value.min' => __('messages.validation.promotion_value_min'),
            'min_amount.required' => __('messages.validation.min_amount_required'),
            'min_amount.numeric' => __('messages.validation.min_amount_numeric'),
            'min_amount.min' => __('messages.validation.min_amount_min'),
            'max_discount.numeric' => __('messages.validation.max_discount_numeric'),
            'max_discount.min' => __('messages.validation.max_discount_min'),
            'max_usage.min' => __('messages.validation.max_usage_min'),
            'end_date.after' => __('messages.validation.end_date_after_start_date')
        ]);

        // Chuẩn hóa số liệu: chỉ lấy số nguyên
        $value = intval(str_replace(['.', ',', ' '], '', $request->value));
        $min_amount = intval(str_replace(['.', ',', ' '], '', $request->min_amount));
        $max_discount = $request->max_discount ? intval(str_replace(['.', ',', ' '], '', $request->max_discount)) : null;

        $promotion = AccumulatedFundPromotion::create([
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
        $this->syncPromotionLanguageData($promotion, $request);

        return redirect()->route('admin.accumulated-fund.promotions')
            ->with('success', __('messages.success.promotion_created'));
    }

    /**
     * Hiển thị form chỉnh sửa khuyến mãi
     */
    public function editPromotion($id)
    {
        $promotion = AccumulatedFundPromotion::query()
            ->leftJoin('accumulated_fund_promotion_language as afpl', function ($join) {
                $join->on('afpl.accumulated_fund_promotion_id', '=', 'accumulated_fund_promotions.id')
                    ->where('afpl.language_id', '=', $this->language);
            })
            ->select([
                'accumulated_fund_promotions.*',
                \DB::raw('COALESCE(afpl.name, accumulated_fund_promotions.name) as name'),
                \DB::raw('COALESCE(afpl.description, accumulated_fund_promotions.description) as description'),
            ])
            ->with('languages')
            ->where('accumulated_fund_promotions.id', $id)
            ->firstOrFail();
        return view('backend.accumulated-fund.edit-promotion', compact('promotion'));
    }

    /**
     * Cập nhật khuyến mãi
     */
    public function updatePromotion(Request $request, $id)
    {
        $promotion = AccumulatedFundPromotion::findOrFail($id);

        $request->validate([
            'code' => 'required|string|unique:accumulated_fund_promotions,code,' . $id,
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
        $this->syncPromotionLanguageData($promotion->fresh(), $request);

        return redirect()->route('admin.accumulated-fund.promotions')
            ->with('success', __('messages.success.promotion_updated'));
    }

    /**
     * Xóa khuyến mãi
     */
    public function deletePromotion($id)
    {
        $promotion = AccumulatedFundPromotion::findOrFail($id);
        $promotion->delete();

        return redirect()->route('admin.accumulated-fund.promotions')
            ->with('success', __('messages.success.promotion_deleted'));
    }

    /**
     * Điều chỉnh số dư quỹ tích lũy (cộng/trừ tiền)
     */
    public function adjustBalance(Request $request, $id)
    {
        $request->validate([
            'account_type' => 'required|in:accumulated_fund,promotional_account',
            'type' => 'required|in:add,subtract',
            'amount' => 'required|string', // Không validate numeric vì có thể chứa dấu chấm
            'reason' => 'required|string|max:500'
        ], [
            'account_type.required' => __('messages.validation.account_type_required'),
            'account_type.in' => __('messages.validation.account_type_invalid'),
            'type.required' => __('messages.validation.adjustment_type_required'),
            'type.in' => __('messages.validation.adjustment_type_invalid'),
            'amount.required' => __('messages.validation.amount_required'),
            'reason.required' => __('messages.validation.adjustment_reason_required'),
            'reason.max' => __('messages.validation.adjustment_reason_max')
        ]);

        try {
            $fund = AccumulatedFund::findOrFail($id);
            // Parse số tiền (loại bỏ dấu chấm phân cách nếu có)
            $amountStr = str_replace(['.', ','], '', $request->amount);
            $amount = (float)$amountStr;
            $type = $request->type;
            $accountType = $request->account_type;
            $reason = $request->reason;
            
            // Validate lại số tiền sau khi parse
            if (!is_numeric($amountStr) || $amount < 1000) {
                return redirect()->back()->withErrors(['error' => __('messages.validation.amount_min_token_deposit')]);
            }

            if ($accountType === 'accumulated_fund') {
                // Xử lý Quỹ tích lũy
                // LƯU Ý: Khi admin cộng tiền vào quỹ tích lũy, KHÔNG tự động cộng khuyến mãi
                // Logic tự động cộng khuyến mãi (5%) chỉ áp dụng khi duyệt nạp tiền từ khách hàng
                $result = $this->accumulatedFundService->adjustBalance(
                    $fund->customer_id,
                    $amount,
                    $type,
                    Auth::id(),
                    $reason
                );

                if ($result['success']) {
                    $message = $type === 'add' 
                        ? __('messages.success.adjust_balance_accumulated_add_amount', ['amount' => number_format($amount, 0, ',', '.')])
                        : __('messages.success.adjust_balance_accumulated_subtract_amount', ['amount' => number_format($amount, 0, ',', '.')]);
                    
                    return redirect()->back()->with('success', $message);
                } else {
                    return redirect()->back()->withErrors(['error' => $result['message']]);
                }
            } else {
                // Xử lý Tài khoản khuyến mãi
                $result = $this->promotionalAccountService->adjustBalance(
                    $fund->customer_id,
                    $amount,
                    $type,
                    Auth::id(),
                    $reason
                );

                if ($result['success']) {
                    $message = $type === 'add' 
                        ? __('messages.success.adjust_balance_promotional_add_amount', ['amount' => number_format($amount, 0, ',', '.')])
                        : __('messages.success.adjust_balance_promotional_subtract_amount', ['amount' => number_format($amount, 0, ',', '.')]);
                    
                    return redirect()->back()->with('success', $message);
                } else {
                    return redirect()->back()->withErrors(['error' => $result['message']]);
                }
            }

        } catch (\Exception $e) {
            Log::error('Adjust balance failed: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => __('messages.error.occurred_with_detail', ['error' => $e->getMessage()])]);
        }
    }

    private function syncPromotionLanguageData(AccumulatedFundPromotion $promotion, Request $request): void
    {
        $languageId = $this->language ?? 1;
        if (!$languageId) {
            return;
        }

        $name = $request->input('name');
        $description = $request->input('description');
        $payload = [
            'name' => $name,
            'description' => $description,
            'content' => null,
            'canonical' => Str::slug((string) $promotion->code),
            'meta_title' => $name,
            'meta_keyword' => $name,
            'meta_description' => $description,
            'url' => null,
        ];

        $existing = $promotion->languages()->where('language_id', $languageId)->exists();
        if ($existing) {
            $promotion->languages()->updateExistingPivot($languageId, $payload);
            return;
        }
        $promotion->languages()->attach($languageId, $payload);
    }
}
