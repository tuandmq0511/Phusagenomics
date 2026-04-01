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
        // Xóa tỉnh Phú Yên vì đã gộp vào Đắk Lắk
        if (Schema::hasTable('wards')) {
            DB::statement("DELETE FROM wards WHERE province_code = '36'");
        }
        if (Schema::hasTable('provinces')) {
            DB::statement("DELETE FROM provinces WHERE code = '36'");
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




