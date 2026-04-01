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
        // Xóa provinces code cũ còn sót lại
        if (Schema::hasTable('wards')) {
            DB::statement("DELETE FROM wards WHERE province_code IN ('46', '79')");
        }
        
        if (Schema::hasTable('provinces')) {
            DB::statement("DELETE FROM provinces WHERE code IN ('46', '79')");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};




