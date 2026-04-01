<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetOrderProductTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'order-product:reset {--force : Force reset without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset order_product table and related data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = $this->option('force');

        if (!$force) {
            $this->warn('⚠️  CẢNH BÁO: Lệnh này sẽ xóa TẤT CẢ dữ liệu trong bảng order_product và các bảng liên quan!');
            $this->info('Các bảng sẽ bị ảnh hưởng:');
            $this->line('  - order_product');
            $this->line('  - order_product_files');
            
            if (!$this->confirm('Bạn có chắc chắn muốn tiếp tục?', false)) {
                $this->info('Đã hủy thao tác.');
                return self::SUCCESS;
            }
        }

        $this->info('🔄 Bắt đầu reset bảng order_product...');

        try {
            // Tắt foreign key checks tạm thời
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // 1. Xóa dữ liệu trong order_product_files trước (có foreign key đến order_product)
            $this->info('📦 Đang xóa dữ liệu trong order_product_files...');
            if (Schema::hasTable('order_product_files')) {
                $count = DB::table('order_product_files')->count();
                DB::table('order_product_files')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong order_product_files");
            }

            // 2. Truncate bảng order_product
            $this->info('📦 Đang xóa dữ liệu trong order_product...');
            if (Schema::hasTable('order_product')) {
                $count = DB::table('order_product')->count();
                DB::table('order_product')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong order_product");
            } else {
                $this->warn('⚠️  Bảng order_product không tồn tại!');
            }

            // Bật lại foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            $this->info('✅ Đã reset bảng order_product thành công!');
            return self::SUCCESS;

        } catch (\Exception $e) {
            // Đảm bảo bật lại foreign key checks nếu có lỗi
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Exception $e2) {
                // Ignore
            }
            $this->error('❌ Lỗi khi reset bảng order_product: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return self::FAILURE;
        }
    }
}


