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
        // Xóa tỉnh Bình Phước vì đã gộp vào Đồng Nai
        if (Schema::hasTable('wards')) {
            DB::statement("DELETE FROM wards WHERE province_code = '37'");
        }
        if (Schema::hasTable('provinces')) {
            DB::statement("DELETE FROM provinces WHERE code = '37'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không thể rollback
    }
};




