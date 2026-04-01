<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Repositories\CustomerRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\Interfaces\OrderServiceInterface as OrderService;
use App\Services\Interfaces\CustomerServiceInterface as CustomerService;
use App\Repositories\Interfaces\OrderRepositoryInterface as OrderRepository;


class ReportController extends Controller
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
        $this->customerService = $customerService;
        $this->orderRepository = $orderRepository;
    }

    private function tExcel(string $key, string $fallback = ''): string
    {
        $value = __('excel.' . $key);
        return $value === 'excel.' . $key ? $fallback : $value;
    }

    private function tReportLiteral(string $literal): string
    {
        static $map = [
            'Orders (Đơn hàng)' => 'sheet_orders',
            'Bookings (Đặt lịch)' => 'sheet_bookings',
            'Báo cáo doanh thu' => 'sheet_revenue',
            'BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM)' => 'title_orders_revenue',
            'BÁO CÁO DOANH THU TỪ BOOKINGS (ĐẶT LỊCH)' => 'title_bookings_revenue',
            'BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM) THEO LOẠI KHÁCH HÀNG' => 'title_orders_revenue_by_customer_type',
            'BÁO CÁO DOANH THU TỪ BOOKINGS (ĐẶT LỊCH) THEO LOẠI KHÁCH HÀNG' => 'title_bookings_revenue_by_customer_type',
            'BÁO CÁO DOANH THU THEO SẢN PHẨM' => 'title_product_revenue',
            'BÁO CÁO CÔNG NỢ' => 'title_debt_report',
            'Từ ngày' => 'from_date',
            'Đến ngày' => 'to_date',
            'Ngày' => 'date',
            'SL khách hàng' => 'customer_count_short',
            'SL đơn' => 'order_count_short',
            'SL đặt lịch' => 'booking_count_short',
            'Tiền hàng (VNĐ)' => 'goods_amount_vnd',
            'Tổng chiết khấu (VNĐ)' => 'total_discount_vnd',
            'Doanh thu (VNĐ)' => 'revenue_vnd',
            'TỔNG CỘNG' => 'total_all',
            'TỔNG DOANH THU' => 'total_revenue_upper',
            'Tổng doanh thu:' => 'total_revenue_label',
            'Đã thanh toán:' => 'paid_label',
            'Còn lại:' => 'remaining_label',
            'STT' => 'stt',
            'TÊN SP-DV' => 'header_product_service_name_upper',
            'NHÓM SP' => 'header_product_group_upper',
            'TÊN KHÁCH HÀNG' => 'header_customer_name_upper',
            'TÊN ĐƠN VỊ' => 'header_unit_name_upper',
            'Số lượng' => 'quantity',
            'Tổng Chiều dài' => 'total_length',
            'Doanh thu' => 'revenue',
            'Doanh thu nhóm' => 'group_revenue',
            'Loại khách hàng' => 'customer_type',
            'SL khách' => 'customer_count_short_2',
            'Tỉ lệ' => 'ratio',
            'Chưa xác định' => 'unknown',
            'SKU' => 'sku',
            'Tên sản phẩm' => 'product_name',
            'SL hàng bán' => 'sold_quantity_short',
            'Khô' => 'oligo_form_dry',
            'Dung dịch' => 'oligo_form_solution',
            'Cá nhân' => 'customer_type_personal',
            'Công ty' => 'customer_type_company',
            'Viện nghiên cứu' => 'customer_type_research_institute',
            'Trường đại học' => 'customer_type_university',
            'Chi tiết khách hàng' => 'sheet_customer_detail',
            'CHI TIẾT KHÁCH HÀNG - ' => 'title_customer_detail_prefix',
            'Mã KH' => 'customer_code',
            'Tên khách hàng' => 'customer_name',
            'Thời gian' => 'header_time',
            'Đơn vị' => 'header_unit',
            'Khách hàng' => 'header_customer',
            'Miền' => 'header_region',
            'Tỉnh' => 'header_province',
            'Sản phẩm' => 'header_product',
            'Nhóm' => 'header_group',
            'Quy cách' => 'header_specification',
            'Số lượng' => 'header_quantity_sp',
            'SL (Thuộc Tính)' => 'header_quantity_attribute',
            'Phí Ship' => 'header_shipping_fee',
            'Thành tiền' => 'header_amount',
            'Tổng thành tiền' => 'header_total_amount',
            'Dạng Oligo' => 'header_oligo_form',
            'Đã thanh toán' => 'header_paid',
            'Còn lại' => 'header_remaining',
            'Ngày thanh toán' => 'header_payment_date',
            'Chiều dài Premimum.00' => 'header_premium00_length',
            'Chiều dài Premimum.01' => 'header_premium01_length',
            'Chiều dài Premimum.02' => 'header_premium02_length',
            'Tổng chiều dài (mer)' => 'header_total_length_mer',
            'Phân loại' => 'header_classification',
            'Ghi chú' => 'header_note',
            'Hóa đơn' => 'header_invoice',
            'Ngày giao hàng' => 'header_delivery_date',
            'PO' => 'header_po',
            'Mô tả' => 'header_description',
            'Đã Thanh Toán' => 'header_paid',
            'Còn Lại' => 'header_remaining',
            'Ghi Chú' => 'header_note',
            'Tổng tiền' => 'header_total_money',
            'Tên khách hàng:' => 'label_customer_name',
            'Đơn vị:' => 'label_unit',
            'Note' => 'header_note',
            'XÁC NHẬN CÔNG NỢ' => 'title_debt_confirmation',
            'I. THÔNG TIN KHÁCH HÀNG:' => 'section_customer_info',
            'Code:' => 'label_code',
            'Chức vụ:' => 'label_position',
            'Địa chỉ:' => 'label_address',
            'Email:' => 'label_email',
            'Điện thoại:' => 'label_phone',
            'Ngày xuất báo báo' => 'label_export_date',
            'Người xuất báo báo' => 'label_report_exporter',
            'Quản trị viên' => 'administrator',
            'Tiền bằng chữ:' => 'label_amount_in_words',
            'Thời hạn thanh toán:' => 'label_payment_deadline',
            'Quý khách vui lòng thanh toán trước ngày' => 'label_please_pay_before',
            'Thông tin tài khoản' => 'section_bank_info',
            'Chủ tài khoản:' => 'label_account_holder',
            'STK:' => 'label_bank_account',
            'Tại' => 'label_at',
            'ngân hàng' => 'label_bank',
            'Người lập' => 'label_prepared_by',
        ];

        $key = $map[$literal] ?? null;
        if (!$key) {
            return $literal;
        }
        return $this->tExcel('report.' . $key, $literal);
    }

    public function time(Request $request){
        $user = Auth::guard('web')->User();
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        $reports = [];
        if($request->input('startDate')){
            $startDate = $request->input('startDate');
            $endDate = $request->input('endDate');
            // Parse ngày với format d/m/Y hoặc Y-m-d, đảm bảo chính xác
            try {
                // Thử parse với format d/m/Y (format Việt Nam)
                $startDateObj = Carbon::createFromFormat('d/m/Y', $startDate)->startOfDay();
                $endDateObj = Carbon::createFromFormat('d/m/Y', $endDate)->endOfDay();
            } catch (\Exception $e) {
                // Fallback: thử parse với format Y-m-d hoặc các format khác
                try {
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                } catch (\Exception $e2) {
                    // Nếu vẫn lỗi, dùng strtotime như cũ
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                }
            }
            $startDate = $startDateObj->format('Y-m-d H:i:s');
            $endDate = $endDateObj->format('Y-m-d H:i:s');
            $reports = $this->orderRepository->getReportTime($startDate, $endDate);
        }
        $config = $this->config('report.seo_time');
        $template = 'backend.report.time';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'user',
            'reports'
        ));
    }
    
    public function product(Request $request){
        $user = Auth::guard('web')->User();
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        $reports = [];
        if($request->input('startDate')){
            $startDate = $request->input('startDate');
            $endDate = $request->input('endDate');
            // Parse ngày với format d/m/Y hoặc Y-m-d, đảm bảo chính xác
            try {
                // Thử parse với format d/m/Y (format Việt Nam)
                $startDateObj = Carbon::createFromFormat('d/m/Y', $startDate)->startOfDay();
                $endDateObj = Carbon::createFromFormat('d/m/Y', $endDate)->endOfDay();
            } catch (\Exception $e) {
                // Fallback: thử parse với format Y-m-d hoặc các format khác
                try {
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                } catch (\Exception $e2) {
                    // Nếu vẫn lỗi, dùng strtotime như cũ
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                }
            }
            $startDate = $startDateObj->format('Y-m-d H:i:s');
            $endDate = $endDateObj->format('Y-m-d H:i:s');
            $reports = $this->orderRepository->getProductReportTime($startDate, $endDate);
        }
        $config = $this->config('report.seo_product');
        $template = 'backend.report.product';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'user',
            'reports'
        ));
    }

    public function internal(Request $request){
        $user = Auth::guard('web')->User();
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        $internalReport = null;
        
        if($request->input('startDate')){
            $startDate = $request->input('startDate');
            $endDate = $request->input('endDate');
            // Parse ngày với format d/m/Y hoặc Y-m-d, đảm bảo chính xác
            try {
                // Thử parse với format d/m/Y (format Việt Nam)
                $startDateObj = Carbon::createFromFormat('d/m/Y', $startDate)->startOfDay();
                $endDateObj = Carbon::createFromFormat('d/m/Y', $endDate)->endOfDay();
            } catch (\Exception $e) {
                // Fallback: thử parse với format Y-m-d hoặc các format khác
                try {
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                } catch (\Exception $e2) {
                    // Nếu vẫn lỗi, dùng strtotime như cũ
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                }
            }
            $startDate = $startDateObj->format('Y-m-d H:i:s');
            $endDate = $endDateObj->format('Y-m-d H:i:s');
            
            // Lấy báo cáo TK nội bộ
            $internalReport = $this->orderRepository->getInternalRevenueReport($startDate, $endDate);
        }
        
        $config = $this->config('report.seo_internal');
        $template = 'backend.report.internal';
        
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'user',
            'internalReport'
        ));
    }

    public function exportInternal(Request $request){
        try {
            $startDateInput = $request->input('startDate');
            $endDateInput = $request->input('endDate');
            
            if (!$startDateInput || !$endDateInput) {
                return back()->with('error', __('report.flash_select_date_range'));
            }
            
            // Parse ngày
            try {
                $startDateObj = Carbon::createFromFormat('d/m/Y', $startDateInput)->startOfDay();
                $endDateObj = Carbon::createFromFormat('d/m/Y', $endDateInput)->endOfDay();
            } catch (\Exception $e) {
                try {
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDateInput))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDateInput))->endOfDay();
                } catch (\Exception $e2) {
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDateInput))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDateInput))->endOfDay();
                }
            }
            
            $startDate = $startDateObj->format('Y-m-d H:i:s');
            $endDate = $endDateObj->format('Y-m-d H:i:s');
            
            // Validate dates
            if ($startDateObj->gt($endDateObj)) {
                return back()->with('error', __('report.flash_invalid_date_range'));
            }
            
            $internalReport = $this->orderRepository->getInternalRevenueReport($startDate, $endDate);
            
            if (!$internalReport || ($internalReport['count_order'] ?? 0) == 0) {
                return back()->with('warning', __('report.flash_no_data_in_range'));
            }
            
            $filename = 'bao_cao_tk_noi_bo_' . date('Y-m-d_H-i-s') . '.xlsx';
            
            // Tạo file Excel XLSX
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
                $this->generateInternalReportXlsx($zip, $internalReport, $startDate, $endDate);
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
                \Log::error('Export internal report failed: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
            }
        } catch (\Exception $e) {
            \Log::error('Export internal report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    public function customer(Request $request){
        $user = Auth::guard('web')->User();
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        $reports = [];
        $totalSumaryRevenue = 0;
        $totalOrderRevenue = 0;
        $totalBookingRevenue = 0;
        
        if($request->input('startDate')){
            $startDate = $request->input('startDate');
            $endDate = $request->input('endDate');
            // Parse ngày với format d/m/Y hoặc Y-m-d, đảm bảo chính xác
            try {
                // Thử parse với format d/m/Y (format Việt Nam)
                $startDateObj = Carbon::createFromFormat('d/m/Y', $startDate)->startOfDay();
                $endDateObj = Carbon::createFromFormat('d/m/Y', $endDate)->endOfDay();
            } catch (\Exception $e) {
                // Fallback: thử parse với format Y-m-d hoặc các format khác
                try {
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                } catch (\Exception $e2) {
                    // Nếu vẫn lỗi, dùng strtotime như cũ
                    $startDateObj = Carbon::parse(str_replace('/', '-', $startDate))->startOfDay();
                    $endDateObj = Carbon::parse(str_replace('/', '-', $endDate))->endOfDay();
                }
            }
            $startDate = $startDateObj->format('Y-m-d H:i:s');
            $endDate = $endDateObj->format('Y-m-d H:i:s');
            $totalRevenue = $this->orderRepository->getTotalRevenueReportTime($startDate, $endDate);
            // Tính tổng doanh thu (sum_revenue - sum_discount) dạng số để tính tỷ lệ chính xác
            $totalSumaryRevenue = (float)($totalRevenue[0]['sum_revenue'] ?? 0) - (float)($totalRevenue[0]['sum_discount'] ?? 0);
            $reports = $this->orderRepository->getCustomerReportTime($startDate, $endDate);
            
            // Tính tổng doanh thu riêng cho orders và bookings để tính tỷ lệ
            $totalOrderRevenue = isset($reports['orders']) ? array_sum(array_map(function($r) { return (float)$r['sum_revenue'] - (float)$r['sum_discount']; }, $reports['orders'])) : 0;
            $totalBookingRevenue = isset($reports['bookings']) ? array_sum(array_map(function($r) { return (float)$r['sum_revenue'] - (float)$r['sum_discount']; }, $reports['bookings'])) : 0;
            
            // Lấy báo cáo TK nội bộ
            $internalReport = $this->orderRepository->getInternalRevenueReport($startDate, $endDate);
        } else {
            $internalReport = null;
        }
        
        $config = $this->config('report.seo_customer');
        $template = 'backend.report.customer';
        
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'user',
            'reports',
            'totalSumaryRevenue',
            'totalOrderRevenue',
            'totalBookingRevenue',
            'internalReport'
        ));
    }

    public function exportTime(Request $request){
        try {
        if(!$request->input('startDate') || !$request->input('endDate')){
            return back()->with('error', __('report.flash_select_date_range'));
        }
        
        // Parse ngày với format d/m/Y hoặc Y-m-d, đảm bảo chính xác (đồng bộ với hàm time())
        $startDateInput = $request->input('startDate');
        $endDateInput = $request->input('endDate');
        try {
            // Thử parse với format d/m/Y (format Việt Nam)
            $startDateObj = Carbon::createFromFormat('d/m/Y', $startDateInput)->startOfDay();
            $endDateObj = Carbon::createFromFormat('d/m/Y', $endDateInput)->endOfDay();
        } catch (\Exception $e) {
            // Fallback: thử parse với format Y-m-d hoặc các format khác
            try {
                $startDateObj = Carbon::parse(str_replace('/', '-', $startDateInput))->startOfDay();
                $endDateObj = Carbon::parse(str_replace('/', '-', $endDateInput))->endOfDay();
            } catch (\Exception $e2) {
                // Nếu vẫn lỗi, dùng strtotime như cũ
                $startDateObj = Carbon::parse(str_replace('/', '-', $startDateInput))->startOfDay();
                $endDateObj = Carbon::parse(str_replace('/', '-', $endDateInput))->endOfDay();
            }
        }
        $startDate = $startDateObj->format('Y-m-d H:i:s');
        $endDate = $endDateObj->format('Y-m-d H:i:s');
            
            // Validate dates
            if (!$startDate || !$endDate || $startDateObj->gt($endDateObj)) {
                return back()->with('error', __('report.flash_invalid_date_range'));
            }
            
        $reports = $this->orderRepository->getReportTime($startDate, $endDate);
            
            if (empty($reports) || (empty($reports['orders'] ?? []) && empty($reports['bookings'] ?? []))) {
                return back()->with('warning', __('report.flash_no_data_in_range'));
            }
        
        $filename = 'bao_cao_doanh_thu_theo_thoi_gian_' . date('Y-m-d_H-i-s') . '.xlsx';
        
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
            $this->generateTimeReportXlsx($zip, $reports, $startDate, $endDate);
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
            \Log::error('Export time report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
        } catch (\Exception $e) {
            \Log::error('Export time report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    public function exportProduct(Request $request){
        try {
        if(!$request->input('startDate') || !$request->input('endDate')){
            return back()->with('error', __('report.flash_select_date_range'));
        }
        
        $startDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate'))));
        $endDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate'))));
            
            // Validate dates
            if (!$startDate || !$endDate || strtotime($startDate) > strtotime($endDate)) {
                return back()->with('error', __('report.flash_invalid_date_range'));
            }
            
        $reports = $this->orderRepository->getProductReportTime($startDate, $endDate);
            
            if (empty($reports)) {
                return back()->with('warning', __('report.flash_no_data_in_range'));
            }
        
        $filename = 'bao_cao_doanh_thu_theo_san_pham_' . date('Y-m-d_H-i-s') . '.xlsx';
        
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
            $this->generateProductReportXlsx($zip, $reports, $startDate, $endDate);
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
            \Log::error('Export product report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
        } catch (\Exception $e) {
            \Log::error('Export product report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    public function exportCustomer(Request $request){
        try {
        if(!$request->input('startDate') || !$request->input('endDate')){
            return back()->with('error', __('report.flash_select_date_range'));
        }
        
        // Parse ngày đồng bộ với trang báo cáo (customer()) - format d/m/Y
        try {
            $startDateObj = Carbon::createFromFormat('d/m/Y', $request->input('startDate'))->startOfDay();
            $endDateObj = Carbon::createFromFormat('d/m/Y', $request->input('endDate'))->endOfDay();
        } catch (\Exception $e) {
            try {
                $startDateObj = Carbon::parse(str_replace('/', '-', $request->input('startDate')))->startOfDay();
                $endDateObj = Carbon::parse(str_replace('/', '-', $request->input('endDate')))->endOfDay();
            } catch (\Exception $e2) {
                return back()->with('error', __('report.flash_invalid_date_format'));
            }
        }
        $startDate = $startDateObj->format('Y-m-d H:i:s');
        $endDate = $endDateObj->format('Y-m-d H:i:s');
            
            // Validate dates
            if (strtotime($startDate) > strtotime($endDate)) {
                return back()->with('error', __('report.flash_invalid_date_range'));
            }
            
            // Lấy dữ liệu tổng hợp để hiển thị summary
        $totalRevenue = $this->orderRepository->getTotalRevenueReportTime($startDate, $endDate);
        $totalSumaryRevenue = (float)($totalRevenue[0]['sum_revenue'] ?? 0) - (float)($totalRevenue[0]['sum_discount'] ?? 0);
        $reports = $this->orderRepository->getCustomerReportTime($startDate, $endDate);
            
            // Lấy dữ liệu chi tiết orders để hiển thị 27 cột
            $orders = DB::table('orders')
                ->select([
                    'orders.*',
                    'provinces.name as province_name',
                    'customers.code as customer_code',
                    'customers.name as customer_name',
                    'orders.customer_type as order_customer_type',
                    'customers.customer_type as customer_customer_type',
                    'customers.vat_company as customer_company',
                    'customers.email as customer_email',
                    'customers.phone as customer_phone',
                    'accumulated_funds.balance as accumulated_fund_balance'
                ])
                ->leftJoin('provinces', 'orders.province_id', '=', 'provinces.code')
                ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
                ->leftJoin('accumulated_funds', function($join) {
                    $join->on('accumulated_funds.customer_id', '=', 'orders.customer_id')
                         ->whereNull('accumulated_funds.deleted_at');
                })
                ->whereNull('orders.deleted_at')
                ->whereDate('orders.created_at', '>=', $startDate)
                ->whereDate('orders.created_at', '<=', $endDate)
                ->where(function($query) {
                    $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                        ->orWhere(function($q) {
                            $q->where('orders.payment', '=', 'unpaid')
                              ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                        });
                })
                ->where('orders.confirm', '!=', 'cancle')
                ->orderBy('orders.id', 'asc')
                ->get();
            
            // OPTIMIZATION: Preload distribution_name cho tất cả orders cùng lúc (giảm N+1 query)
            $this->preloadDistributionNames($orders);
            
            if ($orders->isEmpty() && (empty($reports['orders'] ?? []) && empty($reports['bookings'] ?? []))) {
                return back()->with('warning', __('report.flash_no_data_in_range'));
            }
        
        $filename = 'bao_cao_doanh_thu_theo_loai_khach_hang_' . date('Y-m-d_H-i-s') . '.xlsx';
        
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
            $this->generateCustomerReportXlsx($zip, $reports, $orders, $startDate, $endDate, $totalSumaryRevenue);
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
            \Log::error('Export customer report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
        } catch (\Exception $e) {
            \Log::error('Export customer report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    public function customerDetail(Request $request){
        $user = Auth::guard('web')->User();
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        
        // Validate input
        if(!$request->input('customer_type') || !$request->input('startDate') || !$request->input('endDate')){
            return redirect()->route('report.customer')->with('error', __('report.flash_select_customer_type_and_range'));
        }

        $customerType = $request->input('customer_type');
        $startDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate'))));
        $endDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate'))));
        $perPage = $request->integer('perpage') ?: 20;

        // Get customer details
        $customers = $this->orderRepository->getCustomerDetailByType($customerType, $startDate, $endDate, $perPage);

        // Calculate summary
        $summary = [
            'total_customers' => $customers->total(),
            'total_orders' => $customers->sum('total_orders'),
            'total_revenue' => $customers->sum('total_revenue'),
        ];

        // Customer type labels
        $customerTypeLabels = [
            'personal' => __('report.customer_type_personal'),
            'company' => __('report.customer_type_company'),
            'university' => __('report.customer_type_university'),
            'research_institute' => __('report.customer_type_research'),
        ];

        $config = $this->config('report.seo_customer_detail');
        $template = 'backend.report.customer_detail';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'user',
            'customers',
            'customerType',
            'customerTypeLabels',
            'summary',
            'startDate',
            'endDate'
        ));
    }

    public function exportCustomerIndividual(Request $request){
        try {
            if(!$request->input('customer_code') || !$request->input('startDate') || !$request->input('endDate')){
                return back()->with('error', __('report.flash_select_customer_and_range'));
            }

            $customerCode = $request->input('customer_code');
            $customerType = $request->input('customer_type', '');
            $startDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate'))));
            $endDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate'))));

            // Validate dates
            if (!$startDate || !$endDate || strtotime($startDate) > strtotime($endDate)) {
                return back()->with('error', __('report.flash_invalid_date_range'));
            }

            // Lấy thông tin khách hàng
            $customer = DB::table('customers')
                ->where('code', $customerCode)
                ->whereNull('deleted_at')
                ->first();

            if (!$customer) {
                return back()->with('error', __('report.flash_customer_not_found'));
            }

            // Lấy dữ liệu orders của khách hàng
            $orders = DB::table('orders')
                ->select([
                    'orders.*',
                    'provinces.name as province_name',
                    'customers.code as customer_code',
                    'customers.name as customer_name',
                    'orders.customer_type as order_customer_type',
                    'customers.customer_type as customer_customer_type',
                    'customers.vat_company as customer_company',
                    'customers.email as customer_email',
                    'customers.phone as customer_phone',
                    'accumulated_funds.balance as accumulated_fund_balance'
                ])
                ->leftJoin('provinces', 'orders.province_id', '=', 'provinces.code')
                ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
                ->leftJoin('accumulated_funds', function($join) {
                    $join->on('accumulated_funds.customer_id', '=', 'orders.customer_id')
                         ->whereNull('accumulated_funds.deleted_at');
                })
                ->where('customers.code', $customerCode)
                ->whereNull('orders.deleted_at')
                ->whereDate('orders.created_at', '>=', $startDate)
                ->whereDate('orders.created_at', '<=', $endDate)
                ->where(function($query) {
                    $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                        ->orWhere(function($q) {
                            $q->where('orders.payment', '=', 'unpaid')
                              ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                        });
                })
                ->where('orders.confirm', '!=', 'cancle')
                ->orderBy('orders.id', 'asc')
                ->get();

            // OPTIMIZATION: Preload distribution_name cho tất cả orders cùng lúc (giảm N+1 query)
            $this->preloadDistributionNames($orders);

            if ($orders->isEmpty()) {
                return back()->with('warning', __('report.flash_no_orders_for_customer'));
            }

            // Tạo filename
            $customerName = str_replace([' ', '/', '\\'], '_', $customer->name);
            $filename = 'bao_cao_khach_hang_' . $customerCode . '_' . $customerName . '_' . date('Y-m-d_H-i-s') . '.xlsx';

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
                $this->generateCustomerIndividualXlsx($zip, $orders, $customer, $startDate, $endDate);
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
                \Log::error('Export customer individual report failed: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
            }
        } catch (\Exception $e) {
            \Log::error('Export customer individual report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    public function exportCustomerDetail(Request $request){
        if(!$request->input('customer_type') || !$request->input('startDate') || !$request->input('endDate')){
            return back()->with('error', __('report.flash_select_customer_type_and_range'));
        }

        $customerType = $request->input('customer_type');
        $startDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate'))));
        $endDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate'))));

        // Validate dates
        if (!$startDate || !$endDate || strtotime($startDate) > strtotime($endDate)) {
            return back()->with('error', __('report.flash_invalid_date_range'));
        }

        // Get all customers (no pagination for export)
        $customers = $this->orderRepository->getCustomerDetailByType($customerType, $startDate, $endDate, 10000);

        if ($customers->isEmpty()) {
            return back()->with('warning', __('report.flash_no_customer_data'));
        }

        // Lấy tất cả customer IDs
        $customerIds = $customers->pluck('id')->toArray();

        // Lấy tất cả đơn hàng của các khách hàng này
        $orders = DB::table('orders')
            ->select([
                'orders.*',
                'provinces.name as province_name',
                'customers.code as customer_code',
                'customers.name as customer_name',
                'orders.customer_type as order_customer_type',
                'customers.customer_type as customer_customer_type',
                'customers.vat_company as customer_company',
                'customers.email as customer_email',
                'customers.phone as customer_phone',
                'accumulated_funds.balance as accumulated_fund_balance'
            ])
            ->leftJoin('provinces', 'orders.province_id', '=', 'provinces.code')
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->leftJoin('accumulated_funds', function($join) {
                $join->on('accumulated_funds.customer_id', '=', 'orders.customer_id')
                     ->whereNull('accumulated_funds.deleted_at');
            })
            ->whereIn('orders.customer_id', $customerIds)
            ->whereNull('orders.deleted_at')
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
            ->where(function($query) {
                $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        $q->where('orders.payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('orders.confirm', '!=', 'cancle')
            ->orderBy('orders.id', 'asc')
            ->get();

        // OPTIMIZATION: Preload distribution_name cho tất cả orders cùng lúc (giảm N+1 query)
        $this->preloadDistributionNames($orders);

        if ($orders->isEmpty()) {
            return back()->with('warning', __('report.flash_no_orders_for_customers'));
        }

        $customerTypeLabels = [
            'personal' => $this->tReportLiteral('Cá nhân'),
            'company' => $this->tReportLiteral('Công ty'),
            'university' => $this->tReportLiteral('Trường đại học'),
            'research_institute' => $this->tReportLiteral('Viện nghiên cứu'),
        ];

        $typeLabel = $customerTypeLabels[$customerType] ?? $customerType;
        $filename = 'chi_tiet_khach_hang_' . strtolower($typeLabel) . '_' . date('Y-m-d_H-i-s') . '.xlsx';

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
            $this->generateCustomerDetailXlsx($zip, $orders, $customerType, $typeLabel, $startDate, $endDate);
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
            \Log::error('Export customer detail report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    /**
     * Báo cáo công nợ khách hàng với tìm kiếm và xem trước
     */
    public function debt(Request $request)
    {
        $user = Auth::guard('web')->User();
        $orderStatistic = $this->orderService->statistic(); 
        $customerStatistic = $this->customerService->statistic();
        
        $startDate = null;
        $endDate = null;
        $search = $request->input('search');
        $perPage = $request->integer('perpage') ?: 20;
        $customers = new \Illuminate\Pagination\LengthAwarePaginator(
            collect([]),
            0,
            $perPage,
            1,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        $totalOutstandingDebt = 0;
        $totalCustomers = 0;
        
        // Parse dates nếu có
        if ($request->input('startDate')) {
            $startDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate'))));
        }
        if ($request->input('endDate')) {
            $endDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate'))));
        }
        
        // Chỉ lấy dữ liệu khi có ít nhất một điều kiện tìm kiếm
        if ($search || $startDate || $endDate) {
            // Lấy báo cáo công nợ
            $customers = $this->orderRepository->getDebtReport($startDate, $endDate, $search, $perPage);
            
            // Tính tổng công nợ
            $totalOutstandingDebt = $customers->sum('outstanding_debt');
            $totalCustomers = $customers->total();
        }
        
        // Customer type labels
        $customerTypeLabels = [
            'personal' => __('report.customer_type_personal'),
            'company' => __('report.customer_type_company'),
            'university' => __('report.customer_type_university_full'),
            'research_institute' => __('report.customer_type_research'),
        ];
        
        $config = $this->config('report.seo_debt');
        $template = 'backend.report.debt';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'orderStatistic',
            'customerStatistic',
            'user',
            'customers',
            'customerTypeLabels',
            'totalOutstandingDebt',
            'totalCustomers',
            'startDate',
            'endDate',
            'search'
        ));
    }

    /**
     * Xuất Excel báo cáo công nợ
     */
    public function exportDebt(Request $request)
    {
        try {
            $startDate = null;
            $endDate = null;
            $search = $request->input('search');
            
            // Parse dates nếu có
            if ($request->input('startDate')) {
                $startDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate'))));
            }
            if ($request->input('endDate')) {
                $endDate = date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate'))));
            }
            
            // Lấy tất cả dữ liệu (không phân trang)
            $customers = $this->orderRepository->getDebtReport($startDate, $endDate, $search, 10000);
            
            if ($customers->isEmpty()) {
                return back()->with('warning', __('report.flash_no_debt_data'));
            }
            
            $filename = 'bao_cao_cong_no_khach_hang_' . date('Y-m-d_H-i-s') . '.xlsx';
            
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
                $this->generateDebtReportXlsx($zip, $customers, $startDate, $endDate, $search);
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
                \Log::error('Export debt report failed: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
            }
        } catch (\Exception $e) {
            \Log::error('Export debt report failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['_token'])
            ]);
            return back()->with('error', __('report.flash_export_error', ['message' => $e->getMessage()]));
        }
    }

    /**
     * Tạo file XLSX thực sự cho báo cáo theo thời gian
     */
    private function generateTimeReportXlsx($zip, $reports, $startDate, $endDate){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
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
        $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Orders (Đơn hàng)'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Bookings (Đặt lịch)'), ENT_XML1, 'UTF-8') . '" sheetId="2" r:id="rId2"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<fonts count="4">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold
        $styles .= '<font><b/><sz val="14"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 3: Subtitle
        $styles .= '</fonts>';
        $styles .= '<fills count="3">';
        $styles .= '<fill><patternFill patternType="none"/></fill>';
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="CCCCCC"/></patternFill></fill>'; // Gray
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E6E6FA"/></patternFill></fill>'; // Lavender
        $styles .= '</fills>';
        $styles .= '<borders count="1">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
        $styles .= '</borders>';
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        $styles .= '<cellXfs count="6">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0"><alignment horizontal="center"/></xf>'; // 3: Subtitle
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'; // 4: Number (#,##0)
        $styles .= '<xf numFmtId="3" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/>'; // 5: SummaryCurrency
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Orders
        $worksheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet1 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet1 .= '<cols>';
        $worksheet1 .= '<col min="1" max="1" width="15" customWidth="1"/>';
        $worksheet1 .= '<col min="2" max="2" width="15" customWidth="1"/>';
        $worksheet1 .= '<col min="3" max="3" width="15" customWidth="1"/>';
        $worksheet1 .= '<col min="4" max="4" width="20" customWidth="1"/>';
        $worksheet1 .= '<col min="5" max="5" width="20" customWidth="1"/>';
        $worksheet1 .= '<col min="6" max="6" width="20" customWidth="1"/>';
        $worksheet1 .= '</cols>';
        $worksheet1 .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="C' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="D' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="E' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="F' . $rowIndex . '"/>';
        $worksheet1 .= '</row>';
        
        // Subtitle
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="C' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="D' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="E' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="F' . $rowIndex . '"/>';
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/><c r="F' . $rowIndex . '"/></row>';
        
        // Header
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Ngày'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL khách hàng'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="C' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL đơn'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tiền hàng (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="E' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng chiết khấu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="F' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '</row>';
        
        $orderReports = $reports['orders'] ?? [];
        $totalOrderRevenue = 0;
        $totalOrderDiscount = 0;
        $totalOrderCustomers = 0;
        $totalOrderCount = 0;
        
        foreach($orderReports as $report){
            $revenue = (float)$report['sum_revenue'] - (float)$report['sum_discount'];
            $totalOrderRevenue += $revenue;
            $totalOrderDiscount += (float)$report['sum_discount'];
            $totalOrderCustomers += (int)$report['count_customer'];
            $totalOrderCount += (int)$report['count_order'];
            
            $rowIndex++;
            $worksheet1 .= '<row r="' . $rowIndex . '">';
            $worksheet1 .= '<c r="A' . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars(date('d/m/Y', strtotime($report['order_date'])), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet1 .= '<c r="B' . $rowIndex . '"><v>' . (int)$report['count_customer'] . '</v></c>';
            $worksheet1 .= '<c r="C' . $rowIndex . '"><v>' . (int)$report['count_order'] . '</v></c>';
            $worksheet1 .= '<c r="D' . $rowIndex . '" s="4"><v>' . round((float)$report['sum_revenue']) . '</v></c>';
            $worksheet1 .= '<c r="E' . $rowIndex . '" s="4"><v>' . round((float)$report['sum_discount']) . '</v></c>';
            $worksheet1 .= '<c r="F' . $rowIndex . '" s="4"><v>' . round($revenue) . '</v></c>';
            $worksheet1 .= '</row>';
        }
        
        // Summary row
        if (!empty($orderReports)) {
            $rowIndex++;
            $worksheet1 .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/><c r="F' . $rowIndex . '"/></row>';
            $rowIndex++;
            $worksheet1 .= '<row r="' . $rowIndex . '">';
            $worksheet1 .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet1 .= '<c r="B' . $rowIndex . '" s="1"><v>' . $totalOrderCustomers . '</v></c>';
            $worksheet1 .= '<c r="C' . $rowIndex . '" s="1"><v>' . $totalOrderCount . '</v></c>';
            $worksheet1 .= '<c r="D' . $rowIndex . '" s="5"><v>' . round($totalOrderRevenue + $totalOrderDiscount) . '</v></c>';
            $worksheet1 .= '<c r="E' . $rowIndex . '" s="5"><v>' . round($totalOrderDiscount) . '</v></c>';
            $worksheet1 .= '<c r="F' . $rowIndex . '" s="5"><v>' . round($totalOrderRevenue) . '</v></c>';
            $worksheet1 .= '</row>';
        }
        
        $worksheet1 .= '</sheetData>';
        $worksheet1 .= '<mergeCells>';
        $worksheet1 .= '<mergeCell ref="A1:F1"/>'; // Title
        $worksheet1 .= '<mergeCell ref="A2:F2"/>'; // Subtitle
        $worksheet1 .= '</mergeCells>';
        $worksheet1 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet1);
        
        // Sheet 2: Bookings
        $worksheet2 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet2 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet2 .= '<cols>';
        $worksheet2 .= '<col min="1" max="1" width="15" customWidth="1"/>';
        $worksheet2 .= '<col min="2" max="2" width="15" customWidth="1"/>';
        $worksheet2 .= '<col min="3" max="3" width="15" customWidth="1"/>';
        $worksheet2 .= '<col min="4" max="4" width="20" customWidth="1"/>';
        $worksheet2 .= '<col min="5" max="5" width="20" customWidth="1"/>';
        $worksheet2 .= '<col min="6" max="6" width="20" customWidth="1"/>';
        $worksheet2 .= '</cols>';
        $worksheet2 .= '<sheetData>';
        
        $rowIndex2 = 0;
        
        // Title
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU TỪ BOOKINGS (ĐẶT LỊCH)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="C' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="D' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="E' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="F' . $rowIndex2 . '"/>';
        $worksheet2 .= '</row>';
        
        // Subtitle
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="C' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="D' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="E' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="F' . $rowIndex2 . '"/>';
        $worksheet2 .= '</row>';
        
        // Empty row
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '"><c r="A' . $rowIndex2 . '"/><c r="B' . $rowIndex2 . '"/><c r="C' . $rowIndex2 . '"/><c r="D' . $rowIndex2 . '"/><c r="E' . $rowIndex2 . '"/><c r="F' . $rowIndex2 . '"/></row>';
        
        // Header
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Ngày'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL khách hàng'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="C' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL đặt lịch'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="D' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tiền hàng (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="E' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng chiết khấu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="F' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '</row>';
        
        $bookingReports = $reports['bookings'] ?? [];
        $totalBookingRevenue = 0;
        $totalBookingDiscount = 0;
        $totalBookingCustomers = 0;
        $totalBookingCount = 0;
        
        foreach($bookingReports as $report){
            $revenue = (float)$report['sum_revenue'] - (float)$report['sum_discount'];
            $totalBookingRevenue += $revenue;
            $totalBookingDiscount += (float)$report['sum_discount'];
            $totalBookingCustomers += (int)$report['count_customer'];
            $totalBookingCount += (int)$report['count_order'];
            
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '">';
            $worksheet2 .= '<c r="A' . $rowIndex2 . '" t="inlineStr"><is><t>' . htmlspecialchars(date('d/m/Y', strtotime($report['order_date'])), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet2 .= '<c r="B' . $rowIndex2 . '"><v>' . (int)$report['count_customer'] . '</v></c>';
            $worksheet2 .= '<c r="C' . $rowIndex2 . '"><v>' . (int)$report['count_order'] . '</v></c>';
            $worksheet2 .= '<c r="D' . $rowIndex2 . '" s="4"><v>' . round((float)$report['sum_revenue']) . '</v></c>';
            $worksheet2 .= '<c r="E' . $rowIndex2 . '" s="4"><v>' . round((float)$report['sum_discount']) . '</v></c>';
            $worksheet2 .= '<c r="F' . $rowIndex2 . '" s="4"><v>' . round($revenue) . '</v></c>';
            $worksheet2 .= '</row>';
        }
        
        // Summary row
        if (!empty($bookingReports)) {
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '"><c r="A' . $rowIndex2 . '"/><c r="B' . $rowIndex2 . '"/><c r="C' . $rowIndex2 . '"/><c r="D' . $rowIndex2 . '"/><c r="E' . $rowIndex2 . '"/><c r="F' . $rowIndex2 . '"/></row>';
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '">';
            $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="1"><v>' . $totalBookingCustomers . '</v></c>';
            $worksheet2 .= '<c r="C' . $rowIndex2 . '" s="1"><v>' . $totalBookingCount . '</v></c>';
            $worksheet2 .= '<c r="D' . $rowIndex2 . '" s="5"><v>' . round($totalBookingRevenue + $totalBookingDiscount) . '</v></c>';
            $worksheet2 .= '<c r="E' . $rowIndex2 . '" s="5"><v>' . round($totalBookingDiscount) . '</v></c>';
            $worksheet2 .= '<c r="F' . $rowIndex2 . '" s="5"><v>' . round($totalBookingRevenue) . '</v></c>';
            $worksheet2 .= '</row>';
        }
        
        $worksheet2 .= '</sheetData>';
        $worksheet2 .= '<mergeCells>';
        $worksheet2 .= '<mergeCell ref="A1:F1"/>'; // Title
        $worksheet2 .= '<mergeCell ref="A2:F2"/>'; // Subtitle
        $worksheet2 .= '</mergeCells>';
        $worksheet2 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet2.xml', $worksheet2);
    }

    /**
     * Tạo file XLSX thực sự cho báo cáo theo tổng thu (loại khách hàng)
     */
    private function generateCustomerReportXlsx($zip, $reports, $orders, $startDate, $endDate, $totalSumaryRevenue){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        // OPTIMIZATION: Preload ALL data needed for this report (giảm hàng trăm N+1 queries)
        $preloaded = $this->preloadOrderProductsWithDetails($orders);
        $preloadedOrderProducts = $preloaded['order_products'];
        $preloadedProducts = $preloaded['products'];
        $preloadedCatalogues = $preloaded['product_catalogues'];
        
        // Kiểm tra logo file
        $logoPath = public_path('userfiles/image/logo/PHUSA.png');
        $hasLogo = file_exists($logoPath);
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Default Extension="png" ContentType="image/png"/>';
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels - thêm drawing relationship nếu có logo (giống file công nợ)
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
        $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        if ($hasLogo) {
            $workbookRels .= '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="drawings/drawing1.xml"/>';
        }
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        
        // Thêm logo nếu có
        if ($hasLogo) {
            $imageContent = file_get_contents($logoPath);
            $zip->addFromString('xl/media/image1.png', $imageContent);
        }

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Orders (Đơn hàng)'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Bookings (Đặt lịch)'), ENT_XML1, 'UTF-8') . '" sheetId="2" r:id="rId2"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml với đầy đủ styles theo BaoCaoTONG.html
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        
        // Định nghĩa number formats - theo BaoCaoTONG.html
        $styles .= '<numFmts count="3">';
        $styles .= '<numFmt numFmtId="164" formatCode="General"/>'; 
        $styles .= '<numFmt numFmtId="165" formatCode="0"/>'; // Integer (cho Số lượng, Chiều dài)
        $styles .= '<numFmt numFmtId="166" formatCode="#,##0_ "/>'; // Number với separator và khoảng trắng phải (cho Doanh thu)
        $styles .= '</numFmts>';
        
        // Fonts - theo BaoCaoTONG.html
        $styles .= '<fonts count="7">';
        $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 0: Normal Times New Roman
        $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 1: Bold Times New Roman
        $styles .= '<font><b/><sz val="20"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 2: Title 20pt Bold Aptos Narrow
        $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 3: Normal 11pt Aptos Narrow
        $styles .= '<font><b/><sz val="22"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 4: Large 22pt Bold Aptos Narrow
        $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 5: Bold 11pt Aptos Narrow
        $styles .= '<font><b/><sz val="14"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 6: Bold 14pt Times New Roman (Summary text)
        $styles .= '</fonts>';
        
        // Fills - theo BaoCaoTONG.html
        $styles .= '<fills count="6">';
        $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: No fill
        $styles .= '<fill><patternFill patternType="gray125"/></fill>'; // 1: Default gray
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="D0D0D0"/></patternFill></fill>'; // 2: Header Gray (#D0D0D0)
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E8E8E8"/></patternFill></fill>'; // 3: Light Gray (#E8E8E8)
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="94CA81"/></patternFill></fill>'; // 4: Green (#94CA81)
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFF"/></patternFill></fill>'; // 5: White
        $styles .= '</fills>';
        
        // Borders - theo BaoCaoTONG.html
        $styles .= '<borders count="3">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
        $styles .= '<border><left style="thin"><color rgb="000000"/></left><right style="thin"><color rgb="000000"/></right><top style="thin"><color rgb="000000"/></top><bottom style="thin"><color rgb="000000"/></bottom><diagonal/></border>'; // 1: All borders thin
        $styles .= '<border><left style="thin"><color rgb="000000"/></left><right style="thin"><color rgb="000000"/></right><top/><bottom style="thin"><color rgb="000000"/></bottom><diagonal/></border>'; // 2: Left/right + bottom border (giu ke ngang duoi o merge)
        $styles .= '</borders>';
        
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        
        // Cell formats - theo BaoCaoTONG.html
        $styles .= '<cellXfs count="27">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        
        // 2: Title - Bold 20pt Aptos Narrow, center, no border
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle" wrapText="1"/></xf>';
        
        // 3: Subtitle - 11pt Aptos Narrow, center
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 4: Number format without border
        $styles .= '<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'; 
        
        // 5: Summary Currency - Bold, Light Gray background, border, right align
        $styles .= '<xf numFmtId="166" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 6: Header - Bold Times New Roman, Gray background (#D0D0D0), border, center
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>';
        
        // 7: STT cell - Times New Roman, White background, border, center, integer format
        $styles .= '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 8: Data cell - Times New Roman, White background, border, left align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 9: Data cell - Aptos Narrow, White background, border
        $styles .= '<xf numFmtId="0" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 10: Currency cell - White background, border, right align, với format " 2,026,000 " (có khoảng trắng)
        $styles .= '<xf numFmtId="166" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 11: Header - Bold Aptos Narrow, Gray background, border, center, bottom align
        $styles .= '<xf numFmtId="0" fontId="5" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        
        // 12: STT data - Times New Roman, White, border, center
        $styles .= '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 13: Product name - Times New Roman, White, border
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 14: Group name - Times New Roman, White, border
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 15: Quantity/Length - Aptos Narrow, White, border, integer format
        $styles .= '<xf numFmtId="165" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 16: Revenue - Aptos Narrow, White, border, right align with space " 2,026,000 "
        $styles .= '<xf numFmtId="166" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 17: Group revenue (merged cell) - Aptos Narrow, White, border, right align
        $styles .= '<xf numFmtId="166" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 18: STT (row 2) - bottom align
        $styles .= '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        
        // 19: Product name (row 2) - bottom align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        
        // 20: Quantity (row 2) - bottom align
        $styles .= '<xf numFmtId="165" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        
        // 21: Total label - Bold Aptos Narrow, center, no border
        $styles .= '<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        
        // 22: Total amount - Bold 22pt Aptos Narrow, number format, no border
        $styles .= '<xf numFmtId="166" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"><alignment vertical="bottom"/></xf>';
        
        // 23: Text cell với right alignment (cho cột Thời gian) - Times New Roman, White, border, right align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 24: Text cell với center alignment (cho cột Miền và Tỉnh) - Times New Roman, White, border, center align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 25: Summary text - Bold 14pt Times New Roman, no border (cho TỔNG DOANH THU, Tổng doanh thu:, Đã thanh toán:, Còn lại:)
        $styles .= '<xf numFmtId="0" fontId="6" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
        
        // 26: Summary Currency - Bold 14pt Times New Roman, Light Gray background, border, right align (cho giá trị số)
        $styles .= '<xf numFmtId="166" fontId="6" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 27: Merged cell empty (only left and right borders) - White background, only vertical borders
        $styles .= '<xf numFmtId="0" fontId="3" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Orders - Chi tiết 30 cột (thêm cột Premium.01: SL Premimum.01 và Chiều dài Premimum.01)
        $worksheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet1 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' . ($hasLogo ? ' xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"' : '') . '>';
        $worksheet1 .= '<cols>';
        // Tăng độ rộng tất cả các cột lên ~1.5 lần để dễ đọc hơn
        // 30 cột: STT, ID, Thời gian, Đơn vị, Khách hàng, Miền, Tỉnh, PO#, Sản phẩm, Nhóm, Quy cách, Số lượng, Tổng chiều dài, Phí Ship, Thành tiền, Tổng thành tiền, Dạng Oligo, Đã thanh toán, Còn lại, Ngày thanh toán, QTL, SL Premimum.00, Chiều dài Premimum.00, SL Premimum.01, Chiều dài Premimum.01, SL Premimum.02, Chiều dài Premimum.02, Phân loại, Ghi chú, Hóa đơn
        $columnWidths = [75, 150, 300, 450, 225, 180, 150, 270, 300, 150, 180, 120, 120, 150, 120, 180, 180, 150, 180, 120, 180, 150, 150, 150, 150, 150, 150, 150, 250, 250, 250];
        foreach ($columnWidths as $index => $width) {
            $col = chr(65 + ($index % 26));
            if ($index >= 26) {
                $col = 'A' . chr(65 + ($index % 26));
            }
            $worksheet1 .= '<col min="' . ($index + 1) . '" max="' . ($index + 1) . '" width="' . ($width / 7) . '" customWidth="1"/>';
        }
        $worksheet1 .= '</cols>';
        $worksheet1 .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title row - merge B1:H1 (7 cột) để canh giữa
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '" ht="45" customHeight="1">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột A trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM) THEO LOẠI KHÁCH HÀNG'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style2: Title 20pt Bold, center
        // Các cột C-H để trống cho merge B1:H1
        for ($i = 2; $i < 8; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        // Các cột còn lại (I-AB) để trống
        for ($i = 8; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Subtitle row - Khoảng thời gian (merge B2:H2)
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '" customHeight="1">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột A trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style3: Subtitle center
        // Các cột C-H để trống cho merge B2:H2
        for ($i = 2; $i < 8; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        // Các cột còn lại (I-AB) để trống
        for ($i = 8; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // ========== PHẦN TỔNG HỢP THEO SẢN PHẨM/NHÓM SẢN PHẨM ==========
        // Header cho phần tổng hợp (style10, style11 theo BaoCaoTONG.html)
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('STT'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 1: STT - style10 (Times New Roman, #D0D0D0)
        $worksheet1 .= '<c r="C' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TÊN SP-DV'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 2: TÊN SP-DV - style10
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('NHÓM SP'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 3: NHÓM SP - style10
        $worksheet1 .= '<c r="E' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Số lượng'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 4: Số lượng - style10
        $worksheet1 .= '<c r="F' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng Chiều dài'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 5: Tổng Chiều dài - style11 (Aptos Narrow, #D0D0D0)
        $worksheet1 .= '<c r="G' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 6: Doanh thu - style11
        $worksheet1 .= '<c r="H' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu nhóm'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 7: Doanh thu nhóm - style10
        // Các cột còn lại để trống
        for ($i = 8; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // OPTIMIZATION: Sử dụng helper method calculateProductSummary() - giảm ~500 N+1 queries!
        $summary = $this->calculateProductSummary($orders, $preloadedOrderProducts, $preloadedProducts, $preloadedCatalogues);
        $productSummary = $summary['productSummary'];
        $groupSummary = $summary['groupSummary'];
        
        // Hiển thị dữ liệu tổng hợp
        $stt = 0;
        $currentGroup = '';
        $groupStartRow = 0;
        $groupRevenue = 0;
        $mergeCells = [];
        
        foreach ($productSummary as $key => $data) {
            $isNewGroup = ($currentGroup !== $data['group']);
            
            if ($isNewGroup && $currentGroup !== '') {
                // Lưu merge cell "Doanh thu nhóm" cho nhóm trước
                if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
                    $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
                }
            }
            
            if ($isNewGroup) {
                $currentGroup = $data['group'];
                $groupStartRow = $rowIndex + 1;
                $groupRevenue = $groupSummary[$currentGroup] ?? 0;
            }
            
            $stt++;
            $rowIndex++;
            $worksheet1 .= '<row r="' . $rowIndex . '">';
            $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
            
            // STT - style12 (Times New Roman, #FFFFFF, border, center) hoặc style18 (row 2)
            $sttStyle = ($stt == 1 || $isNewGroup) ? '12' : '18';
            $worksheet1 .= '<c r="B' . $rowIndex . '" s="' . $sttStyle . '"><v>' . $stt . '</v></c>';
            
            // TÊN SP-DV - style13 (Times New Roman, #FFFFFF, border) hoặc style19 (row 2)
            $nameStyle = ($stt == 1 || $isNewGroup) ? '13' : '19';
            $worksheet1 .= '<c r="C' . $rowIndex . '" s="' . $nameStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['product_name'] ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            
            // NHÓM SP - style14 (first row, no bottom border) hoặc style13 (other rows)
            $groupStyle = ($stt == 1 || $isNewGroup) ? '14' : '13';
            $worksheet1 .= '<c r="D' . $rowIndex . '" s="' . $groupStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['group'] ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            
            // Số lượng - style15 (Aptos Narrow, #FFFFFF, border) hoặc style20 (row 2)
            $qtyStyle = ($stt == 1 || $isNewGroup) ? '15' : '20';
            $worksheet1 .= '<c r="E' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['qty'] . '</v></c>';
            
            // Tổng Chiều dài - style15 hoặc style20
            $worksheet1 .= '<c r="F' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['total_length'] . '</v></c>';
            
            // Doanh thu - style16 (Aptos Narrow, #FFFFFF, border, number format)
            $worksheet1 .= '<c r="G' . $rowIndex . '" s="16"><v>' . round($data['revenue']) . '</v></c>';
            
            // Doanh thu nhóm - chỉ hiển thị ở dòng đầu tiên của mỗi nhóm - style17 (right align)
            if ($isNewGroup) {
                $worksheet1 .= '<c r="H' . $rowIndex . '" s="17"><v>' . round($groupRevenue) . '</v></c>';
            } else {
                $worksheet1 .= '<c r="H' . $rowIndex . '" s="27"/>'; // Để trống với style 27 (chỉ có border dọc) để giữ border dọc khi merge
            }
            
            // Các cột còn lại để trống
            for ($i = 8; $i < 31; $i++) {
                $col = $this->getExcelColumn($i);
                $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
            }
            $worksheet1 .= '</row>';
        }
        
        // Lưu merge cell "Doanh thu nhóm" cho nhóm cuối cùng
        if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
            $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
        }
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // ========== KẾT THÚC PHẦN TỔNG HỢP ==========
        
        // Tính tổng doanh thu
        $totalRevenue = 0;
        $totalPaid = 0;
        foreach ($orders as $order) {
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect(); // OPTIMIZED
            $subtotal = 0;
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            $orderTotal = max($subtotal + $vatAmount + $shippingFee, 0);
            $totalRevenue += $orderTotal;
            
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
                $totalPaid += $paidAmount;
            }
        }
        $totalRemaining = max($totalRevenue - $totalPaid, 0);
        
        // Summary rows
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG DOANH THU'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="C' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="26"><v>' . round($totalRevenue) . '</v></c>';
        for ($i = 4; $i < 9; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '<c r="J' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng doanh thu:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="K' . $rowIndex . '" s="26"><v>' . round($totalRevenue) . '</v></c>';
        $worksheet1 .= '<c r="L' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="M' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Còn lại:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="N' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="O' . $rowIndex . '" s="26"><v>' . round($totalRemaining) . '</v></c>';
        for ($i = 14; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 9; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '<c r="J' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Đã thanh toán:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="K' . $rowIndex . '" s="26"><v>' . round($totalPaid) . '</v></c>';
        for ($i = 11; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Header row - 30 cột (thêm cột Premium.01: SL Premimum.01 và Chiều dài Premimum.01)
        $rowIndex++;
        $headers = [
            'STT', 'ID', 'Thời gian', 'Đơn vị', 'Khách hàng', 'Miền', 'Tỉnh', 'PO#', 
            'Sản phẩm', 'Nhóm', 'Quy cách', 'Số lượng (SP)', 'SL (Thuộc Tính)', 'Phí Ship', 'Thành tiền', 
            'Tổng thành tiền', 'Dạng Oligo', 
            'Đã thanh toán', 'Còn lại', 'Ngày thanh toán', 'QTL',
            'SL Premimum.00', 'Chiều dài Premimum.00', 'SL Premimum.01', 
            'Chiều dài Premimum.01', 'SL Premimum.02', 'Chiều dài Premimum.02', 
            'Tổng chiều dài (mer)', 'Phân loại', 'Ghi chú', 'Hóa đơn'
        ];
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        foreach ($headers as $index => $header) {
            $col = $this->getExcelColumn($index);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral($header), ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        $worksheet1 .= '</row>';
        
        // Data rows - Sử dụng lại logic từ generateCustomerOrderRow
        $stt = 0;
        $orderMergeInfo = []; // Lưu thông tin merge cho mỗi order_id: [order_id => [startRow, endRow]]
        $orderRowCounts = []; // Đếm số hàng đã tạo cho mỗi order_id
        
        foreach ($orders as $order) {
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $poCodes = is_string($order->po_codes) ? json_decode($order->po_codes, true) : ($order->po_codes ?? []);
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect(); // OPTIMIZED
            $poCodesForSum = is_array($poCodes) ? $poCodes : [];
            $sumLines = $this->sumDisplayThanhTienLinesForCustomerOrderExport($orderProducts, $poCodesForSum);
            $orderGrandTotal = max(
                $sumLines + (float)($order->vat_amount ?? 0) + (float)($order->shipping ?? $cart['shippingFee'] ?? 0),
                0
            );
            
            // Đếm số hàng cho order_id này
            if (!isset($orderRowCounts[$order->id])) {
                $orderRowCounts[$order->id] = 0;
            }
            
            // Lưu startRow cho order_id này (nếu chưa có)
            if (!isset($orderMergeInfo[$order->id])) {
                $orderMergeInfo[$order->id] = ['startRow' => $rowIndex + 1, 'endRow' => null];
            }
            
            if (empty($poCodes) || !is_array($poCodes)) {
                if ($orderProducts->count() > 1) {
                    foreach ($orderProducts as $op) {
                        $stt++;
                        $rowIndex++;
                        $orderRowCounts[$order->id]++;
                        $isFirstRow = ($orderRowCounts[$order->id] == 1);
                        $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, collect([$op]), $cart, $notes, null, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                        $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                    }
                } else {
                    $stt++;
                    $rowIndex++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $orderProducts, $cart, $notes, null, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            } elseif ($this->shouldExportCustomerOrderOneRowPerProduct($orderProducts, $poCodes)) {
                $nPo = count($poCodes);
                $pIdx = 0;
                foreach ($orderProducts as $op) {
                    $stt++;
                    $rowIndex++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $poIdx = min($pIdx, max(0, $nPo - 1));
                    $poData = $poCodes[$poIdx] ?? [];
                    $pIdx++;
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, collect([$op]), $cart, $notes, $poData, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            } else {
                $poVariantFingerprintsEmitted = [];
                foreach ($poCodes as $poIndex => $poData) {
                    $poProducts = $this->filterOrderProductsForPoCode($orderProducts, $poCodes, $poIndex, $poData);
                    if ($this->isDuplicateMultiVariantPoExportRow($poVariantFingerprintsEmitted, $poProducts)) {
                        continue;
                    }
                    $stt++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $rowIndex++;
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $poProducts, $cart, $notes, $poData, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            }
        }
        
        $worksheet1 .= '</sheetData>';
        $worksheet1 .= '<mergeCells>';
        // Merge B1:H1 cho title (7 cột B, C, D, E, F, G, H) - canh giữa
        $worksheet1 .= '<mergeCell ref="B1:H1"/>';
        // Merge B2:H2 cho subtitle (7 cột) - canh giữa
        $worksheet1 .= '<mergeCell ref="B2:H2"/>';
        
        // Merge cells cho "Doanh thu nhóm" trong phần tổng hợp
        foreach ($mergeCells as $merge) {
            $col = $merge['col'] ?? '';
            $startRow = $merge['start'] ?? 0;
            $endRow = $merge['end'] ?? 0;
            // Chỉ merge nếu có ít nhất 2 hàng và cả startRow và endRow đều hợp lệ
            if (!empty($col) && $startRow > 0 && $endRow > 0 && $startRow < $endRow) {
                $worksheet1 .= '<mergeCell ref="' . $col . $startRow . ':' . $col . $endRow . '"/>';
            }
        }
        
        // Merge các cột cho các hàng cùng order_id
        // Các cột cần merge: Thời gian(2), Đơn vị(3), Khách hàng(4), Miền(5), Tỉnh(6), 
        // Phí Ship(13), Tổng thành tiền(15), Đã thanh toán(17), Còn lại(18), Ngày thanh toán(19), QTL(20),
        // Phân loại(28), Hóa đơn(30)
        // Khong merge nhom Premium (20-25) de hien thi dau "-" tren tung o.
        $columnsToMerge = [2, 3, 4, 5, 6, 13, 15, 17, 18, 19, 20, 28, 30];
        
        foreach ($orderMergeInfo as $orderId => $mergeInfo) {
            $startRow = $mergeInfo['startRow'] ?? 0;
            $endRow = $mergeInfo['endRow'] ?? 0;
            
            // Chỉ merge nếu có nhiều hơn 1 hàng và cả startRow và endRow đều hợp lệ
            if ($startRow > 0 && $endRow > 0 && $startRow < $endRow) {
                foreach ($columnsToMerge as $colIndex) {
                    $col = $this->getExcelColumn($colIndex);
                    $worksheet1 .= '<mergeCell ref="' . $col . $startRow . ':' . $col . $endRow . '"/>';
                }
            }
        }
        
        $worksheet1 .= '</mergeCells>';
        
        // Thêm logo ở góc trên bên trái (giống file công nợ)
        if ($hasLogo) {
            // Tạo xl/drawings/_rels/drawing1.xml.rels
            $drawingRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawingRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $drawingRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/>';
            $drawingRels .= '</Relationships>';
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $drawingRels);
            
            // Tạo xl/drawings/drawing1.xml
            // Logo ở hàng 1 (row 0), góc trên bên trái
            // EMU units: 1 inch = 914400 EMU
            $logoWidthEMU = (int)(2.42 * 914400);   // 2212848 EMU = 2.42 inch
            $logoHeightEMU = (int)(0.58 * 914400);  // 530352 EMU = 0.58 inch
            $logoOffsetX = 28575;      // 3px từ trái (≈ 0.03 inch)
            $logoOffsetY = 47625;      // 5px từ trên (≈ 0.05 inch)
            
            $drawing = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawing .= '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';
            $drawing .= '<xdr:oneCellAnchor>';
            // Logo bắt đầu từ cell A1 (row 0, col 0), offset từ góc trên bên trái
            $drawing .= '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>' . $logoOffsetX . '</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>' . $logoOffsetY . '</xdr:rowOff></xdr:from>';
            // Kích thước cố định
            $drawing .= '<xdr:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/>';
            $drawing .= '<xdr:pic>';
            $drawing .= '<xdr:nvPicPr>';
            $drawing .= '<xdr:cNvPr id="1" name="Logo" descr="Company Logo"/>';
            $drawing .= '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>';
            $drawing .= '</xdr:nvPicPr>';
            $drawing .= '<xdr:blipFill>';
            $drawing .= '<a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/>';
            $drawing .= '<a:stretch><a:fillRect/></a:stretch>';
            $drawing .= '</xdr:blipFill>';
            $drawing .= '<xdr:spPr>';
            $drawing .= '<a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/></a:xfrm>';
            $drawing .= '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
            $drawing .= '</xdr:spPr>';
            $drawing .= '</xdr:pic>';
            $drawing .= '<xdr:clientData/>';
            $drawing .= '</xdr:oneCellAnchor>';
            $drawing .= '</xdr:wsDr>';
            $zip->addFromString('xl/drawings/drawing1.xml', $drawing);
            
            // Tạo xl/worksheets/_rels/sheet1.xml.rels
            $sheetRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $sheetRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $sheetRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>';
            $sheetRels .= '</Relationships>';
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);
            
            // Thêm drawing reference vào worksheet
            $worksheet1 .= '<drawing r:id="rId1"/>';
        }
        
        $worksheet1 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet1);
        
        // Sheet 2: Bookings - Tổng hợp theo loại khách hàng
        $worksheet2 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet2 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet2 .= '<cols>';
        $worksheet2 .= '<col min="1" max="1" width="25" customWidth="1"/>';
        $worksheet2 .= '<col min="2" max="2" width="15" customWidth="1"/>';
        $worksheet2 .= '<col min="3" max="3" width="15" customWidth="1"/>';
        $worksheet2 .= '<col min="4" max="4" width="20" customWidth="1"/>';
        $worksheet2 .= '<col min="5" max="5" width="20" customWidth="1"/>';
        $worksheet2 .= '<col min="6" max="6" width="20" customWidth="1"/>';
        $worksheet2 .= '<col min="7" max="7" width="12" customWidth="1"/>';
        $worksheet2 .= '</cols>';
        $worksheet2 .= '<sheetData>';
        
        $rowIndex2 = 0;
        
        // Title
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU TỪ BOOKINGS (ĐẶT LỊCH) THEO LOẠI KHÁCH HÀNG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="C' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="D' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="E' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="F' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="G' . $rowIndex2 . '"/>';
        $worksheet2 .= '</row>';
        
        // Subtitle
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="C' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="D' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="E' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="F' . $rowIndex2 . '"/>';
        $worksheet2 .= '<c r="G' . $rowIndex2 . '"/>';
        $worksheet2 .= '</row>';
        
        // Empty row
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '"><c r="A' . $rowIndex2 . '"/><c r="B' . $rowIndex2 . '"/><c r="C' . $rowIndex2 . '"/><c r="D' . $rowIndex2 . '"/><c r="E' . $rowIndex2 . '"/><c r="F' . $rowIndex2 . '"/><c r="G' . $rowIndex2 . '"/></row>';
        
        // Header
        $rowIndex2++;
        $worksheet2 .= '<row r="' . $rowIndex2 . '">';
        $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Loại khách hàng'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL khách'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="C' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL đặt lịch'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="D' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tiền hàng (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="E' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng chiết khấu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="F' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '<c r="G' . $rowIndex2 . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tỉ lệ'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet2 .= '</row>';
        
        $bookingReports = $reports['bookings'] ?? [];
        $totalBookingRevenue = array_sum(array_map(function($r) { return (float)$r['sum_revenue'] - (float)$r['sum_discount']; }, $bookingReports));
        $totalBookingDiscount = array_sum(array_map(function($r) { return (float)$r['sum_discount']; }, $bookingReports));
        $totalBookingCustomers = array_sum(array_map(function($r) { return (int)$r['count_customer']; }, $bookingReports));
        $totalBookingCount = array_sum(array_map(function($r) { return (int)$r['count_order']; }, $bookingReports));
        
        foreach($bookingReports as $report){
            $revenue = (float)$report['sum_revenue'] - (float)$report['sum_discount'];
            $rate = $totalBookingRevenue > 0 ? ($revenue / $totalBookingRevenue) * 100 : 0;
            
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '" ht="20">';
            $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($report['source_name'] ?? $this->tReportLiteral('Chưa xác định'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="7"><v>' . (int)$report['count_customer'] . '</v></c>';
            $worksheet2 .= '<c r="C' . $rowIndex2 . '" s="7"><v>' . (int)$report['count_order'] . '</v></c>';
            $worksheet2 .= '<c r="D' . $rowIndex2 . '" s="10"><v>' . round((float)$report['sum_revenue']) . '</v></c>';
            $worksheet2 .= '<c r="E' . $rowIndex2 . '" s="10"><v>' . round((float)$report['sum_discount']) . '</v></c>';
            $worksheet2 .= '<c r="F' . $rowIndex2 . '" s="10"><v>' . round($revenue) . '</v></c>';
            $worksheet2 .= '<c r="G' . $rowIndex2 . '" s="7"><v>' . round($rate, 1) . '</v></c>';
            $worksheet2 .= '</row>';
        }
        
        // Summary row - Bold with gray background (style 1 and 5)
        if (!empty($bookingReports)) {
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '"><c r="A' . $rowIndex2 . '"/><c r="B' . $rowIndex2 . '"/><c r="C' . $rowIndex2 . '"/><c r="D' . $rowIndex2 . '"/><c r="E' . $rowIndex2 . '"/><c r="F' . $rowIndex2 . '"/><c r="G' . $rowIndex2 . '"/></row>';
            $rowIndex2++;
            $worksheet2 .= '<row r="' . $rowIndex2 . '" ht="25">';
            $worksheet2 .= '<c r="A' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet2 .= '<c r="B' . $rowIndex2 . '" s="1"><v>' . $totalBookingCustomers . '</v></c>';
            $worksheet2 .= '<c r="C' . $rowIndex2 . '" s="1"><v>' . $totalBookingCount . '</v></c>';
            $worksheet2 .= '<c r="D' . $rowIndex2 . '" s="5"><v>' . round($totalBookingRevenue + $totalBookingDiscount) . '</v></c>';
            $worksheet2 .= '<c r="E' . $rowIndex2 . '" s="5"><v>' . round($totalBookingDiscount) . '</v></c>';
            $worksheet2 .= '<c r="F' . $rowIndex2 . '" s="5"><v>' . round($totalBookingRevenue) . '</v></c>';
            $worksheet2 .= '<c r="G' . $rowIndex2 . '" s="1" t="inlineStr"><is><t>100%</t></is></c>';
            $worksheet2 .= '</row>';
        }
        
        $worksheet2 .= '</sheetData>';
        $worksheet2 .= '<mergeCells>';
        $worksheet2 .= '<mergeCell ref="A1:G1"/>'; // Title
        $worksheet2 .= '<mergeCell ref="A2:G2"/>'; // Subtitle
        $worksheet2 .= '</mergeCells>';
        $worksheet2 .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet2.xml', $worksheet2);
        
        // Tạo xl/worksheets/_rels/sheet2.xml.rels (cần thiết cho Excel, dù trống)
        $sheet2Rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheet2Rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $sheet2Rels .= '</Relationships>';
        $zip->addFromString('xl/worksheets/_rels/sheet2.xml.rels', $sheet2Rels);
    }
    
    /**
     * Helper method để lấy tên cột Excel (A, B, ..., Z, AA, AB, ...)
     */
    private function getExcelColumn($index) {
        $col = '';
        $index++; // Convert 0-based to 1-based
        while ($index > 0) {
            $index--; // Convert to 0-based for modulo
            $col = chr(65 + ($index % 26)) . $col;
            $index = intval($index / 26);
        }
        return $col;
    }
    
    /**
     * Lọc order_product theo 1 mục po_codes (product_type).
     */
    private function filterOrderProductsForPoCode($orderProducts, array $poCodes, int $poIndex, $poData)
    {
        $poProducts = $orderProducts;
        $matchedByType = false;
        if (isset($poData['product_type'])) {
            $sameTypeCount = 0;
            for ($i = 0; $i < $poIndex; $i++) {
                if (isset($poCodes[$i]['product_type']) && $poCodes[$i]['product_type'] === $poData['product_type']) {
                    $sameTypeCount++;
                }
            }
            $matchingProducts = [];
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                if (isset($option['product_type']) && $option['product_type'] === $poData['product_type']) {
                    $matchingProducts[] = $op;
                }
            }
            if (isset($matchingProducts[$sameTypeCount])) {
                $poProducts = collect([$matchingProducts[$sameTypeCount]]);
                $matchedByType = true;
            } elseif (!empty($matchingProducts)) {
                $poProducts = collect($matchingProducts);
                $matchedByType = true;
            }
        }

        // Map PO -> order_product theo ID trong po_codes.products.
        // Luu y: ID PO co the la composite (vd: 190_multi_...).
        if (!$matchedByType && isset($poData['products']) && is_array($poData['products']) && !empty($poData['products'])) {
            $poProductIds = [];
            $poBaseIds = [];
            foreach ($poData['products'] as $p) {
                if (!is_array($p)) {
                    continue;
                }
                if (!empty($p['id'])) {
                    $rawId = (string)$p['id'];
                    $poProductIds[] = $rawId;
                    $baseId = $this->extractBaseProductId($rawId);
                    if ($baseId > 0) {
                        $poBaseIds[] = $baseId;
                    }
                }
            }
            $poProductIds = array_values(array_unique(array_filter($poProductIds)));
            $poBaseIds = array_values(array_unique(array_filter($poBaseIds)));

            if (!empty($poProductIds) || !empty($poBaseIds)) {
                $byId = collect($orderProducts)->filter(function ($op) use ($poProductIds, $poBaseIds) {
                    $opProductId = (string)($op->product_id ?? '');
                    if (in_array($opProductId, $poProductIds, true)) {
                        return true;
                    }
                    $opBaseId = $this->extractBaseProductId($opProductId);
                    return $opBaseId > 0 && in_array($opBaseId, $poBaseIds, true);
                })->values();
                if ($byId->count() > 0) {
                    return $byId;
                }
            }
        }

        // Nếu vẫn không map được thì trả rỗng để không nhân bản sai dữ liệu.
        if (!$matchedByType) {
            return collect();
        }

        return $poProducts;
    }

    /**
     * Xuất 1 dòng Excel cho mỗi dòng order_product (giá từng sản phẩm).
     * true: 1 PO + nhiều SP, hoặc nhiều PO nhưng mọi PO đều map cả đơn (không tách được theo PO).
     */
    private function shouldExportCustomerOrderOneRowPerProduct($orderProducts, array $poCodes): bool
    {
        $n = $orderProducts->count();
        if ($n <= 1 || empty($poCodes)) {
            return false;
        }
        $nPo = count($poCodes);
        if ($nPo === 1) {
            return true;
        }
        $idsFull = $orderProducts->pluck('id')->sort()->values()->toArray();
        foreach ($poCodes as $poIndex => $poData) {
            $pp = $this->filterOrderProductsForPoCode($orderProducts, $poCodes, $poIndex, $poData);
            if ($pp->count() !== $n) {
                return false;
            }
            if ($pp->pluck('id')->sort()->values()->toArray() !== $idsFull) {
                return false;
            }
        }
        return true;
    }

    /**
     * Tổng cột "Thành tiền" theo đúng số dòng xuất (nhiều PO/mệnh giá = nhiều dòng),
     * để cột "Tổng thành tiền" = tổng các dòng đó (+ VAT, phí ship ở bước sau).
     */
    private function sumDisplayThanhTienLinesForCustomerOrderExport($orderProducts, array $poCodes): float
    {
        if (!$orderProducts || $orderProducts->count() === 0) {
            return 0.0;
        }
        $sum = 0.0;
        if (empty($poCodes) || !is_array($poCodes)) {
            foreach ($orderProducts as $op) {
                $sum += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            return $sum;
        }
        if ($this->shouldExportCustomerOrderOneRowPerProduct($orderProducts, $poCodes)) {
            foreach ($orderProducts as $op) {
                $sum += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            return $sum;
        }
        foreach ($poCodes as $poIndex => $poData) {
            $poProducts = $this->filterOrderProductsForPoCode($orderProducts, $poCodes, (int)$poIndex, $poData);
            foreach ($poProducts as $op) {
                $sum += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
        }
        return $sum;
    }

    /**
     * Tạo một row dữ liệu chi tiết cho order trong XLSX format
     * @param $allOrderProducts: Toàn bộ order products của order (dùng để tính Premium), có thể null nếu không có
     * @param float|null $orderGrandTotal Tổng đơn (tổng thành tiền các dòng + VAT + ship); ghi mọi dòng trong vùng merge để Excel/WPS hiển thị đúng
     */
    private function generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $orderProducts, $cart, $notes, $poData = null, $isFirstRow = true, $allOrderProducts = null, $orderGrandTotal = null, $preloadedProducts = [], $preloadedCatalogues = []) {
        $row = '<row r="' . $rowIndex . '" ht="20">';
        
        // STT - style 7 (center, border)
        $col = $this->getExcelColumn(0);
        $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $stt . '</v></c>';
        
        // ID - style 7 (center, border)
        $col = $this->getExcelColumn(1);
        $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . ($order->id ?? 0) . '</v></c>';
        
        // Thời gian - style 23 (right align, border) - Chỉ hiển thị ở hàng đầu tiên (sẽ merge)
        $col = $this->getExcelColumn(2);
        if ($isFirstRow) {
            $createdAt = $order->created_at ? date('d/m/Y H:i', strtotime($order->created_at)) : '';
            $row .= '<c r="' . $col . $rowIndex . '" s="23" t="inlineStr"><is><t>' . htmlspecialchars($createdAt, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="23"/>'; // Cell trống với border để merge
        }
        
        // Đơn vị - style 8 (left, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(3);
        if ($isFirstRow) {
            // Ưu tiên lấy từ customers table (người đặt hàng), fallback về orders.company (có thể là shipping)
            $company = $order->customer_company ?? $order->company ?? '';
            $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($company, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="8"/>'; // Cell trống với border để merge
        }
        
        // Khách hàng - style 8 (left, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(4);
        if ($isFirstRow) {
            // Ưu tiên lấy từ customers table (người đặt hàng), fallback về orders.fullname (có thể là shipping)
            $customerName = $order->customer_name ?? $order->fullname ?? '';
            $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($customerName, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="8"/>'; // Cell trống với border để merge
        }
        
        // Miền - style 24 (center, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(5);
        if ($isFirstRow) {
            $region = $order->distribution_name ?? '';
            $row .= '<c r="' . $col . $rowIndex . '" s="24" t="inlineStr"><is><t>' . htmlspecialchars($region, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="24"/>'; // Cell trống với border để merge
        }
        
        // Tỉnh - style 24 (center, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(6);
        if ($isFirstRow) {
            $row .= '<c r="' . $col . $rowIndex . '" s="24" t="inlineStr"><is><t>' . htmlspecialchars($order->province_name ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="24"/>'; // Cell trống với border để merge
        }
        
        // PO# - style 8 (left, border)
        $col = $this->getExcelColumn(7);
        $poCode = $poData ? ($poData['po_code'] ?? '') : ($order->po_code ?? '');
        $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($poCode, ENT_XML1, 'UTF-8') . '</t></is></c>';
        
        // Sản phẩm - Ưu tiên lấy từ poData['products'] để mỗi PO chỉ hiển thị đúng sản phẩm của PO đó
        $col = $this->getExcelColumn(8);
        $productName = '';
        if ($poData && isset($poData['products']) && is_array($poData['products']) && !empty($poData['products'])) {
            $names = [];
            foreach ($poData['products'] as $p) {
                $n = $this->stripProductAttributeCountSuffix((string)($p['name'] ?? ''));
                if ($n !== '') {
                    $names[] = $n;
                }
            }
            $productName = !empty($names) ? implode(', ', array_unique($names)) : '';
        }
        if (empty($productName) && $orderProducts->count() > 0) {
            $productNames = [];
            foreach ($orderProducts as $op) {
                $name = $this->getProductName($op, $preloadedProducts);
                if (!empty($name)) {
                    $productNames[] = $name;
                }
            }
            $productName = !empty($productNames) ? implode(', ', array_unique($productNames)) : '';
        }
        $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($productName, ENT_XML1, 'UTF-8') . '</t></is></c>';
        
        // Nhóm - Sử dụng lại logic từ generateCustomerOrderRow
        $col = $this->getExcelColumn(9);
        $group = $this->determineGroupFromOrder($order, $orderProducts, $poData, $preloadedProducts, $preloadedCatalogues);
        $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($group, ENT_XML1, 'UTF-8') . '</t></is></c>';
        
        // Quy cách - ưu tiên thuộc tính/modification của chính dòng PO
        $col = $this->getExcelColumn(10);
        $specification = '';
        if ($poData && isset($poData['products']) && is_array($poData['products'])) {
            $poSpecs = [];
            foreach ($poData['products'] as $p) {
                if (!is_array($p)) {
                    continue;
                }
                // Cột Quy cách: mã SP + (SL: N) từ snapshot PO; không gắn spec/delivery
                $spec = '';
                if (!empty($p['variant_code'])) {
                    $spec = trim((string)$p['variant_code']);
                } elseif (!empty($p['variant_sku'])) {
                    $spec = trim((string)$p['variant_sku']);
                }
                if ($spec !== '') {
                    $poQty = (int)($p['qty'] ?? 0);
                    if ($poQty < 1) {
                        $poQty = 1;
                    }
                    if ($poQty > 1) {
                        $spec .= ' (SL: ' . $poQty . ')';
                    }
                }
                if ($spec !== '' && !in_array($spec, $poSpecs, true)) {
                    $poSpecs[] = $spec;
                }
            }
            if (!empty($poSpecs)) {
                $specification = implode(', ', $poSpecs);
            }
        }

        if ($specification === '') {
            $specification = $this->determineSpecificationFromOrder($orderProducts);
        }
        if ($specification === '' && $allOrderProducts !== null && $allOrderProducts->count() > 0 && $poData && isset($poData['products']) && is_array($poData['products'])) {
            // Fallback theo tên PO -> order_product để lấy selected_variants cụ thể khi map PO bị lệch.
            $poNames = [];
            foreach ($poData['products'] as $p) {
                if (is_array($p) && !empty($p['name'])) {
                    $name = strtolower(trim((string)$p['name']));
                    $name = preg_replace('/\s+/', ' ', $name);
                    if ($name !== '') {
                        $poNames[] = $name;
                    }
                }
            }
            $poNames = array_values(array_unique($poNames));
            if (!empty($poNames)) {
                $matchedByName = collect($allOrderProducts)->filter(function ($op) use ($poNames) {
                    $opName = strtolower(trim((string)($op->name ?? '')));
                    $opName = preg_replace('/\s+/', ' ', $opName);
                    if ($opName === '') {
                        return false;
                    }
                    return in_array($opName, $poNames, true);
                })->values();

                if ($matchedByName->count() > 0) {
                    $specification = $this->determineSpecificationFromOrder($matchedByName);
                }
            }
        }
        $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($specification, ENT_XML1, 'UTF-8') . '</t></is></c>';
        
        // Số lượng (SP) - tổng số lượng sản phẩm; với multi-variant = tổng quantity từng thuộc tính (vd 2+3=5)
        $col = $this->getExcelColumn(11);
        $qty = $this->calculateQuantitySpForRow($orderProducts, $poData);
        $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $qty . '</v></c>';
        
        // Tổng chiều dài (mer) - style 7 (center, border) - Chỉ tính cho sản phẩm của PO này
        $totalLength = 0;
        $productsToCount = $orderProducts;
        if ($productsToCount && $productsToCount->count() > 0) {
            foreach ($productsToCount as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                
                // Nếu có oligo_sequences, tính tổng length từ tất cả sequences
                if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                    foreach ($option['oligo_sequences'] as $seq) {
                        $length = (int)($seq['length'] ?? 0);
                        $totalLength += $length;
                    }
                } else {
                    // Fallback: lấy từ option['length'] hoặc option['mer']
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $totalLength += $length * (int)($op->qty ?? 1);
                }
            }
        }
        
        // SL (Thuộc Tính) - style 7 (center, border)
        $col = $this->getExcelColumn(12);
        $attributeQty = $this->calculateAttributeQtyForRow($orderProducts, $poData);
        if ($attributeQty > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $attributeQty . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }

        // Phí Ship - style 10 (number format, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(13);
        if ($isFirstRow) {
            $shippingFee = (float)($order->shipping ?? $cart['shippingFee'] ?? 0);
            $row .= '<c r="' . $col . $rowIndex . '" s="10"><v>' . ($shippingFee > 0 ? round($shippingFee) : 0) . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="10"/>'; // Cell trống với border để merge
        }
        
        // Thành tiền - style 10 (number format, border) - Lấy từ poData['products'] hoặc orderProducts của PO này
        $col = $this->getExcelColumn(14);
        $subtotal = 0;
        if ($poData && isset($poData['products']) && is_array($poData['products'])) {
            foreach ($poData['products'] as $p) {
                $subtotal += (float)($p['price'] ?? 0) * (int)($p['qty'] ?? 0);
            }
        }
        if ($subtotal <= 0 && $orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
        }
        $row .= '<c r="' . $col . $rowIndex . '" s="10"><v>' . round($subtotal) . '</v></c>';
        
        // Tổng thành tiền - ghi cùng giá trị trên mọi dòng (ô merge) để luôn hiển thị tổng = tổng các dòng Thành tiền + VAT + phí ship
        $col = $this->getExcelColumn(15);
        if ($orderGrandTotal !== null) {
            $totalAmount = max((float)$orderGrandTotal, 0);
        } else {
            $vatAmount = (float)($order->vat_amount ?? 0);
            $allSubtotal = 0;
            $productsForTotal = ($allOrderProducts !== null && $allOrderProducts->count() > 0) ? $allOrderProducts : $orderProducts;
            foreach ($productsForTotal as $op) {
                $allSubtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            $totalAmount = max($allSubtotal + $vatAmount + (float)($order->shipping ?? $cart['shippingFee'] ?? 0), 0);
        }
        $row .= '<c r="' . $col . $rowIndex . '" s="10"><v>' . round($totalAmount) . '</v></c>';
        
        // Dạng Oligo - chỉ hiển thị cho PO thuộc nhóm Oligo để tránh nhiễu dữ liệu
        $col = $this->getExcelColumn(16);
        $oligoType = '';
        $isOligoPo = false;
        if ($poData) {
            $productType = strtolower(trim((string)($poData['product_type'] ?? '')));
            $poCodeForType = strtolower(trim((string)($poData['po_code'] ?? '')));
            $isOligoPo = (
                strpos($productType, 'oli') !== false ||
                strpos($productType, 'oligo') !== false ||
                strpos($poCodeForType, 'oli-') === 0
            );
        }

        if ($isOligoPo) {
            $oligoProducts = $orderProducts;

            // Fallback: nếu map theo product_type bị rỗng, lấy sản phẩm có dấu hiệu oligo từ toàn đơn.
            if (($oligoProducts === null || $oligoProducts->count() === 0) && $allOrderProducts !== null && $allOrderProducts->count() > 0) {
                $oligoProducts = $allOrderProducts->filter(function ($op) {
                    $option = $this->decodeOrderProductOptionToArray($op);
                    if (!is_array($option)) {
                        return false;
                    }
                    if (!empty($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                        return true;
                    }
                    $format = strtolower(trim((string)($option['format'] ?? $option['oligo_form'] ?? '')));
                    return in_array($format, ['dry', 'solution'], true);
                })->values();
            }

            $oligoType = $this->determineOligoType($oligoProducts);
        } else {
            // Trường hợp không tách theo PO: giữ hành vi cũ
            $oligoType = $this->determineOligoType($orderProducts);
        }
        $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($oligoType, ENT_XML1, 'UTF-8') . '</t></is></c>';
        
        // Tính Premium theo chính dòng hiện tại để dữ liệu nằm đúng vị trí cột/hàng
        $productsForPremium = $orderProducts;
        
        // Đã thanh toán - style 10 (number format, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(17);
        if ($isFirstRow) {
            $paidAmount = 0;
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
            }
            $row .= '<c r="' . $col . $rowIndex . '" s="10"><v>' . ($paidAmount > 0 ? round($paidAmount) : 0) . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="10"/>'; // Cell trống với border để merge
        }
        
        // Còn lại - style 10 (number format, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(18);
        if ($isFirstRow) {
            $paidAmount = 0;
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
            }
            $shippingFee = (float)($order->shipping ?? $cart['shippingFee'] ?? 0);
            if ($orderGrandTotal !== null) {
                $totalAmount = max((float)$orderGrandTotal, 0);
            } else {
                $vatAmount = (float)($order->vat_amount ?? 0);
                $subtotalForRemaining = 0;
                $productsForRemaining = ($allOrderProducts !== null && $allOrderProducts->count() > 0) ? $allOrderProducts : $orderProducts;
                foreach ($productsForRemaining as $op) {
                    $subtotalForRemaining += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
                }
                $totalAmount = max($subtotalForRemaining + $vatAmount + $shippingFee, 0);
            }
            $remaining = max($totalAmount - $paidAmount, 0);
            $row .= '<c r="' . $col . $rowIndex . '" s="10"><v>' . ($remaining > 0 ? round($remaining) : 0) . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="10"/>'; // Cell trống với border để merge
        }
        
        // Ngày thanh toán - style 23 (right, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(19);
        if ($isFirstRow) {
            $paymentDate = $this->getPaymentDate($notes);
            $row .= '<c r="' . $col . $rowIndex . '" s="23" t="inlineStr"><is><t>' . htmlspecialchars($paymentDate, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="23"/>'; // Cell trống với border để merge
        }
        
        // QTL - style 24 (center, border) - Chỉ hiển thị dấu check nếu thanh toán bằng QTL - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(20);
        if ($isFirstRow) {
            // Kiểm tra nếu đơn hàng thanh toán bằng QTL (accumulated_fund)
            $isQTLPayment = ($order->method === 'accumulated_fund' || $order->payment === 'fund');
            if ($isQTLPayment) {
                $row .= '<c r="' . $col . $rowIndex . '" s="24" t="inlineStr"><is><t>✓</t></is></c>';
            } else {
                $row .= '<c r="' . $col . $rowIndex . '" s="24"/>'; // Cell trống
            }
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="24"/>'; // Cell trống với border để merge
        }
        
        // SL Premimum.00 - style 7 (center, border)
        $col = $this->getExcelColumn(21);
        $premium00Qty = $this->calculatePremiumQty($productsForPremium, '0.0');
        if ($premium00Qty > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $premium00Qty . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }
        
        // Chiều dài Premimum.00 - style 7 (center, border)
        $col = $this->getExcelColumn(22);
        $premium00Length = $this->calculatePremiumLength($productsForPremium, '0.0');
        if ($premium00Length > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $premium00Length . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }
        
        // SL Premimum.01 - style 7 (center, border)
        $col = $this->getExcelColumn(23);
        $premium01Qty = $this->calculatePremiumQty($productsForPremium, '0.1');
        if ($premium01Qty > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $premium01Qty . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }
        
        // Chiều dài Premimum.01 - style 7 (center, border)
        $col = $this->getExcelColumn(24);
        $premium01Length = $this->calculatePremiumLength($productsForPremium, '0.1');
        if ($premium01Length > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $premium01Length . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }
        
        // SL Premimum.02 - style 7 (center, border)
        $col = $this->getExcelColumn(25);
        $premium02Qty = $this->calculatePremiumQty($productsForPremium, '0.2');
        if ($premium02Qty > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $premium02Qty . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }
        
        // Chiều dài Premimum.02 - style 7 (center, border)
        $col = $this->getExcelColumn(26);
        $premium02Length = $this->calculatePremiumLength($productsForPremium, '0.2');
        if ($premium02Length > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $premium02Length . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }

        // Tổng chiều dài (mer) được chuyển sau Chiều dài Premimum.02
        $col = $this->getExcelColumn(27);
        if ($totalLength > 0) {
            $row .= '<c r="' . $col . $rowIndex . '" s="7"><v>' . $totalLength . '</v></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="7" t="inlineStr"><is><t>-</t></is></c>';
        }
        // Phân loại (customer_type) - style 24 (center, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(28);
        if ($isFirstRow) {
            $customerType = $order->order_customer_type ?? $order->customer_customer_type ?? null;
            $classification = $this->getCustomerTypeLabel($customerType);
            $row .= '<c r="' . $col . $rowIndex . '" s="24" t="inlineStr"><is><t>' . htmlspecialchars($classification, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="24"/>'; // Cell trống với border để merge
        }
        
        // Ghi chú (description) - style 8 (left, border)
        $col = $this->getExcelColumn(29);
        // Lấy ghi chú từ field description của đơn hàng
        $noteText = $order->description ?? '';
        $row .= '<c r="' . $col . $rowIndex . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars($noteText, ENT_XML1, 'UTF-8') . '</t></is></c>';
        
        // Hóa đơn (invoice number) - style 24 (center, border) - Chỉ hiển thị ở hàng đầu tiên
        $col = $this->getExcelColumn(30);
        if ($isFirstRow) {
            // Ưu tiên hiển thị số hóa đơn (invoice_number)
            $invoiceNumber = $order->invoice_number ?? '';
            
            // Nếu không có số hóa đơn, hiển thị thông tin VAT
            if (empty($invoiceNumber)) {
                $invoiceInfo = '';
                if (!empty($order->vat_company) || !empty($order->tax_id)) {
                    $invoiceParts = [];
                    if (!empty($order->vat_company)) {
                        $invoiceParts[] = $order->vat_company;
                    }
                    if (!empty($order->tax_id)) {
                        $invoiceParts[] = 'MST: ' . $order->tax_id;
                    }
                    $invoiceInfo = implode(' - ', $invoiceParts);
                }
                $invoiceNumber = $invoiceInfo;
            }
            
            $row .= '<c r="' . $col . $rowIndex . '" s="24" t="inlineStr"><is><t>' . htmlspecialchars($invoiceNumber, ENT_XML1, 'UTF-8') . '</t></is></c>';
        } else {
            $row .= '<c r="' . $col . $rowIndex . '" s="24"/>'; // Cell trống với border để merge
        }
        
        $row .= '</row>';
        return $row;
    }
    
    // Helper methods để tái sử dụng logic
    private function determineGroupFromOrder($order, $orderProducts, $poData, $preloadedProducts = [], $preloadedCatalogues = []) {
        $group = '';
        
        if ($poData && isset($poData['product_type'])) {
            $productType = strtolower(trim((string)$poData['product_type']));
            // product_type='bio' la nhan qua chung, khong nen uu tien vi de sai nhom.
            // Chi uu tien map nhanh voi cac loai dac thu (premium/oligo...).
            if (!in_array($productType, ['bio'], true)) {
                $group = $this->determineGroupFromProductType($productType);
            }
        }
        
        if (empty($group) && $orderProducts->count() > 0) {
            $firstProduct = $orderProducts->first();
            $option = is_string($firstProduct->option) ? json_decode($firstProduct->option, true) : ($firstProduct->option ?? []);
            
            // Ưu tiên 1: Từ product_catalogue_id trong option - dùng preloaded data
            if (!empty($option['product_catalogue_id'])) {
                if (!empty($preloadedCatalogues) && isset($preloadedCatalogues[$option['product_catalogue_id']])) {
                    $group = $preloadedCatalogues[$option['product_catalogue_id']]->name ?? '';
                } else {
                    $productCatalogue = DB::table('product_catalogues')
                        ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                        ->where('product_catalogues.id', $option['product_catalogue_id'])
                        ->where('product_catalogue_language.language_id', $this->getCurrentLanguageId())
                        ->select('product_catalogue_language.name')
                        ->first();
                    if ($productCatalogue && !empty($productCatalogue->name)) {
                        $group = $productCatalogue->name;
                    }
                }
            }
            
            // Ưu tiên 2: Từ product.product_catalogue_id - dùng preloaded data (xử lý product_id composite)
            if (empty($group) && !empty($firstProduct->product_id)) {
                $lookupId = $this->extractBaseProductId($firstProduct->product_id);
                if ($lookupId > 0 && !empty($preloadedProducts) && isset($preloadedProducts[$lookupId])) {
                    $product = $preloadedProducts[$lookupId];
                    if (!empty($product->product_catalogue_id) && isset($preloadedCatalogues[$product->product_catalogue_id])) {
                        $group = $preloadedCatalogues[$product->product_catalogue_id]->name ?? '';
                    }
                } else {
                    $product = DB::table('products')->where('id', $lookupId)->first();
                    if ($product && $product->product_catalogue_id) {
                        $productCatalogue = DB::table('product_catalogues')
                            ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                            ->where('product_catalogues.id', $product->product_catalogue_id)
                            ->where('product_catalogue_language.language_id', $this->getCurrentLanguageId())
                            ->select('product_catalogue_language.name')
                            ->first();
                        if ($productCatalogue && !empty($productCatalogue->name)) {
                            $group = $productCatalogue->name;
                        }
                    }
                }
            }
            
            // Ưu tiên 3: Từ product_type trong option (fallback)
            if (empty($group) && !empty($option['product_type'])) {
                $productType = strtolower(trim($option['product_type']));
                $group = $this->determineGroupFromProductType($productType);
            }
        }
        
        return $group;
    }
    
    /**
     * Một mục quy cách cho mỗi trình tự oligo (không gộp trùng probe giữa các dòng — 3 trình tự cùng probe vẫn ra 3 mục).
     * Ưu tiên probe; không có probe thì gộp modifier/modification/5'/3' trong cùng một trình tự.
     *
     * @return string[]
     */
    private function collectOligoModificationsFromOption(array $option): array
    {
        $mods = [];
        if (empty($option['oligo_sequences']) || !is_array($option['oligo_sequences'])) {
            return $mods;
        }
        foreach ($option['oligo_sequences'] as $seq) {
            if (!is_array($seq)) {
                continue;
            }
            $probe = trim((string)($seq['probe'] ?? ''));
            if ($probe !== '') {
                $mods[] = $probe;
                continue;
            }
            $parts = [];
            foreach (['modifier', 'modification', 'five_prime_mod', 'three_prime_mod'] as $k) {
                $v = trim((string)($seq[$k] ?? ''));
                if ($v !== '' && !in_array($v, $parts, true)) {
                    $parts[] = $v;
                }
            }
            if ($parts !== []) {
                $mods[] = implode(' / ', $parts);
            }
        }

        return $mods;
    }

    /**
     * Thu thập chi tiết thuộc tính từ một product item trong po_codes.products.
     * Ưu tiên giữ giá trị cụ thể, bỏ các chuỗi kiểu "x thuộc tính".
     */
    private function extractDetailedAttributesFromPoProduct(array $poProduct): array
    {
        $results = [];
        $candidateKeys = [
            'attributes', 'attribute', 'selected_variants', 'variants', 'options',
            'labels', 'mods', 'modifiers', 'modifications', 'oligo_sequences'
        ];

        foreach ($candidateKeys as $k) {
            if (!array_key_exists($k, $poProduct)) {
                continue;
            }
            $this->flattenAttributeValues($poProduct[$k], $results);
        }

        // Một số field phẳng hay xuất hiện trong payload PO
        foreach (['label', 'labels', 'variant_spec', 'variant_name', 'specification', 'spec'] as $k) {
            if (!empty($poProduct[$k])) {
                $this->flattenAttributeValues($poProduct[$k], $results);
            }
        }

        $results = array_map(function ($v) {
            return trim((string)$v);
        }, $results);
        $results = array_values(array_unique(array_filter($results, function ($v) {
            return $v !== '' && !preg_match('/^\d+\s*thuộc tính$/iu', $v);
        })));

        return $results;
    }

    /**
     * Flatten recursive để lấy các giá trị text hữu ích cho thuộc tính.
     */
    private function flattenAttributeValues($value, array &$collector): void
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                if (is_array($v)) {
                    $this->flattenAttributeValues($v, $collector);
                    continue;
                }
                if (!is_scalar($v)) {
                    continue;
                }

                $key = strtolower((string)$k);
                if (in_array($key, ['name', 'value', 'label', 'spec', 'specification', 'code', 'modifier', 'modification', 'five_prime_mod', 'three_prime_mod', 'probe', 'oligo_form', 'format'], true)) {
                    $collector[] = (string)$v;
                }
            }
            return;
        }

        if (is_scalar($value)) {
            $collector[] = (string)$value;
        }
    }

    private function determineSpecificationFromOrder($orderProducts) {
        $specifications = [];
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $product) {
                $option = $this->decodeOrderProductOptionToArray($product);
                $productSpec = '';
                $oligoModifications = $this->collectOligoModificationsFromOption($option);
                
                // Ưu tiên 0: selected_variants — mã + (SL: N) chỉ khi N > 1
                if (isset($option['selected_variants']) && is_array($option['selected_variants']) && !empty($option['selected_variants'])) {
                    $variantParts = [];
                    foreach ($option['selected_variants'] as $selectedVariant) {
                        $variantCode = isset($selectedVariant['code']) ? trim((string)$selectedVariant['code']) : '';
                        if ($variantCode === '') {
                            continue;
                        }
                        $variantQuantity = isset($selectedVariant['quantity']) ? (int)$selectedVariant['quantity'] : 1;
                        if ($variantQuantity < 1) {
                            $variantQuantity = 1;
                        }
                        $line = $variantCode;
                        if ($variantQuantity > 1) {
                            $line .= ' (SL: ' . $variantQuantity . ')';
                        }
                        $variantParts[] = $line;
                    }
                    if (!empty($variantParts)) {
                        $productSpec = implode(', ', $variantParts);
                    }
                }

                // selected_variants: chỉ mã + SL, không nối modification oligo vào cùng cột
                if (!empty($productSpec) && !empty($option['selected_variants'])) {
                    if (!in_array($productSpec, $specifications)) {
                        $specifications[] = $productSpec;
                    }
                    continue;
                }

                if (!empty($productSpec)) {
                    if (!empty($oligoModifications)) {
                        $modStr = implode(', ', $oligoModifications);
                        if ($productSpec !== $modStr) {
                            $productSpec .= ' - ' . $modStr;
                        }
                    }
                    if (!in_array($productSpec, $specifications)) {
                        $specifications[] = $productSpec;
                    }
                    continue;
                }
                
                // Ưu tiên 1: Lấy thuộc tính sản phẩm từ product_variants
                if (!empty($product->product_id)) {
                    $variantUuid = null;
                    
                    // Thử lấy variant_uuid từ trường uuid của order_product (ưu tiên cao nhất)
                    if (!empty($product->uuid)) {
                        $variantUuid = $product->uuid;
                    } 
                    // Thử lấy variant_uuid từ option
                    elseif (isset($option['variant_uuid']) && !empty($option['variant_uuid'])) {
                        $variantUuid = $option['variant_uuid'];
                    }
                    
                    // Nếu có variant_uuid, lấy variant từ product_variants
                    if ($variantUuid) {
                        // Thử tìm bằng UUID trước
                        $variant = DB::table('product_variants')
                            ->where('uuid', $variantUuid)
                            ->where('product_id', $product->product_id)
                            ->first();
                        
                        // Nếu không tìm thấy bằng UUID, thử tìm bằng CODE
                        // (vì order_product.uuid có thể lưu CODE thay vì UUID thực sự)
                        if (!$variant) {
                            $variant = DB::table('product_variants')
                                ->where('code', $variantUuid)
                                ->where('product_id', $product->product_id)
                                ->first();
                        }
                        
                        // Nếu vẫn không tìm thấy, thử tìm bằng SKU
                        if (!$variant) {
                            $variant = DB::table('product_variants')
                                ->where('sku', $variantUuid)
                                ->where('product_id', $product->product_id)
                                ->first();
                        }
                        
                        if ($variant) {
                            // Lấy code từ variant (mã variant như SV04-002)
                            if (!empty($variant->code)) {
                                $productSpec = $variant->code;
                            } 
                            // Nếu không có code, thử lấy sku
                            elseif (!empty($variant->sku)) {
                                $productSpec = $variant->sku;
                            }
                            // Fallback: lấy specification
                            elseif (!empty($variant->specification)) {
                                $productSpec = $variant->specification;
                            } else {
                                // Nếu không có, lấy name từ variant_language
                                $variantLanguage = DB::table('product_variant_language')
                                    ->where('product_variant_id', $variant->id)
                                    ->where('language_id', $this->getCurrentLanguageId())
                                    ->first();
                                
                                if ($variantLanguage && !empty($variantLanguage->name)) {
                                    $productSpec = $variantLanguage->name;
                                }
                            }
                        }
                    }
                    
                    // Nếu chưa có, thử lấy variant đầu tiên của sản phẩm
                    if (empty($productSpec)) {
                        $variant = DB::table('product_variants')
                            ->where('product_id', $product->product_id)
                            ->where('publish', 1)
                            ->orderBy('id', 'asc')
                            ->first();
                        
                        if ($variant) {
                            // Lấy code từ variant (mã variant như SV04-002)
                            if (!empty($variant->code)) {
                                $productSpec = $variant->code;
                            } 
                            // Nếu không có code, thử lấy sku
                            elseif (!empty($variant->sku)) {
                                $productSpec = $variant->sku;
                            }
                            // Fallback: lấy specification
                            elseif (!empty($variant->specification)) {
                                $productSpec = $variant->specification;
                            } else {
                                $variantLanguage = DB::table('product_variant_language')
                                    ->where('product_variant_id', $variant->id)
                                    ->where('language_id', $this->getCurrentLanguageId())
                                    ->first();
                                
                                if ($variantLanguage && !empty($variantLanguage->name)) {
                                    $productSpec = $variantLanguage->name;
                                }
                            }
                        }
                    }
                }
                
                // Ưu tiên 2: Lấy từ option (hoặc dùng modification từ oligo_sequences nếu chưa có)
                if (empty($productSpec) && !empty($oligoModifications)) {
                    $productSpec = implode(', ', $oligoModifications);
                }
                if (empty($productSpec)) {
                        if (isset($option['specification']) && !empty($option['specification'])) {
                            $productSpec = $option['specification'];
                        } elseif (isset($option['variant_name']) && !empty($option['variant_name'])) {
                            $productSpec = $option['variant_name'];
                        } elseif (isset($option['plate_type']) && !empty($option['plate_type'])) {
                            $productSpec = $option['plate_type'];
                        } elseif (isset($option['probe_type']) && !empty($option['probe_type'])) {
                            $productSpec = $option['probe_type'];
                            if (isset($option['label']) && !empty($option['label'])) {
                                $labels = is_array($option['label']) ? $option['label'] : [$option['label']];
                                $productSpec .= ' (' . implode('; ', $labels) . ')';
                            }
                        } elseif (isset($option['variant_code']) && !empty($option['variant_code'])) {
                            $productSpec = $option['variant_code'];
                        } elseif (isset($option['variant_sku']) && !empty($option['variant_sku'])) {
                            $productSpec = $option['variant_sku'];
                        } elseif (isset($option['format'])) {
                            $productSpec = $option['format'] == 'dry' ? $this->tReportLiteral('Khô') : ($option['format'] == 'solution' ? $this->tReportLiteral('Dung dịch') : $option['format']);
                        }
                }
                
                // Fallback: Từ tên sản phẩm
                if (empty($productSpec) && isset($product->name)) {
                    $productName = $product->name;
                    if (strpos($productName, 'COMBO') !== false || strpos($productName, 'P-') !== false || strpos($productName, 'MGM') !== false) {
                        $productSpec = $productName;
                    }
                }
                
                // Bổ sung modification oligo vào quy cách (modifier, modification, 5'/3', probe) khi có
                if (!empty($oligoModifications)) {
                    $modStr = implode(', ', $oligoModifications);
                    if ($productSpec !== '') {
                        if ($productSpec !== $modStr) {
                            $productSpec .= ' - ' . $modStr;
                        }
                    } else {
                        $productSpec = $modStr;
                    }
                }
                
                // Thêm quy cách vào danh sách nếu có và chưa tồn tại
                if (!empty($productSpec) && !in_array($productSpec, $specifications)) {
                    $specifications[] = $productSpec;
                }
            }
        }
        
        // Kết hợp tất cả quy cách với dấu phẩy và khoảng trắng
        return !empty($specifications) ? implode(', ', $specifications) : '';
    }
    
    /**
     * Chuẩn hóa option oligo: oligo_sequences đôi khi là stdClass (JSON) — cần mảng để count/duyệt.
     */
    private function normalizeOrderProductOptionArray(array $option): array
    {
        if (isset($option['oligo_sequences']) && is_object($option['oligo_sequences'])) {
            $decoded = json_decode(json_encode($option['oligo_sequences']), true);
            $option['oligo_sequences'] = is_array($decoded) ? $decoded : [];
        }

        return $option;
    }

    /**
     * Parse order_product.option (JSON string, mảng hoặc object) thành mảng — tránh mất dữ liệu khi option là stdClass.
     */
    private function decodeOrderProductOptionToArray($row): array
    {
        $raw = $row->option ?? null;
        if ($raw === null || $raw === '') {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }
        if (is_array($raw)) {
            return $raw;
        }
        if (is_object($raw)) {
            $decoded = json_decode(json_encode($raw), true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /**
     * Dòng Oligo trong option: có danh sách trình tự hoặc oligo_count > 0 (đồng bộ giỏ hàng).
     */
    private function isOligoOrderLineOption(array $option): bool
    {
        $option = $this->normalizeOrderProductOptionArray($option);
        if (!empty($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
            return true;
        }

        return isset($option['oligo_count']) && (int) $option['oligo_count'] > 0;
    }

    /**
     * Số trình tự cho cột SP: ưu tiên oligo_count, sau đó count(oligo_sequences), cuối cùng qty dòng.
     */
    private function getOligoSpQuantityFromOption(array $option, $opQty = 1): int
    {
        $option = $this->normalizeOrderProductOptionArray($option);
        $oc = isset($option['oligo_count']) ? (int) $option['oligo_count'] : 0;
        if ($oc > 0) {
            return $oc;
        }
        if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
            $n = count($option['oligo_sequences']);

            return $n > 0 ? $n : max(1, (int) $opQty);
        }

        return (int) $opQty > 0 ? (int) $opQty : 0;
    }

    /**
     * Số lượng (SP): multi-variant = tổng quantity variant; Oligo = số trình tự (oligo_count / oligo_sequences);
     * snapshot PO qty khi không suy ra được từ option.
     */
    private function calculateQuantitySpForRow($orderProducts, $poData = null): int
    {
        $ops = $this->dedupeIdenticalMultiVariantOrderLines($orderProducts);

        $total = 0;
        foreach ($ops as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);

            if (!empty($option['selected_variants']) && is_array($option['selected_variants'])) {
                foreach ($option['selected_variants'] as $v) {
                    $total += max(1, (int)($v['quantity'] ?? 1));
                }
                continue;
            }

            if ($this->isOligoOrderLineOption($option)) {
                $total += $this->getOligoSpQuantityFromOption($option, $op->qty ?? 1);
                continue;
            }

            $total += (int)($op->qty ?? 0);
        }
        if ($total > 0) {
            return $total;
        }

        if ($poData && isset($poData['products']) && is_array($poData['products'])) {
            $sum = 0;
            foreach ($poData['products'] as $p) {
                if (!is_array($p)) {
                    continue;
                }
                $sum += (int)($p['qty'] ?? 0);
            }
            if ($sum > 0) {
                return $sum;
            }
        }

        return 0;
    }

    /**
     * SL (Thuộc tính): số dòng variant (không cộng quantity). Dedupe dòng trùng; ưu tiên dữ liệu option hơn tên PO.
     */
    private function calculateAttributeQtyForRow($orderProducts, $poData = null): int
    {
        $ops = $this->dedupeIdenticalMultiVariantOrderLines($orderProducts);

        $fromVariants = 0;
        $hasVariantLines = false;
        foreach ($ops as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
            if (!empty($option['selected_variants']) && is_array($option['selected_variants'])) {
                $hasVariantLines = true;
                $fromVariants += count($option['selected_variants']);
            }
        }
        if ($hasVariantLines) {
            return $fromVariants;
        }

        // Oligo / Taqman Probe: mỗi trình tự = một “dòng thuộc tính” (cùng logic đếm với SP).
        $fromOligo = 0;
        $hasOligo = false;
        foreach ($ops as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
            if ($this->isOligoOrderLineOption($option)) {
                $hasOligo = true;
                $fromOligo += $this->getOligoSpQuantityFromOption($option, $op->qty ?? 1);
            }
        }
        if ($hasOligo && $fromOligo > 0) {
            return $fromOligo;
        }

        $count = 0;
        if ($poData && isset($poData['products']) && is_array($poData['products'])) {
            foreach ($poData['products'] as $p) {
                if (!is_array($p)) {
                    continue;
                }
                $name = (string)($p['name'] ?? '');
                if ($name !== '' && preg_match('/\((\d+)\s*thuộc tính\)/iu', $name, $m)) {
                    $count += (int)$m[1];
                }
            }
            if ($count > 0) {
                return $count;
            }
        }

        foreach ($ops as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);

            if (!empty($option['variant_count'])) {
                $count += (int)$option['variant_count'];
            }
        }

        if ($count === 0 && !$hasVariantLines) {
            $sp = $this->calculateQuantitySpForRow($orderProducts, $poData);
            if ($sp > 0) {
                foreach ($ops as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
                    $option = $this->normalizeOrderProductOptionArray($option);
                    $pt = strtolower((string) ($option['product_type'] ?? ''));
                    if (($option['type'] ?? '') === 'oligo'
                        || $pt === 'probe'
                        || $pt === 'premium'
                        || $pt === 'oligo-modification'
                        || strncmp($pt, 'oligo-', 6) === 0) {
                        return $sp;
                    }
                }
            }
        }

        return $count;
    }

    private function calculatePremiumQty($orderProducts, $premium) {
        // Đếm số lượng sequences có premium type tương ứng
        $qty = 0;
        
        // Xác định premium type cần tìm
        $targetPremiumType = '';
        if ($premium == '0.0' || $premium == 0.0) {
            $targetPremiumType = 'PremiumOligo.00';
        } elseif ($premium == '0.1' || $premium == 0.1 || $premium == '0.01' || $premium == 0.01) {
            $targetPremiumType = 'PremiumOligo.01';
        } elseif ($premium == '0.2' || $premium == 0.2) {
            $targetPremiumType = 'PremiumOligo.02';
        }
        
        if (empty($targetPremiumType)) {
            return 0;
        }
        
        foreach ($orderProducts as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
            
            // Kiểm tra xem có oligo_sequences không (format mới)
            if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                // Lặp qua từng sequence và đếm số sequence có oligo_type trùng
                foreach ($option['oligo_sequences'] as $sequence) {
                    if (isset($sequence['oligo_type']) && $sequence['oligo_type'] === $targetPremiumType) {
                        $qty++; // Mỗi sequence tính là 1
                    }
                }
            }
            // Fallback: Kiểm tra format cũ (oligo_type trực tiếp trong option)
            elseif (isset($option['oligo_type']) && $option['oligo_type'] === $targetPremiumType) {
                $qty += $op->qty ?? 0;
            }
            // Fallback 2: Kiểm tra từ option['premium']
            elseif (isset($option['premium'])) {
                $optionPremium = $option['premium'];
                if ($optionPremium == $premium || 
                    (string)$optionPremium === (string)$premium ||
                    (float)$optionPremium === (float)$premium) {
                    $qty += $op->qty ?? 0;
                }
            }
        }
        
        return $qty;
    }
    
    private function calculatePremiumLength($orderProducts, $premium) {
        // Tính tổng chiều dài của các sequences có premium type tương ứng
        $totalLength = 0;
        
        // Xác định premium type cần tìm
        $targetPremiumType = '';
        if ($premium == '0.0' || $premium == 0.0) {
            $targetPremiumType = 'PremiumOligo.00';
        } elseif ($premium == '0.1' || $premium == 0.1 || $premium == '0.01' || $premium == 0.01) {
            $targetPremiumType = 'PremiumOligo.01';
        } elseif ($premium == '0.2' || $premium == 0.2) {
            $targetPremiumType = 'PremiumOligo.02';
        }
        
        if (empty($targetPremiumType)) {
            return 0;
        }
        
        foreach ($orderProducts as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
            
            // Kiểm tra xem có oligo_sequences không (format mới)
            if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                // Lặp qua từng sequence và cộng chiều dài của sequence có oligo_type trùng
                foreach ($option['oligo_sequences'] as $sequence) {
                    if (isset($sequence['oligo_type']) && $sequence['oligo_type'] === $targetPremiumType) {
                        $len = (int)($sequence['length'] ?? $sequence['mer'] ?? 0);
                        $totalLength += $len; // Cộng chiều dài của mỗi sequence
                    }
                }
            }
            // Fallback: Kiểm tra format cũ (oligo_type trực tiếp trong option)
            elseif (isset($option['oligo_type']) && $option['oligo_type'] === $targetPremiumType) {
                $len = (int)($option['length'] ?? $option['mer'] ?? 0);
                $totalLength += $len * ($op->qty ?? 0);
            }
            // Fallback 2: Kiểm tra từ option['premium']
            elseif (isset($option['premium'])) {
                $optionPremium = $option['premium'];
                if ($optionPremium == $premium || 
                    (string)$optionPremium === (string)$premium ||
                    (float)$optionPremium === (float)$premium) {
                    $len = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $totalLength += $len * ($op->qty ?? 0);
                }
            }
        }
        
        return $totalLength;
    }
    
    private function determineOligoType($orderProducts) {
        $oligoType = '';
        $oligoForms = [];
        
        foreach ($orderProducts as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
            
            // Kiểm tra xem có oligo_sequences không (format mới)
            if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                // Lấy oligo_form từ các sequences
                foreach ($option['oligo_sequences'] as $sequence) {
                    if (isset($sequence['oligo_form'])) {
                        $form = strtolower(trim($sequence['oligo_form']));
                        if ($form == 'dry') {
                            $oligoForms[] = $this->tReportLiteral('Khô');
                        } elseif ($form == 'solution') {
                            $oligoForms[] = $this->tReportLiteral('Dung dịch');
                        }
                    }
                }
            }
            // Fallback: Kiểm tra format cũ (format trực tiếp trong option)
            elseif (isset($option['format'])) {
                $format = strtolower(trim($option['format']));
                if ($format == 'dry') {
                    $oligoForms[] = $this->tReportLiteral('Khô');
                } elseif ($format == 'solution') {
                    $oligoForms[] = $this->tReportLiteral('Dung dịch');
                }
            }
        }
        
        // Lấy unique và join bằng dấu phẩy
        if (!empty($oligoForms)) {
            $oligoForms = array_unique($oligoForms);
            $oligoType = implode(', ', $oligoForms);
        }
        
        return $oligoType;
    }
    
    private function getPaymentDate($notes) {
        $paymentDate = '';
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            if ($payments->count() > 0) {
                $lastPayment = $payments->last();
                if (isset($lastPayment['date'])) {
                    $dateStr = $lastPayment['date'];
                    try {
                        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateStr, $matches)) {
                            $paymentDate = $matches[1] . '/' . $matches[2] . '/' . $matches[3];
                        } else {
                            $paymentDate = \Carbon\Carbon::parse($dateStr)->format('d/m/Y');
                        }
                    } catch (\Exception $e) {
                        $paymentDate = $dateStr;
                    }
                }
            }
        }
        return $paymentDate;
    }
    
    private function getCustomerTypeLabel($customerType) {
        switch ($customerType) {
            case 'personal':
                return $this->tReportLiteral('Cá nhân');
            case 'company':
                return $this->tReportLiteral('Công ty');
            case 'research_institute':
                return $this->tReportLiteral('Viện nghiên cứu');
            case 'university':
                return $this->tReportLiteral('Trường đại học');
            default:
                return '';
        }
    }

    /**
     * Tạo file XLSX thực sự cho báo cáo theo sản phẩm
     */
    private function generateProductReportXlsx($zip, $reports, $startDate, $endDate){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        // Tạo [Content_Types].xml - giống hệt generateTimeReportXlsx
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels - giống hệt generateTimeReportXlsx
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels - chỉ có 1 sheet nên dùng rId2 cho styles
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml - giống hệt generateTimeReportXlsx
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Báo cáo doanh thu'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml - giống hệt generateTimeReportXlsx (đang hoạt động tốt)
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<fonts count="4">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold
        $styles .= '<font><b/><sz val="14"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 3: Subtitle
        $styles .= '</fonts>';
        $styles .= '<fills count="3">';
        $styles .= '<fill><patternFill patternType="none"/></fill>';
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="CCCCCC"/></patternFill></fill>'; // Gray
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E6E6FA"/></patternFill></fill>'; // Lavender
        $styles .= '</fills>';
        $styles .= '<borders count="1">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
        $styles .= '</borders>';
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        $styles .= '<cellXfs count="6">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0"><alignment horizontal="center"/></xf>'; // 3: Subtitle
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'; // 4: Number (#,##0)
        $styles .= '<xf numFmtId="3" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/>'; // 5: SummaryCurrency
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Báo cáo doanh thu - giống hệt generateTimeReportXlsx, chỉ thay đổi dữ liệu
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $worksheet .= '<cols>';
        $worksheet .= '<col min="1" max="1" width="15" customWidth="1"/>';
        $worksheet .= '<col min="2" max="2" width="30" customWidth="1"/>';
        $worksheet .= '<col min="3" max="3" width="15" customWidth="1"/>';
        $worksheet .= '<col min="4" max="4" width="15" customWidth="1"/>';
        $worksheet .= '<col min="5" max="5" width="20" customWidth="1"/>';
        $worksheet .= '<col min="6" max="6" width="20" customWidth="1"/>';
        $worksheet .= '<col min="7" max="7" width="20" customWidth="1"/>';
        $worksheet .= '</cols>';
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU THEO SẢN PHẨM'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '<c r="F' . $rowIndex . '"/>';
        $worksheet .= '<c r="G' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Subtitle
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '"/>';
        $worksheet .= '<c r="C' . $rowIndex . '"/>';
        $worksheet .= '<c r="D' . $rowIndex . '"/>';
        $worksheet .= '<c r="E' . $rowIndex . '"/>';
        $worksheet .= '<c r="F' . $rowIndex . '"/>';
        $worksheet .= '<c r="G' . $rowIndex . '"/>';
        $worksheet .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/><c r="F' . $rowIndex . '"/><c r="G' . $rowIndex . '"/></row>';
        
        // Headers
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SKU'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tên sản phẩm'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="C' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL khách'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL hàng bán'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="E' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tiền hàng (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="F' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng chiết khấu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '<c r="G' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu (VNĐ)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet .= '</row>';
        
        // Data rows
        $totalRevenue = 0;
        $totalDiscount = 0;
        $totalCustomers = 0;
        $totalOrders = 0;
        
        foreach($reports as $report){
            $revenue = (float)$report['sum_revenue'] - (float)$report['sum_discount'];
            $totalRevenue += $revenue;
            $totalDiscount += (float)$report['sum_discount'];
            $totalCustomers += (int)$report['count_customer'];
            $totalOrders += (int)$report['count_order'];
            
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars($report['sku'] ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars($report['product_name'] ?? '', ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="C' . $rowIndex . '"><v>' . (int)$report['count_customer'] . '</v></c>';
            $worksheet .= '<c r="D' . $rowIndex . '"><v>' . (int)$report['count_order'] . '</v></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="4"><v>' . round((float)$report['sum_revenue']) . '</v></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="4"><v>' . round((float)$report['sum_discount']) . '</v></c>';
            $worksheet .= '<c r="G' . $rowIndex . '" s="4"><v>' . round($revenue) . '</v></c>';
            $worksheet .= '</row>';
        }
        
        // Summary row
        if (!empty($reports)) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '"/><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '"/><c r="D' . $rowIndex . '"/><c r="E' . $rowIndex . '"/><c r="F' . $rowIndex . '"/><c r="G' . $rowIndex . '"/></row>';
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $worksheet .= '<c r="B' . $rowIndex . '"/>';
            $worksheet .= '<c r="C' . $rowIndex . '" s="1"><v>' . $totalCustomers . '</v></c>';
            $worksheet .= '<c r="D' . $rowIndex . '" s="1"><v>' . $totalOrders . '</v></c>';
            $worksheet .= '<c r="E' . $rowIndex . '" s="5"><v>' . round($totalRevenue + $totalDiscount) . '</v></c>';
            $worksheet .= '<c r="F' . $rowIndex . '" s="5"><v>' . round($totalDiscount) . '</v></c>';
            $worksheet .= '<c r="G' . $rowIndex . '" s="5"><v>' . round($totalRevenue) . '</v></c>';
            $worksheet .= '</row>';
        }
        
        $worksheet .= '</sheetData>';
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A1:G1"/>'; // Title
        $worksheet .= '<mergeCell ref="A2:G2"/>'; // Subtitle
        $worksheet .= '</mergeCells>';
        $worksheet .= '</worksheet>';
        
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    }

    private function generateCustomerReportExcel($reports, $orders, $startDate, $endDate, $totalSumaryRevenue){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Styles - Cải thiện với màu sắc và format đẹp hơn
        echo '<Styles>' . "\n";
        echo '<Style ss:ID="Title">';
        echo '<Font ss:Bold="1" ss:Size="16" ss:Color="#FFFFFF"/>';
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>';
        echo '<Interior ss:Color="#1F4788" ss:Pattern="Solid"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#000000"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="Subtitle">';
        echo '<Font ss:Size="11"/>';
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="Header">';
        echo '<Font ss:Bold="1" ss:Size="11" ss:Color="#FFFFFF"/>';
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>';
        echo '<Interior ss:Color="#5B9BD5" ss:Pattern="Solid"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="Cell">';
        echo '<Font ss:Size="10"/>';
        echo '<Alignment ss:Vertical="Center"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="CenterCell">';
        echo '<Font ss:Size="10"/>';
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="Currency">';
        echo '<NumberFormat ss:Format="#,##0"/>';
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>';
        echo '<Font ss:Size="10"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D0D0"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="Summary">';
        echo '<Font ss:Bold="1" ss:Size="11" ss:Color="#1F4788"/>';
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>';
        echo '<Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '<Style ss:ID="SummaryCurrency">';
        echo '<Font ss:Bold="1" ss:Size="11" ss:Color="#1F4788"/>';
        echo '<NumberFormat ss:Format="#,##0"/>';
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>';
        echo '<Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/>';
        echo '<Borders>';
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>';
        echo '</Borders>';
        echo '</Style>' . "\n";
        echo '</Styles>' . "\n";
        
        // Sheet 1: Orders - Chi tiết đầy đủ 27 cột
        echo '<Worksheet ss:Name="' . htmlspecialchars($this->tReportLiteral('Orders (Đơn hàng)'), ENT_XML1, 'UTF-8') . '">' . "\n";
        echo '<Table>' . "\n";
        
        // Column widths (27 columns)
        $columnWidths = [50, 60, 180, 200, 150, 120, 100, 180, 180, 100, 120, 80, 100, 80, 120, 120, 100, 100, 100, 100, 100, 100, 100, 120, 80, 120, 100];
        foreach ($columnWidths as $width) {
            echo '<Column ss:Width="' . $width . '"/>';
        }
        
        // Tính tổng doanh thu từ order_product (dữ liệu thật từ database)
        $totalRevenue = 0;
        $totalPaid = 0;
        $totalRemaining = 0;
        
        foreach ($orders as $order) {
            // OPTIMIZATION: Sử dụng preloaded data thay vì query từng order
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect();
            
            $subtotal = 0;
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            $orderTotal = max($subtotal + $vatAmount + $shippingFee, 0);
            $totalRevenue += $orderTotal;
            
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
                $totalPaid += $paidAmount;
            }
        }
        $totalRemaining = max($totalRevenue - $totalPaid, 0);
        
        // Title Row
        echo '<Row ss:Height="35">';
        echo '<Cell ss:MergeAcross="26" ss:StyleID="Title"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM) THEO LOẠI KHÁCH HÀNG'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '</Row>' . "\n";
        echo '<Row ss:Height="25">';
        echo '<Cell ss:MergeAcross="26" ss:StyleID="Subtitle"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '</Row>' . "\n";
        echo '<Row ss:Height="5"></Row>' . "\n";
        
        // Summary rows
        echo '<Row ss:Height="30">';
        echo '<Cell ss:StyleID="Summary" ss:Index="1"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('TỔNG DOANH THU'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="SummaryCurrency" ss:Index="4"><Data ss:Type="Number">' . round($totalRevenue) . '</Data></Cell>';
        echo '<Cell ss:StyleID="Summary" ss:Index="10"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Tổng doanh thu:'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="SummaryCurrency" ss:Index="11"><Data ss:Type="Number">' . round($totalRevenue) . '</Data></Cell>';
        echo '<Cell ss:StyleID="Summary" ss:Index="13"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Còn lại:'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="SummaryCurrency" ss:Index="15"><Data ss:Type="Number">' . round($totalRemaining) . '</Data></Cell>';
        for ($j = 16; $j <= 27; $j++) {
            echo '<Cell ss:StyleID="Cell"></Cell>';
        }
            echo '</Row>' . "\n";
        
        echo '<Row ss:Height="25">';
        for ($j = 1; $j <= 9; $j++) {
            echo '<Cell ss:StyleID="Cell"></Cell>';
        }
        echo '<Cell ss:StyleID="Summary" ss:Index="10"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Đã thanh toán:'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '<Cell ss:StyleID="SummaryCurrency" ss:Index="11"><Data ss:Type="Number">' . round($totalPaid) . '</Data></Cell>';
        for ($j = 12; $j <= 27; $j++) {
            echo '<Cell ss:StyleID="Cell"></Cell>';
        }
        echo '</Row>' . "\n";
        echo '<Row ss:Height="5"></Row>' . "\n";
        
        // Header row - 27 cột
        echo '<Row ss:Height="30">';
        $headers = [
            'STT', 'ID', 'Thời gian', 'Đơn vị', 'Khách hàng', 'Miền', 'Tỉnh', 'PO#', 
            'Sản phẩm', 'Nhóm', 'Quy cách', 'Số lượng', 'Tổng chiều dài (mer)', 
            'Phí Ship', 'Thành tiền', 'Tổng thành tiền', 'SL Premimum.02', 
            'Chiều dài Premimum.02', 'Dạng Oligo', 'SL Premimum.00', 
            'Chiều dài Premimum.00', 'Đã thanh toán', 'Còn lại', 'Ngày thanh toán', 
            'QTL', 'Ngày giao hàng', 'Phân loại'
        ];
        foreach ($headers as $header) {
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral($header), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        }
        echo '</Row>' . "\n";
        
        // Data rows - Chi tiết từng đơn hàng
        $stt = 0;
        foreach ($orders as $order) {
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $poCodes = is_string($order->po_codes) ? json_decode($order->po_codes, true) : ($order->po_codes ?? []);
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            
            // OPTIMIZATION: Sử dụng preloaded data
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect();
            
            if (empty($poCodes) || !is_array($poCodes)) {
                $stt++;
                $this->generateCustomerOrderRow($stt, $order, $orderProducts, $cart, $notes, null);
            } else {
                foreach ($poCodes as $poIndex => $poData) {
                    $stt++;
                    $poProducts = $orderProducts;
                    if (isset($poData['product_type'])) {
                        $sameTypeCount = 0;
                        for ($i = 0; $i < $poIndex; $i++) {
                            if (isset($poCodes[$i]['product_type']) && $poCodes[$i]['product_type'] === $poData['product_type']) {
                                $sameTypeCount++;
                            }
                        }
                        
                        $matchingProducts = [];
                        foreach ($orderProducts as $op) {
                            $option = $this->decodeOrderProductOptionToArray($op);
                            if (isset($option['product_type']) && $option['product_type'] === $poData['product_type']) {
                                $matchingProducts[] = $op;
                            }
                        }
                        
                        if (isset($matchingProducts[$sameTypeCount])) {
                            $poProducts = collect([$matchingProducts[$sameTypeCount]]);
                        } elseif (!empty($matchingProducts)) {
                            $poProducts = collect($matchingProducts);
                        }
                    }
                    
                    $this->generateCustomerOrderRow($stt, $order, $poProducts, $cart, $notes, $poData);
                }
            }
        }
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        // Sheet 2: Bookings - Tổng hợp theo loại khách hàng
        echo '<Worksheet ss:Name="' . htmlspecialchars($this->tReportLiteral('Bookings (Đặt lịch)'), ENT_XML1, 'UTF-8') . '">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="200"/><Column ss:Width="120"/><Column ss:Width="120"/><Column ss:Width="150"/><Column ss:Width="150"/><Column ss:Width="150"/><Column ss:Width="100"/>' . "\n";
        
        echo '<Row ss:Height="35">';
        echo '<Cell ss:MergeAcross="6" ss:StyleID="Title"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('BÁO CÁO DOANH THU TỪ BOOKINGS (ĐẶT LỊCH) THEO LOẠI KHÁCH HÀNG'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '</Row>' . "\n";
        echo '<Row ss:Height="25">';
        echo '<Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</Data></Cell>';
        echo '</Row>' . "\n";
        echo '<Row ss:Height="5"></Row>' . "\n";
        
        echo '<Row ss:Height="30">' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Loại khách hàng'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('SL khách'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('SL đặt lịch'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Tiền hàng (VNĐ)'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Tổng chiết khấu (VNĐ)'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Doanh thu (VNĐ)'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Tỉ lệ'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        $bookingReports = $reports['bookings'] ?? [];
        $totalBookingRevenue = array_sum(array_map(function($r) { return (float)$r['sum_revenue'] - (float)$r['sum_discount']; }, $bookingReports));
        $totalBookingDiscount = array_sum(array_map(function($r) { return (float)$r['sum_discount']; }, $bookingReports));
        $totalBookingCustomers = array_sum(array_map(function($r) { return (int)$r['count_customer']; }, $bookingReports));
        $totalBookingCount = array_sum(array_map(function($r) { return (int)$r['count_order']; }, $bookingReports));
        
        foreach($bookingReports as $report){
            $revenue = (float)$report['sum_revenue'] - (float)$report['sum_discount'];
            $rate = $totalBookingRevenue > 0 ? ($revenue / $totalBookingRevenue) * 100 : 0;
            echo '<Row ss:Height="22">' . "\n";
            echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($report['source_name'] ?? $this->tReportLiteral('Chưa xác định'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . (int)$report['count_customer'] . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . (int)$report['count_order'] . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round((float)$report['sum_revenue']) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round((float)$report['sum_discount']) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($revenue) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . round($rate, 1) . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        // Summary row
        if (!empty($bookingReports)) {
            echo '<Row ss:Height="30"></Row>' . "\n";
            echo '<Row ss:Height="30">' . "\n";
            echo '<Cell ss:StyleID="Summary"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Summary"><Data ss:Type="Number">' . $totalBookingCustomers . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Summary"><Data ss:Type="Number">' . $totalBookingCount . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryCurrency"><Data ss:Type="Number">' . round($totalBookingRevenue + $totalBookingDiscount) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryCurrency"><Data ss:Type="Number">' . round($totalBookingDiscount) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="SummaryCurrency"><Data ss:Type="Number">' . round($totalBookingRevenue) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Summary"><Data ss:Type="String">100%</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        
        echo '</Workbook>';
    }
    
    /**
     * Tạo một row dữ liệu chi tiết cho order trong báo cáo theo loại khách hàng
     */
    private function generateCustomerOrderRow($stt, $order, $orderProducts, $cart, $notes, $poData = null)
    {
        echo '<Row ss:Height="22">' . "\n";
        
        // STT
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $stt . '</Data></Cell>' . "\n";
        
        // ID
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($order->id ?? '') . '</Data></Cell>' . "\n";
        
        // Thời gian
        $createdAt = $order->created_at ? date('d/m/Y H:i', strtotime($order->created_at)) : '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($createdAt) . '</Data></Cell>' . "\n";
        
        // Đơn vị - Ưu tiên từ customers table (người đặt hàng), fallback về orders.company (có thể là shipping)
        $company = $order->customer_company ?? $order->company ?? '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($company) . '</Data></Cell>' . "\n";
        
        // Khách hàng - Ưu tiên từ customers table (người đặt hàng), fallback về orders.fullname (có thể là shipping)
        $customerName = $order->customer_name ?? $order->fullname ?? '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($customerName) . '</Data></Cell>' . "\n";
        
        // Miền - Lấy từ tên Vùng KV (distribution_name)
        $region = $order->distribution_name ?? '';
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($region) . '</Data></Cell>' . "\n";
        
        // Tỉnh
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($order->province_name ?? '') . '</Data></Cell>' . "\n";
        
        // PO#
        $poCode = $poData ? ($poData['po_code'] ?? '') : ($order->po_code ?? '');
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($poCode) . '</Data></Cell>' . "\n";
        
        // Sản phẩm - Luôn lấy tên sản phẩm từ database
        $productName = '';
        if ($orderProducts->count() > 0) {
            // Lấy tên sản phẩm từ order_product->name (dữ liệu thật)
            $productNames = [];
            foreach ($orderProducts as $op) {
                if (!empty($op->name)) {
                    $productNames[] = $op->name;
                } elseif (!empty($op->product_id)) {
                    // Fallback: Nếu order_product->name trống, lấy từ products table
                    $product = DB::table('products')
                        ->join('product_language', 'products.id', '=', 'product_language.product_id')
                        ->where('products.id', $op->product_id)
                        ->where('product_language.language_id', $this->getCurrentLanguageId())
                        ->whereNull('products.deleted_at')
                        ->select('product_language.name')
                        ->first();
                    if ($product && !empty($product->name)) {
                        $productNames[] = $product->name;
                    }
                }
            }
            // Nếu có nhiều sản phẩm, nối bằng dấu phẩy
            $productName = !empty($productNames) ? implode(', ', array_unique($productNames)) : '';
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($productName) . '</Data></Cell>' . "\n";
        
        // Nhóm - Lấy từ nhiều nguồn
        $group = '';
        
        // Ưu tiên 1: Từ poData product_type
        if ($poData && isset($poData['product_type'])) {
            $productType = strtolower(trim($poData['product_type']));
            $group = $this->determineGroupFromProductType($productType);
        }
        
        // Ưu tiên 2: Từ order_product option product_type
        if (empty($group) && $orderProducts->count() > 0) {
            $firstProduct = $orderProducts->first();
            $option = is_string($firstProduct->option) ? json_decode($firstProduct->option, true) : ($firstProduct->option ?? []);
            
            if (isset($option['product_type']) && !empty($option['product_type'])) {
                $productType = strtolower(trim($option['product_type']));
                $group = $this->determineGroupFromProductType($productType);
            }
            
            // Ưu tiên 3: Từ product_catalogue_id trong option - Lấy tên nhóm sản phẩm
            if (empty($group) && isset($option['product_catalogue_id'])) {
                $productCatalogue = DB::table('product_catalogues')
                    ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                    ->where('product_catalogues.id', $option['product_catalogue_id'])
                    ->where('product_catalogue_language.language_id', $this->getCurrentLanguageId())
                    ->select('product_catalogue_language.name')
                    ->first();
                
                if ($productCatalogue && !empty($productCatalogue->name)) {
                    $group = $productCatalogue->name;
                } else {
                    // Fallback: Nếu không có tên, lấy từ product_type
                    $productCatalogueType = DB::table('product_catalogues')
                        ->where('id', $option['product_catalogue_id'])
                        ->select('product_type')
                        ->first();
                    if ($productCatalogueType && $productCatalogueType->product_type) {
                        $productType = strtolower(trim($productCatalogueType->product_type));
                        $group = $this->determineGroupFromProductType($productType);
                    }
                }
            }
            
            // Ưu tiên 4: Từ product.product_catalogue_id - Lấy tên nhóm sản phẩm
            if (empty($group) && isset($firstProduct->product_id)) {
                $product = DB::table('products')
                    ->where('id', $firstProduct->product_id)
                    ->first();
                
                if ($product && $product->product_catalogue_id) {
                    $productCatalogue = DB::table('product_catalogues')
                        ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                        ->where('product_catalogues.id', $product->product_catalogue_id)
                        ->where('product_catalogue_language.language_id', $this->getCurrentLanguageId())
                        ->select('product_catalogue_language.name')
                        ->first();
                    
                    if ($productCatalogue && !empty($productCatalogue->name)) {
                        $group = $productCatalogue->name;
                    } else {
                        // Fallback: Nếu không có tên, lấy từ product_type
                        $productCatalogueType = DB::table('product_catalogues')
                            ->where('id', $product->product_catalogue_id)
                            ->select('product_type')
                            ->first();
                        if ($productCatalogueType && $productCatalogueType->product_type) {
                            $productType = strtolower(trim($productCatalogueType->product_type));
                            $group = $this->determineGroupFromProductType($productType);
                        }
                    }
                }
            }
            
            // Ưu tiên 5: Từ tên sản phẩm
            if (empty($group) && isset($firstProduct->name)) {
                $productName = strtolower($firstProduct->name);
                $group = $this->determineGroupFromProductName($productName);
            }
        }
        
        // Ưu tiên 6: Từ productions.group
        if (empty($group) && isset($order->id)) {
            $production = DB::table('productions')
                ->where('order_id', $order->id)
                ->whereNotNull('group')
                ->orderBy('id', 'asc')
                ->first();
            
            if ($production && $production->group) {
                $groupValue = strtolower(trim($production->group));
                $group = $this->determineGroupFromProductType($groupValue);
            }
        }
        
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($group) . '</Data></Cell>' . "\n";
        
        // Quy cách - Sử dụng hàm determineSpecificationFromOrder để tránh duplicate code
        $specification = $this->determineSpecificationFromOrder($orderProducts);
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($specification) . '</Data></Cell>' . "\n";
        
        // Số lượng
        $qty = 0;
        if ($poData && isset($poData['product_count'])) {
            $qty = (int)$poData['product_count'];
        } elseif ($orderProducts->count() > 0) {
            $qty = (int)$orderProducts->sum('qty');
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $qty . '</Data></Cell>' . "\n";
        
        // Tổng chiều dài (mer)
        $totalLength = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                $totalLength += $length * (int)($op->qty ?? 1);
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $totalLength . '</Data></Cell>' . "\n";
        
        // Phí Ship
        $shippingFee = (float)($order->shipping ?? $cart['shippingFee'] ?? 0);
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($shippingFee > 0 ? round($shippingFee) : '') . '</Data></Cell>' . "\n";
        
        // Thành tiền
        $subtotal = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
        }
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($subtotal) . '</Data></Cell>' . "\n";
        
        // Tổng thành tiền
        $vatAmount = (float)($order->vat_amount ?? 0);
        $totalAmount = max($subtotal + $vatAmount + $shippingFee, 0);
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . round($totalAmount) . '</Data></Cell>' . "\n";
        
        // SL Premimum.02
        $premium02Qty = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                if (isset($option['premium']) && $option['premium'] == '0.2') {
                    $premium02Qty += $op->qty ?? 0;
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium02Qty > 0 ? $premium02Qty : '') . '</Data></Cell>' . "\n";
        
        // Chiều dài Premimum.02
        $premium02Length = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                if (isset($option['premium']) && $option['premium'] == '0.2') {
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $premium02Length += $length * ($op->qty ?? 0);
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium02Length > 0 ? $premium02Length : '') . '</Data></Cell>' . "\n";
        
        // Dạng Oligo - Lấy từ tất cả products, ưu tiên format đầu tiên tìm thấy
        $oligoType = '';
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                if (isset($option['format'])) {
                    $format = strtolower(trim($option['format']));
                    if ($format == 'dry') {
                        $oligoType = $this->tReportLiteral('Khô');
                    } elseif ($format == 'solution') {
                        $oligoType = $this->tReportLiteral('Dung dịch');
                    } else {
                        // Fallback: nếu format có giá trị khác, thử xác định
                        $oligoType = $format;
                    }
                    break; // Lấy format đầu tiên tìm thấy
                }
                // Nếu không có format, thử kiểm tra oligo_form
                if (empty($oligoType) && isset($option['oligo_form'])) {
                    $oligoForm = strtolower(trim($option['oligo_form']));
                    if ($oligoForm == 'dry') {
                        $oligoType = $this->tReportLiteral('Khô');
                    } elseif ($oligoForm == 'solution') {
                        $oligoType = $this->tReportLiteral('Dung dịch');
                    }
                    if (!empty($oligoType)) {
                        break;
                    }
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($oligoType) . '</Data></Cell>' . "\n";
        
        // SL Premimum.00
        $premium00Qty = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                if (isset($option['premium']) && $option['premium'] == '0.0') {
                    $premium00Qty += $op->qty ?? 0;
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium00Qty > 0 ? $premium00Qty : '') . '</Data></Cell>' . "\n";
        
        // Chiều dài Premimum.00
        $premium00Length = 0;
        if ($orderProducts->count() > 0) {
            foreach ($orderProducts as $op) {
                $option = $this->decodeOrderProductOptionToArray($op);
                if (isset($option['premium']) && $option['premium'] == '0.0') {
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $premium00Length += $length * ($op->qty ?? 0);
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . ($premium00Length > 0 ? $premium00Length : '') . '</Data></Cell>' . "\n";
        
        // Thanh toán
        $paidAmount = 0;
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
        }
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($paidAmount > 0 ? round($paidAmount) : '') . '</Data></Cell>' . "\n";
        
        // Còn lại
        $remaining = max($totalAmount - $paidAmount, 0);
        echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . ($remaining > 0 ? round($remaining) : '') . '</Data></Cell>' . "\n";
        
        // Ngày thanh toán
        $paymentDate = '';
        if (is_array($notes)) {
            $payments = collect($notes)->where('type', 'payment')->values();
            if ($payments->count() > 0) {
                $lastPayment = $payments->last();
                if (isset($lastPayment['date'])) {
                    $dateStr = $lastPayment['date'];
                    try {
                        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateStr, $matches)) {
                            $paymentDate = $matches[1] . '/' . $matches[2] . '/' . $matches[3];
                        } else {
                            $paymentDate = \Carbon\Carbon::parse($dateStr)->format('d/m/Y');
                        }
                    } catch (\Exception $e) {
                        $paymentDate = $dateStr;
                    }
                }
            }
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($paymentDate) . '</Data></Cell>' . "\n";
        
        // QTL - Quỹ tích lũy - Chỉ hiển thị dấu check nếu thanh toán bằng QTL (căn giữa)
        $isQTLPayment = ($order->method === 'accumulated_fund' || $order->payment === 'fund');
        if ($isQTLPayment) {
            echo '<Cell ss:StyleID="CenterCell"><Data ss:Type="String">✓</Data></Cell>' . "\n";
        } else {
            echo '<Cell ss:StyleID="CenterCell"><Data ss:Type="String"></Data></Cell>' . "\n";
        }
        
        // Ngày giao hàng
        $deliveryDate = '';
        if ($order->shipping_updated_at) {
            $deliveryDate = date('d/m/Y', strtotime($order->shipping_updated_at));
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($deliveryDate) . '</Data></Cell>' . "\n";
        
        // Phân loại - Hiển thị Loại khách hàng
        $classification = '';
        // Ưu tiên lấy từ orders.customer_type, fallback về customers.customer_type
        $customerType = $order->order_customer_type ?? $order->customer_customer_type ?? null;
        
        // Map customer_type sang tiếng Việt
        switch ($customerType) {
            case 'personal':
                $classification = $this->tReportLiteral('Cá nhân');
                break;
            case 'company':
                $classification = $this->tReportLiteral('Công ty');
                break;
            case 'research_institute':
                $classification = $this->tReportLiteral('Viện nghiên cứu');
                break;
            case 'university':
                $classification = $this->tReportLiteral('Trường đại học');
                break;
            default:
                $classification = '';
        }
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($classification) . '</Data></Cell>' . "\n";
        
        echo '</Row>' . "\n";
    }

    private function generateCustomerDetailXlsx($zip, $orders, $customerType, $typeLabel, $startDate, $endDate){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        // OPTIMIZATION: Preload ALL data needed for this report
        $preloaded = $this->preloadOrderProductsWithDetails($orders);
        $preloadedOrderProducts = $preloaded['order_products'];
        $preloadedProducts = $preloaded['products'];
        $preloadedCatalogues = $preloaded['product_catalogues'];
        
        // Kiểm tra logo file
        $logoPath = public_path('userfiles/image/logo/PHUSA.png');
        $hasLogo = file_exists($logoPath);
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Default Extension="png" ContentType="image/png"/>';
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels - thêm drawing relationship nếu có logo
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        if ($hasLogo) {
            $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="drawings/drawing1.xml"/>';
        }
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        
        // Thêm logo nếu có
        if ($hasLogo) {
            $imageContent = file_get_contents($logoPath);
            $zip->addFromString('xl/media/image1.png', $imageContent);
        }

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Orders (Đơn hàng)'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml với đầy đủ styles theo BaoCaoTONG.html
        $styles = $this->generateStylesXlsx();
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Orders - Chi tiết 30 cột
        $worksheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet1 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' . ($hasLogo ? ' xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"' : '') . '>';
        $worksheet1 .= '<cols>';
        // 30 cột với độ rộng giống generateCustomerReportXlsx
        $columnWidths = [75, 150, 300, 450, 225, 180, 150, 270, 300, 100, 180, 120, 120, 150, 120, 180, 180, 150, 180, 120, 180, 150, 150, 150, 150, 150, 150, 150, 250, 250, 250];
        foreach ($columnWidths as $index => $width) {
            $col = $this->getExcelColumn($index);
            $worksheet1 .= '<col min="' . ($index + 1) . '" max="' . ($index + 1) . '" width="' . ($width / 7) . '" customWidth="1"/>';
        }
        $worksheet1 .= '</cols>';
        $worksheet1 .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title row - merge B1:H1 (7 cột) để canh giữa - CHI TIẾT KHÁCH HÀNG
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '" ht="45" customHeight="1">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột A trống
        $title = $this->tReportLiteral('BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM)') . ' - ' . $this->tReportLiteral('CHI TIẾT KHÁCH HÀNG - ') . strtoupper($typeLabel);
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($title, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style2: Title 20pt Bold, center
        // Các cột C-H để trống cho merge B1:H1
        for ($i = 2; $i < 8; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        // Các cột còn lại (I-AD) để trống
        for ($i = 8; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Subtitle row - Khoảng thời gian (merge B2:H2)
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '" customHeight="1">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột A trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style3: Subtitle center
        // Các cột C-H để trống cho merge B2:H2
        for ($i = 2; $i < 8; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        // Các cột còn lại (I-AD) để trống
        for ($i = 8; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // ========== PHẦN TỔNG HỢP THEO SẢN PHẨM/NHÓM SẢN PHẨM ==========
        // Copy toàn bộ logic từ generateCustomerReportXlsx
        // Header cho phần tổng hợp (style10, style11 theo BaoCaoTONG.html)
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="6" t="inlineStr"><is><t>STT</t></is></c>'; // Cột 1: STT - style10 (Times New Roman, #D0D0D0)
        $worksheet1 .= '<c r="C' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TÊN SP-DV'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 2: TÊN SP-DV - style10
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('NHÓM SP'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 3: NHÓM SP - style10
        $worksheet1 .= '<c r="E' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Số lượng'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 4: Số lượng - style10
        $worksheet1 .= '<c r="F' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng Chiều dài'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 5: Tổng Chiều dài - style11 (Aptos Narrow, #D0D0D0)
        $worksheet1 .= '<c r="G' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 6: Doanh thu - style11
        $worksheet1 .= '<c r="H' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu nhóm'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 7: Doanh thu nhóm - style10
        // Các cột còn lại để trống
        for ($i = 8; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Tính toán dữ liệu tổng hợp theo sản phẩm/nhóm - sử dụng calculateProductSummary
        $summary = $this->calculateProductSummary($orders, $preloadedOrderProducts, $preloadedProducts, $preloadedCatalogues);
        $productSummary = $summary['productSummary'];
        $groupSummary = $summary['groupSummary'];
        
        // Hiển thị dữ liệu tổng hợp - copy logic từ generateCustomerReportXlsx
        $stt = 0;
        $currentGroup = '';
        $groupStartRow = 0;
        $groupRevenue = 0;
        $mergeCells = [];
        
        foreach ($productSummary as $key => $data) {
            $isNewGroup = ($currentGroup !== $data['group']);
            
            if ($isNewGroup && $currentGroup !== '') {
                // Lưu merge cell "Doanh thu nhóm" cho nhóm trước
                if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
                    $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
                }
            }
            
            if ($isNewGroup) {
                $currentGroup = $data['group'];
                $groupStartRow = $rowIndex + 1;
                $groupRevenue = $groupSummary[$currentGroup] ?? 0;
            }
            
            $stt++;
            $rowIndex++;
            $worksheet1 .= '<row r="' . $rowIndex . '">';
            $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
            
            // STT - style12 (Times New Roman, #FFFFFF, border, center) hoặc style18 (row 2)
            $sttStyle = ($stt == 1 || $isNewGroup) ? '12' : '18';
            $worksheet1 .= '<c r="B' . $rowIndex . '" s="' . $sttStyle . '"><v>' . $stt . '</v></c>';
            
            // TÊN SP-DV - style13 (Times New Roman, #FFFFFF, border) hoặc style19 (row 2)
            $nameStyle = ($stt == 1 || $isNewGroup) ? '13' : '19';
            $worksheet1 .= '<c r="C' . $rowIndex . '" s="' . $nameStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['product_name']) . '</t></is></c>';
            
            // NHÓM SP - style14 (first row, no bottom border) hoặc style13 (other rows)
            $groupStyle = ($stt == 1 || $isNewGroup) ? '14' : '13';
            $worksheet1 .= '<c r="D' . $rowIndex . '" s="' . $groupStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['group']) . '</t></is></c>';
            
            // Số lượng - style15 (Aptos Narrow, #FFFFFF, border) hoặc style20 (row 2)
            $qtyStyle = ($stt == 1 || $isNewGroup) ? '15' : '20';
            $worksheet1 .= '<c r="E' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['qty'] . '</v></c>';
            
            // Tổng Chiều dài - style15 hoặc style20
            $worksheet1 .= '<c r="F' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['total_length'] . '</v></c>';
            
            // Doanh thu - style16 (Aptos Narrow, #FFFFFF, border, number format)
            $worksheet1 .= '<c r="G' . $rowIndex . '" s="16"><v>' . round($data['revenue']) . '</v></c>';
            
            // Doanh thu nhóm - chỉ hiển thị ở dòng đầu tiên của mỗi nhóm - style17 (right align)
            if ($isNewGroup) {
                $worksheet1 .= '<c r="H' . $rowIndex . '" s="17"><v>' . round($groupRevenue) . '</v></c>';
            } else {
                $worksheet1 .= '<c r="H' . $rowIndex . '" s="27"/>'; // Để trống với style 27 (chỉ có border dọc) để giữ border dọc khi merge
            }
            
            // Các cột còn lại để trống
            for ($i = 8; $i < 31; $i++) {
                $col = $this->getExcelColumn($i);
                $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
            }
            $worksheet1 .= '</row>';
        }
        
        // Lưu merge cell "Doanh thu nhóm" cho nhóm cuối cùng
        if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
            $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
        }
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // ========== KẾT THÚC PHẦN TỔNG HỢP ==========
        
        // Tính tổng doanh thu
        $totalRevenue = 0;
        $totalPaid = 0;
        foreach ($orders as $order) {
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect(); // OPTIMIZED
            $subtotal = 0;
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            $orderTotal = max($subtotal + $vatAmount + $shippingFee, 0);
            $totalRevenue += $orderTotal;
            
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
                $totalPaid += $paidAmount;
            }
        }
        $totalRemaining = max($totalRevenue - $totalPaid, 0);
        
        // Summary rows - giống template tổng thu
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG DOANH THU'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="C' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="26"><v>' . round($totalRevenue) . '</v></c>';
        for ($i = 4; $i < 9; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '<c r="J' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng doanh thu:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="K' . $rowIndex . '" s="26"><v>' . round($totalRevenue) . '</v></c>';
        $worksheet1 .= '<c r="L' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="M' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Còn lại:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="N' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="O' . $rowIndex . '" s="26"><v>' . round($totalRemaining) . '</v></c>';
        for ($i = 14; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 9; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '<c r="J' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Đã thanh toán:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="K' . $rowIndex . '" s="26"><v>' . round($totalPaid) . '</v></c>';
        for ($i = 11; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Header row - 30 cột
        $rowIndex++;
        $headers = [
            'STT', 'ID', 'Thời gian', 'Đơn vị', 'Khách hàng', 'Miền', 'Tỉnh', 'PO#', 
            'Sản phẩm', 'Nhóm', 'Quy cách', 'Số lượng', 'SL (Thuộc Tính)', 'Phí Ship', 'Thành tiền', 
            'Tổng thành tiền', 'Dạng Oligo', 
            'Đã thanh toán', 'Còn lại', 'Ngày thanh toán', 'QTL',
            'SL Premimum.00', 'Chiều dài Premimum.00', 'SL Premimum.01', 
            'Chiều dài Premimum.01', 'SL Premimum.02', 'Chiều dài Premimum.02', 
            'Tổng chiều dài (mer)', 'Phân loại', 'Ghi chú', 'Hóa đơn'
        ];
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        foreach ($headers as $index => $header) {
            $col = $this->getExcelColumn($index);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral($header), ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        $worksheet1 .= '</row>';
        
        // Data rows - Sử dụng lại logic từ generateCustomerOrderRowXlsx
        $stt = 0;
        $orderMergeInfo = []; // Lưu thông tin merge cho mỗi order_id: [order_id => [startRow, endRow]]
        $orderRowCounts = []; // Đếm số hàng đã tạo cho mỗi order_id
        
        foreach ($orders as $order) {
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $poCodes = is_string($order->po_codes) ? json_decode($order->po_codes, true) : ($order->po_codes ?? []);
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect(); // OPTIMIZED
            $poCodesForSum = is_array($poCodes) ? $poCodes : [];
            $sumLines = $this->sumDisplayThanhTienLinesForCustomerOrderExport($orderProducts, $poCodesForSum);
            $orderGrandTotal = max(
                $sumLines + (float)($order->vat_amount ?? 0) + (float)($order->shipping ?? $cart['shippingFee'] ?? 0),
                0
            );
            
            // Đếm số hàng cho order_id này
            if (!isset($orderRowCounts[$order->id])) {
                $orderRowCounts[$order->id] = 0;
            }
            
            // Lưu startRow cho order_id này (nếu chưa có)
            if (!isset($orderMergeInfo[$order->id])) {
                $orderMergeInfo[$order->id] = ['startRow' => $rowIndex + 1, 'endRow' => null];
            }
            
            if (empty($poCodes) || !is_array($poCodes)) {
                if ($orderProducts->count() > 1) {
                    foreach ($orderProducts as $op) {
                        $stt++;
                        $rowIndex++;
                        $orderRowCounts[$order->id]++;
                        $isFirstRow = ($orderRowCounts[$order->id] == 1);
                        $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, collect([$op]), $cart, $notes, null, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                        $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                    }
                } else {
                    $stt++;
                    $rowIndex++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $orderProducts, $cart, $notes, null, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            } elseif ($this->shouldExportCustomerOrderOneRowPerProduct($orderProducts, $poCodes)) {
                $nPo = count($poCodes);
                $pIdx = 0;
                foreach ($orderProducts as $op) {
                    $stt++;
                    $rowIndex++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $poIdx = min($pIdx, max(0, $nPo - 1));
                    $poData = $poCodes[$poIdx] ?? [];
                    $pIdx++;
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, collect([$op]), $cart, $notes, $poData, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            } else {
                $poVariantFingerprintsEmitted = [];
                foreach ($poCodes as $poIndex => $poData) {
                    $poProducts = $this->filterOrderProductsForPoCode($orderProducts, $poCodes, $poIndex, $poData);
                    if ($this->isDuplicateMultiVariantPoExportRow($poVariantFingerprintsEmitted, $poProducts)) {
                        continue;
                    }
                    $stt++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $rowIndex++;
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $poProducts, $cart, $notes, $poData, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            }
        }
        
        $worksheet1 .= '</sheetData>';
        $worksheet1 .= '<mergeCells>';
        // Merge B1:H1 cho title (7 cột B, C, D, E, F, G, H) - canh giữa
        $worksheet1 .= '<mergeCell ref="B1:H1"/>';
        // Merge B2:H2 cho subtitle (7 cột) - canh giữa
        $worksheet1 .= '<mergeCell ref="B2:H2"/>';
        
        // Merge cells cho "Doanh thu nhóm" trong phần tổng hợp
        foreach ($mergeCells as $merge) {
            $col = $merge['col'] ?? '';
            $startRow = $merge['start'] ?? 0;
            $endRow = $merge['end'] ?? 0;
            // Chỉ merge nếu có ít nhất 2 hàng và cả startRow và endRow đều hợp lệ
            if (!empty($col) && $startRow > 0 && $endRow > 0 && $startRow < $endRow) {
                $worksheet1 .= '<mergeCell ref="' . $col . $startRow . ':' . $col . $endRow . '"/>';
            }
        }
        
        // Merge các cột cho các hàng cùng order_id
        // Các cột cần merge: Thời gian(2), Đơn vị(3), Khách hàng(4), Miền(5), Tỉnh(6), 
        // Phí Ship(13), Tổng thành tiền(15), Đã thanh toán(17), Còn lại(18), Ngày thanh toán(19), QTL(20),
        // Phân loại(28), Hóa đơn(30)
        // Khong merge nhom Premium (20-25) de hien thi dau "-" tren tung o.
        $columnsToMerge = [2, 3, 4, 5, 6, 13, 15, 17, 18, 19, 20, 28, 30];
        
        foreach ($orderMergeInfo as $orderId => $mergeInfo) {
            $startRow = $mergeInfo['startRow'] ?? 0;
            $endRow = $mergeInfo['endRow'] ?? 0;
            
            // Chỉ merge nếu có nhiều hơn 1 hàng và cả startRow và endRow đều hợp lệ
            if ($startRow > 0 && $endRow > 0 && $startRow < $endRow) {
                foreach ($columnsToMerge as $colIndex) {
                    $col = $this->getExcelColumn($colIndex);
                    $worksheet1 .= '<mergeCell ref="' . $col . $startRow . ':' . $col . $endRow . '"/>';
                }
            }
        }
        
        $worksheet1 .= '</mergeCells>';
        
        // Thêm logo ở góc trên bên trái (giống file công nợ)
        if ($hasLogo) {
            // Tạo xl/drawings/_rels/drawing1.xml.rels
            $drawingRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawingRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $drawingRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/>';
            $drawingRels .= '</Relationships>';
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $drawingRels);
            
            // Tạo xl/drawings/drawing1.xml
            $logoWidthEMU = (int)(2.42 * 914400);   // 2212848 EMU = 2.42 inch
            $logoHeightEMU = (int)(0.58 * 914400);  // 530352 EMU = 0.58 inch
            $logoOffsetX = 28575;      // 3px từ trái (≈ 0.03 inch)
            $logoOffsetY = 47625;      // 5px từ trên (≈ 0.05 inch)
            
            $drawing = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawing .= '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';
            $drawing .= '<xdr:oneCellAnchor>';
            $drawing .= '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>' . $logoOffsetX . '</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>' . $logoOffsetY . '</xdr:rowOff></xdr:from>';
            $drawing .= '<xdr:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/>';
            $drawing .= '<xdr:pic>';
            $drawing .= '<xdr:nvPicPr>';
            $drawing .= '<xdr:cNvPr id="1" name="Logo" descr="Company Logo"/>';
            $drawing .= '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>';
            $drawing .= '</xdr:nvPicPr>';
            $drawing .= '<xdr:blipFill>';
            $drawing .= '<a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/>';
            $drawing .= '<a:stretch><a:fillRect/></a:stretch>';
            $drawing .= '</xdr:blipFill>';
            $drawing .= '<xdr:spPr>';
            $drawing .= '<a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/></a:xfrm>';
            $drawing .= '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
            $drawing .= '</xdr:spPr>';
            $drawing .= '</xdr:pic>';
            $drawing .= '<xdr:clientData/>';
            $drawing .= '</xdr:oneCellAnchor>';
            $drawing .= '</xdr:wsDr>';
            $zip->addFromString('xl/drawings/drawing1.xml', $drawing);
            
            // Cập nhật workbook.xml.rels để thêm relationship cho drawing
            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
            $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="drawings/drawing1.xml"/>';
            $workbookRels .= '</Relationships>';
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
            
            // Cập nhật worksheet để thêm relationship cho drawing
            $worksheet1 = str_replace('<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"', $worksheet1);
            $worksheet1 = str_replace('</mergeCells>', '</mergeCells><drawing r:id="rId1"/>', $worksheet1);
        }
        
        $worksheet1 .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet1);
    }

    private function generateCustomerDetailExcel($customers, $customerType, $customerTypeLabels, $startDate, $endDate){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        $typeLabel = $customerTypeLabels[$customerType] ?? $customerType;
        
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        echo '<Worksheet ss:Name="' . htmlspecialchars($this->tReportLiteral('Chi tiết khách hàng'), ENT_XML1, 'UTF-8') . '">' . "\n";
        echo '<Table>' . "\n";
        echo '<Column ss:Width="100"/><Column ss:Width="150"/><Column ss:Width="200"/><Column ss:Width="150"/><Column ss:Width="250"/><Column ss:Width="100"/><Column ss:Width="150"/>' . "\n";
        
        // Title
        echo '<Row><Cell ss:MergeAcross="6" ss:StyleID="Title"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('CHI TIẾT KHÁCH HÀNG - ') . strtoupper($typeLabel), ENT_XML1, 'UTF-8') . '</Data></Cell></Row>' . "\n";
        echo '<Row><Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</Data></Cell></Row>' . "\n";
        echo '<Row></Row>' . "\n";
        
        // Headers
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Mã KH'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('Tên khách hàng'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Email</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Số điện thoại</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Công ty/Tổ chức</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Số đơn hàng</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Doanh thu (VNĐ)</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Data rows
        foreach($customers as $customer){
            echo '<Row>' . "\n";
            echo '<Cell><Data ss:Type="String">' . htmlspecialchars($customer->code ?? '') . '</Data></Cell>' . "\n";
            echo '<Cell><Data ss:Type="String">' . htmlspecialchars($customer->name ?? '') . '</Data></Cell>' . "\n";
            echo '<Cell><Data ss:Type="String">' . htmlspecialchars($customer->email ?? '') . '</Data></Cell>' . "\n";
            echo '<Cell><Data ss:Type="String">' . htmlspecialchars($customer->phone ?? '') . '</Data></Cell>' . "\n";
            echo '<Cell><Data ss:Type="String">' . htmlspecialchars($customer->vat_company ?? '') . '</Data></Cell>' . "\n";
            echo '<Cell><Data ss:Type="Number">' . ($customer->total_orders ?? 0) . '</Data></Cell>' . "\n";
            echo '<Cell><Data ss:Type="Number">' . number_format($customer->total_revenue ?? 0, 0, '.', '') . '</Data></Cell>' . "\n";
            echo '</Row>' . "\n";
        }
        
        // Summary row
        $totalOrders = $customers->sum('total_orders');
        $totalRevenue = $customers->sum('total_revenue');
        echo '<Row></Row>' . "\n";
        echo '<Row>' . "\n";
        echo '<Cell ss:MergeAcross="4" ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="Number">' . $totalOrders . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="Number">' . number_format($totalRevenue, 0, '.', '') . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
        
        echo '</Table>' . "\n";
        echo '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><PageSetup><Header x:Margin="0.3"/><Footer x:Margin="0.3"/><PageMargins x:Bottom="0.75" x:Left="0.7" x:Right="0.7" x:Top="0.75"/></PageSetup></WorksheetOptions>' . "\n";
        echo '</Worksheet>' . "\n";
        echo '<Styles>' . "\n";
        echo '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="14"/><Alignment ss:Horizontal="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Subtitle"><Alignment ss:Horizontal="Center"/></Style>' . "\n";
        echo '<Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#CCCCCC" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center"/></Style>' . "\n";
        echo '</Styles>' . "\n";
        echo '</Workbook>';
    }

    /**
     * Tạo file XLSX thực sự cho báo cáo công nợ
     */
    private function generateDebtReportXlsx($zip, $customers, $startDate = null, $endDate = null, $search = null)
    {
        $startDateFormatted = $startDate ? date('d/m/Y', strtotime($startDate)) : 'Tất cả';
        $endDateFormatted = $endDate ? date('d/m/Y', strtotime($endDate)) : 'Tất cả';
        
        // Kiểm tra logo file
        $logoPath = public_path('userfiles/image/logo/PHUSA.png');
        $hasLogo = file_exists($logoPath);
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Default Extension="png" ContentType="image/png"/>';
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels - thêm drawing relationship nếu có logo
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        if ($hasLogo) {
            $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="drawings/drawing1.xml"/>';
        }
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        
        // Thêm logo nếu có
        if ($hasLogo) {
            $imageContent = file_get_contents($logoPath);
            $zip->addFromString('xl/media/image1.png', $imageContent);
        }

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="Báo cáo công nợ" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml theo template
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        
        // Number formats - thêm format với khoảng trắng ở cuối
        $styles .= '<numFmts count="2">';
        $styles .= '<numFmt numFmtId="164" formatCode="General"/>';
        $styles .= '<numFmt numFmtId="165" formatCode="#,##0_ "/>'; // Number với dấu phẩy và khoảng trắng ở cuối
        $styles .= '</numFmts>';
        
        // Fonts - theo template
        $styles .= '<fonts count="5">';
        $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 0: Normal Aptos Narrow 11pt
        $styles .= '<font><b/><sz val="12"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 1: Bold Times New Roman 12pt
        $styles .= '<font><b/><sz val="24"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 2: Bold Aptos Narrow 24pt (Title)
        $styles .= '<font><b/><sz val="14"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 3: Bold Aptos Narrow 14pt (Subtitle)
        $styles .= '<font><sz val="12"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 4: Normal Times New Roman 12pt (không bold)
        $styles .= '</fonts>';
        
        // Fills
        $styles .= '<fills count="3">';
        $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: None
        $styles .= '<fill><patternFill patternType="gray125"/></fill>'; // 1: Gray125
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="D8D8D8"/></patternFill></fill>'; // 2: Gray #D8D8D8 (Header)
        $styles .= '</fills>';
        
        // Borders
        $styles .= '<borders count="2">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
        $styles .= '<border><left style="thin"><color rgb="000000"/></left><right style="thin"><color rgb="000000"/></right><top style="thin"><color rgb="000000"/></top><bottom style="thin"><color rgb="000000"/></bottom><diagonal/></border>'; // 1: All borders thin
        $styles .= '</borders>';
        
        // Cell Style Xfs
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        
        // Cell Xfs - theo template
        $styles .= '<cellXfs count="23">';
        // 0: style0 - Normal Aptos Narrow, no borders
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="bottom"/></xf>';
        // 1: style1 - Times New Roman 12pt, center, border (STT) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 2: style2 - Times New Roman 12pt, border (Tên KH, Tên đơn vị) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 3: style3 - Times New Roman 12pt, left align, no bottom border (Tên đơn vị first row) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="left" vertical="bottom"/></xf>';
        // 4: style4 - Times New Roman 12pt, right align (Ngày thanh toán) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="right" vertical="bottom"/></xf>';
        // 5: style5 - Times New Roman 12pt, no bottom border, number format với khoảng trắng (Tổng tiền) - không bold
        $styles .= '<xf numFmtId="165" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 6: style6 - Times New Roman 12pt, border (Đã thanh toán empty) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 7: style7 - Times New Roman 12pt, border, right align, number format với khoảng trắng (Còn lại) - không bold
        $styles .= '<xf numFmtId="165" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="bottom"/></xf>';
        // 8: style8 - Times New Roman 12pt, border (Note) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 9: style9 - Times New Roman 12pt, border (Tên đơn vị empty) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 10: style10 - Times New Roman 12pt, right align, border (Ngày thanh toán empty) - không bold
        $styles .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="right" vertical="bottom"/></xf>';
        // 11: style11 - Times New Roman 12pt, border, number format với khoảng trắng (Tổng tiền) - không bold
        $styles .= '<xf numFmtId="165" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 12: style12 - Times New Roman 12pt, center, gray background (Header STT)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 13: style13 - Times New Roman 12pt, center, gray background (Header TÊN KHÁCH HÀNG, Tổng tiền, Đã thanh toán, Còn lại)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 14: style14 - Times New Roman 12pt, center, gray background (Header TÊN ĐƠN VỊ)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 15: style15 - Times New Roman 12pt, center, gray background, no bottom border (Header Ngày thanh toán)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 16: style16 - Times New Roman 12pt, center, gray background (Header Đã thanh toán)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 17: style17 - Times New Roman 12pt, center, gray background (Header Note)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 18: style18 - Bold Aptos Narrow 24pt, center, no border (Title)
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 19: style19 - Bold Aptos Narrow 14pt, center, no border (Subtitle)
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 20: style20 - Bold Aptos Narrow 24pt, no border (Title empty cells)
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="middle"/></xf>';
        // 21: style21 - Bold Aptos Narrow 14pt, no border (Subtitle empty cells)
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="middle"/></xf>';
        // 22: style22 - Bold Aptos Narrow 11pt, center, no border (Footer)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        $styles .= '</cellXfs>';
        
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Lấy ngày thanh toán cuối cùng cho mỗi khách hàng
        $customerIds = $customers->pluck('id')->toArray();
        $lastPaymentDates = [];
        if (!empty($customerIds)) {
            $orders = DB::table('orders')
                ->select('customer_id', 'notes')
                ->whereIn('customer_id', $customerIds)
                ->whereNull('deleted_at')
                ->where('confirm', '!=', 'cancle')
                ->get();
            
            foreach ($orders as $order) {
                $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
                if (is_array($notes)) {
                    $payments = collect($notes)->where('type', 'payment')->values();
                    foreach ($payments as $payment) {
                        if (isset($payment['date']) && !empty($payment['date'])) {
                            $paymentDate = $payment['date'];
                            // Parse date
                            try {
                                $dateObj = \Carbon\Carbon::parse($paymentDate);
                                $customerId = $order->customer_id;
                                if (!isset($lastPaymentDates[$customerId]) || $dateObj->gt(\Carbon\Carbon::parse($lastPaymentDates[$customerId]))) {
                                    $lastPaymentDates[$customerId] = $dateObj->format('d/m/Y');
                                }
                            } catch (\Exception $e) {
                                // Ignore invalid dates
                            }
                        }
                    }
                }
            }
        }

        // Tạo xl/worksheets/sheet1.xml
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' . ($hasLogo ? ' xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"' : '') . '>';
        $worksheet .= '<cols>';
        $worksheet .= '<col min="1" max="1" width="10" customWidth="1"/>';  // STT - tăng lên 10
        $worksheet .= '<col min="2" max="2" width="30" customWidth="1"/>'; // TÊN KHÁCH HÀNG - tăng lên 30
        $worksheet .= '<col min="3" max="3" width="40" customWidth="1"/>'; // TÊN ĐƠN VỊ - tăng lên 40
        $worksheet .= '<col min="4" max="4" width="20" customWidth="1"/>'; // Ngày thanh toán - tăng lên 20
        $worksheet .= '<col min="5" max="5" width="20" customWidth="1"/>'; // Tổng tiền - tăng lên 20
        $worksheet .= '<col min="6" max="6" width="20" customWidth="1"/>'; // Đã thanh toán - tăng lên 20
        $worksheet .= '<col min="7" max="7" width="20" customWidth="1"/>'; // Còn lại - tăng lên 20
        $worksheet .= '<col min="8" max="8" width="25" customWidth="1"/>'; // Note - tăng lên 25
        $worksheet .= '<col min="9" max="11" width="6" customWidth="1"/>'; // Empty columns
        $worksheet .= '</cols>';
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title Row - BÁO CÁO CÔNG NỢ (row0, height 54.6pt)
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="54.6" customHeight="1">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="18" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('BÁO CÁO CÔNG NỢ'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style18
        // Empty cells for columns B-H to support merge
        for ($col = 1; $col < 8; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="20"/>'; // style20
        }
        // Empty columns I-K
        for ($col = 8; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="20"/>'; // style20
        }
        $worksheet .= '</row>';
        
        // Subtitle Row - Từ ngày ... - ... (row1, height 18pt)
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="18" customHeight="1">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="19" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ' ' . $startDateFormatted . ' - ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style19
        // Empty cells for columns B-H to support merge
        for ($col = 1; $col < 8; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="21"/>'; // style21
        }
        // Empty columns I-K
        for ($col = 8; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="21"/>'; // style21
        }
        $worksheet .= '</row>';
        
        // Empty row (row2)
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($col = 0; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Header row (row3, height 15.6pt)
        $rowIndex++;
        $headers = ['STT', 'TÊN KHÁCH HÀNG', 'TÊN ĐƠN VỊ', 'Ngày thanh toán', 'Tổng tiền', 'Đã thanh toán', 'Còn lại', 'Note'];
        $worksheet .= '<row r="' . $rowIndex . '" ht="15.6" customHeight="1">';
        foreach ($headers as $colIndex => $header) {
            $colLetter = $this->getExcelColumn($colIndex);
            $styleId = $colIndex == 0 ? '12' : ($colIndex == 2 ? '14' : ($colIndex == 3 ? '15' : ($colIndex == 5 ? '16' : ($colIndex == 7 ? '17' : '13'))));
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="' . $styleId . '" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral($header), ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        // Empty columns I-K
        for ($col = 8; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Data rows
        $stt = 0;
        foreach ($customers as $customer) {
            $stt++;
            $rowIndex++;
            
            $lastPaymentDate = $lastPaymentDates[$customer->id] ?? '';
            $totalPayable = round((float)($customer->total_payable ?? 0));
            $totalPaid = round((float)($customer->total_paid ?? 0));
            $outstandingDebt = round((float)($customer->outstanding_debt ?? 0));
            
            $worksheet .= '<row r="' . $rowIndex . '" ht="15.6" customHeight="1">';
            // STT
            $worksheet .= '<c r="A' . $rowIndex . '" s="1"><v>' . $stt . '</v></c>'; // style1
            // TÊN KHÁCH HÀNG
            $worksheet .= '<c r="B' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars(strtoupper($customer->name ?? ''), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style2
            // TÊN ĐƠN VỊ
            $companyName = $customer->company ?? '';
            $worksheet .= '<c r="C' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars(strtoupper($companyName), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style3
            // Ngày thanh toán
            if (!empty($lastPaymentDate)) {
                $worksheet .= '<c r="D' . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($lastPaymentDate, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style4
            } else {
                $worksheet .= '<c r="D' . $rowIndex . '" s="10"/>'; // style10
            }
            // Tổng tiền - dùng number format với khoảng trắng
            if ($totalPayable > 0) {
                $worksheet .= '<c r="E' . $rowIndex . '" s="5"><v>' . $totalPayable . '</v></c>'; // style5 với numFmtId="165"
            } else {
                $worksheet .= '<c r="E' . $rowIndex . '" s="11"/>'; // style11
            }
            // Đã thanh toán - dùng number format với khoảng trắng
            if ($totalPaid > 0) {
                $worksheet .= '<c r="F' . $rowIndex . '" s="5"><v>' . $totalPaid . '</v></c>'; // style5 với numFmtId="165"
            } else {
                $worksheet .= '<c r="F' . $rowIndex . '" s="6"/>'; // style6
            }
            // Còn lại - dùng number format với khoảng trắng
            if ($outstandingDebt > 0) {
                $worksheet .= '<c r="G' . $rowIndex . '" s="7"><v>' . $outstandingDebt . '</v></c>'; // style7 với numFmtId="165"
            } else {
                $worksheet .= '<c r="G' . $rowIndex . '" s="7"/>'; // style7
            }
            // Note
            $worksheet .= '<c r="H' . $rowIndex . '" s="8"/>'; // style8
            // Empty columns I-K
            for ($col = 8; $col < 11; $col++) {
                $colLetter = $this->getExcelColumn($col);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($col = 0; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Footer: Ngày xuất báo cáo
        $rowIndex++;
        $exportDate = date('d/m/Y');
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($col = 0; $col < 5; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '<c r="F' . $rowIndex . '" s="22" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Ngày xuất báo báo') . ' ' . $exportDate, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style22
        $worksheet .= '<c r="G' . $rowIndex . '" s="22"/>'; // style22
        $worksheet .= '<c r="H' . $rowIndex . '" s="22"/>'; // style22
        for ($col = 8; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Footer: Người xuất báo cáo
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($col = 0; $col < 5; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '<c r="F' . $rowIndex . '" s="22" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Người xuất báo báo'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style22
        $worksheet .= '<c r="G' . $rowIndex . '" s="22"/>'; // style22
        $worksheet .= '<c r="H' . $rowIndex . '" s="22"/>'; // style22
        for ($col = 8; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Empty rows
        for ($i = 0; $i < 2; $i++) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($col = 0; $col < 11; $col++) {
                $colLetter = $this->getExcelColumn($col);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
        }
        
        // Footer: Tên người xuất báo cáo
        $rowIndex++;
        $rawUserName = auth()->user()->name ?? '';
        if ($rawUserName === '' || in_array(mb_strtolower(trim($rawUserName), 'UTF-8'), ['quản trị viên', 'quan tri vien', 'administrator'], true)) {
            $userName = $this->tReportLiteral('Quản trị viên');
        } else {
            $userName = $rawUserName;
        }
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($col = 0; $col < 5; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '<c r="F' . $rowIndex . '" s="22" t="inlineStr"><is><t>' . htmlspecialchars($userName, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style22
        $worksheet .= '<c r="G' . $rowIndex . '" s="22"/>'; // style22
        $worksheet .= '<c r="H' . $rowIndex . '" s="22"/>'; // style22
        for ($col = 8; $col < 11; $col++) {
            $colLetter = $this->getExcelColumn($col);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        $worksheet .= '</sheetData>';
        
        // Merge cells
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A1:H1"/>'; // Title
        $worksheet .= '<mergeCell ref="A2:H2"/>'; // Subtitle
        $worksheet .= '<mergeCell ref="F' . ($rowIndex - 4) . ':H' . ($rowIndex - 4) . '"/>'; // Ngày xuất báo cáo
        $worksheet .= '<mergeCell ref="F' . ($rowIndex - 3) . ':H' . ($rowIndex - 3) . '"/>'; // Người xuất báo cáo
        $worksheet .= '<mergeCell ref="F' . $rowIndex . ':H' . $rowIndex . '"/>'; // Tên người xuất
        $worksheet .= '</mergeCells>';
        
        // Thêm drawing nếu có logo
        if ($hasLogo) {
            // Tạo xl/drawings/_rels/drawing1.xml.rels
            $drawingRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawingRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $drawingRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/>';
            $drawingRels .= '</Relationships>';
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $drawingRels);
            
            // Tạo xl/drawings/drawing1.xml
            // Logo ở hàng 1 (row 0), góc trên bên trái
            // EMU units: 1 inch = 914400 EMU
            // Logo size: width = 2.42 inch, height = 0.58 inch
            // Logo position: offset left 3px, top 5px
            $logoWidthEMU = (int)(2.42 * 914400);   // 2212848 EMU = 2.42 inch
            $logoHeightEMU = (int)(0.58 * 914400);  // 530352 EMU = 0.58 inch
            $logoOffsetX = 28575;      // 3px từ trái (≈ 0.03 inch)
            $logoOffsetY = 47625;      // 5px từ trên (≈ 0.05 inch)
            
            $drawing = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawing .= '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';
            $drawing .= '<xdr:oneCellAnchor>';
            // Logo bắt đầu từ cell A1 (row 0 = hàng 1, col 0), offset từ góc trên bên trái
            $drawing .= '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>' . $logoOffsetX . '</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>' . $logoOffsetY . '</xdr:rowOff></xdr:from>';
            // Kích thước cố định: 2.42 inch x 0.58 inch
            $drawing .= '<xdr:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/>';
            $drawing .= '<xdr:pic>';
            $drawing .= '<xdr:nvPicPr>';
            $drawing .= '<xdr:cNvPr id="1" name="Logo" descr="Company Logo"/>';
            $drawing .= '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>';
            $drawing .= '</xdr:nvPicPr>';
            $drawing .= '<xdr:blipFill>';
            $drawing .= '<a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/>';
            $drawing .= '<a:stretch><a:fillRect/></a:stretch>';
            $drawing .= '</xdr:blipFill>';
            $drawing .= '<xdr:spPr>';
            $drawing .= '<a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/></a:xfrm>';
            $drawing .= '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
            $drawing .= '</xdr:spPr>';
            $drawing .= '</xdr:pic>';
            $drawing .= '<xdr:clientData/>';
            $drawing .= '</xdr:oneCellAnchor>';
            $drawing .= '</xdr:wsDr>';
            $zip->addFromString('xl/drawings/drawing1.xml', $drawing);
            
            // Tạo xl/worksheets/_rels/sheet1.xml.rels
            $sheetRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $sheetRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $sheetRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>';
            $sheetRels .= '</Relationships>';
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);
            
            // Thêm drawing reference vào worksheet
            $worksheet .= '<drawing r:id="rId1"/>';
        }
        
        $worksheet .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    }

    /**
     * Tạo file Excel riêng cho một khách hàng; nếu $zip null sẽ trả về path file Excel tạm
     */
    private function generateDebtReportXlsxForCustomer($zip, $customer, $orders, $startDate = null, $endDate = null)
    {
        $startDateFormatted = $startDate ? date('d/m/Y', strtotime($startDate)) : 'Tất cả';
        $endDateFormatted = $endDate ? date('d/m/Y', strtotime($endDate)) : 'Tất cả';
        
        // OPTIMIZATION: Preload ALL data needed for this debt report (giảm N+1 queries)
        $preloaded = $this->preloadOrderProductsWithDetails($orders);
        $preloadedOrderProducts = $preloaded['order_products'];
        $preloadedProducts = $preloaded['products'];
        $preloadedCatalogues = $preloaded['product_catalogues'];
        
        // Tạo tên file Excel cho khách hàng (loại bỏ ký tự đặc biệt)
        $customerName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $customer->name ?? 'KhachHang');
        $customerCode = $customer->code ?? $customer->id;
        $excelFileName = 'CongNo_' . $customerCode . '_' . $customerName . '.xlsx';
        
        // Tạo file Excel tạm thời
        $tempExcelFile = tempnam(sys_get_temp_dir(), 'excel_');
        $excelZip = new \ZipArchive();
        if ($excelZip->open($tempExcelFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            @unlink($tempExcelFile);
            return null;
        }

        // Kiểm tra logo file
        $logoPath = public_path('userfiles/image/logo/PHUSA.png');
        $hasLogo = file_exists($logoPath);
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Default Extension="png" ContentType="image/png"/>';
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        $contentTypes .= '</Types>';
        $excelZip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $excelZip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels - thêm drawing relationship nếu có logo
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        if ($hasLogo) {
            $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="drawings/drawing1.xml"/>';
        }
        $workbookRels .= '</Relationships>';
        $excelZip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        
        // Thêm logo nếu có
        if ($hasLogo) {
            // Copy logo vào xl/media/image1.png
            $imageContent = file_get_contents($logoPath);
            $excelZip->addFromString('xl/media/image1.png', $imageContent);
        }

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="Báo cáo công nợ" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $excelZip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml theo template
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        
        // Fonts
        $styles .= '<fonts count="4">';
        $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Arial"/><family val="2"/></font>'; // 0: Normal 11pt
        $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Arial"/><family val="2"/></font>'; // 1: Bold 11pt
        $styles .= '<font><b/><sz val="20"/><color rgb="000000"/><name val="Arial"/><family val="2"/></font>'; // 2: Title Bold 20pt
        $styles .= '<font><b/><sz val="12"/><color rgb="000000"/><name val="Arial"/><family val="2"/></font>'; // 3: Bold 12pt
        $styles .= '</fonts>';
        
        // Fills
        $styles .= '<fills count="3">';
        $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: None
        $styles .= '<fill><patternFill patternType="gray125"/></fill>'; // 1: Gray125
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="FFD8D8D8"/><bgColor indexed="64"/></patternFill></fill>'; // 2: Gray background #D8D8D8
        $styles .= '</fills>';
        
        // Borders
        $styles .= '<borders count="2">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
        $styles .= '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'; // 1: All borders thin
        $styles .= '</borders>';
        
        // Cell Style Xfs
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        
        // Cell Xfs - theo đúng template HTML
        $styles .= '<cellXfs count="13">';
        // 0: style0 - Normal, no borders
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="bottom"/></xf>';
        // 1: style1 - Center with borders (STT column)
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 2: style2 - Normal with borders (data cells)
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 3: style3 - Bold, no borders
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="bottom"/></xf>';
        // 4: style4 - Bold, center, gray background, borders (table headers)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 5: style5 - Normal, no borders
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="bottom"/></xf>';
        // 6: style6 - Bold 12pt, left aligned, no borders (bank account holder)
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="left" vertical="bottom" indent="0"/></xf>';
        // 7: style7 - Bold 11pt, left aligned, no borders (bank info)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="left" vertical="bottom" indent="0"/></xf>';
        // 8: style8 - Bold with borders (total row single cells)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 9: style9 - Bold, center, no borders (date range, signatures)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle"/></xf>';
        // 10: style10 - Bold with borders (TỔNG CỘNG merged cells)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        // 11: style11 - Center middle, no borders (date text, người lập)
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="center" vertical="middle"/></xf>';
        // 12: style12 - Title Bold 20pt, center middle (XÁC NHẬN CÔNG NỢ)
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
        $styles .= '</cellXfs>';
        
        $styles .= '</styleSheet>';
        $excelZip->addFromString('xl/styles.xml', $styles);

        // Lấy địa chỉ đầy đủ
        $fullAddress = $this->getCustomerFullAddress($customer);
        
        // Tính tổng công nợ
        $totalDebt = round((float)($customer->outstanding_debt ?? 0));
        $totalDebtWords = $this->numberToWords($totalDebt);
        
        // Tính thời hạn thanh toán (7 ngày sau ngày kết thúc)
        $paymentDeadline = $endDate ? date('d/m/Y', strtotime($endDate . ' +7 days')) : date('d/m/Y', strtotime('+7 days'));
        
        // Lấy thông tin tài khoản từ config
        $bankAccount = env('BANK_TRANSFER_ACCOUNT', '1801727039');
        $bankName = env('BANK_TRANSFER_NAME', 'Kienlongbank - Vùng KV Cần Thơ');
        $accountHolder = env('BANK_TRANSFER_HOLDER', 'Công ty Cổ Phần Phù Sa Genomics');
        
        // Kiểm tra logo file
        $logoPath = public_path('userfiles/image/logo/PHUSA.png');
        $hasLogo = file_exists($logoPath);
        
        // Tạo xl/worksheets/sheet1.xml
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' . ($hasLogo ? ' xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"' : '') . '>';
        $worksheet .= '<cols>';
        $worksheet .= '<col min="1" max="1" width="18" customWidth="1"/>';  // Cột A - STT
        $worksheet .= '<col min="2" max="2" width="18" customWidth="1"/>'; // Cột B - ID
        $worksheet .= '<col min="3" max="3" width="18" customWidth="1"/>'; // Cột C - Thời gian
        $worksheet .= '<col min="4" max="4" width="30" customWidth="1"/>'; // Cột D - PO
        $worksheet .= '<col min="5" max="5" width="25" customWidth="1"/>'; // Cột E - Sản phẩm
        $worksheet .= '<col min="6" max="6" width="25" customWidth="1"/>'; // Cột F - Mô tả
        $worksheet .= '<col min="7" max="7" width="10" customWidth="1"/>'; // Cột G - Số lượng
        $worksheet .= '<col min="8" max="8" width="15" customWidth="1"/>'; // Cột H - Thành tiền
        $worksheet .= '<col min="9" max="9" width="15" customWidth="1"/>'; // Cột I - Đã Thanh Toán
        $worksheet .= '<col min="10" max="10" width="15" customWidth="1"/>'; // Cột J - Còn Lại
        $worksheet .= '<col min="11" max="11" width="10" customWidth="1"/>'; // Cột K - Hóa đơn
        $worksheet .= '<col min="12" max="12" width="20" customWidth="1"/>'; // Cột L - Ghi Chú
        $worksheet .= '</cols>';
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title Row - XÁC NHẬN CÔNG NỢ (chiều cao bằng logo: 0.58 inch ≈ 42 points)
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="45" customHeight="1">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="12" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('XÁC NHẬN CÔNG NỢ'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style12
        for ($i = 1; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Khoảng thời gian
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="9" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ' ' . $startDateFormatted . ' - ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style9
        for ($i = 1; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // I. THÔNG TIN KHÁCH HÀNG:
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('I. THÔNG TIN KHÁCH HÀNG:'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style3
        for ($i = 1; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Thông tin khách hàng
        $customerInfo = [
            [$this->tReportLiteral('Tên khách hàng:'), $customer->name ?? '', true], // Bold value
            [$this->tReportLiteral('Code:'), $customer->code ?? '', false],
            [$this->tReportLiteral('Chức vụ:'), '', false], // Có thể để trống
            [$this->tReportLiteral('Đơn vị:'), $customer->company ?? '', true], // Bold value
            [$this->tReportLiteral('Địa chỉ:'), $fullAddress, false],
            [$this->tReportLiteral('Email:'), $customer->email ?? '', false],
            [$this->tReportLiteral('Điện thoại:'), $customer->phone ?? '', false],
        ];
        
        foreach ($customerInfo as $info) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($info[0], ENT_XML1, 'UTF-8') . '</t></is></c>'; // style0
            $valueStyle = $info[2] ? '3' : '0'; // Bold nếu cần
            $worksheet .= '<c r="B' . $rowIndex . '" s="' . $valueStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($info[1], ENT_XML1, 'UTF-8') . '</t></is></c>';
            // Nếu là điện thoại và có nhiều số, thêm vào cột C
            if ($info[0] === $this->tReportLiteral('Điện thoại:') && !empty($info[1])) {
                $phones = explode(',', $info[1]);
                if (count($phones) > 1) {
                    $worksheet .= '<c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars(trim($phones[1] ?? ''), ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
            }
            for ($i = 2; $i < 12; $i++) {
                $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
        }
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Header row cho bảng chi tiết - Bold, center, có border và background (style4)
        $rowIndex++;
        $headers = ['STT', 'ID', 'Thời gian', 'PO', 'Sản phẩm', 'Mô tả', 'Số lượng', 'Thành tiền', 'Đã Thanh Toán', 'Còn Lại', 'Hóa đơn', 'Ghi Chú'];
        $worksheet .= '<row r="' . $rowIndex . '">'; // Default height
        foreach ($headers as $colIndex => $header) {
            $colLetter = $this->getExcelColumn($colIndex);
            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="4" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral($header), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style4
        }
        $worksheet .= '</row>';
        
        // Data rows - chi tiết sản phẩm từ các đơn hàng
        $stt = 0;
        $allProducts = [];
        $orderPaymentRanges = []; // Lưu thông tin merge cell cho thanh toán và công nợ: order_id => [start_index, end_index, paidAmount, remaining]
        
        foreach ($orders as $order) {
            // Lấy dữ liệu đã được tính toán sẵn từ getCustomerDebtOrders
            $totalPayable = (float)($order->total_payable ?? 0);
            $paidAmount = (float)($order->total_paid ?? 0);
            $remaining = (float)($order->outstanding_debt ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            
            // Lấy số hóa đơn từ field invoice_number của order
            $invoiceNumber = $order->invoice_number ?? '';
            
            $orderStartIndex = count($allProducts); // Index bắt đầu của đơn hàng này trong mảng
            
            if (isset($order->products) && $order->products->count() > 0) {
                foreach ($order->products as $product) {
                    $stt++;
                    
                    // ✅ Lấy tên nhóm sản phẩm từ product_catalogue_id
                    $description = '';
                    if (isset($product->description) && !empty($product->description)) {
                        // Nếu đã có description từ OrderRepository, sử dụng nó (đã được xử lý đúng)
                        $description = $product->description;
                    } else {
                        // Nếu không có, lấy từ product_catalogue_id (ưu tiên từ option, sau đó từ column)
                        $productCatalogueId = null;
                        if (isset($product->option)) {
                            $option = $this->decodeOrderProductOptionToArray($product);
                            $productCatalogueId = $option['product_catalogue_id'] ?? null;
                        }
                        
                        // Fallback: Lấy từ bảng products thông qua product_id nếu có
                        if (!$productCatalogueId && isset($product->product_id) && $product->product_id) {
                            $productData = DB::table('products')
                                ->where('id', $product->product_id)
                                ->select('product_catalogue_id')
                                ->first();
                            if ($productData && $productData->product_catalogue_id) {
                                $productCatalogueId = $productData->product_catalogue_id;
                            }
                        }
                        
                        // Lấy tên nhóm sản phẩm từ bảng product_catalogues
                        if ($productCatalogueId) {
                            $productCatalogue = DB::table('product_catalogues')
                                ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                                ->where('product_catalogues.id', $productCatalogueId)
                                ->where('product_catalogue_language.language_id', $this->getCurrentLanguageId())
                                ->select('product_catalogue_language.name')
                                ->first();
                            
                            if ($productCatalogue && !empty($productCatalogue->name)) {
                                $description = $productCatalogue->name;
                            }
                        }
                    }
                    
                    $allProducts[] = [
                        'stt' => $stt,
                        'order_id' => $order->code,
                        'created_at' => $order->created_at,
                        'po_code' => $product->po_code ?? '',
                        'product_name' => $product->name ?? '',
                        'description' => $description,
                        'qty' => $product->qty ?? 0,
                        'total' => $product->total ?? 0,
                        'invoice_number' => $invoiceNumber,
                        'is_first_product' => false
                    ];
                }
                
                // Lưu thông tin để merge thanh toán và công nợ
                $orderEndIndex = count($allProducts) - 1;
                
                // Cộng phí giao hàng vào sản phẩm cuối cùng của đơn hàng
                if ($orderEndIndex >= 0 && $shippingFee > 0) {
                    $allProducts[$orderEndIndex]['total'] += $shippingFee;
                }
                
                if ($orderEndIndex >= $orderStartIndex) {
                    $orderPaymentRanges[$order->code] = [
                        'start_index' => $orderStartIndex,
                        'end_index' => $orderEndIndex,
                        'paid_amount' => $paidAmount,
                        'remaining' => $remaining
                    ];
                }
            } else {
                // Nếu không có products, vẫn hiển thị đơn hàng
                $stt++;
                $allProducts[] = [
                    'stt' => $stt,
                    'order_id' => $order->code,
                    'created_at' => $order->created_at,
                    'po_code' => '',
                    'product_name' => '',
                    'description' => '',
                    'qty' => 0,
                    'total' => $remaining,
                    'invoice_number' => $invoiceNumber,
                    'is_first_product' => true
                ];
                
                $orderPaymentRanges[$order->code] = [
                    'start_index' => count($allProducts) - 1,
                    'end_index' => count($allProducts) - 1,
                    'paid_amount' => $paidAmount,
                    'remaining' => $remaining
                ];
            }
        }
        
        // Render các dòng và lưu thông tin row index cho merge
        $productRowIndices = [];
        $totalPaid = 0;
        $totalRemaining = 0;
        foreach ($allProducts as $index => $product) {
            $rowIndex++;
            $productRowIndices[$index] = $rowIndex;
            
            $orderCode = $product['order_id'];
            $isFirstRowOfOrder = isset($orderPaymentRanges[$orderCode]) && 
                                 $orderPaymentRanges[$orderCode]['start_index'] == $index;
            
            $worksheet .= '<row r="' . $rowIndex . '">'; // Default height
            $worksheet .= '<c r="A' . $rowIndex . '" s="1"><v>' . $product['stt'] . '</v></c>'; // STT - center (style1)
            $worksheet .= '<c r="B' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($product['order_id'], ENT_XML1, 'UTF-8') . '</t></is></c>'; // ID - style2
            $worksheet .= '<c r="C' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . date('d/m/Y', strtotime($product['created_at'])) . '</t></is></c>'; // Thời gian - style2
            $worksheet .= '<c r="D' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($product['po_code'], ENT_XML1, 'UTF-8') . '</t></is></c>'; // PO - style2
            $worksheet .= '<c r="E' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($product['product_name'], ENT_XML1, 'UTF-8') . '</t></is></c>'; // Sản phẩm - style2
            $worksheet .= '<c r="F' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($product['description'], ENT_XML1, 'UTF-8') . '</t></is></c>'; // Mô tả - style2
            $worksheet .= '<c r="G' . $rowIndex . '" s="2"><v>' . (int)$product['qty'] . '</v></c>'; // Số lượng - style2
            $worksheet .= '<c r="H' . $rowIndex . '" s="2"><v>' . round((float)$product['total'], 2) . '</v></c>'; // Thành tiền - style2
            
            // Đã Thanh Toán - chỉ hiển thị ở dòng đầu tiên của mỗi order
            if ($isFirstRowOfOrder && isset($orderPaymentRanges[$orderCode])) {
                $paidAmount = $orderPaymentRanges[$orderCode]['paid_amount'];
                $worksheet .= '<c r="I' . $rowIndex . '" s="2"><v>' . round($paidAmount, 2) . '</v></c>';
                
                // Tính tổng
                $totalPaid += $paidAmount;
            } else {
                $worksheet .= '<c r="I' . $rowIndex . '" s="2"/>';
            }
            
            // Còn Lại - chỉ hiển thị ở dòng đầu tiên của mỗi order
            if ($isFirstRowOfOrder && isset($orderPaymentRanges[$orderCode])) {
                $remainingAmount = $orderPaymentRanges[$orderCode]['remaining'];
                $worksheet .= '<c r="J' . $rowIndex . '" s="2"><v>' . round($remainingAmount, 2) . '</v></c>';
                
                // Tính tổng
                $totalRemaining += $remainingAmount;
            } else {
                $worksheet .= '<c r="J' . $rowIndex . '" s="2"/>';
            }
            
            // Hóa đơn - CHỈ hiển thị khi có số hóa đơn được nhập, nếu không có thì để trống
            if (!empty($product['invoice_number'])) {
                $worksheet .= '<c r="K' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($product['invoice_number'], ENT_XML1, 'UTF-8') . '</t></is></c>';
            } else {
                // Không có số hóa đơn - để trống
                $worksheet .= '<c r="K' . $rowIndex . '" s="2"/>';
            }
            
            $worksheet .= '<c r="L' . $rowIndex . '" s="2"/>'; // Ghi Chú để trống - style2
            $worksheet .= '</row>';
        }
        
        // TỔNG CỘNG - Bold, có border (ngay sau dòng cuối cùng, không có hàng trống)
        $rowIndex++;
        $summaryRowIndex = $rowIndex;
        $worksheet .= '<row r="' . $rowIndex . '">'; // Default height
        $worksheet .= '<c r="A' . $rowIndex . '" s="10" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG CỘNG'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style10 - Bold with border
        for ($i = 1; $i < 7; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '" s="10"/>'; // style10
        }
        $worksheet .= '<c r="H' . $rowIndex . '" s="8"><v>' . $totalDebt . '</v></c>'; // Tổng thành tiền - style8 (Bold with border)
        $worksheet .= '<c r="I' . $rowIndex . '" s="8"><v>' . round($totalPaid, 2) . '</v></c>'; // Tổng Đã Thanh Toán - style8
        $worksheet .= '<c r="J' . $rowIndex . '" s="8"><v>' . round($totalRemaining, 2) . '</v></c>'; // Tổng Còn Lại - style8
        $worksheet .= '<c r="K' . $rowIndex . '" s="2"/>'; // Hóa đơn để trống - style2
        $worksheet .= '<c r="L' . $rowIndex . '" s="2"/>'; // Ghi Chú để trống - style2
        $worksheet .= '</row>';
        
        // Tiền bằng chữ
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tiền bằng chữ:'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style0
        $worksheet .= '<c r="B' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($totalDebtWords, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style3
        for ($i = 2; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Thời hạn thanh toán
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Thời hạn thanh toán:'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style0
        $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Quý khách vui lòng thanh toán trước ngày') . ' ' . $paymentDeadline, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style0
        for ($i = 2; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Thông tin tài khoản
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Thông tin tài khoản'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        for ($i = 1; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '" ht="15.6">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Chủ tài khoản:'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style0
        $worksheet .= '<c r="C' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($accountHolder, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style6
        for ($i = 3; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('STK:'), ENT_XML1, 'UTF-8') . ' </t></is></c>'; // style0
        $worksheet .= '<c r="C' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $bankAccount, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style7
        for ($i = 3; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        $rowIndex++;
        $worksheet .= '<row r="' . $rowIndex . '">';
        $worksheet .= '<c r="A' . $rowIndex . '"/>';
        $worksheet .= '<c r="B' . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tại'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style5
        $worksheet .= '<c r="C' . $rowIndex . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('ngân hàng') . ' ' . $bankName, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style7
        for ($i = 3; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Empty rows cho chữ ký
        for ($i = 0; $i < 3; $i++) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($j = 0; $j < 12; $j++) {
                $worksheet .= '<c r="' . $this->getExcelColumn($j) . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
        }
        
        // Ngày tháng và chữ ký
        $currentDate = date('d/m/Y');
        $currentDateParts = explode('/', $currentDate);
        $dateText = date('d/m/Y');
        
        $rowIndex++;
        $dateRowIndex = $rowIndex;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 4; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '<c r="E' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($dateText, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style11
        $worksheet .= '<c r="F' . $rowIndex . '" s="11"/>';
        $worksheet .= '<c r="G' . $rowIndex . '" s="11"/>';
        for ($i = 7; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        $rowIndex++;
        $personRowIndex = $rowIndex;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 4; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '<c r="E' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Người lập'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style11
        $worksheet .= '<c r="F' . $rowIndex . '" s="11"/>';
        $worksheet .= '<c r="G' . $rowIndex . '" s="11"/>';
        for ($i = 7; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        // Empty rows
        for ($i = 0; $i < 3; $i++) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($j = 0; $j < 12; $j++) {
                $worksheet .= '<c r="' . $this->getExcelColumn($j) . $rowIndex . '"/>';
            }
            $worksheet .= '</row>';
        }
        
        // Tên người lập - "Quản trị viên"
        $rowIndex++;
        $adminRowIndex = $rowIndex;
        $worksheet .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 4; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '<c r="E' . $rowIndex . '" s="9" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Quản trị viên'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style9
        $worksheet .= '<c r="F' . $rowIndex . '" s="9"/>';
        $worksheet .= '<c r="G' . $rowIndex . '" s="9"/>';
        for ($i = 7; $i < 12; $i++) {
            $worksheet .= '<c r="' . $this->getExcelColumn($i) . $rowIndex . '"/>';
        }
        $worksheet .= '</row>';
        
        $worksheet .= '</sheetData>';
        
        // Merge cells
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A1:L1"/>'; // Title XÁC NHẬN CÔNG NỢ
        $worksheet .= '<mergeCell ref="A2:L2"/>'; // Khoảng thời gian
        if ($summaryRowIndex) {
            $worksheet .= '<mergeCell ref="A' . $summaryRowIndex . ':G' . $summaryRowIndex . '"/>'; // Merge TỔNG CỘNG A..G
        }
        
        // Merge cột "Đã Thanh Toán", "Còn Lại" và "Hóa đơn" cho các sản phẩm của cùng 1 đơn hàng
        foreach ($orderPaymentRanges as $orderCode => $range) {
            $startIdx = $range['start_index'];
            $endIdx = $range['end_index'];
            
            // Chỉ merge nếu có nhiều hơn 1 sản phẩm trong đơn hàng
            if ($endIdx > $startIdx && isset($productRowIndices[$startIdx]) && isset($productRowIndices[$endIdx])) {
                $startRow = $productRowIndices[$startIdx];
                $endRow = $productRowIndices[$endIdx];
                
                // Merge cột I (Đã Thanh Toán)
                $worksheet .= '<mergeCell ref="I' . $startRow . ':I' . $endRow . '"/>';
                // Merge cột J (Còn Lại)
                $worksheet .= '<mergeCell ref="J' . $startRow . ':J' . $endRow . '"/>';
                // Merge cột K (Hóa đơn)
                $worksheet .= '<mergeCell ref="K' . $startRow . ':K' . $endRow . '"/>';
            }
        }
        
        if (isset($dateRowIndex)) {
            $worksheet .= '<mergeCell ref="E' . $dateRowIndex . ':G' . $dateRowIndex . '"/>'; // Merge ngày tháng E..G
        }
        if (isset($personRowIndex)) {
            $worksheet .= '<mergeCell ref="E' . $personRowIndex . ':G' . $personRowIndex . '"/>'; // Merge "Người lập" E..G
        }
        if (isset($adminRowIndex)) {
            $worksheet .= '<mergeCell ref="E' . $adminRowIndex . ':G' . $adminRowIndex . '"/>'; // Merge "Quản trị viên" E..G
        }
        $worksheet .= '</mergeCells>';
        
        // Thêm drawing nếu có logo
        if ($hasLogo) {
            // Tạo xl/drawings/_rels/drawing1.xml.rels
            $drawingRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawingRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $drawingRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/>';
            $drawingRels .= '</Relationships>';
            $excelZip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $drawingRels);
            
            // Tạo xl/drawings/drawing1.xml
            // Logo ở hàng 1 (row 0), góc trên bên trái
            // EMU units: 1 inch = 914400 EMU
            // Logo size: width = 2.42 inch, height = 0.58 inch
            // Logo position: offset left 3px, top 5px
            $logoWidthEMU = (int)(2.42 * 914400);   // 2212848 EMU = 2.42 inch
            $logoHeightEMU = (int)(0.58 * 914400);  // 530352 EMU = 0.58 inch
            $logoOffsetX = 28575;      // 3px từ trái (≈ 0.03 inch)
            $logoOffsetY = 47625;      // 5px từ trên (≈ 0.05 inch)
            
            $drawing = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawing .= '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';
            $drawing .= '<xdr:oneCellAnchor>';
            // Logo bắt đầu từ cell A1 (row 0 = hàng 1, col 0), offset từ góc trên bên trái
            $drawing .= '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>' . $logoOffsetX . '</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>' . $logoOffsetY . '</xdr:rowOff></xdr:from>';
            // Kích thước cố định: 2.42 inch x 0.58 inch
            $drawing .= '<xdr:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/>';
            $drawing .= '<xdr:pic>';
            $drawing .= '<xdr:nvPicPr>';
            $drawing .= '<xdr:cNvPr id="1" name="Logo" descr="Company Logo"/>';
            $drawing .= '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>';
            $drawing .= '</xdr:nvPicPr>';
            $drawing .= '<xdr:blipFill>';
            $drawing .= '<a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/>';
            $drawing .= '<a:stretch><a:fillRect/></a:stretch>';
            $drawing .= '</xdr:blipFill>';
            $drawing .= '<xdr:spPr>';
            $drawing .= '<a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/></a:xfrm>';
            $drawing .= '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
            $drawing .= '</xdr:spPr>';
            $drawing .= '</xdr:pic>';
            $drawing .= '<xdr:clientData/>';
            $drawing .= '</xdr:oneCellAnchor>';
            $drawing .= '</xdr:wsDr>';
            $excelZip->addFromString('xl/drawings/drawing1.xml', $drawing);
            
            // Tạo xl/worksheets/_rels/sheet1.xml.rels
            $sheetRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $sheetRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $sheetRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>';
            $sheetRels .= '</Relationships>';
            $excelZip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);
            
            // Thêm drawing reference vào worksheet
            $worksheet .= '<drawing r:id="rId1"/>';
        }
        
        $worksheet .= '</worksheet>';
        $excelZip->addFromString('xl/worksheets/sheet1.xml', $worksheet);

        $excelZip->close();

        if ($zip instanceof \ZipArchive) {
            $excelContent = file_get_contents($tempExcelFile);
            $zip->addFromString($excelFileName, $excelContent);
            @unlink($tempExcelFile);
            return null;
        }

        return $tempExcelFile;
    }

    /**
     * Xuất Excel công nợ cho 1 khách hàng
     */
    public function exportDebtCustomer(Request $request, $customerId)
    {
        $startDate = $request->input('startDate') ? date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('startDate')))) : null;
        $endDate = $request->input('endDate') ? date("Y-m-d H:i:s", strtotime(str_replace('/', '-', $request->input('endDate')))) : null;
        $search = $request->input('search');

        // Lấy danh sách khách hàng có công nợ (không phân trang) và tìm khách hàng tương ứng
        $customers = $this->orderRepository->getDebtReport($startDate, $endDate, $search, 10000);
        $customer = $customers->firstWhere('id', (int)$customerId);

        if (!$customer) {
            return back()->with('error', __('report.flash_customer_no_debt'));
        }

        // Lấy thông tin đầy đủ khách hàng từ database
        $customerFull = DB::table('customers')
            ->where('id', $customer->id)
            ->select('*')
            ->first();

        if (!$customerFull) {
            return back()->with('error', __('report.flash_customer_info_not_found'));
        }

        // Merge thông tin
        $customer->address = $customerFull->address ?? '';
        $customer->province_id = $customerFull->province_id ?? '';
        $customer->district_id = $customerFull->district_id ?? '';
        $customer->ward_id = $customerFull->ward_id ?? '';

        // Lấy đơn hàng công nợ của khách hàng kèm chi tiết sản phẩm
        $customerOrders = $this->orderRepository->getCustomerDebtOrders($customer->id, $startDate, $endDate);

        // Tạo file Excel cho riêng khách hàng
        $tempFile = $this->generateDebtReportXlsxForCustomer(null, $customer, $customerOrders, $startDate, $endDate);
        if (!$tempFile || !file_exists($tempFile)) {
            return back()->with('error', __('report.flash_excel_create_failed'));
        }

        // Tên file tải về
        $customerName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $customer->name ?? 'KhachHang');
        $customerCode = $customer->code ?? $customer->id;
        $filename = 'XacNhanCongNo_' . $customerCode . '_' . $customerName . '.xlsx';

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"'
        ])->deleteFileAfterSend(true);
    }

    private function config(string $seoKey = 'report.seo_default'){
        return [
            'seo' => __($seoKey),
            'js' => [
                'backend/js/plugins/chartJs/Chart.min.js',
                'backend/library/dashboard.js',
                'backend/library/report.js',
                'backend/plugins/datetimepicker-master/build/jquery.datetimepicker.full.js',
            ],
            'css' => [
                'backend/plugins/datetimepicker-master/build/jquery.datetimepicker.min.css',
            ],
        ];
    }
    
    /**
     * Xác định nhóm sản phẩm từ product_type
     */
    private function determineGroupFromProductType($productType)
    {
        $productTypeLower = strtolower(trim($productType));
        
        // Mapping từ product_type (OLI, IST, BIO, SER) hoặc tên
        if ($productTypeLower === 'oli' || strpos($productTypeLower, 'oligo') !== false || strpos($productTypeLower, 'oli') !== false) {
            return 'Oligo';
        } elseif ($productTypeLower === 'ist' || strpos($productTypeLower, 'thiết bị') !== false || strpos($productTypeLower, 'equipment') !== false || strpos($productTypeLower, 'ist') !== false) {
            return 'Thiết bị';
        } elseif ($productTypeLower === 'bio' || strpos($productTypeLower, 'hóa chất') !== false || strpos($productTypeLower, 'bio') !== false || strpos($productTypeLower, 'pcr') !== false) {
            return 'Hóa chất PCR';
        } elseif ($productTypeLower === 'ser' || strpos($productTypeLower, 'service') !== false || strpos($productTypeLower, 'dịch vụ') !== false || strpos($productTypeLower, 'ser') !== false) {
            return 'Dịch vụ';
        }
        
        return '';
    }
    
    /**
     * Xác định nhóm sản phẩm từ tên sản phẩm
     */
    private function determineGroupFromProductName($productName)
    {
        $nameLower = strtolower($productName);
        
        if (strpos($nameLower, 'oligo') !== false || strpos($nameLower, 'primer') !== false || strpos($nameLower, 'probe') !== false) {
            return 'Oligo';
        } elseif (strpos($nameLower, 'thiết bị') !== false || strpos($nameLower, 'equipment') !== false || strpos($nameLower, 'máy') !== false || strpos($nameLower, 'pcr') !== false) {
            return 'Thiết bị';
        } elseif (strpos($nameLower, 'hóa chất') !== false || strpos($nameLower, 'bio') !== false || strpos($nameLower, 'enzyme') !== false || strpos($nameLower, 'master mix') !== false) {
            return 'Hóa chất PCR';
        } elseif (strpos($nameLower, 'service') !== false || strpos($nameLower, 'dịch vụ') !== false) {
            return 'Dịch vụ';
        }
        
        return '';
    }

    /**
     * Chuyển số thành chữ theo locale hiện tại (vn/en).
     */
    private function numberToWords($number)
    {
        $amount = max(0, (int) round((float) $number));
        $locale = app()->getLocale();

        if ($locale === 'en') {
            return $this->numberToWordsEn($amount);
        }

        return $this->numberToWordsVi($amount);
    }

    private function numberToWordsVi(int $number): string
    {
        if ($number === 0) {
            return 'khong dong chan.';
        }

        $units = ['', 'nghin', 'trieu', 'ty', 'nghin ty', 'trieu ty'];
        $parts = [];
        $unitIndex = 0;

        while ($number > 0) {
            $chunk = $number % 1000;
            if ($chunk > 0) {
                $chunkText = $this->convertThreeDigitsVi($chunk);
                $parts[] = trim($chunkText . ' ' . ($units[$unitIndex] ?? ''));
            }
            $number = intdiv($number, 1000);
            $unitIndex++;
        }

        return trim(implode(' ', array_reverse($parts))) . ' dong chan.';
    }

    private function convertThreeDigitsVi(int $number): string
    {
        $ones = ['', 'mot', 'hai', 'ba', 'bon', 'nam', 'sau', 'bay', 'tam', 'chin'];
        $result = '';

        $hundred = intdiv($number, 100);
        $ten = intdiv($number % 100, 10);
        $one = $number % 10;

        if ($hundred > 0) {
            $result .= $ones[$hundred] . ' tram';
        }

        if ($ten > 1) {
            $result .= ($result !== '' ? ' ' : '') . $ones[$ten] . ' muoi';
            if ($one === 1) {
                $result .= ' mot';
            } elseif ($one === 5) {
                $result .= ' lam';
            } elseif ($one > 0) {
                $result .= ' ' . $ones[$one];
            }
        } elseif ($ten === 1) {
            $result .= ($result !== '' ? ' ' : '') . 'muoi';
            if ($one === 5) {
                $result .= ' lam';
            } elseif ($one > 0) {
                $result .= ' ' . $ones[$one];
            }
        } elseif ($one > 0) {
            if ($hundred > 0) {
                $result .= ' le ';
            }
            $result .= $ones[$one];
        }

        return trim($result);
    }

    private function numberToWordsEn(int $number): string
    {
        if ($number === 0) {
            return 'zero dong only.';
        }

        $units = ['', 'thousand', 'million', 'billion', 'trillion'];
        $parts = [];
        $unitIndex = 0;

        while ($number > 0) {
            $chunk = $number % 1000;
            if ($chunk > 0) {
                $chunkText = $this->convertThreeDigitsEn($chunk);
                $parts[] = trim($chunkText . ' ' . ($units[$unitIndex] ?? ''));
            }
            $number = intdiv($number, 1000);
            $unitIndex++;
        }

        return trim(implode(' ', array_reverse($parts))) . ' dong only.';
    }

    private function convertThreeDigitsEn(int $number): string
    {
        $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
        $teens = [10 => 'ten', 11 => 'eleven', 12 => 'twelve', 13 => 'thirteen', 14 => 'fourteen', 15 => 'fifteen', 16 => 'sixteen', 17 => 'seventeen', 18 => 'eighteen', 19 => 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        $result = '';
        $hundred = intdiv($number, 100);
        $remainder = $number % 100;

        if ($hundred > 0) {
            $result .= $ones[$hundred] . ' hundred';
        }

        if ($remainder > 0) {
            if ($result !== '') {
                $result .= ' ';
            }
            if ($remainder < 10) {
                $result .= $ones[$remainder];
            } elseif ($remainder < 20) {
                $result .= $teens[$remainder];
            } else {
                $ten = intdiv($remainder, 10);
                $one = $remainder % 10;
                $result .= $tens[$ten];
                if ($one > 0) {
                    $result .= ' ' . $ones[$one];
                }
            }
        }

        return trim($result);
    }

    /**
     * Lấy địa chỉ đầy đủ của khách hàng
     */
    private function getCustomerFullAddress($customer)
    {
        $addressParts = [];
        
        if (!empty($customer->address)) {
            $addressParts[] = $customer->address;
        }
        
        if (!empty($customer->ward_id)) {
            $ward = DB::table('wards')->where('code', $customer->ward_id)->first();
            if ($ward) {
                $addressParts[] = $ward->name;
            }
        }
        
        if (!empty($customer->district_id)) {
            $district = DB::table('districts')->where('code', $customer->district_id)->first();
            if ($district) {
                $addressParts[] = $district->name;
            }
        }
        
        if (!empty($customer->province_id)) {
            $province = DB::table('provinces')->where('code', $customer->province_id)->first();
            if ($province) {
                $addressParts[] = $province->name;
            }
        }
        
        return implode('-', $addressParts);
    }

    /**
     * Generate Excel file for individual customer report - giống hệt template tổng thu
     */
    private function generateCustomerIndividualXlsx($zip, $orders, $customer, $startDate, $endDate)
    {
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        // Preload order products để tối ưu hiệu suất
        $preloaded = $this->preloadOrderProductsWithDetails($orders);
        $preloadedOrderProducts = $preloaded['order_products'];
        $preloadedProducts = $preloaded['products'];
        $preloadedCatalogues = $preloaded['product_catalogues'];
        
        // Kiểm tra logo file
        $logoPath = public_path('userfiles/image/logo/PHUSA.png');
        $hasLogo = file_exists($logoPath);
        
        // Sử dụng cùng logic với generateCustomerReportXlsx
        // Chỉ khác title: thay "THEO LOẠI KHÁCH HÀNG" bằng thông tin khách hàng cụ thể
        $customerName = $customer->name ?? '';
        $customerCode = $customer->code ?? '';
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Default Extension="png" ContentType="image/png"/>';
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels - thêm drawing relationship nếu có logo
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        if ($hasLogo) {
            $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="drawings/drawing1.xml"/>';
        }
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        
        // Thêm logo nếu có
        if ($hasLogo) {
            $imageContent = file_get_contents($logoPath);
            $zip->addFromString('xl/media/image1.png', $imageContent);
        }

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tReportLiteral('Orders (Đơn hàng)'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml với đầy đủ styles theo BaoCaoTONG.html (copy từ generateCustomerReportXlsx)
        $styles = $this->generateStylesXlsx();
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Orders - Chi tiết 28 cột - giống hệt template tổng thu
        $worksheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet1 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' . ($hasLogo ? ' xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"' : '') . '>';
        $worksheet1 .= '<cols>';
        // Tăng độ rộng tất cả các cột lên ~1.5 lần để dễ đọc hơn
        // 30 cột: STT, ID, Thời gian, Đơn vị, Khách hàng, Miền, Tỉnh, PO#, Sản phẩm, Nhóm, Quy cách, Số lượng, Tổng chiều dài, Phí Ship, Thành tiền, Tổng thành tiền, Dạng Oligo, Đã thanh toán, Còn lại, Ngày thanh toán, QTL, SL Premimum.00, Chiều dài Premimum.00, SL Premimum.01, Chiều dài Premimum.01, SL Premimum.02, Chiều dài Premimum.02, Phân loại, Ghi chú, Hóa đơn
        $columnWidths = [75, 150, 300, 450, 225, 180, 150, 270, 300, 100, 180, 120, 120, 150, 120, 180, 180, 150, 180, 120, 180, 150, 150, 150, 150, 150, 150, 150, 250, 250, 250];
        foreach ($columnWidths as $index => $width) {
            $col = $this->getExcelColumn($index);
            $worksheet1 .= '<col min="' . ($index + 1) . '" max="' . ($index + 1) . '" width="' . ($width / 7) . '" customWidth="1"/>';
        }
        $worksheet1 .= '</cols>';
        $worksheet1 .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title row - merge B1:H1 (7 cột) để canh giữa - Thay đổi title cho khách hàng cụ thể
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '" ht="45" customHeight="1">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột A trống
        $title = $this->tReportLiteral('BÁO CÁO DOANH THU TỪ ORDERS (ĐƠN HÀNG SẢN PHẨM)') . ' - ' . $this->tReportLiteral('Tên khách hàng') . ': ' . $customerName . ' (' . $customerCode . ')';
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($title, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style2: Title 20pt Bold, center
        // Các cột C-H để trống cho merge B1:H1
        for ($i = 2; $i < 8; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        // Các cột còn lại (I-AD) để trống
        for ($i = 8; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Subtitle row - Khoảng thời gian (merge B2:H2)
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '" customHeight="1">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột A trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="3" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Từ ngày') . ': ' . $startDateFormatted . ' - ' . $this->tReportLiteral('Đến ngày') . ': ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>'; // style3: Subtitle center
        // Các cột C-H để trống cho merge B2:H2
        for ($i = 2; $i < 8; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        // Các cột còn lại (I-AD) để trống
        for ($i = 8; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // ========== PHẦN TỔNG HỢP THEO SẢN PHẨM/NHÓM SẢN PHẨM ==========
        // Copy toàn bộ logic từ generateCustomerReportXlsx
        // Header cho phần tổng hợp (style10, style11 theo BaoCaoTONG.html)
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('STT'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 1: STT - style10 (Times New Roman, #D0D0D0)
        $worksheet1 .= '<c r="C' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TÊN SP-DV'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 2: TÊN SP-DV - style10
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('NHÓM SP'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 3: NHÓM SP - style10
        $worksheet1 .= '<c r="E' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Số lượng'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 4: Số lượng - style10
        $worksheet1 .= '<c r="F' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng Chiều dài'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 5: Tổng Chiều dài - style11 (Aptos Narrow, #D0D0D0)
        $worksheet1 .= '<c r="G' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 6: Doanh thu - style11
        $worksheet1 .= '<c r="H' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu nhóm'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 7: Doanh thu nhóm - style10
        // Các cột còn lại để trống
        for ($i = 8; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Tính toán dữ liệu tổng hợp theo sản phẩm/nhóm - sử dụng calculateProductSummary
        $summary = $this->calculateProductSummary($orders, $preloadedOrderProducts, $preloadedProducts, $preloadedCatalogues);
        $productSummary = $summary['productSummary'];
        $groupSummary = $summary['groupSummary'];
        
        // Sắp xếp theo nhóm và doanh thu
        uasort($productSummary, function($a, $b) {
            if ($a['group'] !== $b['group']) {
                return strcmp($a['group'], $b['group']);
            }
            return $b['revenue'] <=> $a['revenue'];
        });
        
        // Hiển thị dữ liệu tổng hợp
        $stt = 0;
        $currentGroup = '';
        $groupStartRow = 0;
        $groupRevenue = 0;
        $mergeCells = [];
        
        foreach ($productSummary as $key => $data) {
            $isNewGroup = ($currentGroup !== $data['group']);
            
            if ($isNewGroup) {
                // Lưu merge cell "Doanh thu nhóm" cho nhóm trước đó
                if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
                    $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
                }
                
                // Bắt đầu nhóm mới
                $currentGroup = $data['group'];
                $groupStartRow = $rowIndex + 1;
                $groupRevenue = $groupSummary[$currentGroup] ?? 0;
            }
            
            $stt++;
            $rowIndex++;
            $worksheet1 .= '<row r="' . $rowIndex . '">';
            $worksheet1 .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
            
            // STT - style12 (Times New Roman, #FFFFFF, border, center) hoặc style18 (row 2)
            $sttStyle = ($stt == 1 || $isNewGroup) ? '12' : '18';
            $worksheet1 .= '<c r="B' . $rowIndex . '" s="' . $sttStyle . '"><v>' . $stt . '</v></c>';
            
            // TÊN SP-DV - style13 (Times New Roman, #FFFFFF, border) hoặc style19 (row 2)
            $nameStyle = ($stt == 1 || $isNewGroup) ? '13' : '19';
            $worksheet1 .= '<c r="C' . $rowIndex . '" s="' . $nameStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['product_name']) . '</t></is></c>';
            
            // NHÓM SP - style14 (first row, no bottom border) hoặc style13 (other rows)
            $groupStyle = ($stt == 1 || $isNewGroup) ? '14' : '13';
            $worksheet1 .= '<c r="D' . $rowIndex . '" s="' . $groupStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['group']) . '</t></is></c>';
            
            // Số lượng - style15 (Aptos Narrow, #FFFFFF, border) hoặc style20 (row 2)
            $qtyStyle = ($stt == 1 || $isNewGroup) ? '15' : '20';
            $worksheet1 .= '<c r="E' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['qty'] . '</v></c>';
            
            // Tổng Chiều dài - style15 hoặc style20
            $worksheet1 .= '<c r="F' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['total_length'] . '</v></c>';
            
            // Doanh thu - style16 (Aptos Narrow, #FFFFFF, border, number format)
            $worksheet1 .= '<c r="G' . $rowIndex . '" s="16"><v>' . round($data['revenue']) . '</v></c>';
            
            // Doanh thu nhóm - chỉ hiển thị ở dòng đầu tiên của mỗi nhóm - style17 (right align)
            if ($isNewGroup) {
                $worksheet1 .= '<c r="H' . $rowIndex . '" s="17"><v>' . round($groupRevenue) . '</v></c>';
            } else {
                $worksheet1 .= '<c r="H' . $rowIndex . '" s="27"/>'; // Để trống với style 27 (chỉ có border dọc) để giữ border dọc khi merge
            }
            
            // Các cột còn lại để trống
            for ($i = 8; $i < 31; $i++) {
                $col = $this->getExcelColumn($i);
                $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
            }
            $worksheet1 .= '</row>';
        }
        
        // Lưu merge cell "Doanh thu nhóm" cho nhóm cuối cùng
        if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
            $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
        }
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // ========== KẾT THÚC PHẦN TỔNG HỢP ==========
        
        // Tính tổng doanh thu
        $totalRevenue = 0;
        $totalPaid = 0;
        foreach ($orders as $order) {
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect(); // OPTIMIZED
            $subtotal = 0;
            foreach ($orderProducts as $op) {
                $subtotal += (float)($op->price ?? 0) * (int)($op->qty ?? 0);
            }
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            $orderTotal = max($subtotal + $vatAmount + $shippingFee, 0);
            $totalRevenue += $orderTotal;
            
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
                $totalPaid += $paidAmount;
            }
        }
        $totalRemaining = max($totalRevenue - $totalPaid, 0);
        
        // Summary rows - giống template tổng thu
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG DOANH THU'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="C' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="26"><v>' . round($totalRevenue) . '</v></c>';
        for ($i = 4; $i < 9; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '<c r="J' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng doanh thu:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="K' . $rowIndex . '" s="26"><v>' . round($totalRevenue) . '</v></c>';
        $worksheet1 .= '<c r="L' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="M' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Còn lại:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="N' . $rowIndex . '"/>';
        $worksheet1 .= '<c r="O' . $rowIndex . '" s="26"><v>' . round($totalRemaining) . '</v></c>';
        for ($i = 14; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 9; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '<c r="J' . $rowIndex . '" s="25" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Đã thanh toán:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="K' . $rowIndex . '" s="26"><v>' . round($totalPaid) . '</v></c>';
        for ($i = 11; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 31; $i++) {
            $col = $this->getExcelColumn($i);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $worksheet1 .= '</row>';
        
        // Header row - 30 cột (thêm cột Premium.01: SL Premimum.01 và Chiều dài Premimum.01)
        $rowIndex++;
        $headers = [
            'STT', 'ID', 'Thời gian', 'Đơn vị', 'Khách hàng', 'Miền', 'Tỉnh', 'PO#', 
            'Sản phẩm', 'Nhóm', 'Quy cách', 'Số lượng', 'SL (Thuộc Tính)', 'Phí Ship', 'Thành tiền', 
            'Tổng thành tiền', 'Dạng Oligo', 
            'Đã thanh toán', 'Còn lại', 'Ngày thanh toán', 'QTL',
            'SL Premimum.00', 'Chiều dài Premimum.00', 'SL Premimum.01', 
            'Chiều dài Premimum.01', 'SL Premimum.02', 'Chiều dài Premimum.02', 
            'Tổng chiều dài (mer)', 'Phân loại', 'Ghi chú', 'Hóa đơn'
        ];
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        foreach ($headers as $index => $header) {
            $col = $this->getExcelColumn($index);
            $worksheet1 .= '<c r="' . $col . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral($header), ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        $worksheet1 .= '</row>';
        
        // Data rows - Sử dụng lại logic từ generateCustomerReportXlsx
        $stt = 0;
        $orderMergeInfo = []; // Lưu thông tin merge cho mỗi order_id: [order_id => [startRow, endRow]]
        $orderRowCounts = []; // Đếm số hàng đã tạo cho mỗi order_id
        
        foreach ($orders as $order) {
            $cart = is_string($order->cart) ? json_decode($order->cart, true) : ($order->cart ?? []);
            $poCodes = is_string($order->po_codes) ? json_decode($order->po_codes, true) : ($order->po_codes ?? []);
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect(); // OPTIMIZED
            $poCodesForSum = is_array($poCodes) ? $poCodes : [];
            $sumLines = $this->sumDisplayThanhTienLinesForCustomerOrderExport($orderProducts, $poCodesForSum);
            $orderGrandTotal = max(
                $sumLines + (float)($order->vat_amount ?? 0) + (float)($order->shipping ?? $cart['shippingFee'] ?? 0),
                0
            );
            
            // Đếm số hàng cho order_id này
            if (!isset($orderRowCounts[$order->id])) {
                $orderRowCounts[$order->id] = 0;
            }
            
            // Lưu startRow cho order_id này (nếu chưa có)
            if (!isset($orderMergeInfo[$order->id])) {
                $orderMergeInfo[$order->id] = ['startRow' => $rowIndex + 1, 'endRow' => null];
            }
            
            if (empty($poCodes) || !is_array($poCodes)) {
                if ($orderProducts->count() > 1) {
                    foreach ($orderProducts as $op) {
                        $stt++;
                        $rowIndex++;
                        $orderRowCounts[$order->id]++;
                        $isFirstRow = ($orderRowCounts[$order->id] == 1);
                        $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, collect([$op]), $cart, $notes, null, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                        $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                    }
                } else {
                    $stt++;
                    $rowIndex++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $orderProducts, $cart, $notes, null, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            } elseif ($this->shouldExportCustomerOrderOneRowPerProduct($orderProducts, $poCodes)) {
                $nPo = count($poCodes);
                $pIdx = 0;
                foreach ($orderProducts as $op) {
                    $stt++;
                    $rowIndex++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $poIdx = min($pIdx, max(0, $nPo - 1));
                    $poData = $poCodes[$poIdx] ?? [];
                    $pIdx++;
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, collect([$op]), $cart, $notes, $poData, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            } else {
                $poVariantFingerprintsEmitted = [];
                foreach ($poCodes as $poIndex => $poData) {
                    $poProducts = $this->filterOrderProductsForPoCode($orderProducts, $poCodes, $poIndex, $poData);
                    if ($this->isDuplicateMultiVariantPoExportRow($poVariantFingerprintsEmitted, $poProducts)) {
                        continue;
                    }
                    $stt++;
                    $orderRowCounts[$order->id]++;
                    $isFirstRow = ($orderRowCounts[$order->id] == 1);
                    $rowIndex++;
                    $worksheet1 .= $this->generateCustomerOrderRowXlsx($rowIndex, $stt, $order, $poProducts, $cart, $notes, $poData, $isFirstRow, $orderProducts, $orderGrandTotal, $preloadedProducts, $preloadedCatalogues);
                    $orderMergeInfo[$order->id]['endRow'] = $rowIndex;
                }
            }
        }
        
        $worksheet1 .= '</sheetData>';
        $worksheet1 .= '<mergeCells>';
        // Merge B1:H1 cho title (7 cột B, C, D, E, F, G, H) - canh giữa
        $worksheet1 .= '<mergeCell ref="B1:H1"/>';
        // Merge B2:H2 cho subtitle (7 cột) - canh giữa
        $worksheet1 .= '<mergeCell ref="B2:H2"/>';
        
        // Merge cells cho "Doanh thu nhóm" trong phần tổng hợp
        foreach ($mergeCells as $merge) {
            $col = $merge['col'] ?? '';
            $startRow = $merge['start'] ?? 0;
            $endRow = $merge['end'] ?? 0;
            // Chỉ merge nếu có ít nhất 2 hàng và cả startRow và endRow đều hợp lệ
            if (!empty($col) && $startRow > 0 && $endRow > 0 && $startRow < $endRow) {
                $worksheet1 .= '<mergeCell ref="' . $col . $startRow . ':' . $col . $endRow . '"/>';
            }
        }
        
        // Merge các cột cho các hàng cùng order_id
        // Các cột cần merge: Thời gian(2), Đơn vị(3), Khách hàng(4), Miền(5), Tỉnh(6), 
        // Phí Ship(13), Tổng thành tiền(15), Đã thanh toán(17), Còn lại(18), Ngày thanh toán(19), QTL(20),
        // Phân loại(28), Hóa đơn(30)
        // Khong merge nhom Premium (20-25) de hien thi dau "-" tren tung o.
        $columnsToMerge = [2, 3, 4, 5, 6, 13, 15, 17, 18, 19, 20, 28, 30];
        
        foreach ($orderMergeInfo as $orderId => $mergeInfo) {
            $startRow = $mergeInfo['startRow'] ?? 0;
            $endRow = $mergeInfo['endRow'] ?? 0;
            
            // Chỉ merge nếu có nhiều hơn 1 hàng và cả startRow và endRow đều hợp lệ
            if ($startRow > 0 && $endRow > 0 && $startRow < $endRow) {
                foreach ($columnsToMerge as $colIndex) {
                    $col = $this->getExcelColumn($colIndex);
                    $worksheet1 .= '<mergeCell ref="' . $col . $startRow . ':' . $col . $endRow . '"/>';
                }
            }
        }
        
        $worksheet1 .= '</mergeCells>';
        
        // Thêm logo ở góc trên bên trái (giống file công nợ)
        if ($hasLogo) {
            // Tạo xl/drawings/_rels/drawing1.xml.rels
            $drawingRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawingRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $drawingRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image1.png"/>';
            $drawingRels .= '</Relationships>';
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $drawingRels);
            
            // Tạo xl/drawings/drawing1.xml
            // Logo ở hàng 1 (row 0), góc trên bên trái
            // EMU units: 1 inch = 914400 EMU
            $logoWidthEMU = (int)(2.42 * 914400);   // 2212848 EMU = 2.42 inch
            $logoHeightEMU = (int)(0.58 * 914400);  // 530352 EMU = 0.58 inch
            $logoOffsetX = 28575;      // 3px từ trái (≈ 0.03 inch)
            $logoOffsetY = 47625;      // 5px từ trên (≈ 0.05 inch)
            
            $drawing = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $drawing .= '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';
            $drawing .= '<xdr:oneCellAnchor>';
            // Logo bắt đầu từ cell A1 (row 0, col 0), offset từ góc trên bên trái
            $drawing .= '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>' . $logoOffsetX . '</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>' . $logoOffsetY . '</xdr:rowOff></xdr:from>';
            // Kích thước cố định
            $drawing .= '<xdr:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/>';
            $drawing .= '<xdr:pic>';
            $drawing .= '<xdr:nvPicPr>';
            $drawing .= '<xdr:cNvPr id="1" name="Logo" descr="Company Logo"/>';
            $drawing .= '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>';
            $drawing .= '</xdr:nvPicPr>';
            $drawing .= '<xdr:blipFill>';
            $drawing .= '<a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/>';
            $drawing .= '<a:stretch><a:fillRect/></a:stretch>';
            $drawing .= '</xdr:blipFill>';
            $drawing .= '<xdr:spPr>';
            $drawing .= '<a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $logoWidthEMU . '" cy="' . $logoHeightEMU . '"/></a:xfrm>';
            $drawing .= '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
            $drawing .= '</xdr:spPr>';
            $drawing .= '</xdr:pic>';
            $drawing .= '<xdr:clientData/>';
            $drawing .= '</xdr:oneCellAnchor>';
            $drawing .= '</xdr:wsDr>';
            $zip->addFromString('xl/drawings/drawing1.xml', $drawing);
            
            // Tạo xl/worksheets/_rels/sheet1.xml.rels để link drawing với worksheet
            $sheetRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $sheetRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $sheetRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>';
            $sheetRels .= '</Relationships>';
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);
            
            // Thêm drawing reference vào worksheet
            $worksheet1 .= '<drawing r:id="rId1"/>';
        }
        
        $worksheet1 .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet1);
    }

    /**
     * Generate Excel file cho báo cáo TK nội bộ
     */
    private function generateInternalReportXlsx($zip, $internalReport, $startDate, $endDate){
        $startDateFormatted = date('d/m/Y', strtotime($startDate));
        $endDateFormatted = date('d/m/Y', strtotime($endDate));
        
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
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
        $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        $workbook .= '<sheet name="' . htmlspecialchars($this->tExcel('report.sheet_internal_account', 'TK NOI BO'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<fonts count="3">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold
        $styles .= '<font><b/><sz val="14"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title
        $styles .= '</fonts>';
        $styles .= '<fills count="2">';
        $styles .= '<fill><patternFill patternType="none"/></fill>';
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="CCCCCC"/></patternFill></fill>'; // Gray header
        $styles .= '</fills>';
        $styles .= '<borders count="1">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
        $styles .= '</borders>';
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        $styles .= '<cellXfs count="4">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'; // 3: Number (#,##0)
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Sheet 1: Internal account report
        $worksheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet1 .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $worksheet1 .= '<cols>';
        $worksheet1 .= '<col min="1" max="1" width="15" customWidth="1"/>';
        $worksheet1 .= '<col min="2" max="2" width="15" customWidth="1"/>';
        $worksheet1 .= '<col min="3" max="3" width="20" customWidth="1"/>';
        $worksheet1 .= '<col min="4" max="4" width="20" customWidth="1"/>';
        $worksheet1 .= '<col min="5" max="5" width="20" customWidth="1"/>';
        $worksheet1 .= '<col min="6" max="6" width="50" customWidth="1"/>';
        $worksheet1 .= '</cols>';
        $worksheet1 .= '<sheetData>';
        
        $rowIndex = 0;
        
        // Title
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.title_internal_revenue', 'BAO CAO DOANH THU TK NOI BO'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '</row>';
        
        // Period
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.period_label', 'Khoang thoi gian') . ': ' . $startDateFormatted . ' - ' . $endDateFormatted, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '</row>';
        
        // Empty row
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '"/>';
        $worksheet1 .= '</row>';
        
        // Header
        $rowIndex++;
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('SL khách'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.order_count_short', 'SL don'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="C' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.goods_amount_vnd', 'Tien hang (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.total_discount_vnd', 'Tong chiet khau (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="E' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.revenue_vnd', 'Doanh thu (VND)'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '<c r="F' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tExcel('report.customer_list', 'Danh sach KH'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $worksheet1 .= '</row>';
        
        // Data row
        $rowIndex++;
        $sumRevenue = (float)($internalReport['sum_revenue'] ?? 0);
        $sumDiscount = (float)($internalReport['sum_discount'] ?? 0);
        $totalRevenue = $sumRevenue - $sumDiscount;
        $customersList = $internalReport['customers_list'] ?? '';
        
        $worksheet1 .= '<row r="' . $rowIndex . '">';
        $worksheet1 .= '<c r="A' . $rowIndex . '" s="0" t="n"><v>' . ($internalReport['count_customer'] ?? 0) . '</v></c>';
        $worksheet1 .= '<c r="B' . $rowIndex . '" s="0" t="n"><v>' . ($internalReport['count_order'] ?? 0) . '</v></c>';
        $worksheet1 .= '<c r="C' . $rowIndex . '" s="3" t="n"><v>' . $sumRevenue . '</v></c>';
        $worksheet1 .= '<c r="D' . $rowIndex . '" s="3" t="n"><v>' . $sumDiscount . '</v></c>';
        $worksheet1 .= '<c r="E' . $rowIndex . '" s="1" t="n"><v>' . $totalRevenue . '</v></c>';
        $worksheet1 .= '<c r="F' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($customersList, ENT_XML1) . '</t></is></c>';
        $worksheet1 .= '</row>';
        
        $worksheet1 .= '</sheetData>';
        $worksheet1 .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet1);
    }
    
    /**
     * Generate styles XML - tách riêng để tái sử dụng
     */
    private function generateStylesXlsx()
    {
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        
        // Định nghĩa number formats - theo BaoCaoTONG.html
        $styles .= '<numFmts count="3">';
        $styles .= '<numFmt numFmtId="164" formatCode="General"/>'; 
        $styles .= '<numFmt numFmtId="165" formatCode="0"/>'; // Integer (cho Số lượng, Chiều dài)
        $styles .= '<numFmt numFmtId="166" formatCode="#,##0_ "/>'; // Number với separator và khoảng trắng phải (cho Doanh thu)
        $styles .= '</numFmts>';
        
        // Fonts - theo BaoCaoTONG.html
        $styles .= '<fonts count="7">';
        $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 0: Normal Times New Roman
        $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 1: Bold Times New Roman
        $styles .= '<font><b/><sz val="20"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 2: Title 20pt Bold Aptos Narrow
        $styles .= '<font><sz val="11"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 3: Normal 11pt Aptos Narrow
        $styles .= '<font><b/><sz val="22"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 4: Large 22pt Bold Aptos Narrow
        $styles .= '<font><b/><sz val="11"/><color rgb="000000"/><name val="Aptos Narrow"/><family val="2"/></font>'; // 5: Bold 11pt Aptos Narrow
        $styles .= '<font><b/><sz val="14"/><color rgb="000000"/><name val="Times New Roman"/><family val="1"/></font>'; // 6: Bold 14pt Times New Roman (Summary text)
        $styles .= '</fonts>';
        
        // Fills - theo BaoCaoTONG.html
        $styles .= '<fills count="6">';
        $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: No fill
        $styles .= '<fill><patternFill patternType="gray125"/></fill>'; // 1: Default gray
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="D0D0D0"/></patternFill></fill>'; // 2: Header Gray (#D0D0D0)
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="E8E8E8"/></patternFill></fill>'; // 3: Light Gray (#E8E8E8)
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="94CA81"/></patternFill></fill>'; // 4: Green (#94CA81)
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFF"/></patternFill></fill>'; // 5: White
        $styles .= '</fills>';
        
        // Borders - theo BaoCaoTONG.html
        $styles .= '<borders count="2">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
        $styles .= '<border><left style="thin"><color rgb="000000"/></left><right style="thin"><color rgb="000000"/></right><top style="thin"><color rgb="000000"/></top><bottom style="thin"><color rgb="000000"/></bottom><diagonal/></border>'; // 1: All borders thin
        $styles .= '</borders>';
        
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        
        // Cell formats - theo BaoCaoTONG.html
        $styles .= '<cellXfs count="26">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        
        // 2: Title - Bold 20pt Aptos Narrow, center, no border
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle" wrapText="1"/></xf>';
        
        // 3: Subtitle - 11pt Aptos Narrow, center
        $styles .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 4: Number format without border
        $styles .= '<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'; 
        
        // 5: Summary Currency - Bold, Light Gray background, border, right align
        $styles .= '<xf numFmtId="166" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 6: Header - Bold Times New Roman, Gray background (#D0D0D0), border, center
        $styles .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>';
        
        // 7: STT cell - Times New Roman, White background, border, center, integer format
        $styles .= '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 8: Data cell - Times New Roman, White background, border, left align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 9: Data cell - Aptos Narrow, White background, border
        $styles .= '<xf numFmtId="0" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 10: Currency cell - White background, border, right align, với format " 2,026,000 " (có khoảng trắng)
        $styles .= '<xf numFmtId="166" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 11: Header - Bold Aptos Narrow, Gray background, border, center, bottom align
        $styles .= '<xf numFmtId="0" fontId="5" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        
        // 12: STT data - Times New Roman, White, border, center
        $styles .= '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 13: Product name - Times New Roman, White, border
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 14: Group name - Times New Roman, White, border
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 15: Quantity/Length - Aptos Narrow, White, border, integer format
        $styles .= '<xf numFmtId="165" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment vertical="middle"/></xf>';
        
        // 16: Revenue - Aptos Narrow, White, border, right align with space " 2,026,000 "
        $styles .= '<xf numFmtId="166" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 17: Group revenue (merged cell) - Aptos Narrow, White, border, right align
        $styles .= '<xf numFmtId="166" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 18: STT (row 2) - bottom align
        $styles .= '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        
        // 19: Product name (row 2) - bottom align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        
        // 20: Quantity (row 2) - bottom align
        $styles .= '<xf numFmtId="165" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment vertical="bottom"/></xf>';
        
        // 21: Total label - Bold Aptos Narrow, center, no border
        $styles .= '<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="bottom"/></xf>';
        
        // 22: Total amount - Bold 22pt Aptos Narrow, number format, no border
        $styles .= '<xf numFmtId="166" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"><alignment vertical="bottom"/></xf>';
        
        // 23: Text cell với right alignment (cho cột Thời gian) - Times New Roman, White, border, right align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        // 24: Text cell với center alignment (cho cột Miền và Tỉnh) - Times New Roman, White, border, center align
        $styles .= '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="middle"/></xf>';
        
        // 25: Summary text - Bold 14pt Times New Roman, no border (cho TỔNG DOANH THU, Tổng doanh thu:, Đã thanh toán:, Còn lại:)
        $styles .= '<xf numFmtId="0" fontId="6" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
        
        // 26: Summary Currency - Bold 14pt Times New Roman, Light Gray background, border, right align (cho giá trị số)
        $styles .= '<xf numFmtId="166" fontId="6" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"><alignment horizontal="right" vertical="middle"/></xf>';
        
        $styles .= '</cellXfs>';
        $styles .= '</styleSheet>';
        
        return $styles;
    }
    
    /**
     * Generate phần tổng hợp sản phẩm/nhóm sản phẩm
     * @deprecated This method uses N+1 queries - use generateProductSummarySectionOptimized instead
     */
    private function generateProductSummarySection($orders, &$rowIndex)
    {
        // OPTIMIZATION: Preload data inline if not already preloaded
        // NOTE: This is not optimal - caller should preload and use generateProductSummarySectionOptimized instead
        $preloaded = $this->preloadOrderProductsWithDetails($orders);
        $summary = $this->calculateProductSummary($orders, $preloaded['order_products'], $preloaded['products'], $preloaded['product_catalogues']);
        $productSummary = $summary['productSummary'];
        $groupSummary = $summary['groupSummary'];
        
        $section = '';
        
        // Header cho phần tổng hợp (style10, style11 theo BaoCaoTONG.html)
        $rowIndex++;
        $section .= '<row r="' . $rowIndex . '">';
        $section .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
        $section .= '<c r="B' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('STT'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 1: STT - style10 (Times New Roman, #D0D0D0)
        $section .= '<c r="C' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TÊN SP-DV'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 2: TÊN SP-DV - style10
        $section .= '<c r="D' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('NHÓM SP'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 3: NHÓM SP - style10
        $section .= '<c r="E' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Số lượng'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 4: Số lượng - style10
        $section .= '<c r="F' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Tổng Chiều dài'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 5: Tổng Chiều dài - style11 (Aptos Narrow, #D0D0D0)
        $section .= '<c r="G' . $rowIndex . '" s="11" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 6: Doanh thu - style11
        $section .= '<c r="H' . $rowIndex . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('Doanh thu nhóm'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // Cột 7: Doanh thu nhóm - style10
        // Các cột còn lại để trống
        for ($i = 8; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $section .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $section .= '</row>';
        
        // Hiển thị dữ liệu tổng hợp
        $stt = 0;
        $currentGroup = '';
        $groupStartRow = 0;
        $groupRevenue = 0;
        $mergeCells = [];
        $totalProductRevenue = 0;
        
        foreach ($productSummary as $key => $data) {
            $isNewGroup = ($currentGroup !== $data['group']);
            
            if ($isNewGroup) {
                // Lưu merge cell "Doanh thu nhóm" cho nhóm trước đó
                if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
                    $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
                }
                
                // Bắt đầu nhóm mới
                $currentGroup = $data['group'];
                $groupStartRow = $rowIndex + 1;
                $groupRevenue = $groupSummary[$currentGroup] ?? 0;
            }
            
            $stt++;
            $rowIndex++;
            $totalProductRevenue += $data['revenue'];
            
            $section .= '<row r="' . $rowIndex . '">';
            $section .= '<c r="A' . $rowIndex . '"/>'; // Cột 0: trống
            
            // STT - style12 (first row) hoặc style18 (other rows)
            $sttStyle = ($stt == 1 || $isNewGroup) ? '12' : '18';
            $section .= '<c r="B' . $rowIndex . '" s="' . $sttStyle . '"><v>' . $stt . '</v></c>';
            
            // TÊN SP-DV - style13 (Times New Roman, #FFFFFF, border) hoặc style19 (row 2)
            $nameStyle = ($stt == 1 || $isNewGroup) ? '13' : '19';
            $section .= '<c r="C' . $rowIndex . '" s="' . $nameStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['product_name']) . '</t></is></c>';
            
            // NHÓM SP - style14 (first row, no bottom border) hoặc style13 (other rows)
            $groupStyle = ($stt == 1 || $isNewGroup) ? '14' : '13';
            $section .= '<c r="D' . $rowIndex . '" s="' . $groupStyle . '" t="inlineStr"><is><t>' . htmlspecialchars($data['group']) . '</t></is></c>';
            
            // Số lượng - style15 (Aptos Narrow, #FFFFFF, border) hoặc style20 (row 2)
            $qtyStyle = ($stt == 1 || $isNewGroup) ? '15' : '20';
            $section .= '<c r="E' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['qty'] . '</v></c>';
            
            // Tổng Chiều dài - style15 hoặc style20
            $section .= '<c r="F' . $rowIndex . '" s="' . $qtyStyle . '"><v>' . $data['total_length'] . '</v></c>';
            
            // Doanh thu - style16 (Aptos Narrow, #FFFFFF, border, number format)
            $section .= '<c r="G' . $rowIndex . '" s="16"><v>' . round($data['revenue']) . '</v></c>';
            
            // Doanh thu nhóm - chỉ hiển thị ở dòng đầu tiên của mỗi nhóm - style17 (right align)
            if ($isNewGroup) {
                $section .= '<c r="H' . $rowIndex . '" s="17"><v>' . round($groupRevenue) . '</v></c>';
            } else {
                $section .= '<c r="H' . $rowIndex . '"/>'; // Để trống, sẽ merge sau
            }
            
            // Các cột còn lại để trống
            for ($i = 8; $i < 28; $i++) {
                $col = $this->getExcelColumn($i);
                $section .= '<c r="' . $col . $rowIndex . '"/>';
            }
            $section .= '</row>';
        }
        
        // Lưu merge cell "Doanh thu nhóm" cho nhóm cuối cùng
        if ($groupStartRow > 0 && $rowIndex > $groupStartRow) {
            $mergeCells[] = ['col' => 'H', 'start' => $groupStartRow, 'end' => $rowIndex];
        }
        
        // Dòng tổng doanh thu (style21, style22 theo BaoCaoTONG.html)
        $rowIndex++;
        $section .= '<row r="' . $rowIndex . '">';
        $section .= '<c r="A' . $rowIndex . '"/>';
        $section .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tReportLiteral('TỔNG DOANH THU'), ENT_XML1, 'UTF-8') . '</t></is></c>'; // style21: Aptos Narrow, bold, no border
        $section .= '<c r="C' . $rowIndex . '"/>';
        $section .= '<c r="D' . $rowIndex . '" s="22"><v>' . round($totalProductRevenue) . '</v></c>'; // style22: Aptos Narrow, bold, 22pt, no border, number format
        for ($i = 4; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $section .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $section .= '</row>';
        
        // Empty row
        $rowIndex++;
        $section .= '<row r="' . $rowIndex . '">';
        for ($i = 0; $i < 28; $i++) {
            $col = $this->getExcelColumn($i);
            $section .= '<c r="' . $col . $rowIndex . '"/>';
        }
        $section .= '</row>';
        
        return ['section' => $section, 'mergeCells' => $mergeCells];
    }

    /**
     * OPTIMIZATION: Preload distribution names for all orders in one query
     * Giảm N+1 query: Thay vì query từng order, load tất cả distribution cùng lúc
     */
    private function preloadDistributionNames($orders)
    {
        if (empty($orders) || $orders->isEmpty()) {
            return;
        }

        $orderIds = $orders->pluck('id')->toArray();
        
        // Load tất cả productions và distributions trong 2 queries thay vì N*2 queries
        $productions = DB::table('productions')
            ->select('order_id', 'distribution_id')
            ->whereIn('order_id', $orderIds)
            ->whereNotNull('distribution_id')
            ->orderBy('order_id', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('order_id');
        
        $distributionIds = $productions->flatten(1)->pluck('distribution_id')->unique()->filter()->toArray();
        
        if (!empty($distributionIds)) {
            $distributions = DB::table('distributions')
                ->whereIn('id', $distributionIds)
                ->whereNull('deleted_at')
                ->pluck('name', 'id')
                ->toArray();
            
            // Gán distribution_name cho mỗi order
            foreach ($orders as $order) {
                if (isset($productions[$order->id])) {
                    $firstProduction = $productions[$order->id]->first();
                    $order->distribution_name = $distributions[$firstProduction->distribution_id] ?? null;
                } else {
                    $order->distribution_name = null;
                }
            }
        } else {
            foreach ($orders as $order) {
                $order->distribution_name = null;
            }
        }
    }

    /**
     * OPTIMIZATION: Preload order_product, products, product_catalogues for all orders
     * Giảm N+1 query: Load tất cả data cần thiết trong vài queries thay vì hàng trăm queries
     */
    private function preloadOrderProductsWithDetails($orders)
    {
        if (empty($orders) || $orders->isEmpty()) {
            return [
                'order_products' => collect(),
                'products' => [],
                'product_catalogues' => [],
            ];
        }

        $orderIds = $orders->pluck('id')->toArray();
        
        // Query 1: Load ALL order_product cho tất cả orders (thay vì N queries)
        $orderProducts = DB::table('order_product')
            ->whereIn('order_id', $orderIds)
            ->orderBy('order_id')
            ->orderBy('id')
            ->get()
            ->groupBy('order_id');
        
        // Query 2: Load ALL products cần thiết (thay vì M queries)
        // Xử lý product_id composite (vd: 190_multi_2_1770218318) -> extract base ID 190
        $rawIds = $orderProducts->flatten(1)->pluck('product_id')->unique()->filter()->toArray();
        $productIds = [];
        foreach ($rawIds as $id) {
            $baseId = $this->extractBaseProductId($id);
            if ($baseId > 0) {
                $productIds[] = $baseId;
            }
        }
        $productIds = array_unique($productIds);
        $products = [];
        if (!empty($productIds)) {
            $products = DB::table('products')
                ->join('product_language', 'products.id', '=', 'product_language.product_id')
                ->whereIn('products.id', $productIds)
                ->where('product_language.language_id', $this->getCurrentLanguageId())
                ->whereNull('products.deleted_at')
                ->select('products.id', 'product_language.name', 'products.product_catalogue_id')
                ->get()
                ->keyBy('id')
                ->toArray();
        }
        
        // Query 3: Load ALL product_catalogues cần thiết (thay vì P queries)
        // Collect tất cả product_catalogue_id từ products và từ options
        $catalogueIds = collect();
        foreach ($products as $product) {
            if (!empty($product->product_catalogue_id)) {
                $catalogueIds->push($product->product_catalogue_id);
            }
        }
        
        // Thêm catalogue_id từ options
        foreach ($orderProducts->flatten(1) as $op) {
            $option = $this->decodeOrderProductOptionToArray($op);
            if (!empty($option['product_catalogue_id'])) {
                $catalogueIds->push($option['product_catalogue_id']);
            }
        }
        
        $catalogueIds = $catalogueIds->unique()->filter()->toArray();
        $productCatalogues = [];
        if (!empty($catalogueIds)) {
            $productCatalogues = DB::table('product_catalogues')
                ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
                ->whereIn('product_catalogues.id', $catalogueIds)
                ->where('product_catalogue_language.language_id', $this->getCurrentLanguageId())
                ->whereNull('product_catalogues.deleted_at')
                ->select('product_catalogues.id', 'product_catalogue_language.name')
                ->get()
                ->keyBy('id')
                ->toArray();
        }
        
        // Return preloaded data để sử dụng
        return [
            'order_products' => $orderProducts,
            'products' => $products,
            'product_catalogues' => $productCatalogues,
        ];
    }

    /**
     * Extract base product ID từ product_id (xử lý composite ID như 190_multi_2_1770218318)
     */
    private function extractBaseProductId($productId)
    {
        if (empty($productId)) {
            return 0;
        }
        if (is_numeric($productId)) {
            return (int) $productId;
        }
        $str = (string) $productId;
        if (preg_match('/^(\d+)/', $str, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    /**
     * Bỏ hậu tố kiểu " (1 thuộc tính)" / " (2 thuộc tính)" do giỏ hàng từng gắn vào tên.
     */
    private function stripProductAttributeCountSuffix($name)
    {
        if ($name === null || $name === '') {
            return '';
        }

        return trim(preg_replace('/\s*\(\d+\s*thuộc tính\)\s*$/iu', '', (string) $name));
    }

    /**
     * Fingerprint dòng order_product có selected_variants — trùng nhau = cùng cấu hình (dedupe khi tách PO trùng).
     */
    private function multiVariantFingerprint($orderProduct): ?string
    {
        $option = is_string($orderProduct->option) ? json_decode($orderProduct->option, true) : ($orderProduct->option ?? []);
        if (!is_array($option) || empty($option['selected_variants']) || !is_array($option['selected_variants'])) {
            return null;
        }
        $baseId = $this->extractBaseProductId($orderProduct->product_id ?? 0);
        $norm = [];
        foreach ($option['selected_variants'] as $v) {
            if (!is_array($v)) {
                continue;
            }
            $norm[] = [
                'u' => (string)($v['uuid'] ?? ''),
                'c' => (string)($v['code'] ?? ''),
                'q' => (int)($v['quantity'] ?? 1),
                'p' => (string)($v['price'] ?? ''),
            ];
        }
        if ($norm === []) {
            return null;
        }
        usort($norm, function ($a, $b) {
            return strcmp($a['u'] . "\0" . $a['c'], $b['u'] . "\0" . $b['c']);
        });

        return $baseId . '|' . json_encode($norm);
    }

    /**
     * Bỏ các dòng order_product trùng fingerprint (vd đơn 230: 2 PO nhưng cùng 1 cấu hình variant).
     *
     * @param \Illuminate\Support\Collection|iterable|null $orderProducts
     */
    private function dedupeIdenticalMultiVariantOrderLines($orderProducts)
    {
        if ($orderProducts === null) {
            return collect();
        }
        $orderProducts = collect($orderProducts);
        if ($orderProducts->isEmpty()) {
            return $orderProducts;
        }
        $seen = [];
        $out = collect();
        foreach ($orderProducts as $op) {
            $fp = $this->multiVariantFingerprint($op);
            if ($fp !== null) {
                if (isset($seen[$fp])) {
                    continue;
                }
                $seen[$fp] = true;
            }
            $out->push($op);
        }

        return $out;
    }

    /**
     * Bỏ qua dòng xuất PO thứ 2+ khi cùng fingerprint multi-variant (trùng dòng order_product tách PO — vd đơn 230).
     */
    private function isDuplicateMultiVariantPoExportRow(array &$emittedFingerprints, $poProducts): bool
    {
        if (!$poProducts || $poProducts->count() !== 1) {
            return false;
        }
        $fp = $this->multiVariantFingerprint($poProducts->first());
        if ($fp === null) {
            return false;
        }
        if (isset($emittedFingerprints[$fp])) {
            return true;
        }
        $emittedFingerprints[$fp] = true;

        return false;
    }

    /**
     * Tên sản phẩm gốc (không kèm thuộc tính/variant) — dùng cho TÊN SP-DV phần tổng hợp.
     */
    private function getProductBaseName($orderProduct, $preloadedProducts)
    {
        $name = '';
        if (!empty($orderProduct->name)) {
            $name = $orderProduct->name;
        } elseif (!empty($orderProduct->product_id)) {
            $lookupId = $this->extractBaseProductId($orderProduct->product_id);
            if ($lookupId > 0 && isset($preloadedProducts[$lookupId])) {
                $name = $preloadedProducts[$lookupId]->name ?? '';
            }
        }

        return $this->stripProductAttributeCountSuffix($name);
    }

    /**
     * OPTIMIZATION: Get product name from preloaded data instead of querying
     * Xử lý sản phẩm có thuộc tính (selected_variants): hiển thị tên đầy đủ kèm mã/quy cách variant
     */
    private function getProductName($orderProduct, $preloadedProducts)
    {
        $baseName = $this->getProductBaseName($orderProduct, $preloadedProducts);

        if (empty($baseName)) {
            return '';
        }

        // Với sản phẩm có thuộc tính (selected_variants): bổ sung chi tiết variant để hiển thị đúng
        $option = is_string($orderProduct->option) ? json_decode($orderProduct->option, true) : ($orderProduct->option ?? []);
        if (!empty($option['multiple_variants']) && !empty($option['selected_variants']) && is_array($option['selected_variants'])) {
            $variantParts = [];
            foreach ($option['selected_variants'] as $v) {
                $code = $v['code'] ?? '';
                $spec = $v['spec'] ?? '';
                $qty = isset($v['quantity']) ? (int)$v['quantity'] : 1;
                if ($qty < 1) {
                    $qty = 1;
                }
                $part = $code ?: $spec;
                if ($spec && $code) {
                    $part = $code . ' - ' . $spec;
                } elseif ($spec) {
                    $part = $spec;
                }
                if ($part) {
                    if ($qty > 1) {
                        $part .= ' (SL: ' . $qty . ')';
                    }
                    $variantParts[] = $part;
                }
            }
            if (!empty($variantParts)) {
                return $baseName . ' - ' . implode(', ', $variantParts);
            }
        }
        
        return $baseName;
    }

    /**
     * OPTIMIZATION: Get product catalogue name from preloaded data
     */
    private function getProductCatalogueName($orderProduct, $preloadedProducts, $preloadedCatalogues)
    {
        $option = is_string($orderProduct->option) ? json_decode($orderProduct->option, true) : ($orderProduct->option ?? []);
        
        // Ưu tiên 1: Từ product_type trong option
        if (!empty($option['product_type'])) {
            $group = $this->determineGroupFromProductType($option['product_type']);
            if (!empty($group)) {
                return $group;
            }
        }
        
        // Ưu tiên 2: Từ product_catalogue_id trong option
        if (!empty($option['product_catalogue_id']) && isset($preloadedCatalogues[$option['product_catalogue_id']])) {
            return $preloadedCatalogues[$option['product_catalogue_id']]->name ?? '';
        }
        
        // Ưu tiên 3: Từ product_catalogue_id của product (xử lý product_id composite)
        $lookupId = $this->extractBaseProductId($orderProduct->product_id ?? 0);
        if ($lookupId > 0 && isset($preloadedProducts[$lookupId])) {
            $product = $preloadedProducts[$lookupId];
            if (!empty($product->product_catalogue_id) && isset($preloadedCatalogues[$product->product_catalogue_id])) {
                return $preloadedCatalogues[$product->product_catalogue_id]->name ?? '';
            }
        }
        
        return '';
    }

    /**
     * OPTIMIZATION: Calculate product summary with preloaded data
     * Giảm N+1 query: Tính toán summary sử dụng preloaded data
     */
    private function calculateProductSummary($orders, $preloadedOrderProducts, $preloadedProducts, $preloadedCatalogues)
    {
        $productSummary = [];
        $groupSummary = [];
        
        foreach ($orders as $order) {
            $orderProducts = $preloadedOrderProducts[$order->id] ?? collect();
            $orderProducts = $this->dedupeIdenticalMultiVariantOrderLines($orderProducts);

            foreach ($orderProducts as $op) {
                // TÊN SP-DV: chỉ tên gốc, không gắn thuộc tính/variant
                $productName = $this->getProductBaseName($op, $preloadedProducts);
                
                if (empty($productName)) {
                    continue;
                }
                
                // Lấy nhóm sản phẩm từ preloaded data
                $group = $this->getProductCatalogueName($op, $preloadedProducts, $preloadedCatalogues);
                
                if (empty($group)) {
                    $group = 'Khác';
                }
                
                // Tính toán
            $option = $this->decodeOrderProductOptionToArray($op);
                $price = (float)($op->price ?? 0);

                if (!empty($option['selected_variants']) && is_array($option['selected_variants'])) {
                    $qty = 0;
                    foreach ($option['selected_variants'] as $v) {
                        $qty += max(1, (int)($v['quantity'] ?? 1));
                    }
                    $revenue = $price;
                } elseif ($this->isOligoOrderLineOption($option)) {
                    $qty = $this->getOligoSpQuantityFromOption($option, $op->qty ?? 1);
                    $revenue = $price;
                } else {
                    $qty = (int)($op->qty ?? 0);
                    $revenue = $price * $qty;
                }
                
                // Tính total length
                $totalLength = 0;
                // Nếu có oligo_sequences, tính tổng length từ tất cả sequences
                if (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                    foreach ($option['oligo_sequences'] as $seq) {
                        $length = (int)($seq['length'] ?? 0);
                        $totalLength += $length;
                    }
                } else {
                    // Fallback: lấy từ option['length'] hoặc option['mer']
                    $length = (int)($option['length'] ?? $option['mer'] ?? 0);
                    $totalLength = $length * $qty;
                }
                
                // Tổng hợp theo sản phẩm
                $key = $productName . '|' . $group;
                if (!isset($productSummary[$key])) {
                    $productSummary[$key] = [
                        'product_name' => $productName,
                        'group' => $group,
                        'qty' => 0,
                        'total_length' => 0,
                        'revenue' => 0
                    ];
                }
                $productSummary[$key]['qty'] += $qty;
                $productSummary[$key]['total_length'] += $totalLength;
                $productSummary[$key]['revenue'] += $revenue;
                
                // Tổng hợp theo nhóm
                if (!isset($groupSummary[$group])) {
                    $groupSummary[$group] = 0;
                }
                $groupSummary[$group] += $revenue;
            }
        }
        
        // Sắp xếp theo nhóm và doanh thu
        uasort($productSummary, function($a, $b) {
            if ($a['group'] !== $b['group']) {
                return strcmp($a['group'], $b['group']);
            }
            return $b['revenue'] <=> $a['revenue'];
        });
        
        return ['productSummary' => $productSummary, 'groupSummary' => $groupSummary];
    }

    private function getCurrentLanguageId(): int
    {
        $locale = session('app_locale', config('app.locale', 'vn'));

        return (int) (DB::table('languages')
            ->where('canonical', $locale)
            ->value('id') ?? 1);
    }

}
