<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\Ward;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\BaseRepository;
use App\Traits\DistributionPermissionTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * Class UserService
 * @package App\Services
 */
class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    use DistributionPermissionTrait;

    protected $model;

    public function __construct(
        Order $model
    ){
        $this->model = $model;
    }

    public function pagination(
        array $column = ['*'], 
        array $condition = [], 
        int $perPage = 1,
        array $extend = [],
        array $orderBy = ['id', 'DESC'],
        array $join = [],
        array $relations = [],
        array $rawQuery = [],
        // int $currentPage = 1,
        
    ){
        $query = $this->model->select($column);
        
        // ==========================================
        // PHÂN QUYỀN: Filter orders theo Vùng KV (dùng chung DistributionPermissionTrait)
        // ==========================================
        $this->applyDistributionPermissionFilter($query);
        
        // Enhanced keyword search for orders (tìm kiếm chung)
        if(!empty($condition['keyword'])){
            $keyword = trim($condition['keyword']);
            // Escape special characters for LIKE queries
            $escapedKeyword = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            
            $query->where(function($q) use ($escapedKeyword){
                // Search in basic fields (có index nên nhanh)
                $q->where('id', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('fullname', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('phone', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('email', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('address', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('code', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('po_code', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('tracking_code', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('method', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('shipping_company', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('company', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('tax_company_name', 'LIKE', '%'.$escapedKeyword.'%')
                  ->orWhere('tax_code', 'LIKE', '%'.$escapedKeyword.'%')
                  // OPTIMIZATION: Thay whereHas bằng whereExists - NHANH HƠN
                  // Search trong order_product.name (đã lưu tên sản phẩm khi tạo order)
                  ->orWhereExists(function($subQuery) use ($escapedKeyword) {
                      $subQuery->select(DB::raw(1))
                          ->from('order_product')
                          ->whereColumn('order_product.order_id', 'orders.id')
                          ->where('order_product.name', 'LIKE', "%{$escapedKeyword}%");
                  });
            });
        }
        
        // Tìm kiếm theo từng cột cụ thể (tìm kiếm chính xác theo cột)
        if(!empty($condition['column_search']) && is_array($condition['column_search'])){
            $columnSearch = $condition['column_search'];
            
            if(!empty($columnSearch['code'])){
                $escapedCode = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['code']);
                $query->where('code', 'LIKE', '%'.$escapedCode.'%');
            }
            
            if(!empty($columnSearch['fullname'])){
                $escapedFullname = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['fullname']);
                $query->where('fullname', 'LIKE', '%'.$escapedFullname.'%');
            }
            
            if(!empty($columnSearch['phone'])){
                $escapedPhone = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['phone']);
                $query->where('phone', 'LIKE', '%'.$escapedPhone.'%');
            }
            
            if(!empty($columnSearch['email'])){
                $escapedEmail = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['email']);
                $query->where('email', 'LIKE', '%'.$escapedEmail.'%');
            }
            
            if(!empty($columnSearch['po_code'])){
                $escapedPoCode = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['po_code']);
                $query->where(function($q) use ($escapedPoCode) {
                    $q->where('po_code', 'LIKE', '%'.$escapedPoCode.'%')
                      ->orWhereRaw('JSON_EXTRACT(po_codes, "$[*].po_code") LIKE ?', ['%'.$escapedPoCode.'%']);
                });
            }
            
            if(!empty($columnSearch['tracking_code'])){
                $escapedTrackingCode = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['tracking_code']);
                $query->where('tracking_code', 'LIKE', '%'.$escapedTrackingCode.'%');
            }
            
            if(!empty($columnSearch['company'])){
                $escapedCompany = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['company']);
                $query->where(function($q) use ($escapedCompany) {
                    $q->where('company', 'LIKE', '%'.$escapedCompany.'%')
                      ->orWhere('tax_company_name', 'LIKE', '%'.$escapedCompany.'%');
                });
            }
            
            if(!empty($columnSearch['tax_code'])){
                $escapedTaxCode = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['tax_code']);
                $query->where('tax_code', 'LIKE', '%'.$escapedTaxCode.'%');
            }
        }

        // Filter theo Vùng KV (từ dropdown UI)
        if (!empty($condition['branch'])) {
            $branchId = (int) $condition['branch'];
            if (Schema::hasColumn('orders', 'distribution_id_virtual')) {
                $query->where('distribution_id_virtual', $branchId);
            } else {
                $query->whereRaw('JSON_EXTRACT(notes, "$.distribution_id") = ?', [$branchId]);
            }
        }
        
        return $query  
                ->publish($condition['publish'] ?? null)
                ->customDropdownFilter($condition['dropdown'] ?? null)
                ->relationCount($relations ?? null)
                ->CustomWhere($condition['where'] ?? null)
                ->customWhereRaw($rawQuery['whereRaw'] ?? null)
                ->customJoin($join ?? null)
                ->customGroupBy($extend['groupBy'] ?? null)
                ->customOrderBy($orderBy ?? null)
                ->customerCreatedAt($condition['created_at'] ?? null)
                // ->toSql();
                ->paginate($perPage)
                ->withQueryString()->withPath(
                    isset($extend['path']) 
                        ? $extend['path']
                        : request()->url()
                );
    }


    public function getOrderById($id){
        $select = [
            'orders.*',
            'provinces.name as province_name',
        ];

        $hasWardColumn = Schema::hasColumn('orders', 'ward_id');
        if ($hasWardColumn) {
            $select[] = 'wards.name as ward_name';
        }

        $query = $this->model->select($select)
        ->leftJoin('provinces', 'orders.province_id', '=','provinces.code');

        if ($hasWardColumn) {
            $query->leftJoin('wards', 'orders.ward_id', '=', 'wards.code');
        }
        
        $query->with(['products', 'customer', 'productions']);
        
        // Phân quyền Vùng KV dùng chung (DistributionPermissionTrait)
        $this->applyDistributionPermissionFilter($query);
        
        $order = $query->find($id);
        
        if ($order) {
            // ✅ PERFORMANCE: Lấy ward_name từ notes hoặc từ wards table (tối ưu để tránh N+1 queries)
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : $order->notes;
            $differentShippingAddress = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
            
            // Thu thập tất cả ward_id cần thiết
            $wardIds = [];
            if ($differentShippingAddress && isset($notes['shipping_info']['ward_id'])) {
                $wardIds[] = $notes['shipping_info']['ward_id'];
            }
            if (isset($notes['ward_id'])) {
                $wardIds[] = $notes['ward_id'];
            }
            if (isset($notes['payment_info']['ward_id'])) {
                $wardIds[] = $notes['payment_info']['ward_id'];
            }
            
            // Load tất cả wards trong một query (cached)
            $wards = [];
            if (!empty($wardIds)) {
                $wardIds = array_unique(array_filter($wardIds));
                $wards = Cache::remember('wards_by_codes_' . md5(implode(',', $wardIds)), 3600, function() use ($wardIds) {
                    return Ward::whereIn('code', $wardIds)->pluck('name', 'code')->toArray();
                });
            }
            
            if ($differentShippingAddress) {
                // Trường hợp có địa chỉ giao hàng khác - lấy từ shipping_info cho phần "Người nhận hàng"
                if (empty($order->ward_name) && isset($notes['shipping_info']['ward_name']) && !empty($notes['shipping_info']['ward_name'])) {
                    $order->ward_name = $notes['shipping_info']['ward_name'];
                } elseif (empty($order->ward_name) && isset($notes['shipping_info']['ward_id']) && isset($wards[$notes['shipping_info']['ward_id']])) {
                    $order->ward_name = $wards[$notes['shipping_info']['ward_id']];
                } else {
                    $order->ward_name = null;
                }
            } else {
                // Trường hợp layout 1 cột hoặc không có địa chỉ giao hàng khác - lấy từ root notes
                if (empty($order->ward_name) && isset($notes['ward_name']) && !empty($notes['ward_name'])) {
                    $order->ward_name = $notes['ward_name'];
                } elseif (empty($order->ward_name) && isset($notes['payment_info']['ward_name']) && !empty($notes['payment_info']['ward_name'])) {
                    // Fallback: nếu có payment_info (layout 2 cột nhưng không có địa chỉ khác)
                    $order->ward_name = $notes['payment_info']['ward_name'];
                } elseif (empty($order->ward_name) && isset($notes['ward_id']) && isset($wards[$notes['ward_id']])) {
                    $order->ward_name = $wards[$notes['ward_id']];
                } elseif (empty($order->ward_name) && isset($notes['payment_info']['ward_id']) && isset($wards[$notes['payment_info']['ward_id']])) {
                    // Fallback: lấy từ payment_info nếu có
                    $order->ward_name = $wards[$notes['payment_info']['ward_id']];
                } else {
                    $order->ward_name = null;
                }
            }
        }
        
        return $order;
    }

    public function getOrderByTime($month, $year){
        return $this->model
        ->whereMonth('created_at', $month)
        ->whereYear('created_at', $year)
        ->where(function($query) {
            $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                ->orWhere(function($q) {
                    // Đơn tay (manual orders)
                    $q->where('payment', '=', 'unpaid')
                      ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                });
        })
        ->where('confirm', '!=', 'cancle')
        ->whereNull('deleted_at')
        ->count();
    }

    public function getTotalOrders(){
        return $this->model
        ->where(function($query) {
            $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                ->orWhere(function($q) {
                    // Đơn tay (manual orders)
                    $q->where('payment', '=', 'unpaid')
                      ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                });
        })
        ->where('confirm', '!=', 'cancle')
        ->whereNull('deleted_at')
        ->count();
    }

    public function getCancleOrders(){
        return $this->model
        ->where('confirm', '=', 'cancle')
        ->whereNull('deleted_at')
        ->count();
    }

    /**
     * Đếm số khách hàng có ít nhất 1 đơn hàng (active hoặc cancelled)
     */
    public function getTotalOrderCustomers(){
        return (int) $this->model
            ->whereNotNull('customer_id')
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(DISTINCT customer_id) as cnt')
            ->value('cnt');
    }

    public function revenueOrders(){
        // Doanh thu từ orders (sản phẩm oligo, thuộc tính, thường)
        // Tính cả orders đã thanh toán (paid), công nợ (debt), quỹ tích lũy (fund), TK khuyến mãi (promotional)
        // Và cả đơn hàng được tạo bởi admin (payment='unpaid' nhưng có trong notes.manual_created_by)
        $orderRevenue = $this->model
        ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->where(function($query) {
                $query->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        // Đơn hàng được admin tạo thủ công (có trong notes.manual_created_by)
                        $q->where('orders.payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('orders.payment', '!=', 'internal') // Loại trừ thanh toán nội bộ
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
        ->sum(DB::raw('order_product.price * order_product.qty'));

        // ✅ Cộng VAT amount vào orderRevenue (cho đơn hàng cũ có vat_amount > 0)
        $totalVatAmount = $this->model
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

        // Chỉ trả về doanh thu từ orders (đã bao gồm VAT), không tính các nguồn khác
        return $orderRevenue;
    }

    // Helper methods để tính doanh thu từng nguồn
    public function getBookingRevenue($startDate = null, $endDate = null){
        $query = DB::table('token_transactions')
            ->where('type', '=', 'payment')
            ->where('status', '=', 'completed')
            ->whereNotNull('booking_group')
            ->whereNull('deleted_at');
        
        if ($startDate && $endDate) {
            $query->whereDate('created_at', '>=', $startDate)
                  ->whereDate('created_at', '<=', $endDate);
        }
        
        return $query->sum('amount');
    }

    public function getDepositRevenue($startDate = null, $endDate = null){
        $query = DB::table('token_transactions')
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at');
        
        if ($startDate && $endDate) {
            $query->whereDate('created_at', '>=', $startDate)
                  ->whereDate('created_at', '<=', $endDate);
        }
        
        return $query->sum('amount');
    }

    public function getAccumulatedFundRevenue($startDate = null, $endDate = null){
        $query = DB::table('accumulated_fund_transactions')
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at');
        
        if ($startDate && $endDate) {
            $query->whereDate('created_at', '>=', $startDate)
                  ->whereDate('created_at', '<=', $endDate);
        }
        
        return $query->sum('amount');
    }

    public function getTokenBonusRevenue($startDate = null, $endDate = null){
        $query = DB::table('token_transactions')
            ->where('type', '=', 'bonus')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at');
        
        if ($startDate && $endDate) {
            $query->whereDate('created_at', '>=', $startDate)
                  ->whereDate('created_at', '<=', $endDate);
        }
        
        return $query->sum('amount');
    }

    public function getPromotionalAccountRevenue($startDate = null, $endDate = null){
        $query = DB::table('promotional_account_transactions')
            ->whereIn('type', ['bonus', 'admin_add'])
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at');
        
        if ($startDate && $endDate) {
            $query->whereDate('created_at', '>=', $startDate)
                  ->whereDate('created_at', '<=', $endDate);
        }
        
        return $query->sum('amount');
    }


    public function revenueByYear($year){
        // Doanh thu từ orders theo tháng
        $orderRevenue = $this->model->select(
            DB::raw('
                months.month, 
                COALESCE(SUM(order_product.price * order_product.qty), 0) as monthly_revenue
            ')
        )
        ->from(DB::raw('(
            SELECT 1 AS month
                UNION SELECT 2
                UNION SELECT 3
                UNION SELECT 4
                UNION SELECT 5
                UNION SELECT 6
                UNION SELECT 7
                UNION SELECT 8
                UNION SELECT 9
                UNION SELECT 10
                UNION SELECT 11
                UNION SELECT 12
        ) as months'))
        ->leftJoin('orders', function($join) use ($year){
            $join->on(DB::raw('months.month'), '=', DB::raw('MONTH(orders.created_at)'))
            ->where(function($q) {
                $q->whereIn('orders.payment', ['paid', 'debt', 'fund', 'promotional'])
                  ->orWhere(function($q2) {
                      $q2->where('orders.payment', '=', 'unpaid')
                        ->whereRaw('JSON_EXTRACT(orders.notes, "$.manual_created_by") IS NOT NULL');
                  });
            })
            ->where('orders.payment', '!=', 'internal') // Loại trừ thanh toán nội bộ
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->where(DB::raw('YEAR(orders.created_at)'), '=', $year);
        })
        ->leftJoin('order_product', 'order_product.order_id', '=', 'orders.id')
        ->groupBy('months.month')
        ->get()->keyBy('month');
        
        // ✅ Tính VAT amount theo tháng và cộng vào monthly_revenue
        $vatAmountsByMonth = $this->model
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

        // Doanh thu từ booking theo tháng
        $bookingRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(amount) as monthly_revenue')
            )
            ->where('type', '=', 'payment')
            ->where('status', '=', 'completed')
            ->whereNotNull('booking_group')
            ->whereNull('deleted_at')
            ->whereYear('created_at', '=', $year)
            ->groupBy('month')
            ->get()->keyBy('month');

        // Doanh thu từ nạp VNĐ theo tháng
        $depositRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(amount) as monthly_revenue')
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereYear('created_at', '=', $year)
            ->groupBy('month')
            ->get()->keyBy('month');

        // Doanh thu từ nạp quỹ tích lũy theo tháng
        $accumulatedFundRevenue = DB::table('accumulated_fund_transactions')
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(amount) as monthly_revenue')
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereYear('created_at', '=', $year)
            ->groupBy('month')
            ->get()->keyBy('month');

        // Doanh thu từ bonus token theo tháng
        $tokenBonusRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(amount) as monthly_revenue')
            )
            ->where('type', '=', 'bonus')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereYear('created_at', '=', $year)
            ->groupBy('month')
            ->get()->keyBy('month');

        // Doanh thu từ tài khoản khuyến mãi theo tháng
        $promotionalAccountRevenue = DB::table('promotional_account_transactions')
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(amount) as monthly_revenue')
            )
            ->whereIn('type', ['bonus', 'admin_add'])
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereYear('created_at', '=', $year)
            ->groupBy('month')
            ->get()->keyBy('month');

        // Merge tất cả các nguồn thu theo tháng
        $result = collect(range(1, 12))->map(function($month) use ($orderRevenue, $bookingRevenue, $depositRevenue, $accumulatedFundRevenue, $tokenBonusRevenue, $promotionalAccountRevenue) {
            $orderRev = $orderRevenue->get($month);
            $bookingRev = $bookingRevenue->get($month);
            $depositRev = $depositRevenue->get($month);
            $accumulatedRev = $accumulatedFundRevenue->get($month);
            $tokenBonusRev = $tokenBonusRevenue->get($month);
            $promotionalRev = $promotionalAccountRevenue->get($month);

            $totalRevenue = (float)($orderRev->monthly_revenue ?? 0) 
                + (float)($bookingRev->monthly_revenue ?? 0) 
                + (float)($depositRev->monthly_revenue ?? 0) 
                + (float)($accumulatedRev->monthly_revenue ?? 0) 
                + (float)($tokenBonusRev->monthly_revenue ?? 0) 
                + (float)($promotionalRev->monthly_revenue ?? 0);

            return (object)[
                'month' => $month,
                'monthly_revenue' => $totalRevenue
            ];
        });

        return $result;
    }

    public function revenue7Day(){
        // Tạo danh sách 7 ngày gần nhất
        $dates = collect(range(0, 6))->map(function($day) {
            return date('Y-m-d', strtotime("-$day days"));
        })->reverse()->values();

        // Doanh thu từ orders theo ngày
        $orderRevenue = $this->model
            ->select(
                DB::raw('DATE(orders.created_at) as date'),
                DB::raw('SUM(order_product.price * order_product.qty) as daily_revenue')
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
            ->whereDate('orders.created_at', '>=', $dates->first())
            ->whereDate('orders.created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->get()->keyBy('date');
        
        // ✅ Tính VAT amount theo ngày và cộng vào daily_revenue
        $vatAmountsByDate = $this->model
            ->select(
                DB::raw('DATE(created_at) as date'),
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
            ->whereDate('created_at', '>=', $dates->first())
            ->whereDate('created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total_vat', 'date')
            ->toArray();
        
        // Cộng VAT vào daily_revenue
        $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByDate) {
            $date = $item->date;
            $vatAmount = (float)($vatAmountsByDate[$date] ?? 0);
            $item->daily_revenue = (float)$item->daily_revenue + $vatAmount;
            return $item;
        });

        // Doanh thu từ booking theo ngày
        $bookingRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'payment')
            ->where('status', '=', 'completed')
            ->whereNotNull('booking_group')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $dates->first())
            ->whereDate('created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()->keyBy('date');

        // Doanh thu từ nạp VNĐ theo ngày
        $depositRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $dates->first())
            ->whereDate('created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()->keyBy('date');

        // Doanh thu từ nạp quỹ tích lũy theo ngày
        $accumulatedFundRevenue = DB::table('accumulated_fund_transactions')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $dates->first())
            ->whereDate('created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()->keyBy('date');

        // Doanh thu từ bonus token theo ngày
        $tokenBonusRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'bonus')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $dates->first())
            ->whereDate('created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()->keyBy('date');

        // Doanh thu từ tài khoản khuyến mãi theo ngày
        $promotionalAccountRevenue = DB::table('promotional_account_transactions')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->whereIn('type', ['bonus', 'admin_add'])
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $dates->first())
            ->whereDate('created_at', '<=', $dates->last())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()->keyBy('date');

        // Merge tất cả các nguồn thu theo ngày
        $result = $dates->map(function($date) use ($orderRevenue, $bookingRevenue, $depositRevenue, $accumulatedFundRevenue, $tokenBonusRevenue, $promotionalAccountRevenue) {
            $orderRev = $orderRevenue->get($date);
            $bookingRev = $bookingRevenue->get($date);
            $depositRev = $depositRevenue->get($date);
            $accumulatedRev = $accumulatedFundRevenue->get($date);
            $tokenBonusRev = $tokenBonusRevenue->get($date);
            $promotionalRev = $promotionalAccountRevenue->get($date);

            $totalRevenue = (float)($orderRev->daily_revenue ?? 0) 
                + (float)($bookingRev->daily_revenue ?? 0) 
                + (float)($depositRev->daily_revenue ?? 0) 
                + (float)($accumulatedRev->daily_revenue ?? 0) 
                + (float)($tokenBonusRev->daily_revenue ?? 0) 
                + (float)($promotionalRev->daily_revenue ?? 0);

            return (object)[
                'date' => $date,
                'daily_revenue' => $totalRevenue
            ];
        });

        return $result;
    }

    public function revenueCurrentMonth($currentMonth, $currentYear){
        // Doanh thu từ orders theo ngày trong tháng
        $orderRevenue = $this->model->select(
            DB::raw('DAY(orders.created_at) as day'),
            DB::raw('SUM(order_product.price * order_product.qty) as daily_revenue')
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
        ->whereMonth('orders.created_at', $currentMonth)
        ->whereYear('orders.created_at', $currentYear)
        ->groupBy('day')
        ->get()->keyBy('day');
        
        // ✅ Tính VAT amount theo ngày và cộng vào daily_revenue
        $vatAmountsByDay = $this->model
            ->select(
                DB::raw('DAY(created_at) as day'),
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
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->groupBy('day')
            ->pluck('total_vat', 'day')
            ->toArray();
        
        // Cộng VAT vào daily_revenue
        $orderRevenue = $orderRevenue->map(function($item) use ($vatAmountsByDay) {
            $day = $item->day;
            $vatAmount = (float)($vatAmountsByDay[$day] ?? 0);
            $item->daily_revenue = (float)$item->daily_revenue + $vatAmount;
            return $item;
        });

        // Doanh thu từ booking theo ngày trong tháng
        $bookingRevenue = DB::table('token_transactions')
            ->select(
            DB::raw('DAY(created_at) as day'),
                DB::raw('SUM(amount) as daily_revenue')
        )
            ->where('type', '=', 'payment')
            ->where('status', '=', 'completed')
            ->whereNotNull('booking_group')
            ->whereNull('deleted_at')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->groupBy('day')
            ->get()->keyBy('day');

        // Doanh thu từ nạp VNĐ theo ngày trong tháng
        $depositRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('DAY(created_at) as day'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->groupBy('day')
            ->get()->keyBy('day');

        // Doanh thu từ nạp quỹ tích lũy theo ngày trong tháng
        $accumulatedFundRevenue = DB::table('accumulated_fund_transactions')
            ->select(
                DB::raw('DAY(created_at) as day'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->groupBy('day')
            ->get()->keyBy('day');

        // Doanh thu từ bonus token theo ngày trong tháng
        $tokenBonusRevenue = DB::table('token_transactions')
            ->select(
                DB::raw('DAY(created_at) as day'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->where('type', '=', 'bonus')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->groupBy('day')
            ->get()->keyBy('day');

        // Doanh thu từ tài khoản khuyến mãi theo ngày trong tháng
        $promotionalAccountRevenue = DB::table('promotional_account_transactions')
            ->select(
                DB::raw('DAY(created_at) as day'),
                DB::raw('SUM(amount) as daily_revenue')
            )
            ->whereIn('type', ['bonus', 'admin_add'])
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
        ->whereMonth('created_at', $currentMonth)
        ->whereYear('created_at', $currentYear)
        ->groupBy('day')
            ->get()->keyBy('day');

        // Merge tất cả các nguồn thu theo ngày
        $daysInMonth = \Carbon\Carbon::createFromDate($currentYear, $currentMonth, 1)->daysInMonth;
        $result = collect(range(1, $daysInMonth))->map(function($day) use ($orderRevenue, $bookingRevenue, $depositRevenue, $accumulatedFundRevenue, $tokenBonusRevenue, $promotionalAccountRevenue) {
            $orderRev = $orderRevenue->get($day);
            $bookingRev = $bookingRevenue->get($day);
            $depositRev = $depositRevenue->get($day);
            $accumulatedRev = $accumulatedFundRevenue->get($day);
            $tokenBonusRev = $tokenBonusRevenue->get($day);
            $promotionalRev = $promotionalAccountRevenue->get($day);

            $totalRevenue = (float)($orderRev->daily_revenue ?? 0) 
                + (float)($bookingRev->daily_revenue ?? 0) 
                + (float)($depositRev->daily_revenue ?? 0) 
                + (float)($accumulatedRev->daily_revenue ?? 0) 
                + (float)($tokenBonusRev->daily_revenue ?? 0) 
                + (float)($promotionalRev->daily_revenue ?? 0);

            return [
                'day' => $day,
                'daily_revenue' => $totalRevenue
            ];
        })->values();

        return $result->toArray();
    }

    public function orderByCustomer($customer_id = 0, $condition = []){
        $query = $this->model->select([
            'orders.*',
            'provinces.name as province_name',
        ]
        )
        ->where('orders.customer_id',$customer_id)
        ->leftJoin('provinces', 'orders.province_id', '=','provinces.code')
        ->with('products');
        if(isset($condition['keyword']) && !empty($condition['keyword'])) {
            $query->where(function ($query) use ($condition){
                $keyword = $condition['keyword'];
                $query->where('orders.code', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('orders.fullname', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('orders.phone', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('orders.address', 'LIKE', '%' . $keyword . '%');
            });
        }
        return $query->paginate(20);
    }

    /*Filer Time */

    public function getReportTime($startDate, $endDate){
        // Lấy discount theo ngày từ orders
        $orderDiscountsByDate = $this->model
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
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
            ->get()
            ->groupBy(function($order) {
                return date('Y-m-d', strtotime($order->created_at));
            })
            ->map(function($orders) {
                return $orders->sum(function($order) {
                    $promotion = is_string($order->promotion) ? json_decode($order->promotion, true) : $order->promotion;
                    return (float)($promotion['discount'] ?? 0);
                });
            });

        // Doanh thu từ orders
        $orderReports = $this->model->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("COUNT(DISTINCT customer_id) as count_customer "),
                DB::raw("COUNT(DISTINCT orders.id) as count_order"),
                DB::raw("SUM(order_product.price * order_product.qty) as sum_revenue")
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->whereDate('created_at','>=', $startDate)
            ->whereDate('created_at','<=', $endDate)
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
            ->groupBy('order_date')
            ->get();
        
        // ✅ Tính VAT amount theo ngày và cộng vào sum_revenue
        $vatAmountsByDate = $this->model
            ->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("SUM(vat_amount) as total_vat")
            )
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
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
            ->groupBy('order_date')
            ->pluck('total_vat', 'order_date')
            ->toArray();
        
        $orderReports = $orderReports->map(function($report) use ($orderDiscountsByDate, $vatAmountsByDate) {
                $date = $report->order_date;
                $report->sum_discount = $orderDiscountsByDate[$date] ?? 0;
                // ✅ Cộng VAT amount vào sum_revenue (cho đơn hàng cũ có vat_amount > 0)
                $vatAmount = (float)($vatAmountsByDate[$date] ?? 0);
                $report->sum_revenue = (float)$report->sum_revenue + $vatAmount;
                return $report;
            })
            ->keyBy('order_date')
            ->toArray();

        // Doanh thu từ booking theo ngày
        $bookingReports = DB::table('token_transactions')
            ->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("COUNT(DISTINCT customer_id) as count_customer"),
                DB::raw("COUNT(DISTINCT booking_group) as count_order"),
                DB::raw("SUM(amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->where('type', '=', 'payment')
            ->where('status', '=', 'completed')
            ->whereNotNull('booking_group')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('order_date')
            ->get()->keyBy('order_date')->toArray();

        // Doanh thu từ nạp VNĐ theo ngày
        $depositReports = DB::table('token_transactions')
            ->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("COUNT(DISTINCT customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('order_date')
            ->get()->keyBy('order_date')->toArray();

        // Doanh thu từ nạp quỹ tích lũy theo ngày
        $accumulatedFundReports = DB::table('accumulated_fund_transactions')
            ->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("COUNT(DISTINCT customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->where('type', '=', 'deposit')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('order_date')
            ->get()->keyBy('order_date')->toArray();

        // Doanh thu từ bonus token theo ngày
        $tokenBonusReports = DB::table('token_transactions')
            ->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("COUNT(DISTINCT customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->where('type', '=', 'bonus')
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('order_date')
            ->get()->keyBy('order_date')->toArray();

        // Doanh thu từ tài khoản khuyến mãi theo ngày
        $promotionalAccountReports = DB::table('promotional_account_transactions')
            ->select(
                DB::raw("DATE(created_at) as order_date"),
                DB::raw("COUNT(DISTINCT customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->whereIn('type', ['bonus', 'admin_add'])
            ->where('status', '=', 'completed')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('order_date')
            ->get()->keyBy('order_date')->toArray();

        // Merge các nguồn khác (không bao gồm orders và bookings)
        $allDates = array_unique(array_merge(
            array_keys($orderReports),
            array_keys($bookingReports),
            array_keys($depositReports),
            array_keys($accumulatedFundReports),
            array_keys($tokenBonusReports),
            array_keys($promotionalAccountReports)
        ));

        // Tách riêng orders và bookings
        $orderReportsList = [];
        $bookingReportsList = [];
        $otherReports = [];

        foreach ($allDates as $date) {
            // Orders riêng
            $orderData = isset($orderReports[$date]) ? (object)$orderReports[$date] : (object)['count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $orderReportsList[] = [
                'order_date' => $date,
                'count_customer' => (int)($orderData->count_customer ?? 0),
                'count_order' => (int)($orderData->count_order ?? 0),
                'sum_revenue' => (float)($orderData->sum_revenue ?? 0),
                'sum_discount' => (float)($orderData->sum_discount ?? 0),
                'type' => 'orders'
            ];

            // Bookings riêng
            $bookingData = isset($bookingReports[$date]) ? (object)$bookingReports[$date] : (object)['count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $bookingReportsList[] = [
                'order_date' => $date,
                'count_customer' => (int)($bookingData->count_customer ?? 0),
                'count_order' => (int)($bookingData->count_order ?? 0),
                'sum_revenue' => (float)($bookingData->sum_revenue ?? 0),
                'sum_discount' => (float)($bookingData->sum_discount ?? 0),
                'type' => 'bookings'
            ];

            // Các nguồn khác (deposit, accumulated fund, token bonus, promotional account)
            $depositData = isset($depositReports[$date]) ? (object)$depositReports[$date] : (object)['count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $accumulatedFundData = isset($accumulatedFundReports[$date]) ? (object)$accumulatedFundReports[$date] : (object)['count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $tokenBonusData = isset($tokenBonusReports[$date]) ? (object)$tokenBonusReports[$date] : (object)['count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $promotionalAccountData = isset($promotionalAccountReports[$date]) ? (object)$promotionalAccountReports[$date] : (object)['count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];

            $otherReports[] = [
                'order_date' => $date,
                'count_customer' => (int)($depositData->count_customer ?? 0) + (int)($accumulatedFundData->count_customer ?? 0) + (int)($tokenBonusData->count_customer ?? 0) + (int)($promotionalAccountData->count_customer ?? 0),
                'count_order' => (int)($depositData->count_order ?? 0) + (int)($accumulatedFundData->count_order ?? 0) + (int)($tokenBonusData->count_order ?? 0) + (int)($promotionalAccountData->count_order ?? 0),
                'sum_revenue' => (float)($depositData->sum_revenue ?? 0) + (float)($accumulatedFundData->sum_revenue ?? 0) + (float)($tokenBonusData->sum_revenue ?? 0) + (float)($promotionalAccountData->sum_revenue ?? 0),
                'sum_discount' => 0,
                'type' => 'other'
            ];
        }

        // Sort by date
        usort($orderReportsList, function($a, $b) {
            return strcmp($a['order_date'], $b['order_date']);
        });
        usort($bookingReportsList, function($a, $b) {
            return strcmp($a['order_date'], $b['order_date']);
        });
        usort($otherReports, function($a, $b) {
            return strcmp($a['order_date'], $b['order_date']);
        });

        return [
            'orders' => $orderReportsList,
            'bookings' => $bookingReportsList,
            'other' => $otherReports
        ];
    }
    

    public function getProductReportTime($startDate, $endDate){
        // Lấy discount theo từng order
        $orderDiscounts = DB::table('orders')
            ->select('id', 'promotion')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->where(function($query) {
                $query->whereIn('payment', ['paid', 'debt', 'fund', 'promotional'])
                    ->orWhere(function($q) {
                        $q->where('payment', '=', 'unpaid')
                          ->whereRaw('JSON_EXTRACT(notes, "$.manual_created_by") IS NOT NULL');
                    });
            })
            ->where('confirm', '!=', 'cancle')
            ->whereNull('deleted_at')
            ->get()
            ->mapWithKeys(function($order) {
                $promotion = is_string($order->promotion) ? json_decode($order->promotion, true) : $order->promotion;
                $discount = (float)($promotion['discount'] ?? 0);
                return [$order->id => $discount];
            });

        // Tính tổng giá trị đơn hàng và tổng giá trị sản phẩm trong từng order
        // ✅ FIX: Tính theo product_id + name để phân bổ chính xác discount/VAT
        // Lấy danh sách order_id hợp lệ trước
        $validOrderIds = $this->model
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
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
            ->pluck('id')
            ->toArray();
        
        if (empty($validOrderIds)) {
            $orderTotals = collect();
        } else {
            // Tính tổng giá trị theo từng order (tổng tất cả sản phẩm)
            $orderTotalSums = DB::table('order_product')
                ->select('order_id', DB::raw('SUM(price * qty) as order_total'))
                ->whereIn('order_id', $validOrderIds)
                ->groupBy('order_id')
                ->pluck('order_total', 'order_id')
                ->toArray();
            
            // Tính tổng giá trị theo product_id + name trong từng order
            $productTotalsData = DB::table('order_product')
                ->select(
                    'order_id',
                    'product_id',
                    'name',
                    DB::raw('SUM(price * qty) as product_total')
                )
                ->whereIn('order_id', $validOrderIds)
                ->groupBy('order_id', 'product_id', 'name')
                ->get()
                ->groupBy('order_id')
                ->map(function($items) use ($orderTotalSums) {
                    $orderId = $items->first()->order_id;
                    $orderTotal = (float)($orderTotalSums[$orderId] ?? 0);
                    $productTotals = [];
                    foreach ($items as $item) {
                        // Tạo key duy nhất: product_id + name (giống với groupBy trong productReports)
                        $key = $item->product_id . '|' . $item->name;
                        $productTotals[$key] = (float)($item->product_total ?? 0);
                    }
                    return [
                        'order_total' => $orderTotal,
                        'product_totals' => $productTotals
                    ];
                });
            
            $orderTotals = $productTotalsData;
        }

        // Báo cáo theo sản phẩm
        $productReports = $this->model->select(
                DB::raw("order_product.product_id"),
                DB::raw("IFNULL(product_variants.sku, products.code) as sku"),
                DB::raw("order_product.name as product_name"),
                DB::raw("COUNT(DISTINCT orders.customer_id) as count_customer"),
                DB::raw("COUNT(DISTINCT orders.id) as count_order"),
                DB::raw("SUM(order_product.price * order_product.qty) as sum_revenue"),
                DB::raw("GROUP_CONCAT(DISTINCT orders.id) as order_ids")
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->leftJoin('product_variants', 'product_variants.uuid', '=', 'order_product.uuid')
            ->leftJoin('products', 'products.id', '=', 'order_product.product_id')
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->groupBy('order_product.product_id', 'order_product.name', 'sku')
            ->get();
        
        // ✅ Lấy VAT amount theo order_id để phân bổ cho từng sản phẩm
        $vatAmountsByOrder = $this->model
            ->select('id', 'vat_amount')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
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
            ->pluck('vat_amount', 'id')
            ->toArray();

        // Tính discount và VAT cho từng sản phẩm (phân bổ theo tỷ lệ giá trị sản phẩm trong order)
        $result = $productReports->map(function($product) use ($orderDiscounts, $orderTotals, $vatAmountsByOrder) {
            $totalDiscount = 0;
            $totalVat = 0; // ✅ Tổng VAT được phân bổ cho sản phẩm này
            
            if ($product->order_ids) {
                $orderIds = explode(',', $product->order_ids);
                // ✅ Tạo key duy nhất: product_id + name (giống với key trong orderTotals)
                $productKey = $product->product_id . '|' . $product->product_name;
                
                foreach ($orderIds as $orderId) {
                    $orderId = (int)trim($orderId);
                    if ($orderId > 0 && isset($orderTotals[$orderId])) {
                        $orderData = $orderTotals[$orderId];
                        // ✅ Lấy giá trị chính xác của sản phẩm này (theo product_id + name)
                        $productTotal = $orderData['product_totals'][$productKey] ?? 0;
                        $orderTotal = $orderData['order_total'] ?? 0;
                        
                        // Phân bổ discount
                        if (isset($orderDiscounts[$orderId]) && $orderTotal > 0 && $orderDiscounts[$orderId] > 0) {
                            $discount = $orderDiscounts[$orderId];
                            $ratio = $productTotal / $orderTotal;
                            $totalDiscount += $discount * $ratio;
                        }
                        
                        // ✅ Phân bổ VAT amount (cho đơn hàng cũ có vat_amount > 0)
                        if (isset($vatAmountsByOrder[$orderId]) && $orderTotal > 0 && $vatAmountsByOrder[$orderId] > 0) {
                            $vatAmount = (float)$vatAmountsByOrder[$orderId];
                            $ratio = $productTotal / $orderTotal;
                            $totalVat += $vatAmount * $ratio;
                        }
                    }
                }
            }

            return [
                'sku' => $product->sku ?? '',
                'product_name' => $product->product_name ?? '',
                'count_customer' => (int)$product->count_customer,
                'count_order' => (int)$product->count_order,
                'sum_revenue' => (float)$product->sum_revenue + $totalVat, // ✅ Cộng VAT vào sum_revenue
                'sum_discount' => (float)$totalDiscount
            ];
        });

        return $result->toArray();
    }

    public function getCustomerReportTime($startDate, $endDate){
        // Lấy discount theo customer_type từ orders
        $orderDiscountsByType = $this->model
            ->select('orders.id', 'customers.customer_type', 'orders.promotion')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->get()
            ->groupBy(function($order) {
                return $order->customer_type ?? 'personal';
            })
            ->map(function($orders) {
                return $orders->sum(function($order) {
                    $promotion = is_string($order->promotion) ? json_decode($order->promotion, true) : $order->promotion;
                    return (float)($promotion['discount'] ?? 0);
                });
            });

        // Doanh thu từ orders theo customer_type
        $orderReports = $this->model->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("COUNT(DISTINCT orders.customer_id) as count_customer"),
                DB::raw("COUNT(DISTINCT orders.id) as count_order"),
                DB::raw("SUM(order_product.price * order_product.qty) as sum_revenue")
            )
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->groupBy('customers.customer_type')
            ->get();
        
        // Lấy danh sách khách hàng theo customer_type từ orders
        $orderCustomersList = $this->model->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("GROUP_CONCAT(DISTINCT CONCAT(customers.name, ' (', customers.code, ')') ORDER BY customers.name SEPARATOR ', ') as customers_list")
            )
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->groupBy('customers.customer_type')
            ->pluck('customers_list', 'customer_type')
            ->toArray();
        
        // ✅ Tính VAT amount theo customer_type và cộng vào sum_revenue
        $vatAmountsByType = $this->model
            ->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("SUM(orders.vat_amount) as total_vat")
            )
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->groupBy('customers.customer_type')
            ->pluck('total_vat', 'customer_type')
            ->toArray();
        
        $orderReports = $orderReports->map(function($report) use ($orderDiscountsByType, $vatAmountsByType, $orderCustomersList) {
                $customerType = $report->customer_type ?? 'personal';
                $report->sum_discount = $orderDiscountsByType[$customerType] ?? 0;
                // ✅ Cộng VAT amount vào sum_revenue (cho đơn hàng cũ có vat_amount > 0)
                $vatAmount = (float)($vatAmountsByType[$customerType] ?? 0);
                $report->sum_revenue = (float)$report->sum_revenue + $vatAmount;
                // Thêm danh sách khách hàng
                $report->customers_list = $orderCustomersList[$customerType] ?? '';
                return $report;
            })
            ->keyBy('customer_type')
            ->toArray();

        // Hoạt động booking theo customer_type (nguồn booking_slots thay vì token_transactions)
        $bookingSlots = DB::table('booking_slots as bs')
            ->select(
                'bs.id',
                'bs.booking_group',
                'bs.name',
                'bs.email',
                'bs.phone',
                'bs.created_at',
                DB::raw('COALESCE(d.price, 0) as device_price')
            )
            ->leftJoin('devices as d', 'd.id', '=', 'bs.device_id')
            ->where('bs.status', '=', 'paid')
            ->whereNull('bs.deleted_at')
            ->whereDate('bs.created_at', '>=', $startDate)
            ->whereDate('bs.created_at', '<=', $endDate)
            ->get();

        $bookingReports = [];
        if ($bookingSlots->isNotEmpty()) {
            $groupedBookingSlots = $bookingSlots->groupBy(function ($slot) {
                return !empty($slot->booking_group) ? (string)$slot->booking_group : ('individual_' . $slot->id);
            });

            $bookingGroups = $groupedBookingSlots->map(function ($group) {
                return $group->first()->booking_group;
            })->filter()->unique()->values()->all();

            $chemicalTotals = empty($bookingGroups) ? [] : DB::table('booking_chemical_supply')
                ->select('booking_group', DB::raw('SUM(price_at_booking * quantity) as chemical_total'))
                ->whereIn('booking_group', $bookingGroups)
                ->groupBy('booking_group')
                ->pluck('chemical_total', 'booking_group')
                ->toArray();

            $emails = $bookingSlots->pluck('email')->filter()->unique()->values()->all();
            $phones = $bookingSlots->pluck('phone')->filter()->unique()->values()->all();

            $customers = DB::table('customers')
                ->select(
                    'id',
                    'code',
                    'name',
                    'email',
                    'phone',
                    DB::raw("COALESCE(customer_type, 'personal') as customer_type")
                )
                ->whereNull('deleted_at')
                ->where(function ($query) use ($emails, $phones) {
                    if (!empty($emails)) {
                        $query->orWhereIn('email', $emails);
                    }
                    if (!empty($phones)) {
                        $query->orWhereIn('phone', $phones);
                    }
                })
                ->get();

            $customersByEmail = $customers->keyBy('email');
            $customersByPhone = $customers->keyBy('phone');
            $aggregatedBookings = [];

            foreach ($groupedBookingSlots as $group) {
                $first = $group->first();
                $matchedCustomer = null;
                if (!empty($first->email) && isset($customersByEmail[$first->email])) {
                    $matchedCustomer = $customersByEmail[$first->email];
                } elseif (!empty($first->phone) && isset($customersByPhone[$first->phone])) {
                    $matchedCustomer = $customersByPhone[$first->phone];
                }

                $customerType = $matchedCustomer->customer_type ?? 'personal';
                $customerName = $matchedCustomer->name ?? ($first->name ?? 'Khach le');
                $customerCode = $matchedCustomer->code ?? '';
                $customerLabel = $customerCode ? ($customerName . ' (' . $customerCode . ')') : $customerName;
                $customerKey = $matchedCustomer
                    ? ('id_' . $matchedCustomer->id)
                    : (!empty($first->email) ? ('email_' . $first->email) : ('slot_' . $first->id));

                $bookingGroupId = $first->booking_group;
                $chemicalRevenue = !empty($bookingGroupId) ? (float)($chemicalTotals[$bookingGroupId] ?? 0) : 0.0;
                $deviceRevenue = (float)$group->sum(function ($slot) {
                    return (float)($slot->device_price ?? 0);
                });
                $groupRevenue = $deviceRevenue + $chemicalRevenue;

                if (!isset($aggregatedBookings[$customerType])) {
                    $aggregatedBookings[$customerType] = [
                        'customer_type' => $customerType,
                        'count_order' => 0,
                        'sum_revenue' => 0.0,
                        'sum_discount' => 0.0,
                        'customers_list' => [],
                        'customer_keys' => [],
                    ];
                }

                $aggregatedBookings[$customerType]['count_order']++;
                $aggregatedBookings[$customerType]['sum_revenue'] += $groupRevenue;
                $aggregatedBookings[$customerType]['customers_list'][$customerLabel] = true;
                $aggregatedBookings[$customerType]['customer_keys'][$customerKey] = true;
            }

            foreach ($aggregatedBookings as $type => $row) {
                $bookingReports[$type] = (object)[
                    'customer_type' => $type,
                    'count_customer' => count($row['customer_keys']),
                    'count_order' => (int)$row['count_order'],
                    'sum_revenue' => (float)$row['sum_revenue'],
                    'sum_discount' => 0.0,
                    'customers_list' => implode(', ', array_keys($row['customers_list'])),
                ];
            }
        }

        // Doanh thu từ nạp VNĐ theo customer_type
        $depositReports = DB::table('token_transactions')
            ->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("COUNT(DISTINCT token_transactions.customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(token_transactions.amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->join('customers', 'customers.id', '=', 'token_transactions.customer_id')
            ->where('token_transactions.type', '=', 'deposit')
            ->where('token_transactions.status', '=', 'completed')
            ->whereNull('token_transactions.deleted_at')
            ->whereDate('token_transactions.created_at', '>=', $startDate)
            ->whereDate('token_transactions.created_at', '<=', $endDate)
            ->groupBy('customers.customer_type')
            ->get()->keyBy('customer_type')->toArray();

        // Doanh thu từ nạp quỹ tích lũy theo customer_type
        $accumulatedFundReports = DB::table('accumulated_fund_transactions')
            ->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("COUNT(DISTINCT accumulated_fund_transactions.customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(accumulated_fund_transactions.amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->join('customers', 'customers.id', '=', 'accumulated_fund_transactions.customer_id')
            ->where('accumulated_fund_transactions.type', '=', 'deposit')
            ->where('accumulated_fund_transactions.status', '=', 'completed')
            ->whereNull('accumulated_fund_transactions.deleted_at')
            ->whereDate('accumulated_fund_transactions.created_at', '>=', $startDate)
            ->whereDate('accumulated_fund_transactions.created_at', '<=', $endDate)
            ->groupBy('customers.customer_type')
            ->get()->keyBy('customer_type')->toArray();

        // Doanh thu từ tài khoản khuyến mãi theo customer_type
        $promotionalAccountReports = DB::table('promotional_account_transactions')
            ->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("COUNT(DISTINCT promotional_account_transactions.customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(promotional_account_transactions.amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->join('customers', 'customers.id', '=', 'promotional_account_transactions.customer_id')
            ->whereIn('promotional_account_transactions.type', ['bonus', 'admin_add'])
            ->where('promotional_account_transactions.status', '=', 'completed')
            ->whereNull('promotional_account_transactions.deleted_at')
            ->whereDate('promotional_account_transactions.created_at', '>=', $startDate)
            ->whereDate('promotional_account_transactions.created_at', '<=', $endDate)
            ->groupBy('customers.customer_type')
            ->get()->keyBy('customer_type')->toArray();

        // Doanh thu từ bonus token theo customer_type
        $tokenBonusReports = DB::table('token_transactions')
            ->select(
                DB::raw("COALESCE(customers.customer_type, 'personal') as customer_type"),
                DB::raw("COUNT(DISTINCT token_transactions.customer_id) as count_customer"),
                DB::raw("0 as count_order"),
                DB::raw("SUM(token_transactions.amount) as sum_revenue"),
                DB::raw("0 as sum_discount")
            )
            ->join('customers', 'customers.id', '=', 'token_transactions.customer_id')
            ->where('token_transactions.type', '=', 'bonus')
            ->where('token_transactions.status', '=', 'completed')
            ->whereNull('token_transactions.deleted_at')
            ->whereDate('token_transactions.created_at', '>=', $startDate)
            ->whereDate('token_transactions.created_at', '<=', $endDate)
            ->groupBy('customers.customer_type')
            ->get()->keyBy('customer_type')->toArray();

        // Tách riêng orders và bookings theo customer_type
        $customerTypes = ['personal', 'company', 'research_institute', 'university'];

        $orderReportsList = [];
        $bookingReportsList = [];
        $otherReports = [];

        foreach ($customerTypes as $type) {
            // Convert array to object if needed, hoặc sử dụng giá trị mặc định
            $orderData = isset($orderReports[$type]) ? (object)$orderReports[$type] : (object)['customer_type' => $type, 'count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0, 'customers_list' => ''];
            $bookingData = isset($bookingReports[$type]) ? (object)$bookingReports[$type] : (object)['customer_type' => $type, 'count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0, 'customers_list' => ''];
            $depositData = isset($depositReports[$type]) ? (object)$depositReports[$type] : (object)['customer_type' => $type, 'count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $accumulatedFundData = isset($accumulatedFundReports[$type]) ? (object)$accumulatedFundReports[$type] : (object)['customer_type' => $type, 'count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $tokenBonusData = isset($tokenBonusReports[$type]) ? (object)$tokenBonusReports[$type] : (object)['customer_type' => $type, 'count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];
            $promotionalAccountData = isset($promotionalAccountReports[$type]) ? (object)$promotionalAccountReports[$type] : (object)['customer_type' => $type, 'count_customer' => 0, 'count_order' => 0, 'sum_revenue' => 0, 'sum_discount' => 0];

            // Tên loại khách hàng
            $customerTypeName = match($type) {
                'personal' => 'Cá nhân',
                'company' => 'Công ty',
                'research_institute' => 'Viện nghiên cứu',
                'university' => 'Trường đại học',
                default => $type
            };

            // Orders riêng
            if ((float)($orderData->sum_revenue ?? 0) > 0 || (float)($orderData->sum_discount ?? 0) > 0) {
                $orderReportsList[] = [
                    'source_name' => $customerTypeName,
                    'customer_type' => $type,
                    'count_customer' => (int)($orderData->count_customer ?? 0),
                    'count_order' => (int)($orderData->count_order ?? 0),
                    'sum_revenue' => (float)($orderData->sum_revenue ?? 0),
                    'sum_discount' => (float)($orderData->sum_discount ?? 0),
                    'customers_list' => $orderData->customers_list ?? '',
                    'type' => 'orders'
                ];
            }

            // Bookings riêng
            if ((float)($bookingData->sum_revenue ?? 0) > 0 || (int)($bookingData->count_order ?? 0) > 0) {
                $bookingReportsList[] = [
                    'source_name' => $customerTypeName,
                    'customer_type' => $type,
                    'count_customer' => (int)($bookingData->count_customer ?? 0),
                    'count_order' => (int)($bookingData->count_order ?? 0),
                    'sum_revenue' => (float)($bookingData->sum_revenue ?? 0),
                    'sum_discount' => (float)($bookingData->sum_discount ?? 0),
                    'customers_list' => $bookingData->customers_list ?? '',
                    'type' => 'bookings'
                ];
            }

            // Các nguồn khác
            $otherRevenue = (float)($depositData->sum_revenue ?? 0) + (float)($accumulatedFundData->sum_revenue ?? 0) + (float)($tokenBonusData->sum_revenue ?? 0) + (float)($promotionalAccountData->sum_revenue ?? 0);
            if ($otherRevenue > 0) {
                $otherReports[] = [
                    'source_name' => $customerTypeName,
                    'customer_type' => $type,
                    'count_customer' => (int)($depositData->count_customer ?? 0) + (int)($accumulatedFundData->count_customer ?? 0) + (int)($tokenBonusData->count_customer ?? 0) + (int)($promotionalAccountData->count_customer ?? 0),
                    'count_order' => (int)($depositData->count_order ?? 0) + (int)($accumulatedFundData->count_order ?? 0) + (int)($tokenBonusData->count_order ?? 0) + (int)($promotionalAccountData->count_order ?? 0),
                    'sum_revenue' => $otherRevenue,
                    'sum_discount' => 0,
                    'type' => 'other'
                ];
            }
        }

        // Sắp xếp theo doanh thu giảm dần
        usort($orderReportsList, function($a, $b) {
            return ($b['sum_revenue'] - $b['sum_discount']) <=> ($a['sum_revenue'] - $a['sum_discount']);
        });
        usort($bookingReportsList, function($a, $b) {
            return ($b['sum_revenue'] - $b['sum_discount']) <=> ($a['sum_revenue'] - $a['sum_discount']);
        });
        usort($otherReports, function($a, $b) {
            return ($b['sum_revenue'] - $b['sum_discount']) <=> ($a['sum_revenue'] - $a['sum_discount']);
        });

        return [
            'orders' => $orderReportsList,
            'bookings' => $bookingReportsList,
            'other' => $otherReports
        ];
    }
    
    public function getTotalRevenueReportTime($startDate, $endDate){
        // Doanh thu từ orders (chỉ tính các đơn hàng có customer để đảm bảo nhất quán với getCustomerReportTime)
        $orderRevenue = $this->model->select(
                DB::raw("SUM(order_product.price * order_product.qty) as sum_revenue")
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->join('customers', 'customers.id', '=', 'orders.customer_id') // ✅ Thêm join với customers để đảm bảo nhất quán
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->first();
        
        // ✅ Cộng VAT amount vào sum_revenue (cho đơn hàng cũ có vat_amount > 0)
        // Chỉ tính VAT cho các đơn hàng có customer để đảm bảo nhất quán
        $totalVat = $this->model
            ->join('customers', 'customers.id', '=', 'orders.customer_id') // ✅ Thêm join với customers để đảm bảo nhất quán
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->sum('orders.vat_amount');
        
        if ($orderRevenue) {
            $orderRevenue->sum_revenue = (float)($orderRevenue->sum_revenue ?? 0) + (float)$totalVat;
        }

        // Discount từ orders (chỉ tính các đơn hàng có customer để đảm bảo nhất quán)
        $orderDiscount = $this->model
            ->join('customers', 'customers.id', '=', 'orders.customer_id') // ✅ Thêm join với customers để đảm bảo nhất quán
            ->whereDate('orders.created_at', '>=', $startDate)
            ->whereDate('orders.created_at', '<=', $endDate)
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
            ->get()
            ->sum(function($order) {
                $promotion = is_string($order->promotion) ? json_decode($order->promotion, true) : $order->promotion;
                return (float)($promotion['discount'] ?? 0);
            });

        // Doanh thu từ các nguồn khác
        $bookingRevenue = $this->getBookingRevenue($startDate, $endDate);
        $depositRevenue = $this->getDepositRevenue($startDate, $endDate);
        $accumulatedFundRevenue = $this->getAccumulatedFundRevenue($startDate, $endDate);
        $tokenBonusRevenue = $this->getTokenBonusRevenue($startDate, $endDate);
        $promotionalAccountRevenue = $this->getPromotionalAccountRevenue($startDate, $endDate);

        $totalRevenue = (float)($orderRevenue->sum_revenue ?? 0) + $bookingRevenue + $depositRevenue + $accumulatedFundRevenue + $tokenBonusRevenue + $promotionalAccountRevenue;
        $totalDiscount = $orderDiscount;

        return [[
            'sum_revenue' => $totalRevenue,
            'sum_discount' => $totalDiscount
        ]];
    }

    /**
     * Lấy báo cáo doanh thu TK nội bộ
     */
    public function getInternalRevenueReport($startDate, $endDate){
        // Điều kiện lọc cho đơn hàng nội bộ
        $internalCondition = function($query) {
            $query->where('orders.payment', '=', 'internal')
                  ->orWhere('orders.method', '=', 'internal');
        };

        // Doanh thu từ orders với payment = 'internal' hoặc method = 'internal'
        $orderRevenue = $this->model->select(
                DB::raw("SUM(order_product.price * order_product.qty) as sum_revenue")
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where($internalCondition)
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->first();
        
        // Cộng VAT amount vào sum_revenue
        $totalVat = $this->model
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where($internalCondition)
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->sum('orders.vat_amount');
        
        // Tính tổng doanh thu (sản phẩm + VAT)
        $sumRevenue = 0;
        if ($orderRevenue && $orderRevenue->sum_revenue !== null) {
            $sumRevenue = (float)$orderRevenue->sum_revenue + (float)$totalVat;
        } else {
            $sumRevenue = (float)$totalVat;
        }

        // Discount từ orders
        $orderDiscount = $this->model
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where($internalCondition)
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->get()
            ->sum(function($order) {
                $promotion = is_string($order->promotion) ? json_decode($order->promotion, true) : $order->promotion;
                return (float)($promotion['discount'] ?? 0);
            });

        // Thống kê chi tiết
        $orderStats = $this->model->select(
                DB::raw("COUNT(DISTINCT orders.customer_id) as count_customer"),
                DB::raw("COUNT(DISTINCT orders.id) as count_order"),
                DB::raw("SUM(order_product.price * order_product.qty) as sum_revenue")
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where($internalCondition)
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->first();

        // Lấy danh sách khách hàng
        $customersList = $this->model->select(
                DB::raw("GROUP_CONCAT(DISTINCT CONCAT(COALESCE(customers.name, 'Khách hàng không xác định'), ' (', COALESCE(customers.code, 'N/A'), ')') ORDER BY customers.name SEPARATOR ', ') as customers_list")
            )
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where($internalCondition)
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNull('orders.deleted_at')
            ->value('customers_list');

        // Cộng VAT vào thống kê chi tiết
        $totalVatForStats = (float)$totalVat;
        if ($orderStats && $orderStats->sum_revenue !== null) {
            $orderStats->sum_revenue = (float)$orderStats->sum_revenue + $totalVatForStats;
        }

        return [
            'sum_revenue' => $sumRevenue,
            'sum_discount' => (float)$orderDiscount,
            'count_customer' => (int)($orderStats->count_customer ?? 0),
            'count_order' => (int)($orderStats->count_order ?? 0),
            'customers_list' => $customersList ?? ''
        ];
    }

    public function newOrder($startDate, $endDate){
        return $this->model
        ->whereDate('orders.created_at', '>=', $startDate)
        ->whereDate('orders.created_at', '<=', $endDate)
        ->with('customer')
        ->orderBy('orders.created_at', 'desc')
        ->get();
    }

    /**
     * Lấy danh sách khách hàng chi tiết theo loại và thời gian
     */
    public function getCustomerDetailByType($customerType, $startDate, $endDate, $perPage = 20)
    {
        // Subquery để tính tổng đơn hàng và doanh thu từ orders
        $orderStats = DB::table('orders')
            ->select(
                'customer_id',
                DB::raw('COUNT(DISTINCT orders.id) as total_orders'),
                DB::raw('SUM(order_product.price * order_product.qty) as order_revenue')
            )
            ->join('order_product', 'order_product.order_id', '=', 'orders.id')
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
            ->whereNull('orders.deleted_at')
            ->groupBy('customer_id');

        // Subquery để tính doanh thu từ booking
        // Đồng bộ với toàn bộ báo cáo booking:
        // - token_transactions.type = payment
        // - status = completed
        // - booking_group phải có giá trị
        $bookingStats = DB::table('token_transactions')
            ->select(
                'customer_id',
                DB::raw('COUNT(DISTINCT booking_group) as booking_count'),
                DB::raw('SUM(amount) as booking_revenue')
            )
            ->where('type', 'payment')
            ->where('status', 'completed')
            ->whereNotNull('booking_group')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('customer_id');

        // Query chính
        $query = DB::table('customers')
            ->select(
                'customers.id',
                'customers.code',
                'customers.name',
                'customers.email',
                'customers.phone',
                'customers.vat_company',
                'customers.customer_type',
                DB::raw('COALESCE(order_stats.total_orders, 0) + COALESCE(booking_stats.booking_count, 0) as total_orders'),
                DB::raw('COALESCE(order_stats.order_revenue, 0) + COALESCE(booking_stats.booking_revenue, 0) as total_revenue')
            )
            ->leftJoinSub($orderStats, 'order_stats', function ($join) {
                $join->on('customers.id', '=', 'order_stats.customer_id');
            })
            ->leftJoinSub($bookingStats, 'booking_stats', function ($join) {
                $join->on('customers.id', '=', 'booking_stats.customer_id');
            })
            ->where('customers.customer_type', $customerType)
            ->whereRaw('(COALESCE(order_stats.total_orders, 0) + COALESCE(booking_stats.booking_count, 0)) > 0')
            ->orderBy('total_revenue', 'DESC');

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Lấy báo cáo công nợ khách hàng với tìm kiếm
     * @param string|null $startDate Ngày bắt đầu (Y-m-d H:i:s)
     * @param string|null $endDate Ngày kết thúc (Y-m-d H:i:s)
     * @param string|null $search Từ khóa tìm kiếm (tên, công ty, ID, email, phone)
     * @param int $perPage Số lượng mỗi trang
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getDebtReport($startDate = null, $endDate = null, $search = null, $perPage = 20)
    {
        // Lấy tất cả orders có công nợ kèm tổng giá trị sản phẩm từ order_product
        // Loại trừ đơn hàng nội bộ (payment = 'internal' hoặc method = 'internal')
        $ordersQuery = DB::table('orders')
            ->leftJoin('order_product', 'order_product.order_id', '=', 'orders.id')
            ->select(
                'orders.id',
                'orders.customer_id',
                'orders.vat_amount',
                'orders.shipping',
                'orders.notes',
                'orders.payment',
                'orders.method',
                'orders.created_at',
                DB::raw('COALESCE(SUM(order_product.price * order_product.qty), 0) as product_total')
            )
            ->whereNull('orders.deleted_at')
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNotNull('orders.customer_id')
            ->whereNot(function($query) {
                $query->where('orders.payment', '=', 'internal')
                      ->orWhere('orders.method', '=', 'internal');
            })
            ->groupBy('orders.id', 'orders.customer_id', 'orders.vat_amount', 'orders.shipping', 'orders.notes', 'orders.payment', 'orders.method', 'orders.created_at');

        // Áp dụng filter ngày tháng nếu có
        if ($startDate) {
            $ordersQuery->whereDate('orders.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $ordersQuery->whereDate('orders.created_at', '<=', $endDate);
        }

        $orders = $ordersQuery->get();

        // Tính công nợ cho từng khách hàng
        $customerDebts = [];
        foreach ($orders as $order) {
            $customerId = $order->customer_id;
            
            // ✅ Tính tổng phải trả từ order_product để khớp với báo cáo doanh thu:
            // - Doanh thu tính: SUM(order_product.price * order_product.qty) + SUM(vat_amount)
            // - Vậy totalPayable = product_total + vatAmount + shippingFee
            // Điều này đảm bảo tính nhất quán với báo cáo doanh thu
            $productTotal = (float)($order->product_total ?? 0);
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            $totalPayable = max($productTotal + $vatAmount + $shippingFee, 0);

            // Tính đã thanh toán
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            $paidAmount = 0;
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
            }

            // Tính công nợ
            $outstandingDebt = max($totalPayable - $paidAmount, 0);

            // Chỉ tính các đơn hàng có công nợ > 0
            if ($outstandingDebt > 0) {
                if (!isset($customerDebts[$customerId])) {
                    $customerDebts[$customerId] = [
                        'customer_id' => $customerId,
                        'total_orders' => 0,
                        'total_payable' => 0,
                        'total_paid' => 0,
                        'total_shipping' => 0,
                        'outstanding_debt' => 0
                    ];
                }
                $customerDebts[$customerId]['total_orders']++;
                $customerDebts[$customerId]['total_payable'] += $totalPayable;
                $customerDebts[$customerId]['total_paid'] += $paidAmount;
                $customerDebts[$customerId]['total_shipping'] += $shippingFee;
                $customerDebts[$customerId]['outstanding_debt'] += $outstandingDebt;
            }
        }

        // Lấy thông tin khách hàng
        $customerIds = array_keys($customerDebts);
        if (empty($customerIds)) {
            return new \Illuminate\Pagination\LengthAwarePaginator(
                collect([]),
                0,
                $perPage,
                1,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        }

        $customersQuery = DB::table('customers')
            ->select(
                'customers.id',
                'customers.code',
                'customers.name',
                'customers.email',
                'customers.phone',
                'customers.vat_company as company',
                'customers.customer_type'
            )
            ->whereIn('customers.id', $customerIds)
            ->whereNull('customers.deleted_at');

        // Tìm kiếm (gần đúng)
        if ($search) {
            $searchTerm = '%' . $search . '%';
            $customersQuery->where(function($q) use ($searchTerm, $search) {
                $q->where('customers.name', 'LIKE', $searchTerm)
                  ->orWhere('customers.vat_company', 'LIKE', $searchTerm)
                  ->orWhere('customers.email', 'LIKE', $searchTerm)
                  ->orWhere('customers.phone', 'LIKE', $searchTerm)
                  ->orWhere('customers.code', 'LIKE', $searchTerm);
                
                // Tìm kiếm theo ID nếu là số
                if (is_numeric($search)) {
                    $q->orWhere('customers.id', '=', (int)$search);
                }
            });
        }

        $customers = $customersQuery->get();

        // Kết hợp thông tin khách hàng với công nợ
        $results = $customers->map(function($customer) use ($customerDebts) {
            $debt = $customerDebts[$customer->id] ?? null;
            if (!$debt) {
                return null;
            }
            
            return (object) array_merge((array) $customer, [
                'total_orders' => $debt['total_orders'],
                'total_payable' => round($debt['total_payable']),
                'total_paid' => round($debt['total_paid']),
                'total_shipping' => round($debt['total_shipping'] ?? 0),
                'outstanding_debt' => round($debt['outstanding_debt'])
            ]);
        })->filter()->values();

        // Sắp xếp theo công nợ giảm dần
        $results = $results->sortByDesc('outstanding_debt')->values();

        // Phân trang thủ công
        $currentPage = (int)request()->get('page', 1);
        $offset = ($currentPage - 1) * $perPage;
        $items = $results->slice($offset, $perPage);
        $total = $results->count();

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        
        return $paginator;
    }

    /**
     * Lấy danh sách đơn hàng có công nợ của một khách hàng kèm chi tiết sản phẩm
     * @param int $customerId ID khách hàng
     * @param string|null $startDate Ngày bắt đầu
     * @param string|null $endDate Ngày kết thúc
     * @return \Illuminate\Support\Collection
     */
    public function getCustomerDebtOrders($customerId, $startDate = null, $endDate = null)
    {
        // Loại trừ đơn hàng nội bộ (payment = 'internal' hoặc method = 'internal')
        $ordersQuery = DB::table('orders')
            ->select(
                'orders.id',
                'orders.code',
                'orders.cart',
                'orders.vat_amount',
                'orders.shipping',
                'orders.notes',
                'orders.payment',
                'orders.method',
                'orders.confirm',
                'orders.created_at',
                'orders.po_code',
                'orders.po_codes',
                'orders.invoice_number'
            )
            ->where('orders.customer_id', $customerId)
            ->whereNull('orders.deleted_at')
            ->where('orders.confirm', '!=', 'cancle')
            ->whereNot(function($query) {
                $query->where('orders.payment', '=', 'internal')
                      ->orWhere('orders.method', '=', 'internal');
            });

        // Áp dụng filter ngày tháng nếu có
        if ($startDate) {
            $ordersQuery->whereDate('orders.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $ordersQuery->whereDate('orders.created_at', '<=', $endDate);
        }

        $orders = $ordersQuery->orderBy('orders.created_at', 'asc')->get();

        // Tính công nợ cho từng đơn hàng và lấy chi tiết sản phẩm
        $ordersWithDebt = $orders->map(function($order) {
            // ✅ Tính tổng phải trả từ order_product để khớp với báo cáo doanh thu:
            // - Doanh thu tính: SUM(order_product.price * order_product.qty) + SUM(vat_amount)
            // - Vậy totalPayable = product_total + vatAmount + shippingFee
            // Điều này đảm bảo tính nhất quán với báo cáo doanh thu
            $productTotal = DB::table('order_product')
                ->where('order_id', $order->id)
                ->sum(DB::raw('price * qty'));
            $productTotal = (float)$productTotal;
            $vatAmount = (float)($order->vat_amount ?? 0);
            $shippingFee = (float)($order->shipping ?? 0);
            $totalPayable = max($productTotal + $vatAmount + $shippingFee, 0);

            // Tính đã thanh toán
            $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
            $paidAmount = 0;
            if (is_array($notes)) {
                $payments = collect($notes)->where('type', 'payment')->values();
                $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
            }

            // Tính công nợ
            $outstandingDebt = max($totalPayable - $paidAmount, 0);

            // Chỉ trả về đơn hàng có công nợ > 0
            if ($outstandingDebt > 0) {
                // Lấy chi tiết sản phẩm
                $products = DB::table('order_product')
                    ->where('order_id', $order->id)
                    ->select('id', 'name', 'qty', 'price', 'option', 'product_id')
                    ->get()
                    ->map(function($product) use ($order) {
                        $option = is_string($product->option) ? json_decode($product->option, true) : ($product->option ?? []);
                        $productType = $option['product_type'] ?? '';
                        
                        // Lấy PO code
                        $poCode = '';
                        if ($order->po_codes && is_array($order->po_codes)) {
                            // Tìm PO code theo product_type hoặc index
                            foreach ($order->po_codes as $po) {
                                if (isset($po['product_type']) && $po['product_type'] === $productType) {
                                    $poCode = $po['po_code'] ?? '';
                                    break;
                                }
                            }
                            // Nếu không tìm thấy, lấy PO đầu tiên
                            if (empty($poCode) && !empty($order->po_codes[0])) {
                                $poCode = $order->po_codes[0]['po_code'] ?? '';
                            }
                        } elseif ($order->po_code) {
                            $poCode = $order->po_code;
                        }
                        
                        // ✅ Lấy tên nhóm sản phẩm từ product_catalogue_id
                        $description = '';
                        $productCatalogueId = $option['product_catalogue_id'] ?? null;
                        
                        // Nếu không có trong option, lấy từ bảng products
                        if (!$productCatalogueId && $product->product_id) {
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
                                ->where('product_catalogue_language.language_id', 1) // Vietnamese
                                ->select('product_catalogue_language.name')
                                ->first();
                            
                            if ($productCatalogue && !empty($productCatalogue->name)) {
                                $description = $productCatalogue->name;
                            }
                        }
                        
                        // Fallback: Nếu không có nhóm sản phẩm, sử dụng description cũ
                        if (empty($description)) {
                            $description = $this->getProductDescription($productType, $option, $product->name);
                        }
                        
                        return (object) [
                            'name' => $product->name,
                            'qty' => $product->qty,
                            'price' => $product->price,
                            'total' => $product->price * $product->qty,
                            'product_type' => $productType,
                            'po_code' => $poCode,
                            'description' => $description,
                            'product_id' => $product->product_id ?? null
                        ];
                    });

                return (object) [
                    'id' => $order->id,
                    'code' => $order->code,
                    'created_at' => $order->created_at,
                    'total_payable' => round($totalPayable),
                    'total_paid' => round($paidAmount),
                    'outstanding_debt' => round($outstandingDebt),
                    'payment' => $order->payment,
                    'confirm' => $order->confirm,
                    'shipping' => round($shippingFee),
                    'notes' => $notes,
                    'invoice_number' => $order->invoice_number ?? '',
                    'products' => $products
                ];
            }
            return null;
        })->filter()->values();

        return $ordersWithDebt;
    }

    /**
     * Lấy mô tả sản phẩm từ product_type và option
     */
    private function getProductDescription($productType, $option, $productName = '')
    {
        $descriptions = [
            'OLI' => 'Oligo',
            'IST' => 'Thiết bị',
            'BIO' => 'Hóa chất PCR',
            'SER' => 'Dịch vụ'
        ];
        
        $baseDesc = $descriptions[$productType] ?? $productType;
        
        // Thêm thông tin chi tiết từ option nếu có
        if (isset($option['description'])) {
            return $option['description'];
        }
        
        // Kiểm tra tên sản phẩm
        $name = strtolower($productName);
        if (strpos($name, 'sanger') !== false) {
            return 'GTT Sanger';
        } elseif (strpos($name, 'dịch vụ') !== false || strpos($name, 'service') !== false) {
            if (strpos($name, 'tách') !== false || strpos($name, 'chiết') !== false) {
                return 'Tách chiết';
            }
            return 'Dịch vụ khác';
        } elseif (strpos($name, 'probe') !== false) {
            return 'FAM-BHQ1';
        } elseif (strpos($name, 'plate') !== false || strpos($name, 'genomic') !== false) {
            return 'Genomic Oligoᴳᴬ Plate';
        } elseif (strpos($name, 'normal') !== false && strpos($name, 'oligo') !== false) {
            return 'Oligo';
        }
        
        return $baseDesc;
    }

    /**
     * Override: Orders dùng virtual column distribution_id_virtual thay vì distribution_id trực tiếp.
     */
    protected function filterByDistributionIds($query, array $ids, bool $includeNull): void
    {
        if (Schema::hasColumn('orders', 'distribution_id_virtual')) {
            if ($includeNull) {
                $query->where(function ($q) use ($ids) {
                    $q->whereIn('distribution_id_virtual', $ids)
                      ->orWhereNull('distribution_id_virtual');
                });
            } else {
                $query->whereIn('distribution_id_virtual', $ids);
            }
        } else {
            // Fallback: JSON_EXTRACT khi chưa có virtual column
            if ($includeNull) {
                $query->where(function ($q) use ($ids) {
                    foreach ($ids as $id) {
                        $q->orWhereRaw('JSON_EXTRACT(notes, "$.distribution_id") = ?', [$id]);
                    }
                    $q->orWhereRaw('JSON_EXTRACT(notes, "$.distribution_id") IS NULL');
                });
            } else {
                $query->where(function ($q) use ($ids) {
                    foreach ($ids as $id) {
                        $q->orWhereRaw('JSON_EXTRACT(notes, "$.distribution_id") = ?', [$id]);
                    }
                });
            }
        }
    }

}
