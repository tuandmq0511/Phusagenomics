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
        // Xóa cột ward_id khỏi bảng customers
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'ward_id')) {
                $table->dropColumn('ward_id');
            }
        });

        // Xóa cột ward_id khỏi bảng orders
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'ward_id')) {
                $table->dropColumn('ward_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Khôi phục cột ward_id cho bảng customers
        Schema::table('customers', function (Blueprint $table) {
            $table->string('ward_id', 10)->nullable()->after('district_id');
        });

        // Khôi phục cột ward_id cho bảng orders
        Schema::table('orders', function (Blueprint $table) {
            $table->string('ward_id', 10)->nullable()->after('district_id');
        });
    }
};