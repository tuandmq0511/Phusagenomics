<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetProductionsTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'productions:reset {--force : Force reset without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset productions table';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = $this->option('force');

        if (!$force) {
            $this->warn('⚠️  CẢNH BÁO: Lệnh này sẽ xóa TẤT CẢ dữ liệu trong bảng productions!');
            $this->info('Bảng sẽ bị ảnh hưởng:');
            $this->line('  - productions');
            
            if (!$this->confirm('Bạn có chắc chắn muốn tiếp tục?', false)) {
                $this->info('Đã hủy thao tác.');
                return self::SUCCESS;
            }
        }

        $this->info('🔄 Bắt đầu reset bảng productions...');

        try {
            // Tắt foreign key checks tạm thời để đảm bảo truncate hoạt động
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // Truncate bảng productions
            $this->info('📦 Đang xóa dữ liệu trong productions...');
            if (Schema::hasTable('productions')) {
                $count = DB::table('productions')->count();
                DB::table('productions')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong productions");
            } else {
                $this->warn('⚠️  Bảng productions không tồn tại!');
            }

            // Bật lại foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            $this->info('✅ Đã reset bảng productions thành công!');
            return self::SUCCESS;

        } catch (\Exception $e) {
            // Đảm bảo bật lại foreign key checks nếu có lỗi
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Exception $e2) {
                // Ignore
            }
            $this->error('❌ Lỗi khi reset bảng productions: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return self::FAILURE;
        }
    }
}


