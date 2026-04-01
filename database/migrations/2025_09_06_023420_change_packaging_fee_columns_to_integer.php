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
        // Cập nhật tất cả giá trị decimal thành số nguyên trước khi thay đổi kiểu dữ liệu
        DB::statement('UPDATE oligo_settings SET packaging_fee = CAST(packaging_fee AS UNSIGNED) WHERE packaging_fee IS NOT NULL');
        DB::statement('UPDATE oligo_settings SET packaging_fee_threshold = CAST(packaging_fee_threshold AS UNSIGNED) WHERE packaging_fee_threshold IS NOT NULL');
        
        // Thay đổi kiểu dữ liệu từ decimal(10,2) thành int(11)
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->integer('packaging_fee')->nullable()->change();
            $table->integer('packaging_fee_threshold')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Thay đổi kiểu dữ liệu từ int(11) thành decimal(10,2)
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->decimal('packaging_fee', 10, 2)->nullable()->change();
            $table->decimal('packaging_fee_threshold', 10, 2)->nullable()->change();
        });
    }
};