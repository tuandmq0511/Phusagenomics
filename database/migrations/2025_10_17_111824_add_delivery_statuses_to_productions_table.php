<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('productions')) {
            return;
        }
        
        // Thêm các trạng thái mới: waiting_delivery, delivered
        DB::statement("ALTER TABLE productions MODIFY COLUMN status ENUM('pending', 'processing', 'completed', 'cancelled', 'waiting_delivery', 'delivered') DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Chuyển các trạng thái mới về completed trước khi rollback
        DB::statement("UPDATE productions SET status = 'completed' WHERE status IN ('waiting_delivery', 'delivered')");
        
        // Rollback về enum cũ
        DB::statement("ALTER TABLE productions MODIFY COLUMN status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending'");
    }
};
