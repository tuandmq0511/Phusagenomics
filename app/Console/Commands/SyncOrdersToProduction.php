<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Production;
use Illuminate\Support\Facades\Log;

class SyncOrdersToProduction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:orders-production 
                            {--dry-run : Chỉ kiểm tra mà không thực hiện đồng bộ}
                            {--force : Bắt buộc đồng bộ tất cả đơn hàng}
                            {--order-id= : Chỉ đồng bộ đơn hàng cụ thể}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Đồng bộ đơn hàng với quản lý sản xuất - đảm bảo mọi đơn hàng đều có production records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('=== ĐỒNG BỘ ĐƠN HÀNG VỚI QUẢN LÝ SẢN XUẤT ===');
        $this->newLine();

        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        $orderId = $this->option('order-id');

        if ($dryRun) {
            $this->warn('🔍 CHẾ ĐỘ KIỂM TRA (DRY RUN) - Không thực hiện thay đổi');
            $this->newLine();
        }

        // Lấy đơn hàng cần xử lý
        if ($orderId) {
            $orders = Order::where('id', $orderId)->get();
            if ($orders->isEmpty()) {
                $this->error("Không tìm thấy đơn hàng với ID: {$orderId}");
                return 1;
            }
            $this->info("Chỉ xử lý đơn hàng ID: {$orderId}");
        } else {
            if ($force) {
                $orders = Order::all();
                $this->info('Bắt buộc đồng bộ tất cả đơn hàng');
            } else {
                $orders = Order::whereDoesntHave('productions')->get();
                $this->info('Chỉ xử lý đơn hàng thiếu production records');
            }
        }

        $this->newLine();
        $this->info("Tìm thấy {$orders->count()} đơn hàng cần xử lý");
        $this->newLine();

        if ($orders->isEmpty()) {
            $this->info('✅ Tất cả đơn hàng đã có production records!');
            return 0;
        }

        $successCount = 0;
        $errorCount = 0;
        $skippedCount = 0;

        $progressBar = $this->output->createProgressBar($orders->count());
        $progressBar->start();

        foreach ($orders as $order) {
            try {
                $result = $this->processOrder($order, $dryRun);
                
                if ($result === 'success') {
                    $successCount++;
                } elseif ($result === 'skipped') {
                    $skippedCount++;
                } else {
                    $errorCount++;
                }
                
            } catch (\Exception $e) {
                $errorCount++;
                Log::error('Sync command error', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
            
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Hiển thị kết quả
        $this->info('=== KẾT QUẢ ===');
        $this->info("✅ Thành công: {$successCount} đơn hàng");
        if ($skippedCount > 0) {
            $this->warn("⚠️  Bỏ qua: {$skippedCount} đơn hàng");
        }
        if ($errorCount > 0) {
            $this->error("❌ Lỗi: {$errorCount} đơn hàng");
        }

        // Kiểm tra lại sau khi đồng bộ
        if (!$dryRun) {
            $remainingMissing = Order::whereDoesntHave('productions')->count();
            if ($remainingMissing === 0) {
                $this->info('🎉 Tất cả đơn hàng đã có production records!');
            } else {
                $this->warn("⚠️  Vẫn còn {$remainingMissing} đơn hàng thiếu production records");
            }
        }

        $this->newLine();
        $this->info('=== HOÀN THÀNH ===');

        return $errorCount > 0 ? 1 : 0;
    }

    /**
     * Xử lý một đơn hàng
     */
    private function processOrder(Order $order, bool $dryRun): string
    {
        // Kiểm tra sản phẩm trong đơn hàng
        $products = $order->products;
        
        if ($products->isEmpty()) {
            return 'skipped'; // Bỏ qua đơn hàng không có sản phẩm
        }

        // Kiểm tra production records hiện tại
        $existingProductions = Production::where('order_id', $order->id)->get();
        
        if ($existingProductions->count() >= $products->count()) {
            return 'skipped'; // Đã có đủ production records
        }

        if ($dryRun) {
            $this->line("  [DRY RUN] Sẽ tạo production records cho đơn hàng {$order->code}");
            return 'success';
        }

        $createdCount = 0;

        // Tạo production record cho từng sản phẩm
        foreach ($products as $product) {
            // Kiểm tra xem đã có production record cho sản phẩm này chưa
            $existingProduction = Production::where('order_id', $order->id)
                ->where('product_id', $product->id)
                ->first();
                
            if ($existingProduction) {
                continue; // Đã có production record cho sản phẩm này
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

        if ($createdCount > 0) {
            Log::info('Production records created via sync command', [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'created_count' => $createdCount
            ]);
        }

        return 'success';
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
        
        // Fallback: sử dụng po_code cũ (single string) nếu không tìm thấy trong po_codes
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