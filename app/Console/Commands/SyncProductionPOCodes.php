<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Production;
use Illuminate\Support\Facades\Log;

class SyncProductionPOCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'production:sync-po-codes {--order_id=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Đồng bộ mã PO từ orders.po_codes sang productions.po_code';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Bắt đầu đồng bộ mã PO cho production records...');
        
        // Lấy order cụ thể hoặc tất cả orders
        $orderId = $this->option('order_id');
        
        if ($orderId) {
            $orders = Order::where('id', $orderId)->get();
            if ($orders->isEmpty()) {
                $this->error("Không tìm thấy order với ID: {$orderId}");
                return Command::FAILURE;
            }
        } else {
            // Lấy tất cả orders có po_codes
            $orders = Order::whereNotNull('po_codes')->get();
        }
        
        $this->info("Tìm thấy {$orders->count()} đơn hàng cần xử lý");
        
        $bar = $this->output->createProgressBar($orders->count());
        $bar->start();
        
        $updatedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        
        foreach ($orders as $order) {
            try {
                $result = $this->syncOrderProductions($order);
                $updatedCount += $result['updated'];
                $skippedCount += $result['skipped'];
            } catch (\Exception $e) {
                $errorCount++;
                Log::error('Lỗi đồng bộ PO codes cho order', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine(2);
        
        $this->info("✓ Hoàn thành!");
        $this->table(
            ['Thống kê', 'Số lượng'],
            [
                ['Đã cập nhật', $updatedCount],
                ['Bỏ qua', $skippedCount],
                ['Lỗi', $errorCount],
            ]
        );
        
        return Command::SUCCESS;
    }
    
    /**
     * Đồng bộ mã PO cho productions của một order
     */
    private function syncOrderProductions(Order $order): array
    {
        $updated = 0;
        $skipped = 0;
        
        // Lấy tất cả productions của order này
        $productions = $order->productions;
        
        if ($productions->isEmpty()) {
            return ['updated' => 0, 'skipped' => 0];
        }
        
        // Nếu không có po_codes array, bỏ qua
        if (!$order->po_codes || !is_array($order->po_codes)) {
            return ['updated' => 0, 'skipped' => $productions->count()];
        }
        
        // Duyệt qua từng production
        foreach ($productions as $production) {
            $newPOCode = $this->findPOCodeForProduct($order, $production->product_id);
            
            // Chỉ cập nhật nếu mã PO khác với hiện tại
            if ($newPOCode && $newPOCode !== $production->po_code) {
                $oldPOCode = $production->po_code;
                $production->update(['po_code' => $newPOCode]);
                
                Log::info('Đã cập nhật mã PO cho production', [
                    'production_id' => $production->id,
                    'order_id' => $order->id,
                    'product_id' => $production->product_id,
                    'old_po_code' => $oldPOCode,
                    'new_po_code' => $newPOCode
                ]);
                
                $updated++;
            } else {
                $skipped++;
            }
        }
        
        return ['updated' => $updated, 'skipped' => $skipped];
    }
    
    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     */
    private function findPOCodeForProduct(Order $order, $productId): ?string
    {
        $poCodeFromProducts = resolvePOCodeForOrderProduct($order, $productId);
        if (!empty($poCodeFromProducts)) {
            return $poCodeFromProducts;
        }
        
        return $order->po_code ?? null;
    }
}


