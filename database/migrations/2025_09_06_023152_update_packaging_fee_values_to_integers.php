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
        // Cập nhật các giá trị decimal thành số nguyên nếu chúng là số nguyên
        DB::statement('
            UPDATE oligo_settings 
            SET packaging_fee = CAST(packaging_fee AS UNSIGNED)
            WHERE packaging_fee IS NOT NULL 
            AND packaging_fee = CAST(packaging_fee AS UNSIGNED)
        ');
        
        DB::statement('
            UPDATE oligo_settings 
            SET packaging_fee_threshold = CAST(packaging_fee_threshold AS UNSIGNED)
            WHERE packaging_fee_threshold IS NOT NULL 
            AND packaging_fee_threshold = CAST(packaging_fee_threshold AS UNSIGNED)
        ');
        
        DB::statement('
            UPDATE oligo_settings 
            SET dry_form_surcharge = CAST(dry_form_surcharge AS UNSIGNED)
            WHERE dry_form_surcharge IS NOT NULL 
            AND dry_form_surcharge = CAST(dry_form_surcharge AS UNSIGNED)
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không cần rollback vì chỉ cập nhật dữ liệu, không thay đổi cấu trúc
    }
};