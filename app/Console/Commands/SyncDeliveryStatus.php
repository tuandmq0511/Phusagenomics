<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Production;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncDeliveryStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:delivery-status {--dry-run : Chỉ hiển thị kết quả mà không cập nhật}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Đồng bộ trạng thái giao hàng từ đơn hàng sang production';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        
        if ($isDryRun) {
            $this->info('🔍 CHẠY Ở CHẾ ĐỘ DRY-RUN (không cập nhật dữ liệu)');
        } else {
            $this->info('🚀 BẮT ĐẦU ĐỒNG BỘ TRẠNG THÁI GIAO HÀNG');
        }
        
        $this->newLine();
        
        // Tìm tất cả đơn hàng có mã vận đơn
        $ordersWithTracking = Order::whereNotNull('tracking_code')
            ->where('tracking_code', '!=', '')
            ->get();
            
        $this->info("Tìm thấy {$ordersWithTracking->count()} đơn hàng có mã vận đơn");
        $this->newLine();
        
        $updatedCount = 0;
        $totalProductions = 0;
        
        foreach ($ordersWithTracking as $order) {
            $this->line("📦 Đơn hàng {$order->id} ({$order->code})");
            $this->line("   Tracking: {$order->tracking_code}");
            $this->line("   Delivery: {$order->delivery}");
            
            $productions = $order->productions;
            $this->line("   Productions: {$productions->count()}");
            
            if ($productions->isEmpty()) {
                $this->warn("   ⚠️  Không có production records");
                $this->newLine();
                continue;
            }
            
            $pendingCount = $productions->where('status', 'pending')->count();
            $completedCount = $productions->where('status', 'completed')->count();
            $processingCount = $productions->where('status', 'processing')->count();
            $shippingCount = $productions->where('status', 'shipping')->count();
            $deliveredCount = $productions->where('status', 'delivered')->count();
            
            $this->line("   - Pending: {$pendingCount}");
            $this->line("   - Completed: {$completedCount}");
            $this->line("   - Processing: {$processingCount}");
            $this->line("   - Shipping: {$shippingCount}");
            $this->line("   - Delivered: {$deliveredCount}");
            
            // Cập nhật trạng thái production
            $needsUpdate = false;
            $orderUpdatedCount = 0;
            
            foreach ($productions as $production) {
                $oldStatus = $production->status;
                $newStatus = null;
                
                // Logic cập nhật trạng thái
                if ($order->delivery === 'delivered') {
                    // Nếu đã giao hàng, chuyển tất cả sang delivered
                    if (in_array($production->status, ['pending', 'completed', 'processing', 'shipping'])) {
                        $newStatus = 'delivered';
                    }
                } elseif ($order->delivery === 'shipping' && $order->tracking_code) {
                    // Nếu đang giao hàng, chuyển sang shipping (đang giao hàng)
                    if (in_array($production->status, ['pending', 'completed', 'processing'])) {
                        $newStatus = 'shipping';
                    }
                }
                
                if ($newStatus && $newStatus !== $oldStatus) {
                    if ($isDryRun) {
                        $this->line("   🔍 Production {$production->id}: {$oldStatus} → {$newStatus} (DRY-RUN)");
                    } else {
                        try {
                            DB::beginTransaction();
                            
                            $production->update(['status' => $newStatus]);
                            
                            DB::commit();
                            
                            $this->line("   ✅ Production {$production->id}: {$oldStatus} → {$newStatus}");
                            $orderUpdatedCount++;
                            
                        } catch (\Exception $e) {
                            DB::rollBack();
                            $this->error("   ❌ Lỗi cập nhật Production {$production->id}: " . $e->getMessage());
                        }
                    }
                    $needsUpdate = true;
                }
            }
            
            if ($needsUpdate) {
                if ($isDryRun) {
                    $this->line("   🔍 Sẽ cập nhật {$orderUpdatedCount} production records (DRY-RUN)");
                } else {
                    $updatedCount++;
                    $totalProductions += $orderUpdatedCount;
                    $this->line("   ✅ Đã cập nhật {$orderUpdatedCount} production records");
                }
            } else {
                $this->line("   ℹ️  Không cần cập nhật");
            }
            
            $this->newLine();
        }
        
        // Hiển thị kết quả
        $this->info("=== KẾT QUẢ ===");
        $this->line("Tổng đơn hàng có mã vận đơn: {$ordersWithTracking->count()}");
        
        if ($isDryRun) {
            $this->line("Đơn hàng sẽ được cập nhật: {$updatedCount}");
            $this->line("Production records sẽ được cập nhật: {$totalProductions}");
            $this->warn("🔍 Đây là chế độ DRY-RUN - không có dữ liệu nào được thay đổi");
        } else {
            $this->line("Đơn hàng đã cập nhật: {$updatedCount}");
            $this->line("Production records đã cập nhật: {$totalProductions}");
        }
        
        // Kiểm tra lại sau khi cập nhật
        if (!$isDryRun) {
            $this->newLine();
            $this->info("=== KIỂM TRA LẠI ===");
            
            $stillPendingCount = 0;
            foreach ($ordersWithTracking as $order) {
                $pendingProductions = $order->productions->where('status', 'pending');
                if ($pendingProductions->count() > 0) {
                    $stillPendingCount++;
                    $this->error("❌ Order {$order->id} vẫn có {$pendingProductions->count()} production ở trạng thái pending");
                }
            }
            
            if ($stillPendingCount === 0) {
                $this->info("✅ Tất cả đơn hàng có mã vận đơn đã được cập nhật trạng thái phù hợp!");
            } else {
                $this->warn("⚠️  Vẫn còn {$stillPendingCount} đơn hàng chưa được cập nhật đầy đủ");
            }
        }
        
        // Ghi log
        Log::info('Delivery status sync completed', [
            'orders_processed' => $ordersWithTracking->count(),
            'orders_updated' => $updatedCount,
            'productions_updated' => $totalProductions,
            'is_dry_run' => $isDryRun
        ]);
        
        return 0;
    }
}
