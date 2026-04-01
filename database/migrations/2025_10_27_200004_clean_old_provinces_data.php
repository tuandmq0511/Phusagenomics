<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('provinces')) {
            return;
        }
        
        // Xóa toàn bộ dữ liệu provinces cũ
        // Chỉ giữ lại Cần Thơ (92) và Đà Nẵng (48)
        DB::statement("
            DELETE FROM provinces 
            WHERE code NOT IN ('92', '48')
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không thể khôi phục dữ liệu đã xóa
        // Migration này là one-way
    }
};

