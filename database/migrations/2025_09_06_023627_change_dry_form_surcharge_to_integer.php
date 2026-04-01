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
        DB::statement('UPDATE oligo_settings SET dry_form_surcharge = CAST(dry_form_surcharge AS UNSIGNED) WHERE dry_form_surcharge IS NOT NULL');
        
        // Thay đổi kiểu dữ liệu từ decimal(10,2) thành int(11)
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->integer('dry_form_surcharge')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Thay đổi kiểu dữ liệu từ int(11) thành decimal(10,2)
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->decimal('dry_form_surcharge', 10, 2)->nullable()->change();
        });
    }
};