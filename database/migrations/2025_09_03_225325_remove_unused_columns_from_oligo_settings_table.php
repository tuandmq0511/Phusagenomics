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
            // Xóa các cột thừa không được sử dụng (chỉ xóa nếu tồn tại)
            $columnsToCheck = [
                'is_active',
                'display_name', 
                'description',
                'base_price',
                'price_per_base',
                'processing_options'
            ];
            
            $columnsToRemove = [];
            foreach ($columnsToCheck as $column) {
                if (Schema::hasColumn('oligo_settings', $column)) {
                    $columnsToRemove[] = $column;
                }
            }
            
            if (!empty($columnsToRemove)) {
                $table->dropColumn($columnsToRemove);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_settings', function (Blueprint $table) {
            // Khôi phục các cột đã xóa
            $table->boolean('is_active')->default(true);
            $table->string('display_name')->nullable();
            $table->text('description')->nullable();
            $table->decimal('base_price', 10, 2)->default(0);
            $table->decimal('price_per_base', 10, 2)->default(0);
            $table->json('processing_options')->nullable();
        });
    }
};
