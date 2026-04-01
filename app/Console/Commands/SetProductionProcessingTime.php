<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Production;
use Carbon\Carbon;

class SetProductionProcessingTime extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'production:set-time 
                            {id : ID của production}
                            {--hours= : Số giờ trước (ví dụ: 170 để set 170 giờ trước)}
                            {--days= : Số ngày trước (ví dụ: 7 để set 7 ngày trước)}
                            {--datetime= : Thời gian cụ thể (format: Y-m-d H:i:s, ví dụ: 2026-01-19 10:00:00)}
                            {--reset : Reset về thời gian hiện tại}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Đặt thời gian bắt đầu xử lý (processing_started_at) cho production để test';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $id = $this->argument('id');
        $production = Production::find($id);
        
        if (!$production) {
            $this->error("❌ Không tìm thấy production với ID: {$id}");
            return 1;
        }
        
        $this->info("📦 Production ID: {$id}");
        $this->info("   Đơn hàng: #" . ($production->order->code ?? 'N/A'));
        $this->info("   Trạng thái hiện tại: {$production->status}");
        $this->info("   Thời gian xử lý hiện tại: " . ($production->processing_started_at ? $production->processing_started_at->format('d/m/Y H:i:s') : 'Chưa có'));
        $this->newLine();
        
        $newTime = null;
        
        // Reset về thời gian hiện tại
        if ($this->option('reset')) {
            $newTime = now();
            $this->info("🔄 Reset về thời gian hiện tại");
        }
        // Set theo datetime cụ thể
        elseif ($this->option('datetime')) {
            try {
                $newTime = Carbon::createFromFormat('Y-m-d H:i:s', $this->option('datetime'));
                $this->info("📅 Đặt thời gian cụ thể: " . $newTime->format('d/m/Y H:i:s'));
            } catch (\Exception $e) {
                $this->error("❌ Format datetime không đúng. Sử dụng: Y-m-d H:i:s (ví dụ: 2026-01-19 10:00:00)");
                return 1;
            }
        }
        // Set theo số ngày trước
        elseif ($this->option('days')) {
            $days = (int) $this->option('days');
            $newTime = now()->subDays($days);
            $this->info("📆 Đặt thời gian: {$days} ngày trước (" . $newTime->format('d/m/Y H:i:s') . ")");
        }
        // Set theo số giờ trước
        elseif ($this->option('hours')) {
            $hours = (int) $this->option('hours');
            $newTime = now()->subHours($hours);
            $this->info("⏰ Đặt thời gian: {$hours} giờ trước (" . $newTime->format('d/m/Y H:i:s') . ")");
        }
        else {
            $this->error("❌ Vui lòng chỉ định một trong các options:");
            $this->line("   --hours=170      : Set 170 giờ trước");
            $this->line("   --days=7         : Set 7 ngày trước");
            $this->line("   --datetime=...   : Set thời gian cụ thể (Y-m-d H:i:s)");
            $this->line("   --reset          : Reset về thời gian hiện tại");
            return 1;
        }
        
        // Cập nhật thời gian
        $production->update(['processing_started_at' => $newTime]);
        
        // Tính toán thời gian xử lý
        $processingHours = $production->getProcessingDurationHours();
        $processingDays = $processingHours ? round($processingHours / 24, 1) : 0;
        
        $this->newLine();
        $this->info("✅ Đã cập nhật thành công!");
        $this->line("   Thời gian mới: " . $newTime->format('d/m/Y H:i:s'));
        $this->line("   Đã xử lý: {$processingHours} giờ ({$processingDays} ngày)");
        
        // Hiển thị cảnh báo nếu cần
        if ($processingHours >= 168) {
            $this->warn("⚠️  CẢNH BÁO: Đơn hàng đã xử lý quá 1 tuần!");
        } elseif ($processingHours >= 120) {
            $this->info("ℹ️  Cảnh báo sớm: Đơn hàng sắp xử lý quá 1 tuần");
        }
        
        return 0;
    }
}
