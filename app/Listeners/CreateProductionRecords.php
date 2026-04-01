<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Models\Production;
use App\Models\Distribution;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\ProductionNotificationMail;

class CreateProductionRecords
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(OrderCreated $event): void
    {
        $order = $event->order;
        
        Log::info('OrderCreated event received, processing production records', [
            'order_id' => $order->id,
            'order_code' => $order->code
        ]);
        
        try {
            // Đợi một chút để đảm bảo order_products đã được tạo
            sleep(1);
            
            // Refresh order để lấy dữ liệu mới nhất
            $order->refresh();
            
            // ✅ FIX: Load trực tiếp từ order_product table để lấy TẤT CẢ products (kể cả cùng product_id)
            $orderProductsFromDB = \Illuminate\Support\Facades\DB::table('order_product')
                ->where('order_id', $order->id)
                ->orderBy('id', 'asc')
                ->get();
            
            if ($orderProductsFromDB->isEmpty()) {
                Log::warning('No products found in order for production creation', [
                    'order_id' => $order->id,
                    'order_code' => $order->code
                ]);
                return;
            }
            
            // ✅ FIX: Check ở đầu - Nếu đã có production records = số order_products → không tạo nữa
            $existingProductionCount = $order->productions()->count();
            if ($existingProductionCount >= $orderProductsFromDB->count()) {
                Log::info('Production records already created for all products in order', [
                    'order_id' => $order->id,
                    'order_products_count' => $orderProductsFromDB->count(),
                    'existing_production_count' => $existingProductionCount
                ]);
                return;
            }
            
            Log::info('Creating production records for order', [
                'order_id' => $order->id,
                'order_products_count' => $orderProductsFromDB->count()
            ]);
            
            $createdCount = 0;
            
            // ✅ FIX: Tạo production record cho TỪNG order_product
            foreach ($orderProductsFromDB as $index => $orderProductItem) {
                // Lấy thông tin từ order_product
                $productId = $orderProductItem->product_id;
                $quantity = $orderProductItem->qty ?? 1;
                $orderProductId = $orderProductItem->id;
                
                // Parse option để lấy product_type
                $option = json_decode($orderProductItem->option ?? '{}', true);
                $productType = $option['product_type'] ?? null;
                
                // ✅ Tìm mã PO đúng cho order_product này theo index
                // PO code thứ i trong po_codes array tương ứng với order_product thứ i
                $poCode = null;
                if ($order->po_codes && is_array($order->po_codes) && isset($order->po_codes[$index])) {
                    $poCode = $order->po_codes[$index]['po_code'] ?? null;
                }
                
                // Fallback: dùng findPOCodeForProduct nếu không tìm thấy theo index
                if (!$poCode) {
                    $poCode = $this->findPOCodeForProduct($order, $productId, $orderProductId, $index);
                }
                
                // Kiểm tra existing production
                $existingProduction = Production::where('order_id', $order->id)
                    ->where(function($query) use ($orderProductId, $productId, $poCode) {
                        if (\Illuminate\Support\Facades\Schema::hasColumn('productions', 'order_product_id')) {
                            $query->where('order_product_id', $orderProductId);
                        } else {
                            $query->where('product_id', $productId)
                                  ->where('po_code', $poCode);
                        }
                    })
                    ->first();
                    
                if ($existingProduction) {
                    Log::info('Production record already exists for order_product', [
                        'order_id' => $order->id,
                        'order_product_id' => $orderProductId,
                        'production_id' => $existingProduction->id
                    ]);
                    continue;
                }
                
                // Xác định group dựa trên product_type hoặc tên sản phẩm
                $group = $this->determineGroupFromOrderProduct($orderProductItem);
                
                // Tạo production record
                $productionData = [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'product_id' => $productId,
                    'po_code' => $poCode,
                    'quantity' => $quantity,
                    'group' => $group,
                    'product_type' => $productType,
                    'status' => 'pending',
                    'branch' => 'main',
                    'distribution_id' => $this->determineDistribution($order),
                ];
                
                // Thêm order_product_id nếu column tồn tại
                if (\Illuminate\Support\Facades\Schema::hasColumn('productions', 'order_product_id')) {
                    $productionData['order_product_id'] = $orderProductId;
                }
                
                $production = Production::create($productionData);
                
                $createdCount++;
                
                Log::info('Production record created via event listener', [
                    'production_id' => $production->id,
                    'order_id' => $order->id,
                    'order_product_id' => $orderProductId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'po_code' => $poCode,
                    'product_type' => $productType
                ]);
            }
            
            Log::info('Production records creation completed', [
                'order_id' => $order->id,
                'created_count' => $createdCount
            ]);
            
            // Gửi email thông báo cho nhân viên Vùng KV nếu có production được tạo
            if ($createdCount > 0) {
                $this->notifyBranchStaff($order);
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to create production records via event listener', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     * Match dựa trên thứ tự xuất hiện (index) - chính xác nhất
     */
    private function findPOCodeForProduct($order, $productId, $orderProductId = null, $productIndex = null): string
    {
        // ✅ ƯU TIÊN 1: Match theo THỨ TỰ XUẤT HIỆN (index) - chính xác nhất
        // PO code thứ i trong array tương ứng với product thứ i trong order
        if ($productIndex !== null && $order->po_codes && is_array($order->po_codes)) {
            if (isset($order->po_codes[$productIndex]) && !empty($order->po_codes[$productIndex]['po_code'])) {
                Log::info('Found PO code by index', [
                    'product_index' => $productIndex,
                    'po_code' => $order->po_codes[$productIndex]['po_code'],
                    'product_id' => $productId,
                    'order_product_id' => $orderProductId
                ]);
                return $order->po_codes[$productIndex]['po_code'];
            }
        }
        
        // ✅ ƯU TIÊN 2: Match theo order_product_id trong po_codes->products
        if ($orderProductId && $order->po_codes && is_array($order->po_codes)) {
            foreach ($order->po_codes as $poData) {
                $products = $poData['products'] ?? [];
                if (is_array($products)) {
                    foreach ($products as $productInfo) {
                        // Check order_product_id (pivot id)
                        if (isset($productInfo['order_product_id']) && 
                            (string)$productInfo['order_product_id'] === (string)$orderProductId) {
                            Log::info('Found PO code by order_product_id', [
                                'order_product_id' => $orderProductId,
                                'po_code' => $poData['po_code']
                            ]);
                            return $poData['po_code'];
                        }
                    }
                }
            }
        }
        
        // ✅ ƯU TIÊN 2: Match theo product_id trong po_codes->products (helper function)
        $poCodeFromProducts = resolvePOCodeForOrderProduct($order, $productId);
        if (!empty($poCodeFromProducts)) {
            Log::info('Found PO code by product_id (resolvePOCodeForOrderProduct)', [
                'product_id' => $productId,
                'po_code' => $poCodeFromProducts
            ]);
            return $poCodeFromProducts;
        }

        // ✅ ƯU TIÊN 3: Fallback - match theo product_type và thứ tự xuất hiện (dữ liệu cũ)
        if ($order->po_codes && is_array($order->po_codes)) {
            $targetProduct = null;
            $targetProductIndex = -1;
            
            foreach ($order->products as $index => $product) {
                // Match by order_product_id first, then product_id
                if ($orderProductId && isset($product->pivot->id) && $product->pivot->id == $orderProductId) {
                    $targetProduct = $product;
                    $targetProductIndex = $index;
                    break;
                } elseif ($product->id == $productId) {
                    $targetProduct = $product;
                    $targetProductIndex = $index;
                    // Don't break - continue looking for order_product_id match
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
                                Log::info('Found PO code by product_type and order', [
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
        
        Log::warning('Could not find specific PO code, using fallback', [
            'product_id' => $productId,
            'order_product_id' => $orderProductId,
            'fallback_po_code' => $order->po_code ?? ''
        ]);
        
        return $order->po_code ?? '';
    }

    /**
     * Xác định group từ order_product item (DB record)
     */
    private function determineGroupFromOrderProduct($orderProductItem): string
    {
        $productName = strtolower($orderProductItem->name ?? '');
        
        // Parse option để lấy product_type
        $option = json_decode($orderProductItem->option ?? '{}', true);
        $productType = strtolower($option['product_type'] ?? '');
        
        // Mapping group dựa trên product_type hoặc tên sản phẩm
        if (in_array($productType, ['oli', 'oligo']) || strpos($productName, 'oligo') !== false) {
            return 'oligo';
        } elseif (strpos($productType, 'bio') !== false || strpos($productName, 'bio') !== false) {
            return 'bio';
        } elseif (strpos($productName, 'primer') !== false) {
            return 'primer';
        } elseif (strpos($productName, 'service') !== false || strpos($productName, 'dịch vụ') !== false) {
            return 'service';
        }
        
        // Default - sử dụng 'other' để nhất quán với determineGroup
        return 'other';
    }
    
    /**
     * Xác định group dựa trên tên sản phẩm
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
        
        // Default
        return 'other';
    }
    
    /**
     * Xác định Vùng KV dựa trên địa chỉ khách hàng
     * Sử dụng province_ids từ distribution để xác định
     */
    private function determineDistribution($order): ?int
    {
        try {
            // Lấy địa chỉ giao hàng từ order (người nhận hàng)
            if (!$order->province_id) {
                return $this->getDefaultDistribution();
            }
            
            // Chuẩn hóa province_id về format 2 chữ số
            $provinceId = str_pad($order->province_id, 2, '0', STR_PAD_LEFT);
            
            // Tìm Vùng KV có province_ids chứa province_id của order
            $distributions = \App\Models\Distribution::where('publish', 2)->get();
            
            foreach ($distributions as $distribution) {
                // Kiểm tra nếu distribution có province_ids và province_id nằm trong danh sách
                if ($distribution->province_ids && is_array($distribution->province_ids)) {
                    // Chuẩn hóa các province_id trong array về format 2 chữ số để so sánh
                    $normalizedProvinceIds = array_map(function($id) {
                        return str_pad($id, 2, '0', STR_PAD_LEFT);
                    }, $distribution->province_ids);
                    
                    if (in_array($provinceId, $normalizedProvinceIds)) {
                        return $distribution->id;
                    }
                }
            }
            
            // Nếu không tìm thấy, trả về Vùng KV mặc định
            return $this->getDefaultDistribution();
            
        } catch (\Exception $e) {
            Log::error('Error determining distribution: ' . $e->getMessage());
            return $this->getDefaultDistribution();
        }
    }
    
    /**
     * Lấy Vùng KV mặc định
     */
    private function getDefaultDistribution(): ?int
    {
        $default = \App\Models\Distribution::where('publish', 2)
            ->orderBy('id', 'ASC')
            ->first();
        
        return $default ? $default->id : null;
    }
    
    /**
     * Gửi email thông báo cho nhân viên Vùng KV khi có đơn hàng sản xuất mới
     * Email được chia riêng theo product_type (IST, SER, BIO, OLI)
     */
    private function notifyBranchStaff($order): void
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
                    
                    // 1. Lấy User có distribution_id phù hợp
                    $userStaff = User::where('distribution_id', $distributionId)
                        ->where('publish', 2)
                        ->whereNotNull('email')
                        ->get();
                    
                    // 2. Lấy Customer được gán Vùng KV này (many-to-many)
                    $customerStaff = \App\Models\Customer::whereHas('distributions', function($q) use ($distributionId) {
                            $q->where('distributions.id', $distributionId);
                        })
                        ->where('publish', 2) // ✅ FIX: Customer publish = 2 là ACTIVE
                        ->whereNotNull('email')
                        ->get();
                    
                    // Gộp cả User và Customer
                    $allStaff = collect([]);
                    
                    // Helper function: Convert product_catalogue_id → product_type (IST, SER, BIO, OLI)
                    $getProductTypeFromCatalogueId = function($catalogueId) {
                        if (!function_exists('getPOPrefixFromCatalogueId')) {
                            return null;
                        }
                        return getPOPrefixFromCatalogueId($catalogueId); // Returns: IST, SER, BIO, OLI
                    };
                    
                    // Filter User: Kiểm tra product_catalogues → map sang product_type
                    foreach ($userStaff as $user) {
                        $userProductCatalogues = $user->productCatalogues()->pluck('product_catalogues.id')->toArray();
                        
                        // ✅ LOGIC MỚI: Nếu KHÔNG có product_catalogues → KHÔNG nhận email
                        if (empty($userProductCatalogues)) {
                            continue; // Bỏ qua, không gửi email
                        }
                        
                        // Nếu CÓ product_catalogues → Convert sang product_type và check
                        $userProductTypes = array_map($getProductTypeFromCatalogueId, $userProductCatalogues);
                        
                        // ✅ SPECIAL: Nếu có catalogue "Tất Cả Sản Phẩm" (product_type = null) → Nhận TẤT CẢ
                        if (in_array(null, $userProductTypes, true)) {
                            $allStaff->push($user);
                            continue;
                        }
                        
                        $userProductTypes = array_filter($userProductTypes); // Remove null
                        
                        // Nếu user có product_type khớp với production → Nhận email
                        if (in_array($productType, $userProductTypes)) {
                            $allStaff->push($user);
                        }
                    }
                    
                    // Filter Customer: Kiểm tra product_catalogues → map sang product_type
                    foreach ($customerStaff as $customer) {
                        $customerProductCatalogues = $customer->product_catalogues()->pluck('product_catalogues.id')->toArray();
                        
                        // ✅ LOGIC MỚI: Nếu KHÔNG có product_catalogues → KHÔNG nhận email
                        if (empty($customerProductCatalogues)) {
                            continue; // Bỏ qua, không gửi email
                        }
                        
                        // Nếu CÓ product_catalogues → Convert sang product_type và check
                        $customerProductTypes = array_map($getProductTypeFromCatalogueId, $customerProductCatalogues);
                        
                        // ✅ SPECIAL: Nếu có catalogue "Tất Cả Sản Phẩm" (product_type = null) → Nhận TẤT CẢ
                        if (in_array(null, $customerProductTypes, true)) {
                            $allStaff->push($customer);
                            continue;
                        }
                        
                        $customerProductTypes = array_filter($customerProductTypes); // Remove null
                        
                        // Nếu customer có product_type khớp với production → Nhận email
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
}