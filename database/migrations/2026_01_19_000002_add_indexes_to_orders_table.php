<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Thêm indexes cho các columns thường được search/filter trong orders table
     * để tăng tốc độ query
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Index cho search/filter thường dùng
            if (!$this->hasIndex('orders', 'idx_orders_code')) {
                $table->index('code', 'idx_orders_code');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_phone')) {
                $table->index('phone', 'idx_orders_phone');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_email')) {
                $table->index('email', 'idx_orders_email');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_tracking_code')) {
                $table->index('tracking_code', 'idx_orders_tracking_code');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_po_code')) {
                $table->index('po_code', 'idx_orders_po_code');
            }
            
            // Index cho sorting thường dùng
            if (!$this->hasIndex('orders', 'idx_orders_created_at')) {
                $table->index('created_at', 'idx_orders_created_at');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_updated_at')) {
                $table->index('updated_at', 'idx_orders_updated_at');
            }
            
            // Index cho status filter
            if (!$this->hasIndex('orders', 'idx_orders_confirm')) {
                $table->index('confirm', 'idx_orders_confirm');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_delivery')) {
                $table->index('delivery', 'idx_orders_delivery');
            }
            
            if (!$this->hasIndex('orders', 'idx_orders_payment')) {
                $table->index('payment', 'idx_orders_payment');
            }
            
            // Composite index cho filter phổ biến
            if (!$this->hasIndex('orders', 'idx_orders_confirm_delivery_payment')) {
                $table->index(['confirm', 'delivery', 'payment'], 'idx_orders_confirm_delivery_payment');
            }
            
            // Index cho customer_id nếu chưa có
            if (!$this->hasIndex('orders', 'idx_orders_customer_id')) {
                $table->index('customer_id', 'idx_orders_customer_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop tất cả indexes đã tạo
            $indexes = [
                'idx_orders_code',
                'idx_orders_phone',
                'idx_orders_email',
                'idx_orders_tracking_code',
                'idx_orders_po_code',
                'idx_orders_created_at',
                'idx_orders_updated_at',
                'idx_orders_confirm',
                'idx_orders_delivery',
                'idx_orders_payment',
                'idx_orders_confirm_delivery_payment',
                'idx_orders_customer_id',
            ];
            
            foreach ($indexes as $index) {
                if ($this->hasIndex('orders', $index)) {
                    $table->dropIndex($index);
                }
            }
        });
    }
    
    /**
     * Check if an index exists
     */
    private function hasIndex($table, $index): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        
        $result = $connection->select(
            "SELECT COUNT(*) as count 
             FROM information_schema.statistics 
             WHERE table_schema = ? 
             AND table_name = ? 
             AND index_name = ?",
            [$database, $table, $index]
        );
        
        return $result[0]->count > 0;
    }
};





