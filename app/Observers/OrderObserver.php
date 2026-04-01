<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\Production;
use App\Models\OligoSequence;
use App\Models\Distribution;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\ProductionNotificationMail;
use App\Services\AccumulatedFundService;
use App\Services\PromotionalAccountService;

class OrderObserver
{
    protected $accumulatedFundService;
    protected $promotionalAccountService;

    /** Cached distributions collection for the current createProductionRecords() call. */
    private $cachedDistributions = null;

    /** Cached result of Schema::hasColumn('productions','order_product_id'). */
    private static $hasOrderProductIdColumn = null;

    public function __construct()
    {
        $this->accumulatedFundService = app(AccumulatedFundService::class);
        $this->promotionalAccountService = app(PromotionalAccountService::class);
    }

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        Log::info('Order created, checking production creation conditions', [
            'order_id' => $order->id, 
            'order_code' => $order->code,
            'customer_id' => $order->customer_id,
            'method' => $order->method
        ]);
        
        // Không tạo production records ngay lập tức
        // Sẽ được xử lý trong CartService sau khi products được thêm
    }
    
    /**
     * Handle the Order "updated" event.
     * This is called when payment status changes
     */
    public function updated(Order $order): void
    {
        // Log khi phương thức thanh toán thay đổi
        if ($order->isDirty('method')) {
            Log::info('Order payment method changed', [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'customer_id' => $order->customer_id,
                'old_method' => $order->getOriginal('method'),
                'new_method' => $order->method,
                'payment' => $order->payment,
                'debt_payment_deadline' => $order->debt_payment_deadline
            ]);
        }

        // Chỉ xử lý khi payment status, confirm hoặc delivery thay đổi
        if ($order->isDirty('payment') || $order->isDirty('confirm') || $order->isDirty('delivery') || $order->isDirty('tracking_code')) {
            Log::info('Order status updated', [
                'order_id' => $order->id,
                'payment' => $order->payment,
                'confirm' => $order->confirm,
                'delivery' => $order->delivery,
                'tracking_code' => $order->tracking_code
            ]);
            
            // ✅ XỬ LÝ HOÀN TIỀN TRƯỚC (nếu order bị hủy)
            // Đảm bảo hoàn tiền được xử lý ngay cả khi không có productions
            if ($order->isDirty('confirm') && $order->confirm === 'cancle') {
                $this->processRefundIfNeeded($order);
            }
            
            // Kiểm tra xem có nên tạo production record không (nếu bị thiếu)
            if ($this->shouldCreateProductionRecord($order) && !$this->hasProductionRecords($order)) {
                Log::info('Creating missing production records after order update', [
                    'order_id' => $order->id
                ]);
                $this->createProductionRecords($order);
            }
            
            // Đồng bộ trạng thái production khi order thay đổi
            $this->syncProductionStatus($order);
            
            // Đồng bộ trạng thái giao hàng
            if ($order->isDirty('delivery') || $order->isDirty('tracking_code')) {
                $this->syncDeliveryStatus($order);
            }
        }
    }
    
    
    /**
     * Đồng bộ trạng thái production khi order thay đổi
     * Quy định: QL đơn hàng = QL sản xuất
     * - Mới đặt = Chưa xử lý (pending)
     * - Đang xử lý = Đang xử lý (processing) 
     * - Đã hoàn thành = Đã hoàn thành (completed)
     * - Đang giao hàng = Đang giao hàng (shipping)
     */
    private function syncProductionStatus(Order $order): void
    {
        $productions = $order->productions;
        
        // Nếu đơn hàng bị hủy, xử lý hoàn tiền và cập nhật production
        if ($order->confirm === 'cancle') {
            Log::info('Order cancelled, processing refund and updating production records', [
                'order_id' => $order->id,
                'has_productions' => !$productions->isEmpty()
            ]);
            
            // ✅ Hoàn tiền nếu đơn hàng đã thanh toán bằng Accumulated Fund hoặc Promotional Account
            // ĐƯA LÊN TRƯỚC để đảm bảo hoàn tiền ngay cả khi không có productions
            $this->processRefundIfNeeded($order);
            
            // Cập nhật production status nếu có
            if (!$productions->isEmpty()) {
                foreach ($productions as $production) {
                    if ($production->status !== 'cancelled') {
                        $production->update(['status' => 'cancelled']);
                        Log::info('Production cancelled due to order cancellation', [
                            'production_id' => $production->id,
                            'order_id' => $order->id
                        ]);
                    }
                }
            }
        }
        // Nếu đơn hàng có mã vận đơn (đang giao hàng), cập nhật production thành shipping
        elseif ($order->tracking_code && $order->delivery === 'shipping') {
            Log::info('Order is shipping, updating production status to shipping', [
                'order_id' => $order->id,
                'tracking_code' => $order->tracking_code
            ]);
            
            foreach ($productions as $production) {
                // Chỉ cập nhật những production chưa ở trạng thái shipping hoặc delivered
                if (!in_array($production->status, ['shipping', 'delivered', 'cancelled'])) {
                    $oldStatus = $production->status;
                    $production->update(['status' => 'shipping']);
                    Log::info('Production status updated to shipping due to order shipping', [
                        'production_id' => $production->id,
                        'order_id' => $order->id,
                        'old_status' => $oldStatus,
                        'new_status' => 'shipping'
                    ]);
                }
            }
        }
        // Nếu đơn hàng được xác nhận (confirm = confirm)
        // KHÔNG tự động cập nhật production sang processing
        // Vì production được quản lý độc lập theo từng PO code
        elseif ($order->confirm === 'confirm') {
            Log::info('Order confirmed - keeping individual production status', [
                'order_id' => $order->id,
                'note' => 'Production status managed independently per PO code'
            ]);
            // KHÔNG update production status - để quản lý riêng từng PO
        }
        // Nếu đơn hàng được khôi phục về pending (mới đặt)
        elseif ($order->confirm === 'pending') {
            // ✅ Khôi phục production status khi đơn hàng được khôi phục
            // Không phụ thuộc vào thanh toán - admin có quyền khôi phục
            foreach ($productions as $production) {
                // Khôi phục production từ trạng thái cancelled về pending
                if ($production->status === 'cancelled') {
                    $oldStatus = $production->status;
                    $production->update(['status' => 'pending']);
                    Log::info('Production restored to pending due to order restoration', [
                        'production_id' => $production->id,
                        'order_id' => $order->id,
                        'old_status' => $oldStatus,
                        'new_status' => 'pending',
                        'payment' => $order->payment,
                        'method' => $order->method
                    ]);
                }
            }
        }
    }
    
    /**
     * Determine if production records should be created
     */
    private function shouldCreateProductionRecord(Order $order): bool
    {
        // ✅ CHỈ tạo production records khi đơn hàng đã thanh toán
        // Kiểm tra trạng thái thanh toán trước khi tạo production records
        $isPaid = $this->isPaymentCompleted($order);
        
        Log::info('Checking if production records should be created', [
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'method' => $order->method,
            'payment' => $order->payment,
            'confirm' => $order->confirm,
            'is_paid' => $isPaid
        ]);
        
        if (!$isPaid) {
            Log::info('Order not paid yet, skipping production record creation', [
                'order_id' => $order->id,
                'payment' => $order->payment,
                'method' => $order->method
            ]);
            return false;
        }
        
        return true;
    }
    
    /**
     * Check if payment is completed
     */
    private function isPaymentCompleted(Order $order): bool
    {
        // Kiểm tra các điều kiện thanh toán hoàn tất
        $isPaid = false;
        
        // Phương thức thanh toán online - kiểm tra payment status
        if ($order->method === 'online') {
            $isPaid = ($order->payment === 'paid' || $order->confirm === 'paid');
        }
        // Phương thức thanh toán debt, accumulated_fund, promotional_account - coi như đã thanh toán
        elseif (in_array($order->method, ['debt', 'accumulated_fund', 'promotional_account'])) {
            $isPaid = true;
        }
        
        Log::info('Payment status check', [
            'order_id' => $order->id,
            'method' => $order->method,
            'payment' => $order->payment,
            'confirm' => $order->confirm,
            'is_paid' => $isPaid
        ]);
        
        return $isPaid;
    }
    
    /**
     * Check if order already has production records
     */
    private function hasProductionRecords(Order $order): bool
    {
        return $order->productions()->exists();
    }
    
    /**
     * Create production records for all products in the order
     */
    private function createProductionRecords(Order $order): void
    {
        // Lấy tất cả sản phẩm trong đơn hàng
        $orderProducts = $order->products;
        
        if ($orderProducts->isEmpty()) {
            Log::warning('No products found in order', ['order_id' => $order->id]);
            return;
        }

        // Cache distributions once for all products (avoid N+1 in determineBranch)
        $this->cachedDistributions = \App\Models\Distribution::where('publish', 2)->get();

        // Cache Schema::hasColumn result to avoid repeated information_schema queries
        if (self::$hasOrderProductIdColumn === null) {
            self::$hasOrderProductIdColumn = \Illuminate\Support\Facades\Schema::hasColumn('productions', 'order_product_id');
        }

        foreach ($orderProducts as $index => $product) {
            $this->createProductionRecord($order, $product, $index);
        }
        
        Log::info('Production records created successfully', ['order_id' => $order->id]);
        
        // Gửi email sau khi response đã được trả về (non-blocking)
        $orderId = $order->id;
        app()->terminating(function () use ($orderId) {
            try {
                $freshOrder = Order::with(['products', 'productions.product.languages', 'productions.distribution', 'customer'])->find($orderId);
                if ($freshOrder) {
                    $this->notifyBranchStaff($freshOrder);
                }
            } catch (\Exception $e) {
                Log::error('Failed to send branch staff notification email (terminating)', [
                    'order_id' => $orderId,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
    
    /**
     * Create production record for a product
     */
    private function createProductionRecord(Order $order, $product, $productIndex = null): void
    {
        // Lấy thông tin từ pivot table
        $quantity = $product->pivot->qty ?? 1;
        $orderProductId = $product->pivot->id ?? null;
        
        // ✅ FIX: Tìm mã PO đúng cho sản phẩm này từ po_codes array theo index (chính xác nhất)
        $poCode = $this->findPOCodeForProduct($order, $product->id, $orderProductId, $productIndex);
        
        // ✅ FIX: Kiểm tra existing production bằng order_product_id (nếu có) hoặc product_id + po_code
        // Use cached hasColumn result to avoid repeated information_schema queries
        if (self::$hasOrderProductIdColumn === null) {
            self::$hasOrderProductIdColumn = \Illuminate\Support\Facades\Schema::hasColumn('productions', 'order_product_id');
        }
        $existingProduction = null;
        if ($orderProductId && self::$hasOrderProductIdColumn) {
            $existingProduction = Production::where('order_id', $order->id)
                ->where('order_product_id', $orderProductId)
                ->first();
        } else {
            // Fallback: kiểm tra bằng product_id + po_code
            $existingProduction = Production::where('order_id', $order->id)
                ->where('product_id', $product->id)
                ->where('po_code', $poCode)
                ->first();
        }
            
        if ($existingProduction) {
            Log::info('Production record already exists for product with PO code', [
                'order_id' => $order->id,
                'order_product_id' => $orderProductId,
                'product_id' => $product->id,
                'po_code' => $poCode,
                'production_id' => $existingProduction->id
            ]);
            return;
        }
        
        // Extract product_type từ pivot option
        $productType = null;
        if (isset($product->pivot->option)) {
            $option = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : $product->pivot->option;
            $productType = $option['product_type'] ?? null;
        }
        
        // Tạo production record
        $productionData = [
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'product_id' => $product->id,
            'po_code' => $poCode,
            'quantity' => $quantity,
            'group' => $this->determineGroup($product),
            'product_type' => $productType,
            'status' => 'pending',
            'branch' => 'main', // Keep for backward compatibility
            'distribution_id' => $this->determineBranch($order, $product),
        ];
        
        // Thêm order_product_id nếu column tồn tại (dùng cached result)
        if ($orderProductId && self::$hasOrderProductIdColumn) {
            $productionData['order_product_id'] = $orderProductId;
        }
        
        $production = Production::create($productionData);
        
        Log::info('Production record created', [
            'production_id' => $production->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'po_code' => $poCode,
            'product_type' => $productType
        ]);
    }
    
    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     * Ưu tiên match theo index (chính xác nhất), sau đó mới fallback về product_type
     */
    private function findPOCodeForProduct(Order $order, $productId, $orderProductId = null, $productIndex = null): string
    {
        // ✅ ƯU TIÊN 1: Match theo THỨ TỰ XUẤT HIỆN (index) - chính xác nhất
        // PO code thứ i trong array tương ứng với product thứ i trong order
        if ($productIndex !== null && $order->po_codes && is_array($order->po_codes)) {
            if (isset($order->po_codes[$productIndex]) && !empty($order->po_codes[$productIndex]['po_code'])) {
                Log::info('Found PO code by index in OrderObserver', [
                    'product_index' => $productIndex,
                    'po_code' => $order->po_codes[$productIndex]['po_code'],
                    'product_id' => $productId
                ]);
                return $order->po_codes[$productIndex]['po_code'];
            }
        }
        
        // ✅ ƯU TIÊN 2: Dùng helper function resolvePOCodeForOrderProduct
        $poCodeFromProducts = resolvePOCodeForOrderProduct($order, $productId, $orderProductId);
        if (!empty($poCodeFromProducts)) {
            return $poCodeFromProducts;
        }

        // ✅ ƯU TIÊN 3: Match theo product_type và thứ tự xuất hiện (backward compatibility)
        if ($order->po_codes && is_array($order->po_codes)) {
            $targetProduct = null;
            $targetProductIndex = -1;
            
            foreach ($order->products as $index => $product) {
                if ($product->id == $productId) {
                    $targetProduct = $product;
                    $targetProductIndex = $index;
                    break;
                }
            }
            
            if ($targetProduct && isset($targetProduct->pivot->option)) {
                $option = json_decode($targetProduct->pivot->option, true);
                $productType = $option['product_type'] ?? null;
                
                if ($productType) {
                    $sameTypeCount = 0;
                    for ($i = 0; $i < $targetProductIndex; $i++) {
                        $prod = $order->products[$i];
                        if (isset($prod->pivot->option)) {
                            $opt = json_decode($prod->pivot->option, true);
                            if (isset($opt['product_type']) && $opt['product_type'] === $productType) {
                                $sameTypeCount++;
                            }
                        }
                    }
                    
                    $matchedPoIndex = 0;
                    foreach ($order->po_codes as $poData) {
                        if (isset($poData['product_type']) && $poData['product_type'] === $productType) {
                            if ($matchedPoIndex === $sameTypeCount) {
                                Log::info('Found matching PO code for product by type and order', [
                                    'product_id' => $productId,
                                    'product_type' => $productType,
                                    'same_type_count' => $sameTypeCount,
                                    'po_code' => $poData['po_code']
                                ]);
                                return $poData['po_code'];
                            }
                            $matchedPoIndex++;
                        }
                    }
                }
            }
        }
        
        $fallbackCode = $order->po_code ?? '';
        
        Log::warning('Using fallback PO code for product', [
            'product_id' => $productId,
            'product_index' => $productIndex,
            'po_code' => $fallbackCode,
            'reason' => 'Could not match product to po_codes array'
        ]);
        
        return $fallbackCode;
    }
    
    /**
     * Determine production group based on product type
     */
    private function determineGroup($product): string
    {
        // Kiểm tra nếu là oligo product
        if (strpos($product->name, 'oligo') !== false || 
            strpos($product->name, 'Oligo') !== false ||
            strpos($product->name, 'OLIGO') !== false) {
            return 'oligo';
        }
        
        // Kiểm tra các loại sản phẩm khác
        $name = strtolower($product->name);
        
        if (strpos($name, 'primer') !== false) {
            return 'primer';
        }
        
        if (strpos($name, 'probe') !== false) {
            return 'probe';
        }
        
        if (strpos($name, 'gene') !== false) {
            return 'gene';
        }
        
        // Mặc định
        return 'general';
    }
    
    /**
     * Determine production branch based on order and product
     */
    /**
     * Xác định Vùng KV dựa trên địa chỉ khách hàng
     * Miền Bắc -> Hà Nội, Miền Nam -> Cần Thơ
     */
    private function determineBranch(Order $order, $product): ?int
    {
        try {
            if (!$order->province_id) {
                return $this->getDefaultDistribution();
            }

            $provinceId = str_pad($order->province_id, 2, '0', STR_PAD_LEFT);

            // Use cached distributions (loaded once in createProductionRecords)
            $distributions = $this->cachedDistributions
                ?? \App\Models\Distribution::where('publish', 2)->get();

            foreach ($distributions as $distribution) {
                if ($distribution->province_ids && is_array($distribution->province_ids)) {
                    $normalizedProvinceIds = array_map(
                        fn($id) => str_pad($id, 2, '0', STR_PAD_LEFT),
                        $distribution->province_ids
                    );
                    if (in_array($provinceId, $normalizedProvinceIds)) {
                        return $distribution->id;
                    }
                }
            }

            return $this->getDefaultDistribution();

        } catch (\Exception $e) {
            Log::error('Error determining branch: ' . $e->getMessage());
            return $this->getDefaultDistribution();
        }
    }

    /**
     * Lấy Vùng KV mặc định
     */
    private function getDefaultDistribution(): ?int
    {
        $distributions = $this->cachedDistributions
            ?? \App\Models\Distribution::where('publish', 2)->orderBy('id')->get();

        return $distributions->first()?->id;
    }
    
    /**
     * Đồng bộ trạng thái giao hàng từ order sang production
     */
    private function syncDeliveryStatus(Order $order): void
    {
        $productions = $order->productions;
        
        if ($productions->isEmpty()) {
            return;
        }
        
        // Khi order có delivery = 'shipping' và có tracking_code
        if ($order->delivery === 'shipping' && $order->tracking_code) {
            Log::info('Order is shipping, updating production status', [
                'order_id' => $order->id,
                'tracking_code' => $order->tracking_code
            ]);
            
            foreach ($productions as $production) {
                // Cập nhật tất cả production sang shipping (đang giao hàng) nếu đang ở pending hoặc completed
                if (in_array($production->status, ['pending', 'completed'])) {
                    $oldStatus = $production->status;
                    $production->update(['status' => 'shipping']);
                    Log::info('Production status changed to shipping due to tracking code', [
                        'production_id' => $production->id,
                        'order_id' => $order->id,
                        'old_status' => $oldStatus,
                        'new_status' => 'shipping'
                    ]);
                }
            }
        }
        // Khi order delivered (đã giao), cập nhật production sang delivered
        elseif ($order->delivery === 'delivered') {
            Log::info('Order delivered, updating production status', [
                'order_id' => $order->id
            ]);
            
            foreach ($productions as $production) {
                if (in_array($production->status, ['pending', 'completed', 'processing', 'shipping'])) {
                    $oldStatus = $production->status;
                    $production->update(['status' => 'delivered']);
                    Log::info('Production status changed to delivered', [
                        'production_id' => $production->id,
                        'order_id' => $order->id,
                        'old_status' => $oldStatus,
                        'new_status' => 'delivered'
                    ]);
                }
            }
        }
    }
    
    /**
     * Kiểm tra xem production records đã được tạo thành công chưa
     */
    private function verifyProductionRecordsCreated(Order $order): void
    {
        $productions = $order->productions;
        $products = $order->products;
        
        if ($products->count() > 0 && $productions->isEmpty()) {
            Log::warning('Production records not created for order with products', [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'products_count' => $products->count()
            ]);
            
            // Thử tạo lại production records
            $this->retryCreateProductionRecords($order);
        } else {
            Log::info('Production records verified successfully', [
                'order_id' => $order->id,
                'productions_count' => $productions->count(),
                'products_count' => $products->count()
            ]);
        }
    }
    
    /**
     * Thử tạo lại production records nếu có lỗi
     */
    private function retryCreateProductionRecords(Order $order): void
    {
        try {
            Log::info('Retrying to create production records', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]);
            
            // Refresh order để lấy dữ liệu mới nhất
            $order->refresh();
            
            // Thử tạo production records lại
            $this->createProductionRecords($order);
            
            Log::info('Production records created successfully on retry', [
                'order_id' => $order->id
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to create production records on retry', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Gửi email thông báo cho nhân viên Vùng KV khi có đơn hàng sản xuất mới
     * Email được chia riêng theo product_type (IST, SER, BIO, OLI)
     */
    private function notifyBranchStaff(Order $order): void
    {
        try {
            // Lấy tất cả production records của đơn hàng
            $productions = $order->productions()
                ->with(['product.languages', 'distribution'])
                ->get();
            
            if ($productions->isEmpty()) {
                Log::warning('No productions found for email notification', [
                    'order_id' => $order->id
                ]);
                return;
            }
            
            // Nhóm productions theo Vùng KV (distribution_id) và product_type
            $productionsByBranch = $productions->groupBy('distribution_id');
            
            foreach ($productionsByBranch as $distributionId => $branchProductions) {
                if (!$distributionId) {
                    Log::warning('Production without distribution_id, skipping email', [
                        'order_id' => $order->id
                    ]);
                    continue;
                }
                
                $distribution = Distribution::find($distributionId);
                if (!$distribution) {
                    Log::warning('Distribution not found for email notification', [
                        'distribution_id' => $distributionId,
                        'order_id' => $order->id
                    ]);
                    continue;
                }
                
                // Nhóm productions theo product_type (IST, SER, BIO, OLI)
                $productionsByType = $branchProductions->groupBy('product_type');
                
                // Gửi email riêng cho từng product_type
                foreach ($productionsByType as $productType => $typeProductions) {
                    if (empty($productType)) {
                        Log::warning('Production without product_type, skipping separate email', [
                            'order_id' => $order->id,
                            'distribution_id' => $distributionId
                        ]);
                        continue;
                    }
                    
                    // ==========================================
                    // PHÂN QUYỀN: Lấy nhân viên theo Vùng KV + NHÓM SẢN PHẨM (IST, SER, BIO, OLI)
                    // ==========================================
                    // product_type đã có sẵn: IST, SER, BIO, OLI
                    // Đây là 4 nhóm sản phẩm chính cho phân công
                    
                    // 1. Lấy User có distribution_id phù hợp — batch-load productCatalogues
                    $userStaff = User::where('distribution_id', $distributionId)
                        ->where('publish', 2)
                        ->whereNotNull('email')
                        ->with('productCatalogues')
                        ->get();

                    // 2. Lấy Customer được gán Vùng KV này — batch-load product_catalogues
                    $customerStaff = \App\Models\Customer::whereHas('distributions', function($q) use ($distributionId) {
                            $q->where('distributions.id', $distributionId);
                        })
                        ->where('publish', 2)
                        ->whereNotNull('email')
                        ->with('product_catalogues')
                        ->get();

                    $allStaff = collect([]);

                    $getProductTypeFromCatalogueId = function($catalogueId) {
                        if (!function_exists('getPOPrefixFromCatalogueId')) {
                            return null;
                        }
                        return getPOPrefixFromCatalogueId($catalogueId);
                    };

                    // Filter User (productCatalogues already eager-loaded)
                    foreach ($userStaff as $user) {
                        $userProductCatalogues = $user->productCatalogues->pluck('id')->toArray();

                        if (empty($userProductCatalogues)) {
                            continue;
                        }

                        $userProductTypes = array_map($getProductTypeFromCatalogueId, $userProductCatalogues);

                        if (in_array(null, $userProductTypes, true)) {
                            $allStaff->push($user);
                            continue;
                        }

                        $userProductTypes = array_filter($userProductTypes);

                        if (in_array($productType, $userProductTypes)) {
                            $allStaff->push($user);
                        }
                    }

                    // Filter Customer (product_catalogues already eager-loaded)
                    foreach ($customerStaff as $customer) {
                        $customerProductCatalogues = $customer->product_catalogues->pluck('id')->toArray();

                        if (empty($customerProductCatalogues)) {
                            continue;
                        }

                        $customerProductTypes = array_map($getProductTypeFromCatalogueId, $customerProductCatalogues);

                        if (in_array(null, $customerProductTypes, true)) {
                            $allStaff->push($customer);
                            continue;
                        }

                        $customerProductTypes = array_filter($customerProductTypes);

                        if (in_array($productType, $customerProductTypes)) {
                            $allStaff->push($customer);
                        }
                    }
                    
                    if ($allStaff->isEmpty()) {
                        Log::info('No staff found for branch and product type, skipping email', [
                            'distribution_id' => $distributionId,
                            'distribution_name' => $distribution->name,
                            'product_type' => $productType, // IST, SER, BIO, OLI
                            'order_id' => $order->id
                        ]);
                        continue;
                    }
                    
                    // Gửi email cho từng nhân viên
                    foreach ($allStaff as $staff) {
                        try {
                            Mail::to($staff->email)->send(new ProductionNotificationMail(
                                $typeProductions,
                                $order,
                                $order->customer,
                                $distribution,
                                $productType
                            ));
                            
                            Log::info('Production notification email sent', [
                                'order_id' => $order->id,
                                'distribution_id' => $distributionId,
                                'distribution_name' => $distribution->name,
                                'product_type' => $productType, // IST, SER, BIO, OLI
                                'staff_email' => $staff->email,
                                'staff_name' => $staff->name,
                                'staff_type' => get_class($staff),
                                'productions_count' => $typeProductions->count()
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Failed to send production notification email', [
                                'order_id' => $order->id,
                                'distribution_id' => $distributionId,
                                'product_type' => $productType,
                                'staff_email' => $staff->email,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to notify branch staff', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Xử lý hoàn tiền khi hủy đơn hàng đã thanh toán
     * Áp dụng cho: Accumulated Fund và Promotional Account
     */
    private function processRefundIfNeeded(Order $order): void
    {
        try {
            // Chỉ hoàn tiền nếu:
            // 1. Đơn hàng đã thanh toán (payment = 'paid')
            // 2. Phương thức thanh toán là accumulated_fund hoặc promotional_account
            if ($order->payment !== 'paid') {
                Log::info('Order not paid, no refund needed', [
                    'order_id' => $order->id,
                    'payment' => $order->payment
                ]);
                return;
            }
            
            if (!in_array($order->method, ['accumulated_fund', 'promotional_account'])) {
                Log::info('Order payment method does not require refund', [
                    'order_id' => $order->id,
                    'method' => $order->method
                ]);
                return;
            }
            
            // Tìm transaction thanh toán đã completed
            if ($order->method === 'accumulated_fund') {
                $paymentTransaction = \App\Models\AccumulatedFundTransaction::where('order_id', $order->id)
                    ->where('type', 'payment')
                    ->where('status', 'completed')
                    ->first();
                
                if (!$paymentTransaction) {
                    Log::warning('No payment transaction found for accumulated fund order', [
                        'order_id' => $order->id
                    ]);
                    return;
                }
                
                // Kiểm tra xem đã có refund transaction chưa
                $existingRefund = \App\Models\AccumulatedFundTransaction::where('order_id', $order->id)
                    ->where('type', 'refund')
                    ->where('status', 'completed')
                    ->exists();
                
                if ($existingRefund) {
                    Log::info('Refund transaction already exists for this order', [
                        'order_id' => $order->id,
                        'method' => 'accumulated_fund'
                    ]);
                    return;
                }
                
                // Thực hiện hoàn tiền
                $refundResult = $this->accumulatedFundService->refundOrder(
                    $order->customer_id,
                    $order->id,
                    $paymentTransaction->amount,
                    'Đơn hàng bị hủy'
                );
                
                if ($refundResult['success']) {
                    Log::info('Accumulated fund refund processed successfully', [
                        'order_id' => $order->id,
                        'amount' => $paymentTransaction->amount,
                        'transaction_code' => $refundResult['transaction']->transaction_code
                    ]);
                    
                    // Gửi email thông báo hoàn tiền
                    try {
                        Mail::to($order->email)->send(new \App\Mail\OrderRefundMail(
                            $order, 
                            $paymentTransaction->amount,
                            'Quỹ tích lũy',
                            $refundResult['transaction']->transaction_code
                        ));
                    } catch (\Exception $e) {
                        Log::error('Failed to send refund email: ' . $e->getMessage());
                    }
                } else {
                    Log::error('Accumulated fund refund failed', [
                        'order_id' => $order->id,
                        'error' => $refundResult['message']
                    ]);
                }
                
            } elseif ($order->method === 'promotional_account') {
                $paymentTransaction = \App\Models\PromotionalAccountTransaction::where('order_id', $order->id)
                    ->where('type', 'payment')
                    ->where('status', 'completed')
                    ->first();
                
                if (!$paymentTransaction) {
                    Log::warning('No payment transaction found for promotional account order', [
                        'order_id' => $order->id
                    ]);
                    return;
                }
                
                // Kiểm tra xem đã có refund transaction chưa
                $existingRefund = \App\Models\PromotionalAccountTransaction::where('order_id', $order->id)
                    ->where('type', 'refund')
                    ->where('status', 'completed')
                    ->exists();
                
                if ($existingRefund) {
                    Log::info('Refund transaction already exists for this order', [
                        'order_id' => $order->id,
                        'method' => 'promotional_account'
                    ]);
                    return;
                }
                
                // Thực hiện hoàn tiền
                $refundResult = $this->promotionalAccountService->refundOrder(
                    $order->customer_id,
                    $order->id,
                    $paymentTransaction->amount,
                    'Đơn hàng bị hủy'
                );
                
                if ($refundResult['success']) {
                    Log::info('Promotional account refund processed successfully', [
                        'order_id' => $order->id,
                        'amount' => $paymentTransaction->amount,
                        'transaction_code' => $refundResult['transaction']->transaction_code
                    ]);
                    
                    // Gửi email thông báo hoàn tiền
                    try {
                        Mail::to($order->email)->send(new \App\Mail\OrderRefundMail(
                            $order, 
                            $paymentTransaction->amount,
                            'TK Khuyến mãi',
                            $refundResult['transaction']->transaction_code
                        ));
                    } catch (\Exception $e) {
                        Log::error('Failed to send refund email: ' . $e->getMessage());
                    }
                } else {
                    Log::error('Promotional account refund failed', [
                        'order_id' => $order->id,
                        'error' => $refundResult['message']
                    ]);
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to process refund for cancelled order', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
