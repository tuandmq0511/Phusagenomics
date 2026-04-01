<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tạo virtual/generated column từ JSON field notes->distribution_id
     * để có thể tạo index và query nhanh hơn
     */
    public function up(): void
    {
        // Check if column already exists
        if (!Schema::hasColumn('orders', 'distribution_id_virtual')) {
            // MySQL 5.7+ hỗ trợ generated columns
            DB::statement('
                ALTER TABLE orders 
                ADD COLUMN distribution_id_virtual INT UNSIGNED 
                AS (CAST(JSON_EXTRACT(notes, "$.distribution_id") AS UNSIGNED)) STORED
            ');
            
            // Tạo index cho virtual column
            Schema::table('orders', function (Blueprint $table) {
                $table->index('distribution_id_virtual', 'idx_orders_distribution_id_virtual');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop index trước
            $table->dropIndex('idx_orders_distribution_id_virtual');
            // Drop column
            $table->dropColumn('distribution_id_virtual');
        });
    }
};





