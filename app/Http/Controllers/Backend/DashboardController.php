<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Interfaces\OrderServiceInterface as OrderService;
use App\Repositories\Interfaces\OrderRepositoryInterface as OrderRepository;
use App\Services\Interfaces\CustomerServiceInterface as CustomerService;
use App\Models\Customer;
use App\Models\CancelledBookingSlot;
use App\Support\BookingRevenueCalculator;

class DashboardController extends Controller
{


    protected $orderService;
    protected $customerService;
    protected $orderRepository;

    public function __construct(
        OrderService $orderService,
        CustomerService $customerService,
        OrderRepository $orderRepository,
    ){
        $this->orderService = $orderService;
        $this->orderRepository = $orderRepository;
        $this->customerService = $customerService;
    }

    public function index(){
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        $startDate = convertDateTime( now(), 'Y-m-d 00:00:00');
        $endDate = convertDateTime( now(), 'Y-m-d 23:59:59');
        $newOrders = $this->orderRepository->newOrder($startDate, $endDate);
        
        // Booking statistics
        $bookingStatistic = $this->getBookingStatistic();
        $newBookings = $this->getNewBookings($startDate, $endDate);
        
        // Thêm revenue chart với orders và bookings riêng biệt
        $year = now()->year;
        $revenueChartData = $this->getRevenueChartDataWithBooking($year);
        $orderStatistic['revenueChart'] = $revenueChartData;
        
        // ✅ Optimized: Oligo statistics - Single query instead of 6 queries
        $oligoStatsQuery = \App\Models\OligoSequence::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = "processing" THEN 1 ELSE 0 END) as processing,
            SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN oligo_type = "PremiumOligo.01" THEN 1 ELSE 0 END) as premium_01,
            SUM(CASE WHEN oligo_type = "PremiumOligo.02" THEN 1 ELSE 0 END) as premium_02
        ')->first();
        
        $oligoStats = [
            'total' => $oligoStatsQuery->total ?? 0,
            'pending' => $oligoStatsQuery->pending ?? 0,
            'processing' => $oligoStatsQuery->processing ?? 0,
            'completed' => $oligoStatsQuery->completed ?? 0,
            'premium_01' => $oligoStatsQuery->premium_01 ?? 0,
            'premium_02' => $oligoStatsQuery->premium_02 ?? 0,
        ];
        
        $config = $this->config();
        $template = 'backend.dashboard.home.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'newOrders',
            'bookingStatistic',
            'newBookings',
            'oligoStats'
        ));
    }

    public function exportDashboard(){
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        $year = now()->year;
        $currentMonth = now()->month;
        $currentYear = now()->year;
        
        // Lấy dữ liệu chi tiết từng nguồn thu
        // Tính doanh thu từ orders (sản phẩm) - tính cả orders đã thanh toán, công nợ, quỹ tích lũy, TK khuyến mãi
        // Và cả đơn hàng được admin tạo thủ công (có manual_created_by trong notes)
        $orderRevenue = \Illuminate\Support\Facades\DB::table('orders')
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->where(function($query) {
                $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        $q->where('orders.payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('orders.payment', '!=', 'internal') // Loại trừ thanh toán nội bộ
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->sum(\Illuminate\Support\Facades\DB::raw('order_product.price * order_product.qty'));
        
        // ✅ Cộng VAT amount vào orderRevenue (cho đơn hàng cũ có vat_amount > 0)
        $totalVatAmount = \Illuminate\Support\Facades\DB::table('orders')
            ->where(function($query) {
                $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        $q->where('payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('payment', '!=', 'internal') // Loại trừ thanh toán nội bộ
            ->where('confirm', '!=', 'cancle')
            ->whereNull('deleted_at')
            ->sum('vat_amount');
        
        $orderRevenue = $orderRevenue + $totalVatAmount;
        
        $bookingRevenue = $this->orderRepository->getBookingRevenue();
        $depositRevenue = $this->orderRepository->getDepositRevenue();
        $accumulatedFundRevenue = $this->orderRepository->getAccumulatedFundRevenue();
        $tokenBonusRevenue = $this->orderRepository->getTokenBonusRevenue();
        $promotionalAccountRevenue = $this->orderRepository->getPromotionalAccountRevenue();
        
        // Lấy biểu đồ doanh thu
        $revenueByYear = $this->orderRepository->revenueByYear($year);
        $revenue7Day = $this->orderRepository->revenue7Day();
        $revenueCurrentMonth = $this->orderRepository->revenueCurrentMonth($currentMonth, $currentYear);
        
        $filename = 'bao_cao_tong_hop_dashboard_' . date('Y-m-d_H-i-s') . '.xlsx';
        
        // Tạo file Excel XLSX thực sự (ZIP archive)
        if (!class_exists('ZipArchive')) {
            return back()->with('error', 'ZipArchive extension is not installed');
        }
        
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        if ($tempFile === false) {
            return back()->with('error', 'Cannot create temporary file');
        }
        
        $zip = new \ZipArchive();
        if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            @unlink($tempFile);
            return back()->with('error', 'Cannot create Excel file');
        }
        
        try {
            $this->generateDashboardXlsx($zip, $orderStatistic, $customerStatistic, $orderRevenue, $bookingRevenue, $depositRevenue, $accumulatedFundRevenue, $tokenBonusRevenue, $promotionalAccountRevenue, $revenueByYear, $revenue7Day, $revenueCurrentMonth, $year, $currentMonth, $currentYear);
            $zip->close();
            
            return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            if ($zip->numFiles > 0) {
                @$zip->close();
            }
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            \Log::error('Export dashboard failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Xuất Excel toàn bộ thông tin khách hàng
     */
    public function exportCustomers()
    {
        $customers = Customer::with(['customer_catalogues', 'sources'])
            ->orderBy('id')
            ->get();

        $filename = 'danh_sach_khach_hang_' . date('Y-m-d_H-i-s') . '.xlsx';

        if (!class_exists('ZipArchive')) {
            return back()->with('error', 'ZipArchive extension is not installed');
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'excel_customers_');
        if ($tempFile === false) {
            return back()->with('error', 'Cannot create temporary file');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            return back()->with('error', 'Cannot create Excel file');
        }

        try {
            $this->generateCustomersXlsx($zip, $customers);
            $zip->close();

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            if ($zip->numFiles > 0) {
                @$zip->close();
            }
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            \Log::error('Export customers failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', __('messages.error.occurred_with_detail', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Tạo file XLSX danh sách khách hàng (1 sheet)
     */
    private function generateCustomersXlsx($zip, $customers)
    {
        $sheetCustomers = $this->tExcel('dashboard.sheet_customers', 'Khach hang');
        $titleCustomers = $this->tExcel('dashboard.title_customer_list', 'DANH SACH KHACH HANG');
        $exportedAtLabel = $this->tExcel('dashboard.exported_at', 'Ngay xuat');

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets><sheet name="' . htmlspecialchars($sheetCustomers, ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<fonts count="3">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
        $styles .= '<font><b/><sz val="14"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
        $styles .= '</fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="solid"><fgColor rgb="CCCCCC"/></patternFill></fill></fills>';
        $styles .= '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>';
        $styles .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
        $styles .= '<cellXfs count="4">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
        $styles .= '<xf numFmtId="0" fontId="1" fillId="1" borderId="0" xfId="0" applyFont="1" applyFill="1"/>';
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center"/></xf>';
        $styles .= '<xf numFmtId="14" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>';
        $styles .= '</cellXfs></styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        $headers = [
            $this->tExcel('common.no', 'STT'), 'ID', $this->tExcel('dashboard.customer_code', 'Ma KH'),
            $this->tExcel('common.name', 'Ten'), 'Email', $this->tExcel('common.phone', 'So dien thoai'),
            $this->tExcel('common.address', 'Dia chi'), $this->tExcel('dashboard.birthday', 'Ngay sinh'),
            $this->tExcel('common.company', 'Cong ty'), $this->tExcel('common.tax_id', 'Ma so thue'),
            $this->tExcel('dashboard.invoice_address', 'Dia chi xuat HD'), $this->tExcel('dashboard.customer_type', 'Loai KH'),
            $this->tExcel('dashboard.customer_group', 'Nhom KH'), $this->tExcel('dashboard.source', 'Nguon'),
            $this->tExcel('common.status', 'Trang thai'), $this->tExcel('common.created_at', 'Ngay tao')
        ];

        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet .= '<cols>';
        foreach (range('A', 'P') as $c) {
            $w = ($c === 'A' || $c === 'B') ? 10 : (in_array($c, ['D', 'G', 'K']) ? 35 : 22);
            $worksheet .= '<col min="' . (ord($c) - 64) . '" max="' . (ord($c) - 64) . '" width="' . $w . '" customWidth="1"/>';
        }
        $worksheet .= '</cols><sheetData>';

        $rowIndex = 0;
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($titleCustomers, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '</row>';
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($exportedAtLabel, ENT_XML1, 'UTF-8') . ': ' . date('d/m/Y H:i') . '</t></is></c>';
        $worksheet .= '</row>';
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        foreach ($headers as $i => $h) {
            $cell = chr(65 + $i) . $rowIndex;
            $worksheet .= '<c r="' . $cell . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        $worksheet .= '</row>';

        $customerTypeLabels = [
            'personal' => $this->tExcel('dashboard.customer_type_personal', 'Ca nhan'),
            'company' => $this->tExcel('dashboard.customer_type_company', 'Cong ty'),
            'university' => $this->tExcel('dashboard.customer_type_university', 'Truong dai hoc'),
            'research_institute' => $this->tExcel('dashboard.customer_type_research_institute', 'Vien nghien cuu'),
        ];

        foreach ($customers as $stt => $c) {
            $rowIndex++;
            $publishText = (isset($c->publish) && (int)$c->publish === 2)
                ? $this->tExcel('common.status_active', 'Kich hoat')
                : $this->tExcel('common.status_inactive', 'Tat');
            $createdAt = $c->created_at ? $c->created_at->format('d/m/Y H:i') : '';
            $birthday = $c->birthday ? (\Carbon\Carbon::parse($c->birthday)->format('d/m/Y')) : '';
            $catalogueName = $c->customer_catalogues ? $c->customer_catalogues->name : '';
            $sourceName = $c->sources ? $c->sources->name : '';
            $customerTypeRaw = $c->customer_type ?? 'personal';
            $customerTypeLabel = $customerTypeLabels[$customerTypeRaw] ?? $customerTypeRaw;

            $row = [
                (string)($stt + 1),
                (string)$c->id,
                (string)($c->code ?? ''),
                (string)($c->name ?? ''),
                (string)($c->email ?? ''),
                (string)($c->phone ?? ''),
                (string)($c->address ?? ''),
                $birthday,
                (string)($c->vat_company ?? ''),
                (string)($c->tax_id ?? ''),
                (string)($c->tax_address ?? ''),
                $customerTypeLabel,
                $catalogueName,
                $sourceName,
                $publishText,
                $createdAt,
            ];
            $worksheet .= '<row r="' . $rowIndex . '">';
            foreach ($row as $i => $val) {
                $cell = chr(65 + $i) . $rowIndex;
                $isNum = ($i === 0 || $i === 1) && is_numeric($val);
                if ($isNum) {
                    $worksheet .= '<c r="' . $cell . '" s="0"><v>' . (int)$val . '</v></c>';
                } elseif (in_array($i, [7, 15]) && preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}/', $val)) {
                    $worksheet .= '<c r="' . $cell . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($val, ENT_XML1, 'UTF-8') . '</t></is></c>';
                } else {
                    $worksheet .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . htmlspecialchars($val, ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
            }
            $worksheet .= '</row>';
        }

        $worksheet .= '</sheetData>';
        $worksheet .= '<mergeCells><mergeCell ref="A1:P1"/></mergeCells>';
        $worksheet .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    }
    
    /**
     * Tạo file XLSX thực sự cho dashboard report
     */
    private function generateDashboardXlsx($zip, $orderStatistic, $customerStatistic, $orderRevenue, $bookingRevenue, $depositRevenue, $accumulatedFundRevenue, $tokenBonusRevenue, $promotionalAccountRevenue, $revenueByYear, $revenue7Day, $revenueCurrentMonth, $year, $currentMonth, $currentYear)
    {
        $t = fn (string $k, string $f = '') => $this->tExcel($k, $f);
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet4.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
        $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>';
        $workbookRels .= '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet4.xml"/>';
        $workbookRels .= '<Relationship Id="rId5" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($t('dashboard.sheet_overview', 'Tong quan'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '<sheet name="' . htmlspecialchars($t('dashboard.sheet_yearly_revenue', 'Doanh thu nam') . ' ' . $year, ENT_XML1, 'UTF-8') . '" sheetId="2" r:id="rId2"/>';
        $workbook .= '<sheet name="' . htmlspecialchars($t('dashboard.sheet_last_7_days', '7 ngay gan nhat'), ENT_XML1, 'UTF-8') . '" sheetId="3" r:id="rId3"/>';
        $workbook .= '<sheet name="' . htmlspecialchars($t('dashboard.sheet_month', 'Thang') . ' ' . $currentMonth, ENT_XML1, 'UTF-8') . '" sheetId="4" r:id="rId4"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<fonts count="4">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold
        $styles .= '<font><b/><sz val="16"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title
        $styles .= '<font><b/><sz val="12"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 3: Subtitle
        $styles .= '</fonts>';
        $styles .= '<fills count="2">';
        $styles .= '<fill><patternFill patternType="none"/></fill>';
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="CCCCCC"/></patternFill></fill>'; // Gray
        $styles .= '</fills>';
        $styles .= '<borders count="1">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
        $styles .= '</borders>';
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        $styles .= '<cellXfs count="5">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center"/></xf>'; // 3: Subtitle
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'; // 4: Number (#,##0)
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Tạo xl/worksheets/sheet1.xml
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet .= '<cols>';
        $worksheet .= '<col min="1" max="1" width="35" customWidth="1"/>';
        $worksheet .= '<col min="2" max="2" width="30" customWidth="1"/>';
        $worksheet .= '</cols>';
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.title_dashboard_report', 'Bao cao tong hop dashboard'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Subtitle
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.exported_at', 'Ngay xuat'), ENT_XML1, 'UTF-8') . ': ' . date('d/m/Y H:i:s') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/></row>';
        
        // Section: THỐNG KÊ TỔNG QUAN
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.section_overview_stats', 'Thong ke tong quan'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/></row>';
        
        // Data rows
        $dataRows = [
            [$t('dashboard.orders_this_month', 'Don hang trong thang'), $orderStatistic['orderCurrentMonth'], true],
            [$t('dashboard.total_orders', 'Tong so don hang'), $orderStatistic['totalOrders'], true],
            [$t('dashboard.cancelled_orders', 'So don huy'), $orderStatistic['cancleOrders'], true],
            [$t('dashboard.total_revenue', 'Tong doanh thu'), $orderStatistic['revenue'], true],
            [$t('dashboard.total_customers', 'Tong so khach hang'), $customerStatistic['totalCustomers'] ?? 0, true],
        ];
        
        foreach ($dataRows as $rowData) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($rowData[0], ENT_XML1, 'UTF-8') . '</t></is></c>';
            // Sử dụng giá trị số thô, Excel sẽ format theo style s="4" (#,##0)
            $value = $rowData[2] ? round((float)$rowData[1]) : $rowData[1];
            $worksheet .= '<c r="B' . $rowIndex . '" s="4"><v>' . $value . '</v></c>';
            $worksheet .= '</row>';
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/></row>';
        
        // Section: CHI TIẾT DOANH THU THEO NGUỒN
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.section_revenue_by_source', 'Chi tiet doanh thu theo nguon'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/></row>';
        
        // Header
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.revenue_source', 'Nguon thu'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.revenue_vnd', 'Doanh thu (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '</row>';
        
        // Revenue rows
        $revenueRows = [
            [$t('dashboard.revenue_orders', 'Orders (San pham)'), $orderRevenue],
            [$t('dashboard.revenue_bookings', 'Booking (Dat lich)'), $bookingRevenue],
            [$t('dashboard.revenue_deposit', 'Nap VND'), $depositRevenue],
            [$t('dashboard.revenue_bonus_token', 'Bonus Token'), $tokenBonusRevenue],
            [$t('dashboard.revenue_accumulated_fund', 'Nap quy tich luy'), $accumulatedFundRevenue],
            [$t('dashboard.revenue_promotional', 'Tai khoan khuyen mai'), $promotionalAccountRevenue],
        ];
        
        foreach ($revenueRows as $rowData) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars($rowData[0], ENT_XML1, 'UTF-8') . '</t></is></c>';
            // Sử dụng giá trị số thô, Excel sẽ format theo style s="4" (#,##0)
            $worksheet .= '<c r="B' . $rowIndex . '" s="4"><v>' . round((float)$rowData[1]) . '</v></c>';
            $worksheet .= '</row>';
        }
        
        // Total
        $totalRevenue = $orderRevenue + $bookingRevenue + $depositRevenue + $tokenBonusRevenue + $accumulatedFundRevenue + $promotionalAccountRevenue;
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('common.total', 'Tong cong'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        // Sử dụng giá trị số thô, Excel sẽ format theo style s="1" (bold)
        $worksheet .= '<c r="B' . $rowIndex . '" s="1"><v>' . round((float)$totalRevenue) . '</v></c>';
        $worksheet .= '</row>';
        
        $worksheet .= '</sheetData>';
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A1:B1"/>'; // Title
        $worksheet .= '<mergeCell ref="A2:B2"/>'; // Subtitle
        $worksheet .= '<mergeCell ref="A4:B4"/>'; // Section header 1
        $worksheet .= '<mergeCell ref="A12:B12"/>'; // Section header 2
        $worksheet .= '</mergeCells>';
        $worksheet .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
        
        // Sheet 2: Doanh thu theo năm
        $worksheet2 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet2 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet2 .= '<cols>';
        $worksheet2 .= '<col min="1" max="1" width="30" customWidth="1"/>';
        $worksheet2 .= '<col min="2" max="2" width="30" customWidth="1"/>';
        $worksheet2 .= '</cols>';
        $worksheet2 .= '<sheetData>';
        
        $rowIndex2 = 0;
        
        // Title
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.title_revenue_by_month_year', 'Doanh thu theo thang nam') . ' ' . $year, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '"/>';
        $worksheet2 .= '</row>';
        
        // Empty row
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '"><c r="A' . $rowIndex2 . '"/><c r="B' . $rowIndex2 . '"/></row>';
        
        // Header
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('common.month', 'Thang'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.revenue_vnd', 'Doanh thu (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '</row>';
        
        // Data rows
        foreach($revenueByYear as $data){
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '">';
            $worksheet2 .= '<c r="A' . $rowIndex2 . '" t="inlineStr"><is><t>' . htmlspecialchars($t('common.month', 'Thang'), ENT_XML1, 'UTF-8') . ' ' . $data->month . '</t></is></c>';
            // Sử dụng giá trị số thô, Excel sẽ format theo style s="4" (#,##0)
            $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="4"><v>' . round((float)$data->monthly_revenue) . '</v></c>';
            $worksheet2 .= '</row>';
        }
        
        $worksheet2 .= '</sheetData>';
        $worksheet2 .= '<mergeCells>';
        $worksheet2 .= '<mergeCell ref="A1:B1"/>'; // Title
        $worksheet2 .= '</mergeCells>';
        $worksheet2 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet2.xml', $worksheet2);
        
        // Sheet 3: Doanh thu 7 ngày gần nhất
        $worksheet3 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet3 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet3 .= '<cols>';
        $worksheet3 .= '<col min="1" max="1" width="30" customWidth="1"/>';
        $worksheet3 .= '<col min="2" max="2" width="30" customWidth="1"/>';
        $worksheet3 .= '</cols>';
        $worksheet3 .= '<sheetData>';
        
        $rowIndex3 = 0;
        
        // Title
        $rowIndex3++;
        $worksheet3 .= '<row r="' . $rowIndex3 . '">';
        $worksheet3 .= '<c r="A' . $rowIndex3 . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.title_last_7_days_revenue', 'Doanh thu 7 ngay gan nhat'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet3 .= '<c r="B' . $rowIndex3 . '"/>';
        $worksheet3 .= '</row>';
        
        // Empty row
        $rowIndex3++;
        $worksheet3 .= '<row r="' . $rowIndex3 . '"><c r="A' . $rowIndex3 . '"/><c r="B' . $rowIndex3 . '"/></row>';
        
        // Header
        $rowIndex3++;
        $worksheet3 .= '<row r="' . $rowIndex3 . '">';
        $worksheet3 .= '<c r="A' . $rowIndex3 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('common.date', 'Ngay'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet3 .= '<c r="B' . $rowIndex3 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.revenue_vnd', 'Doanh thu (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet3 .= '</row>';
        
        // Data rows
        foreach($revenue7Day as $data){
            $rowIndex3++;
            $worksheet3 .= '<row r="' . $rowIndex3 . '">';
            $worksheet3 .= '<c r="A' . $rowIndex3 . '" t="inlineStr"><is><t>' . date('d/m/Y', strtotime($data->date)) . '</t></is></c>';
            // Sử dụng giá trị số thô, Excel sẽ format theo style s="4" (#,##0)
            $worksheet3 .= '<c r="B' . $rowIndex3 . '" s="4"><v>' . round((float)$data->daily_revenue) . '</v></c>';
            $worksheet3 .= '</row>';
        }
        
        $worksheet3 .= '</sheetData>';
        $worksheet3 .= '<mergeCells>';
        $worksheet3 .= '<mergeCell ref="A1:B1"/>'; // Title
        $worksheet3 .= '</mergeCells>';
        $worksheet3 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet3.xml', $worksheet3);
        
        // Sheet 4: Doanh thu tháng hiện tại
        $worksheet4 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet4 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet4 .= '<cols>';
        $worksheet4 .= '<col min="1" max="1" width="30" customWidth="1"/>';
        $worksheet4 .= '<col min="2" max="2" width="30" customWidth="1"/>';
        $worksheet4 .= '</cols>';
        $worksheet4 .= '<sheetData>';
        
        $rowIndex4 = 0;
        
        // Title
        $rowIndex4++;
        $worksheet4 .= '<row r="' . $rowIndex4 . '">';
        $worksheet4 .= '<c r="A' . $rowIndex4 . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.title_month_revenue', 'Doanh thu') . ' ' . $currentMonth . '/' . $currentYear, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet4 .= '<c r="B' . $rowIndex4 . '"/>';
        $worksheet4 .= '</row>';
        
        // Empty row
        $rowIndex4++;
        $worksheet4 .= '<row r="' . $rowIndex4 . '"><c r="A' . $rowIndex4 . '"/><c r="B' . $rowIndex4 . '"/></row>';
        
        // Header
        $rowIndex4++;
        $worksheet4 .= '<row r="' . $rowIndex4 . '">';
        $worksheet4 .= '<c r="A' . $rowIndex4 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('common.date', 'Ngay'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet4 .= '<c r="B' . $rowIndex4 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($t('dashboard.revenue_vnd', 'Doanh thu (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet4 .= '</row>';
        
        // Data rows
        foreach($revenueCurrentMonth as $data){
            $rowIndex4++;
            $worksheet4 .= '<row r="' . $rowIndex4 . '">';
            $worksheet4 .= '<c r="A' . $rowIndex4 . '" t="inlineStr"><is><t>' . htmlspecialchars($t('common.day', 'Ngay'), ENT_XML1, 'UTF-8') . ' ' . $data['day'] . '</t></is></c>';
            // Sử dụng giá trị số thô, Excel sẽ format theo style s="4" (#,##0)
            $worksheet4 .= '<c r="B' . $rowIndex4 . '" s="4"><v>' . round((float)$data['daily_revenue']) . '</v></c>';
            $worksheet4 .= '</row>';
        }
        
        $worksheet4 .= '</sheetData>';
        $worksheet4 .= '<mergeCells>';
        $worksheet4 .= '<mergeCell ref="A1:B1"/>'; // Title
        $worksheet4 .= '</mergeCells>';
        $worksheet4 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet4.xml', $worksheet4);
    }

    private function generateDashboardExcel($orderStatistic, $customerStatistic, $orderRevenue, $bookingRevenue, $depositRevenue, $accumulatedFundRevenue, $tokenBonusRevenue, $promotionalAccountRevenue, $revenueByYear, $revenue7Day, $revenueCurrentMonth, $year, $currentMonth, $currentYear){
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Styles
        echo '<Styles>' . "\n";
        echo '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="16"/><Alignment ss:Horizontal="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Subtitle"><Font ss:Bold="1" ss:Size="12"/><Alignment ss:Horizontal="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#CCCCCC" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Label"><Font ss:Bold="1"/></Style>' . "\n";
        echo '<Style ss:ID="Number"><NumberFormat ss:Format="#,##0"/></Style>' . "\n";
        echo '</Styles>' . "\n";
        
        // Sheet 1: Tổng quan
        echo '<Worksheet ss:Name="Tổng quan">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="250"/><Column ss:Width="200"/>' . "\n";
        
        // Title
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">BÁO CÁO TỔNG HỢP DASHBOARD</Data></Cell></Row>' . "\n";
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Subtitle"><Data ss:Type="String">Ngày xuất: ' . date('d/m/Y H:i:s') . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        // Thống kê tổng quan
        echo '<Row><Cell ss:StyleID="Subtitle" ss:MergeAcross="1"><Data ss:Type="String">THỐNG KÊ TỔNG QUAN</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Đơn hàng trong tháng</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $orderStatistic['orderCurrentMonth'] . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Tổng số đơn hàng</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $orderStatistic['totalOrders'] . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Số đơn hủy</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $orderStatistic['cancleOrders'] . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Tổng doanh thu</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($orderStatistic['revenue'], 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">Tổng số khách hàng</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . ($customerStatistic['totalCustomers'] ?? 0) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row></Row>' . "\n";
        
        // Chi tiết doanh thu theo nguồn
        echo '<Row><Cell ss:StyleID="Subtitle" ss:MergeAcross="1"><Data ss:Type="String">CHI TIẾT DOANH THU THEO NGUỒN</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Nguồn thu</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Doanh thu (VNĐ)</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell><Data ss:Type="String">Orders (Sản phẩm)</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($orderRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell><Data ss:Type="String">Booking (Đặt lịch)</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($bookingRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell><Data ss:Type="String">Nạp VNĐ</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($depositRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell><Data ss:Type="String">Bonus Token</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($tokenBonusRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell><Data ss:Type="String">Nạp quỹ tích lũy</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($accumulatedFundRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell><Data ss:Type="String">Tài khoản khuyến mãi</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($promotionalAccountRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Tính tổng doanh thu từ tất cả các nguồn
        $totalRevenue = $orderRevenue + $bookingRevenue + $depositRevenue + $tokenBonusRevenue + $accumulatedFundRevenue + $promotionalAccountRevenue;
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="String">TỔNG CỘNG</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Label"><Data ss:Type="Number">' . number_format($totalRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        // Sheet 2: Doanh thu theo năm
        echo '<Worksheet ss:Name="Doanh thu năm ' . $year . '">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="150"/><Column ss:Width="200"/>' . "\n";
        
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">DOANH THU THEO THÁNG NĂM ' . $year . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Tháng</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Doanh thu (VNĐ)</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        foreach($revenueByYear as $data){
            echo '<Row>' . "\n";
            echo '<Cell><Data ss:Type="String">Tháng ' . $data->month . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($data->monthly_revenue, 0, '.', '') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        // Sheet 3: Doanh thu 7 ngày gần nhất
        echo '<Worksheet ss:Name="7 ngày gần nhất">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="150"/><Column ss:Width="200"/>' . "\n";
        
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">DOANH THU 7 NGÀY GẦN NHẤT</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Ngày</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Doanh thu (VNĐ)</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        foreach($revenue7Day as $data){
            echo '<Row>' . "\n";
            echo '<Cell><Data ss:Type="String">' . date('d/m/Y', strtotime($data->date)) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($data->daily_revenue, 0, '.', '') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        // Sheet 4: Doanh thu tháng hiện tại
        $monthName = ['', 'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'];
        echo '<Worksheet ss:Name="Tháng ' . $currentMonth . '">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="150"/><Column ss:Width="200"/>' . "\n";
        
        echo '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">DOANH THU ' . strtoupper($monthName[$currentMonth]) . ' ' . $currentYear . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Ngày</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Doanh thu (VNĐ)</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        foreach($revenueCurrentMonth as $data){
            echo '<Row>' . "\n";
            echo '<Cell><Data ss:Type="String">Ngày ' . $data['day'] . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . number_format($data['daily_revenue'], 0, '.', '') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        echo '</Workbook>';
    }

    public function bookingDashboard(){
        // Booking statistics
        $bookingStatistic = $this->getBookingStatistic();
        $startDate = convertDateTime( now(), 'Y-m-d 00:00:00');
        $endDate = convertDateTime( now(), 'Y-m-d 23:59:59');
        $newBookings = $this->getNewBookings($startDate, $endDate);
        
        // Thêm revenueChart vào bookingStatistic
        $year = now()->year;
        $bookingStatistic['revenueChart'] = convertRevenueChartData($this->getBookingRevenueByYear($year));
        
        $config = $this->bookingConfig();
        $template = 'backend.dashboard.booking.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'bookingStatistic',
            'newBookings'
        ));
    }

    private function getBookingStatistic(){
        $countDistinctBookings = function ($query) {
            $bookingKeyExpr = "COALESCE(CAST(booking_group AS CHAR), CONCAT('individual_', id))";
            return (int) (clone $query)
                ->selectRaw("COUNT(DISTINCT {$bookingKeyExpr}) as cnt")
                ->value('cnt');
        };

        $currentMonth = now()->month;
        $currentYear = now()->year;
        $lastMonthDate = now()->subMonth();
        $lastMonth = $lastMonthDate->month;
        $lastMonthYear = $lastMonthDate->year;
        
        // Tổng số booking trong tháng hiện tại (active + cancelled được tạo trong tháng)
        $bookingCurrentMonthActive = $countDistinctBookings(\App\Models\BookingSlot::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereNull('deleted_at'));
        $bookingCurrentMonthCancelled = (int) CancelledBookingSlot::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereNull('deleted_at')
            ->selectRaw("COUNT(DISTINCT COALESCE(CAST(booking_group AS CHAR), CONCAT('individual_', id))) as cnt")
            ->value('cnt');
        $bookingCurrentMonth = $bookingCurrentMonthActive + $bookingCurrentMonthCancelled;
        
        // Tổng số booking tháng trước
        $bookingLastMonthActive = $countDistinctBookings(\App\Models\BookingSlot::whereYear('created_at', $lastMonthYear)
            ->whereMonth('created_at', $lastMonth)
            ->whereNull('deleted_at'));
        $bookingLastMonthCancelled = (int) CancelledBookingSlot::whereYear('created_at', $lastMonthYear)
            ->whereMonth('created_at', $lastMonth)
            ->whereNull('deleted_at')
            ->selectRaw("COUNT(DISTINCT COALESCE(CAST(booking_group AS CHAR), CONCAT('individual_', id))) as cnt")
            ->value('cnt');
        $bookingLastMonth = $bookingLastMonthActive + $bookingLastMonthCancelled;
        
        // Tính tăng trưởng
        $grow = 0;
        if ($bookingLastMonth > 0) {
            $grow = (($bookingCurrentMonth - $bookingLastMonth) / $bookingLastMonth) * 100;
        } elseif ($bookingCurrentMonth > 0) {
            $grow = 100;
        }
        
        // Tổng số booking (active từ BookingSlot)
        $activeBookings = $countDistinctBookings(\App\Models\BookingSlot::whereNull('deleted_at'));
        
        // Số booking bị hủy - lấy từ CancelledBookingSlot (khi hủy, dữ liệu được copy sang bảng này)
        $cancelledBookings = (int) CancelledBookingSlot::whereNull('deleted_at')
            ->selectRaw("COUNT(DISTINCT COALESCE(CAST(booking_group AS CHAR), CONCAT('individual_', id))) as cnt")
            ->value('cnt');
        
        // Tổng = active + cancelled
        $totalBookings = $activeBookings + $cancelledBookings;
        $cancelledPercent = $totalBookings > 0 ? round($cancelledBookings / $totalBookings * 100, 1) : 0;
        
        // Tổng số booking theo trạng thái
        $pendingBookings = $countDistinctBookings(\App\Models\BookingSlot::where('status', 'pending')
            ->whereNull('deleted_at'));
        
        $confirmedBookings = $countDistinctBookings(\App\Models\BookingSlot::where('status', 'confirmed')
            ->whereNull('deleted_at'));
        
        $paidBookings = $countDistinctBookings(\App\Models\BookingSlot::where('status', 'paid')
            ->whereNull('deleted_at'));
        
        // Tổng doanh thu từ booking (lấy trực tiếp từ booking_slots + booking_chemical_supply)
        // Đồng bộ cách tính với màn "Quản lý lịch đặt booking slots"
        $totalRevenue = $this->calculateBookingRevenueFromSlots();
        
        // Tổng số khách hàng đã đặt lịch (đếm email duy nhất từ cả active và cancelled)
        $activeEmails = \App\Models\BookingSlot::whereNull('deleted_at')->distinct()->pluck('email')->filter();
        $cancelledEmails = CancelledBookingSlot::whereNull('deleted_at')->distinct()->pluck('email')->filter();
        $totalCustomers = $activeEmails->merge($cancelledEmails)->unique()->filter()->count();
        
        return [
            'bookingCurrentMonth' => $bookingCurrentMonth,
            'totalBookings' => $totalBookings,
            'cancelledBookings' => $cancelledBookings,
            'cancelledPercent' => $cancelledPercent,
            'pendingBookings' => $pendingBookings,
            'confirmedBookings' => $confirmedBookings,
            'paidBookings' => $paidBookings,
            'totalRevenue' => $totalRevenue,
            'totalCustomers' => $totalCustomers,
            'grow' => $grow,
        ];
    }
    
    private function getNewBookings($startDate, $endDate){
        return \App\Models\BookingSlot::with(['device', 'device.lab', 'lab', 'timeSlot'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('booking_group')
            ->map(function($group) {
                return $group->first();
            })
            ->sortByDesc(function($booking) {
                return $booking->created_at;
            })
            ->take(10)
            ->values();
    }

    private function getRevenueChartDataWithBooking($year){
        // Doanh thu từ orders theo tháng
        $orderRevenue = DB::table('orders')
            ->select(
                DB::raw('MONTH(orders.created_at) as month'),
                DB::raw('SUM(order_product.price * order_product.qty) as monthly_revenue')
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->where(function($query) {
                $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        $q->where('orders.payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('orders.payment', '!=', 'internal') // Loại trừ thanh toán nội bộ
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->whereYear('orders.created_at', '=', $year)
            ->groupBy('month')
            ->get()->keyBy('month');
        
        // ✅ Tính VAT amount theo tháng và cộng vào monthly_revenue
        $vatAmountsByMonth = DB::table('orders')
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(vat_amount) as total_vat')
            )
            ->where(function($query) {
                $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        $q->where('payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('payment', '!=', 'internal') // Loại trừ thanh toán nội bộ
            ->where('confirm', '!=', 'cancle')
            ->whereNull('deleted_at')
            ->whereYear('created_at', '=', $year)
            ->groupBy('month')
            ->pluck('total_vat', 'month')
            ->toArray();
        
        // Cộng VAT vào monthly_revenue
        $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByMonth) {
            $month = $item->month;
            $vatAmount = (float)($vatAmountsByMonth[$month] ?? 0);
            $item->monthly_revenue = (float)$item->monthly_revenue + $vatAmount;
            return $item;
        });

        // Doanh thu từ booking theo tháng (đồng bộ công thức booking_slots)
        $bookingRevenues = $this->getPaidBookingGroupRevenues(
            \Carbon\Carbon::create($year, 1, 1)->format('Y-m-d'),
            \Carbon\Carbon::create($year, 12, 31)->format('Y-m-d')
        );

        // Tạo dữ liệu cho 12 tháng
        $labels = [];
        $orderData = [];
        $bookingData = [];
        
        for($month = 1; $month <= 12; $month++){
            $labels[] = 'Tháng ' . $month;
            $orderRev = $orderRevenue->get($month);
            $bookingRev = (float) $bookingRevenues
                ->filter(function ($item) use ($month) {
                    return (int)$item['created_at']->format('n') === (int)$month;
                })
                ->sum('revenue');
            $orderData[] = (float)($orderRev->monthly_revenue ?? 0);
            $bookingData[] = $bookingRev;
        }

        return [
            'label' => $labels,
            'orders' => $orderData,
            'bookings' => $bookingData
        ];
    }

    private function getBookingRevenueByYear($year){
        $startDate = \Carbon\Carbon::create($year, 1, 1)->format('Y-m-d');
        $endDate = \Carbon\Carbon::create($year, 12, 31)->format('Y-m-d');
        $revenues = $this->getPaidBookingGroupRevenues($startDate, $endDate);

        // Merge với tất cả 12 tháng
        $result = collect(range(1, 12))->map(function($month) use ($revenues) {
            $totalRevenue = (float) $revenues
                ->filter(function ($item) use ($month) {
                    return (int)$item['created_at']->format('n') === (int)$month;
                })
                ->sum('revenue');

            return (object)[
                'month' => $month,
                'monthly_revenue' => $totalRevenue
            ];
        });

        return $result;
    }

    private function getBookingRevenue7Day(){
        // Tạo danh sách 7 ngày gần nhất
        $dates = collect(range(0, 6))->map(function($day) {
            return date('Y-m-d', strtotime("-$day days"));
        })->reverse()->values();

        $revenues = $this->getPaidBookingGroupRevenues($dates->first(), $dates->last());

        // Merge với tất cả các ngày
        $result = $dates->map(function($date) use ($revenues) {
            $totalRevenue = (float) $revenues
                ->filter(function ($item) use ($date) {
                    return $item['created_at']->format('Y-m-d') === $date;
                })
                ->sum('revenue');

            return (object)[
                'date' => $date,
                'daily_revenue' => $totalRevenue
            ];
        });

        return $result;
    }

    private function getBookingRevenueCurrentMonth($currentMonth, $currentYear){
        $startDate = \Carbon\Carbon::create($currentYear, $currentMonth, 1)->format('Y-m-d');
        $endDate = \Carbon\Carbon::create($currentYear, $currentMonth, 1)->endOfMonth()->format('Y-m-d');
        $revenues = $this->getPaidBookingGroupRevenues($startDate, $endDate);

        // Lấy số ngày trong tháng
        $daysInMonth = \Carbon\Carbon::createFromDate($currentYear, $currentMonth, 1)->daysInMonth;
        $allDays = range(1, $daysInMonth);

        // Merge với tất cả các ngày trong tháng
        $result = collect($allDays)->map(function($day) use ($revenues, $currentMonth, $currentYear) {
            $totalRevenue = (float) $revenues
                ->filter(function ($item) use ($day, $currentMonth, $currentYear) {
                    $createdAt = $item['created_at'];
                    return (int)$createdAt->format('j') === (int)$day
                        && (int)$createdAt->format('n') === (int)$currentMonth
                        && (int)$createdAt->format('Y') === (int)$currentYear;
                })
                ->sum('revenue');

            return [
                'day' => $day,
                'daily_revenue' => $totalRevenue
            ];
        });

        return $result;
    }

    /**
     * Tính doanh thu booking từ booking_slots + booking_chemical_supply
     * Công thức đồng bộ với màn quản lý booking:
     * - Mỗi slot đóng góp device_price / required_slots
     * - Hóa chất của group được phân bổ đều cho các slot trong group
     * Chỉ tính booking có trạng thái paid.
     */
    private function calculateBookingRevenueFromSlots($startDate = null, $endDate = null): float
    {
        return (float) $this->getPaidBookingGroupRevenues($startDate, $endDate)->sum('revenue');
    }

    /**
     * Lấy doanh thu theo từng booking group đã thanh toán.
     * Công thức đồng bộ màn booking list:
     * ceil(slot_count / required_slots) * device_price + chemical_total
     */
    private function getPaidBookingGroupRevenues($startDate = null, $endDate = null)
    {
        return BookingRevenueCalculator::getPaidBookingGroupRevenues($startDate, $endDate);
    }

    public function ajaxBookingChart(Request $request){
        $type = $request->input('chartType');
        switch ($type) {
            case 1:
                $year = now()->year;
                $response = convertRevenueChartData($this->getBookingRevenueByYear($year));
                break;
            case 7:
                $response = convertRevenueChartData($this->getBookingRevenue7Day(), 'daily_revenue', 'date', 'Ngày');
                break;
            case 30:
                $currentMonth = now()->month;
                $currentYear = now()->year;
                $daysInMonth = \Carbon\Carbon::createFromDate($currentYear, $currentMonth, 1)->daysInMonth;
                $allDays = range(1, $daysInMonth);
                $temp = $this->getBookingRevenueCurrentMonth($currentMonth, $currentYear);
                $label = [];
                $data = [];
                array_map(function($day) use ($temp, &$label, &$data){
                    $found = collect($temp)->first(function($record) use ($day){
                        return $record['day'] == $day;
                    });
                    $label[] = 'Ngày ' . $day;
                    $data[] = $found ? $found['daily_revenue'] : 0;
                }, $allDays);
                $response = [
                    'label' => $label,
                    'data' => $data,
                ];
                break;
        }
        return response()->json($response);
    }

    private function config(){
        return [
            'seo' => __('dashboard.page_title'),
            'js' => [
                'backend/js/plugins/chartJs/Chart.min.js',
                'backend/library/dashboard.js',
            ],
        ];
    }

    private function bookingConfig(){
        return [
            'js' => [
                'backend/js/plugins/chartJs/Chart.min.js',
                'backend/library/booking-dashboard.js',
            ]
        ];
    }

    private function tExcel(string $key, string $fallback = ''): string
    {
        $value = __('excel.' . $key);
        return $value === 'excel.' . $key ? $fallback : $value;
    }

}
