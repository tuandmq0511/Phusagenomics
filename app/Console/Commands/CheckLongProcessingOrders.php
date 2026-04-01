<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Production;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CheckLongProcessingOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:check-overdue 
                            {--test : Chạy test mode để xem tất cả productions đang xử lý}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kiểm tra và cảnh báo các đơn hàng quá hạn xử lý (dựa trên deadline từ sản phẩm)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("🔍 Đang kiểm tra đơn hàng quá hạn xử lý...");
        $this->info("   - Deadline tính từ: Ngày thêm vào Quản lý sản xuất + Số ngày deadline (từ sản phẩm) + 1 ngày");
        $this->info("   - Chỉ cảnh báo khi chưa hoàn thành (loại trừ: completed, shipping)");
        $this->newLine();
        
        // Lấy tất cả productions chưa hoàn thành và kiểm tra quá hạn
        // Tính deadline từ khi thêm vào Quản lý sản xuất (created_at)
        $productions = Production::whereNotIn('status', ['completed', 'shipping'])
            ->with(['order', 'customer', 'product']) // Load product để lấy deadline
            ->get()
            ->map(function($production) {
                // Load assignedUser sau khi get để tránh lỗi
                if ($production->assigned_user_id && $production->assigned_user_type) {
                    if ($production->assigned_user_type === 'user') {
                        $production->setRelation('assignedUser', \App\Models\User::find($production->assigned_user_id));
                    } elseif ($production->assigned_user_type === 'customer') {
                        $production->setRelation('assignedUser', \App\Models\Customer::find($production->assigned_user_id));
                    }
                }
                return $production;
            });
        
        // Nhóm theo order_id để chỉ hiển thị 1 cảnh báo cho mỗi đơn hàng
        $overdueOrders = $productions
            ->filter(function($production) {
                return $production->isOverdue();
            })
            ->groupBy('order_id')
            ->map(function($productions) {
                // Lấy production quá hạn nhiều nhất
                return $productions->sortByDesc(function($production) {
                    $daysOverdue = $production->getDaysUntilDeadline();
                    return $daysOverdue !== null ? abs($daysOverdue) : 0;
                })->first();
            });
        
        $alertCount = 0;
        
        foreach ($overdueOrders as $production) {
            $order = $production->order;
            if (!$order) continue;
            
            $daysOverdue = $production->getDaysUntilDeadline();
            $deadline = $production->getProcessingDeadline();
            
            // Load assignedUser an toàn
            $assignedUser = null;
            if ($production->assigned_user_id && $production->assigned_user_type) {
                if ($production->assigned_user_type === 'user') {
                    $assignedUser = \App\Models\User::find($production->assigned_user_id);
                } elseif ($production->assigned_user_type === 'customer') {
                    $assignedUser = \App\Models\Customer::find($production->assigned_user_id);
                }
            }
            $processorName = $assignedUser ? 
                ($assignedUser->name ?? ($assignedUser->email ?? 'Không xác định')) : 
                'Chưa được gán';
            
            $orderCode = $order ? ($order->code ?? 'N/A') : 'N/A';
            $daysOverdueAbs = $daysOverdue !== null ? abs($daysOverdue) : 0;
            $deadlineText = $deadline ? $deadline->format('d/m/Y') : 'N/A';
            
            $startDate = $production->processing_started_at ?? $production->created_at;
            $startDateText = $startDate ? $startDate->format('d/m/Y H:i') : 'N/A';
            $startLabel = $production->processing_started_at ? 'Bắt đầu xử lý' : 'Thêm vào Quản lý sản xuất';
            
            $alertCount++;
            $this->warn("⚠️  ĐƠN HÀNG QUÁ HẠN:");
            $this->line("   - Đơn hàng: #{$orderCode}");
            $this->line("   - Quá hạn: {$daysOverdueAbs} ngày");
            $this->line("   - Deadline: {$deadlineText}");
            $this->line("   - Người xử lý: {$processorName}");
            $this->line("   - {$startLabel}: {$startDateText}");
            
            // Log để admin có thể xem trong hệ thống
            Log::warning('Đơn hàng quá hạn xử lý', [
                'order_id' => $production->order_id,
                'order_code' => $order->code ?? null,
                'production_id' => $production->id,
                'days_overdue' => $daysOverdue,
                'deadline' => $deadline,
                'assigned_user_id' => $production->assigned_user_id,
                'assigned_user_type' => $production->assigned_user_type,
                'processing_started_at' => $production->processing_started_at
            ]);
        }
        
        // Test mode: hiển thị tất cả productions đang xử lý
        if ($this->option('test')) {
            $this->newLine();
            $this->info("📊 TEST MODE - Tất cả productions chưa hoàn thành:");
            foreach ($productions as $production) {
                $order = $production->order;
                $deadline = $production->getProcessingDeadline();
                $daysUntilDeadline = $production->getDaysUntilDeadline();
                $isOverdue = $production->isOverdue();
                
                $status = $isOverdue ? '🔴 QUÁ HẠN' : '✅ Đúng hạn';
                $deadlineText = $deadline ? $deadline->format('d/m/Y') : 'Chưa có deadline';
                $daysText = $daysUntilDeadline !== null ? 
                    ($daysUntilDeadline < 0 ? abs($daysUntilDeadline) . ' ngày quá hạn' : $daysUntilDeadline . ' ngày còn lại') : 
                    'N/A';
                
                $orderCode = $order ? ($order->code ?? 'N/A') : 'N/A';
                $this->line("   {$status} - Production #{$production->id} - Đơn hàng #{$orderCode} - {$daysText} - Deadline: {$deadlineText}");
            }
        }
        
        $this->newLine();
        $this->info("✅ Hoàn thành kiểm tra:");
        $this->line("   - Đơn hàng quá hạn: {$alertCount} đơn hàng");
        
        // Trả về số lượng để có thể dùng trong scheduled task
        return $alertCount;
    }
}
