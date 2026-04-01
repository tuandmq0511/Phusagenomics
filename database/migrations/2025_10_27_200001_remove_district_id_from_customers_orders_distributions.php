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
        // Xóa district_id từ bảng customers
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'district_id')) {
                $table->dropColumn('district_id');
            }
        });

        // Xóa district_id từ bảng orders
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'district_id')) {
                $table->dropColumn('district_id');
            }
        });

        // Xóa district_id từ bảng distributions
        Schema::table('distributions', function (Blueprint $table) {
            if (Schema::hasColumn('distributions', 'district_id')) {
                $table->dropColumn('district_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Khôi phục district_id cho bảng customers
        Schema::table('customers', function (Blueprint $table) {
            $table->string('district_id', 10)->nullable()->after('province_id');
        });

        // Khôi phục district_id cho bảng orders
        Schema::table('orders', function (Blueprint $table) {
            $table->string('district_id', 10)->nullable()->after('province_id');
        });

        // Khôi phục district_id cho bảng distributions
        Schema::table('distributions', function (Blueprint $table) {
            $table->string('district_id', 10)->nullable()->after('province_id');
        });
    }
};

