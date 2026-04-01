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
        // Cập nhật tất cả giá trị dry_form_surcharge thành số nguyên
        DB::statement('UPDATE oligo_settings SET dry_form_surcharge = CAST(dry_form_surcharge AS UNSIGNED)');
        
        // Thay đổi kiểu dữ liệu của cột dry_form_surcharge từ decimal thành integer
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->integer('dry_form_surcharge')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Thay đổi kiểu dữ liệu của cột dry_form_surcharge từ integer thành decimal
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->decimal('dry_form_surcharge', 10, 2)->change();
        });
    }
};
