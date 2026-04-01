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
        if (!Schema::hasTable('wards')) {
            return;
        }
        
        // Xóa toàn bộ dữ liệu wards cũ
        // Chỉ giữ lại wards của Cần Thơ (92xxx) và Đà Nẵng (48xxx)
        DB::statement("
            DELETE FROM wards 
            WHERE province_code NOT IN ('92', '48')
        ");
        
        // Hoặc nếu muốn xóa tất cả và chỉ giữ lại data mới
        // DB::table('wards')->truncate();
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

