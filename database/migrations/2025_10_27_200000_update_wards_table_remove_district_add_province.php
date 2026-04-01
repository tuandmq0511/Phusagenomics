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
        if (!Schema::hasTable('wards')) {
            return;
        }
        
        // Xóa foreign key constraints trước nếu có bằng raw SQL
        try {
            // Lấy tên constraint từ information_schema
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'wards' 
                AND COLUMN_NAME = 'district_code'
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            foreach ($foreignKeys as $fk) {
                DB::statement("ALTER TABLE wards DROP FOREIGN KEY {$fk->CONSTRAINT_NAME}");
            }
        } catch (\Exception $e) {
            // Bỏ qua nếu không có foreign key
        }
        
        // Thêm cột province_code nếu chưa có
        if (!Schema::hasColumn('wards', 'province_code')) {
            Schema::table('wards', function (Blueprint $table) {
                $table->string('province_code', 10)->nullable()->after('code');
            });
        }

        // Migrate dữ liệu: lấy province_code từ districts
        DB::statement('
            UPDATE wards 
            INNER JOIN districts ON wards.district_code = districts.code
            SET wards.province_code = districts.province_code
        ');

        Schema::table('wards', function (Blueprint $table) {
            // Xóa cột district_code sau khi đã migrate dữ liệu
            if (Schema::hasColumn('wards', 'district_code')) {
                $table->dropColumn('district_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wards', function (Blueprint $table) {
            // Khôi phục cột district_code
            $table->string('district_code', 10)->nullable()->after('code');
            
            // Xóa cột province_code
            if (Schema::hasColumn('wards', 'province_code')) {
                $table->dropColumn('province_code');
            }
        });
    }
};

