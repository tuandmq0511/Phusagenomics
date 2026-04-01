<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Production;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureProductionSync
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Chỉ kiểm tra khi truy cập vào quản lý sản xuất
        if ($this->isProductionManagementRoute($request)) {
            $this->checkAndSyncMissingProductions();
        }

        return $next($request);
    }

    /**
     * Kiểm tra xem có phải route quản lý sản xuất không
     */
    private function isProductionManagementRoute(Request $request): bool
    {
        $path = $request->path();
        
        // Kiểm tra các route quản lý sản xuất
        return str_contains($path, 'production') || 
               str_contains($path, 'sản-xuất') ||
               str_contains($path, 'lab/production');
    }

    /**
     * Kiểm tra và đồng bộ các production records bị thiếu
     */
    private function checkAndSyncMissingProductions(): void
    {
        try {
            // Kiểm tra số lượng đơn hàng thiếu production records
            $missingCount = Order::whereDoesntHave('productions')
                ->whereHas('products') // Chỉ đếm đơn hàng có sản phẩm
                ->count();

            if ($missingCount > 0) {
                Log::warning('Found orders missing production records', [
                    'missing_count' => $missingCount,
                    'middleware' => 'EnsureProductionSync'
                ]);

                // Tự động đồng bộ các đơn hàng thiếu (chỉ một số ít để tránh lag)
                $this->syncMissingProductions($missingCount);
            }

        } catch (\Exception $e) {
            Log::error('Error in EnsureProductionSync middleware', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Đồng bộ các production records bị thiếu
     */
    private function syncMissingProductions(int $missingCount): void
    {
        // Chỉ đồng bộ tối đa 10 đơn hàng mỗi lần để tránh lag
        $maxSync = min($missingCount, 10);
        
        $missingOrders = Order::whereDoesntHave('productions')
            ->whereHas('products')
            ->orderBy('created_at', 'asc') // Ưu tiên đơn hàng cũ hơn
            ->limit($maxSync)
            ->get();

        $syncedCount = 0;

        foreach ($missingOrders as $order) {
            try {
                $this->createProductionRecordsForOrder($order);
                $syncedCount++;
            } catch (\Exception $e) {
                Log::error('Failed to sync order in middleware', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        if ($syncedCount > 0) {
            Log::info('Auto-synced missing production records via middleware', [
                'synced_count' => $syncedCount,
                'total_missing' => $missingCount
            ]);
        }
    }

    /**
     * Tạo production records cho một đơn hàng
     */
    private function createProductionRecordsForOrder(Order $order): void
    {
        $products = $order->products;
        
        if ($products->isEmpty()) {
            return;
        }

        foreach ($products as $product) {
            // Kiểm tra xem đã có production record cho sản phẩm này chưa
            $existingProduction = Production::where('order_id', $order->id)
                ->where('product_id', $product->id)
                ->first();
                
            if ($existingProduction) {
                continue;
            }
            
            // Lấy thông tin từ pivot table
            $quantity = $product->pivot->qty ?? 1;
            
            // Tìm mã PO đúng cho sản phẩm này từ po_codes array
            $poCode = $this->findPOCodeForProduct($order, $product->id);
            
            // Xác định group dựa trên tên sản phẩm
            $group = $this->determineGroup($product);
            
            // Extract product_type từ pivot option
            $productType = null;
            if (isset($product->pivot->option)) {
                $option = is_string($product->pivot->option) ? json_decode($product->pivot->option, true) : $product->pivot->option;
                $productType = $option['product_type'] ?? null;
            }
            
            // Tạo production record
            Production::create([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'product_id' => $product->id,
                'po_code' => $poCode,
                'quantity' => $quantity,
                'group' => $group,
                'product_type' => $productType,
                'status' => 'pending',
                'branch' => 'main',
                'distribution_id' => $this->determineDistribution($order),
            ]);
        }
    }

    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     * Match dựa trên product_type và thứ tự xuất hiện
     */
    private function findPOCodeForProduct(Order $order, $productId): string
    {
        // Nếu có po_codes (JSON array), tìm mã PO phù hợp
        if ($order->po_codes && is_array($order->po_codes)) {
            // Lấy product từ order để biết product_type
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
                    // Đếm số sản phẩm cùng type trước sản phẩm này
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
                    
                    // Tìm PO code cùng product_type theo thứ tự
                    $matchedPoIndex = 0;
                    foreach ($order->po_codes as $poData) {
                        if (isset($poData['product_type']) && $poData['product_type'] === $productType) {
                            if ($matchedPoIndex === $sameTypeCount) {
                                return $poData['po_code'];
                            }
                            $matchedPoIndex++;
                        }
                    }
                }
            }
        }
        
        // Fallback: sử dụng po_code cũ (single string)
        return $order->po_code ?? '';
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
        
        // Mặc định
        return 'general';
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
}