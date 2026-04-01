<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetOrdersTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:reset {--force : Force reset without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset orders table and all related data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = $this->option('force');

        if (!$force) {
            $this->warn('⚠️  CẢNH BÁO: Lệnh này sẽ xóa TẤT CẢ dữ liệu trong bảng orders và các bảng liên quan!');
            $this->info('Các bảng sẽ bị ảnh hưởng:');
            $this->line('  - orders');
            $this->line('  - order_product');
            $this->line('  - order_paymentable');
            $this->line('  - order_product_files');
            $this->line('  - order_notifications');
            $this->line('  - productions (order_id sẽ được set null)');
            $this->line('  - oligo_sequences (nếu có order_id)');
            
            if (!$this->confirm('Bạn có chắc chắn muốn tiếp tục?', false)) {
                $this->info('Đã hủy thao tác.');
                return self::SUCCESS;
            }
        }

        $this->info('🔄 Bắt đầu reset bảng orders...');

        try {
            // Tắt foreign key checks tạm thời
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // 1. Xóa dữ liệu trong các bảng liên quan (có cascade delete)
            $this->info('📦 Đang xóa dữ liệu trong order_product_files...');
            if (Schema::hasTable('order_product_files')) {
                DB::table('order_product_files')->truncate();
            }

            $this->info('📦 Đang xóa dữ liệu trong order_product...');
            if (Schema::hasTable('order_product')) {
                DB::table('order_product')->truncate();
            }

            $this->info('📦 Đang xóa dữ liệu trong order_paymentable...');
            if (Schema::hasTable('order_paymentable')) {
                DB::table('order_paymentable')->truncate();
            }

            $this->info('📦 Đang xóa dữ liệu trong order_notifications...');
            if (Schema::hasTable('order_notifications')) {
                DB::table('order_notifications')->truncate();
            }

            // 2. Xử lý productions (set null order_id)
            $this->info('📦 Đang xử lý productions (set null order_id)...');
            if (Schema::hasTable('productions')) {
                $count = DB::table('productions')->whereNotNull('order_id')->count();
                DB::table('productions')->whereNotNull('order_id')->update(['order_id' => null]);
                $this->line("   ✅ Đã set null order_id cho {$count} bản ghi productions");
            }

            // 3. Xử lý oligo_sequences (nếu có order_id)
            $this->info('📦 Đang xử lý oligo_sequences...');
            if (Schema::hasTable('oligo_sequences')) {
                if (Schema::hasColumn('oligo_sequences', 'order_id')) {
                    $count = DB::table('oligo_sequences')->whereNotNull('order_id')->count();
                    DB::table('oligo_sequences')->whereNotNull('order_id')->update(['order_id' => null]);
                    $this->line("   ✅ Đã set null order_id cho {$count} bản ghi oligo_sequences");
                }
            }

            // 4. Xử lý các bảng transactions liên quan (nếu có)
            $this->info('📦 Đang kiểm tra các bảng transactions...');
            $transactionTables = [
                'promotional_account_transactions',
                'accumulated_fund_transactions'
            ];
            
            foreach ($transactionTables as $table) {
                if (Schema::hasTable($table)) {
                    if (Schema::hasColumn($table, 'order_id')) {
                        $count = DB::table($table)->whereNotNull('order_id')->count();
                        if ($count > 0) {
                            // Kiểm tra xem có foreign key constraint không
                            // Nếu có cascade, sẽ tự động xóa, nếu không thì set null
                            try {
                                DB::table($table)->whereNotNull('order_id')->update(['order_id' => null]);
                                $this->line("   ✅ Đã set null order_id cho {$count} bản ghi trong {$table}");
                            } catch (\Exception $e) {
                                $this->warn("   ⚠️  Không thể xử lý {$table}: " . $e->getMessage());
                            }
                        }
                    }
                }
            }

            // 5. Cuối cùng, truncate bảng orders
            $this->info('📦 Đang xóa dữ liệu trong orders...');
            if (Schema::hasTable('orders')) {
                DB::table('orders')->truncate();
            }

            // Bật lại foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            $this->info('✅ Đã reset bảng orders thành công!');
            return self::SUCCESS;

        } catch (\Exception $e) {
            // Đảm bảo bật lại foreign key checks nếu có lỗi
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Exception $e2) {
                // Ignore
            }
            $this->error('❌ Lỗi khi reset bảng orders: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return self::FAILURE;
        }
    }
}

