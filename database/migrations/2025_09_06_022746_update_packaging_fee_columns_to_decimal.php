<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('oligo_settings', function (Blueprint $table) {
            // Đảm bảo packaging_fee là decimal(10,2)
            $table->decimal('packaging_fee', 10, 2)->nullable()->change();
            
            // Đảm bảo packaging_fee_threshold là decimal(10,2)
            $table->decimal('packaging_fee_threshold', 10, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_settings', function (Blueprint $table) {
            // Không cần rollback vì chỉ đảm bảo kiểu dữ liệu đúng
            // Các cột vẫn giữ nguyên kiểu decimal(10,2)
        });
    }
};