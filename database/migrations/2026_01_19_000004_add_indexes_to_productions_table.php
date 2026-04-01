<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Thêm indexes cho productions table để tăng tốc độ query
     */
    public function up(): void
    {
        if (!Schema::hasTable('productions')) {
            return;
        }
        
        Schema::table('productions', function (Blueprint $table) {
            // Index cho foreign keys
            if (!$this->hasIndex('productions', 'idx_productions_order_id')) {
                $table->index('order_id', 'idx_productions_order_id');
            }
            
            if (!$this->hasIndex('productions', 'idx_productions_product_id')) {
                $table->index('product_id', 'idx_productions_product_id');
            }
            
            if (!$this->hasIndex('productions', 'idx_productions_customer_id')) {
                $table->index('customer_id', 'idx_productions_customer_id');
            }
            
            if (!$this->hasIndex('productions', 'idx_productions_distribution_id')) {
                $table->index('distribution_id', 'idx_productions_distribution_id');
            }
            
            // Index cho status filter
            if (!$this->hasIndex('productions', 'idx_productions_status')) {
                $table->index('status', 'idx_productions_status');
            }
            
            // Index cho sorting
            if (!$this->hasIndex('productions', 'idx_productions_created_at')) {
                $table->index('created_at', 'idx_productions_created_at');
            }
            
            // Composite index cho filter phổ biến
            if (!$this->hasIndex('productions', 'idx_productions_status_created')) {
                $table->index(['status', 'created_at'], 'idx_productions_status_created');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $indexes = [
                'idx_productions_order_id',
                'idx_productions_product_id',
                'idx_productions_customer_id',
                'idx_productions_distribution_id',
                'idx_productions_status',
                'idx_productions_created_at',
                'idx_productions_status_created',
            ];
            
            foreach ($indexes as $index) {
                if ($this->hasIndex('productions', $index)) {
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
            "SELECT COUNT(*) as count FROM information_schema.statistics 
             WHERE table_schema = ? AND table_name = ? AND index_name = ?",
            [$database, $table, $index]
        );
        
        return $result[0]->count > 0;
    }
};





