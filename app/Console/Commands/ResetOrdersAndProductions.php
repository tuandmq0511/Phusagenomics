<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetOrdersAndProductions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:reset-orders-productions {--force : Force reset without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset orders and productions tables and all related data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = $this->option('force');

        if (!$force) {
            $this->warn('⚠️  CẢNH BÁO: Lệnh này sẽ xóa TẤT CẢ dữ liệu trong bảng orders, productions và các bảng liên quan!');
            $this->info('Các bảng sẽ bị ảnh hưởng:');
            $this->line('  - orders');
            $this->line('  - order_product');
            $this->line('  - order_paymentable');
            $this->line('  - order_product_files');
            $this->line('  - order_notifications');
            $this->line('  - productions');
            $this->line('  - oligo_sequences (order_id sẽ được set null)');
            
            if (!$this->confirm('Bạn có chắc chắn muốn tiếp tục?', false)) {
                $this->info('Đã hủy thao tác.');
                return self::SUCCESS;
            }
        }

        $this->info('🔄 Bắt đầu reset dữ liệu quản lý đơn hàng và sản xuất...');

        try {
            // Tắt foreign key checks tạm thời
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // ========== RESET ORDERS ==========
            $this->info('');
            $this->info('📦 === RESET DỮ LIỆU ĐƠN HÀNG ===');
            
            // 1. Xóa dữ liệu trong các bảng liên quan đến orders
            $this->info('📦 Đang xóa dữ liệu trong order_product_files...');
            if (Schema::hasTable('order_product_files')) {
                $count = DB::table('order_product_files')->count();
                DB::table('order_product_files')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong order_product_files");
            }

            $this->info('📦 Đang xóa dữ liệu trong order_product...');
            if (Schema::hasTable('order_product')) {
                $count = DB::table('order_product')->count();
                DB::table('order_product')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong order_product");
            }

            $this->info('📦 Đang xóa dữ liệu trong order_paymentable...');
            if (Schema::hasTable('order_paymentable')) {
                $count = DB::table('order_paymentable')->count();
                DB::table('order_paymentable')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong order_paymentable");
            }

            $this->info('📦 Đang xóa dữ liệu trong order_notifications...');
            if (Schema::hasTable('order_notifications')) {
                $count = DB::table('order_notifications')->count();
                DB::table('order_notifications')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong order_notifications");
            }

            // 2. Xử lý oligo_sequences (set null order_id)
            $this->info('📦 Đang xử lý oligo_sequences...');
            if (Schema::hasTable('oligo_sequences')) {
                if (Schema::hasColumn('oligo_sequences', 'order_id')) {
                    $count = DB::table('oligo_sequences')->whereNotNull('order_id')->count();
                    DB::table('oligo_sequences')->whereNotNull('order_id')->update(['order_id' => null]);
                    $this->line("   ✅ Đã set null order_id cho {$count} bản ghi oligo_sequences");
                }
            }

            // 3. Xử lý các bảng transactions liên quan (nếu có)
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

            // 4. Cuối cùng, truncate bảng orders
            $this->info('📦 Đang xóa dữ liệu trong orders...');
            if (Schema::hasTable('orders')) {
                $count = DB::table('orders')->count();
                DB::table('orders')->truncate();
                $this->line("   ✅ Đã xóa {$count} bản ghi trong orders");
            } else {
                $this->warn('⚠️  Bảng orders không tồn tại!');
            }

            // ========== RESET PRODUCTIONS ==========
            $this->info('');
            $this->info('📦 === RESET DỮ LIỆU SẢN XUẤT ===');
            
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

            $this->info('');
            $this->info('✅ Đã reset dữ liệu quản lý đơn hàng và sản xuất thành công!');
            return self::SUCCESS;

        } catch (\Exception $e) {
            // Đảm bảo bật lại foreign key checks nếu có lỗi
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Exception $e2) {
                // Ignore
            }
            $this->error('❌ Lỗi khi reset dữ liệu: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return self::FAILURE;
        }
    }
}












































