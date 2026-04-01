<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Thêm indexes cho customers table để tăng tốc độ search/filter
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Index cho search fields
            if (!$this->hasIndex('customers', 'idx_customers_name')) {
                $table->index('name', 'idx_customers_name');
            }
            
            if (!$this->hasIndex('customers', 'idx_customers_email')) {
                $table->index('email', 'idx_customers_email');
            }
            
            if (!$this->hasIndex('customers', 'idx_customers_phone')) {
                $table->index('phone', 'idx_customers_phone');
            }
            
            if (!$this->hasIndex('customers', 'idx_customers_code')) {
                $table->index('code', 'idx_customers_code');
            }
            
            // Index cho sorting
            if (!$this->hasIndex('customers', 'idx_customers_created_at')) {
                $table->index('created_at', 'idx_customers_created_at');
            }
            
            // Index cho publish status
            if (!$this->hasIndex('customers', 'idx_customers_publish')) {
                $table->index('publish', 'idx_customers_publish');
            }
            
            // Index cho customer_catalogue_id nếu chưa có
            if (!$this->hasIndex('customers', 'idx_customers_customer_catalogue_id')) {
                $table->index('customer_catalogue_id', 'idx_customers_customer_catalogue_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $indexes = [
                'idx_customers_name',
                'idx_customers_email',
                'idx_customers_phone',
                'idx_customers_code',
                'idx_customers_created_at',
                'idx_customers_publish',
                'idx_customers_customer_catalogue_id',
            ];
            
            foreach ($indexes as $index) {
                if ($this->hasIndex('customers', $index)) {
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





