<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Production;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ProductionSyncService
{
    /**
     * Kiểm tra tình trạng đồng bộ giữa orders và productions
     */
    public function checkSyncStatus(): array
    {
        $totalOrders = Order::count();
        $totalProductions = Production::count();
        $ordersWithProducts = Order::whereHas('products')->count();
        $ordersWithoutProductions = Order::whereDoesntHave('productions')
            ->whereHas('products')
            ->count();
        
        $syncPercentage = $ordersWithProducts > 0 
            ? round((($ordersWithProducts - $ordersWithoutProductions) / $ordersWithProducts) * 100, 2)
            : 100;

        return [
            'total_orders' => $totalOrders,
            'total_productions' => $totalProductions,
            'orders_with_products' => $ordersWithProducts,
            'orders_without_productions' => $ordersWithoutProductions,
            'sync_percentage' => $syncPercentage,
            'is_synced' => $ordersWithoutProductions === 0,
            'last_checked' => now()->toDateTimeString()
        ];
    }

    /**
     * Lấy danh sách đơn hàng thiếu production records
     */
    public function getMissingOrders(int $limit = 10): array
    {
        $missingOrders = Order::whereDoesntHave('productions')
            ->whereHas('products')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get(['id', 'code', 'created_at', 'method', 'customer_id']);

        return $missingOrders->map(function ($order) {
            return [
                'id' => $order->id,
                'code' => $order->code,
                'created_at' => $order->created_at->format('d/m/Y H:i'),
                'method' => $order->method,
                'customer_id' => $order->customer_id,
                'products_count' => $order->products->count()
            ];
        })->toArray();
    }

    /**
     * Đồng bộ một đơn hàng cụ thể
     */
    public function syncOrder(int $orderId): array
    {
        try {
            $order = Order::findOrFail($orderId);
            
            if ($order->products->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'Đơn hàng không có sản phẩm',
                    'order_id' => $orderId
                ];
            }

            $createdCount = 0;
            $skippedCount = 0;

            foreach ($order->products as $product) {
                // Kiểm tra xem đã có production record cho sản phẩm này chưa
                $existingProduction = Production::where('order_id', $order->id)
                    ->where('product_id', $product->id)
                    ->first();
                    
                if ($existingProduction) {
                    $skippedCount++;
                    continue;
                }
                
                // Lấy thông tin từ pivot table
                $quantity = $product->pivot->qty ?? 1;
                
                // Tìm mã PO đúng cho sản phẩm này từ po_codes array
                $poCode = $this->findPOCodeForProduct($order, $product->id);
                
                // Xác định group dựa trên tên sản phẩm
                $group = $this->determineGroup($product);
                
                // Tạo production record
                Production::create([
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'product_id' => $product->id,
                    'po_code' => $poCode,
                    'quantity' => $quantity,
                    'group' => $group,
                    'status' => 'pending',
                    'branch' => 'main',
                ]);
                
                $createdCount++;
            }

            Log::info('Order synced manually', [
                'order_id' => $orderId,
                'order_code' => $order->code,
                'created_count' => $createdCount,
                'skipped_count' => $skippedCount
            ]);

            return [
                'success' => true,
                'message' => "Đồng bộ thành công: tạo {$createdCount} production records, bỏ qua {$skippedCount} records đã tồn tại",
                'order_id' => $orderId,
                'created_count' => $createdCount,
                'skipped_count' => $skippedCount
            ];

        } catch (\Exception $e) {
            Log::error('Failed to sync order manually', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Lỗi khi đồng bộ: ' . $e->getMessage(),
                'order_id' => $orderId
            ];
        }
    }

    /**
     * Đồng bộ tất cả đơn hàng thiếu
     */
    public function syncAllMissingOrders(): array
    {
        $missingOrders = Order::whereDoesntHave('productions')
            ->whereHas('products')
            ->get();

        $totalProcessed = 0;
        $totalCreated = 0;
        $totalErrors = 0;

        foreach ($missingOrders as $order) {
            try {
                $result = $this->syncOrder($order->id);
                $totalProcessed++;
                
                if ($result['success']) {
                    $totalCreated += $result['created_count'];
                } else {
                    $totalErrors++;
                }
            } catch (\Exception $e) {
                $totalErrors++;
                Log::error('Error in batch sync', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::info('Batch sync completed', [
            'total_processed' => $totalProcessed,
            'total_created' => $totalCreated,
            'total_errors' => $totalErrors
        ]);

        return [
            'success' => $totalErrors === 0,
            'message' => "Xử lý {$totalProcessed} đơn hàng: tạo {$totalCreated} production records, {$totalErrors} lỗi",
            'total_processed' => $totalProcessed,
            'total_created' => $totalCreated,
            'total_errors' => $totalErrors
        ];
    }

    /**
     * Lấy thống kê đồng bộ với cache
     */
    public function getCachedSyncStats(): array
    {
        return Cache::remember('production_sync_stats', 300, function () { // Cache 5 phút
            return $this->checkSyncStatus();
        });
    }

    /**
     * Xóa cache thống kê
     */
    public function clearSyncStatsCache(): void
    {
        Cache::forget('production_sync_stats');
    }

    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     */
    private function findPOCodeForProduct(Order $order, $productId): string
    {
        // Nếu có po_codes (JSON array), tìm mã PO phù hợp
        if ($order->po_codes && is_array($order->po_codes)) {
            foreach ($order->po_codes as $poData) {
                if (isset($poData['products']) && is_array($poData['products'])) {
                    foreach ($poData['products'] as $productInfo) {
                        if (isset($productInfo['id']) && $productInfo['id'] == $productId) {
                            return $poData['po_code'];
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
}


