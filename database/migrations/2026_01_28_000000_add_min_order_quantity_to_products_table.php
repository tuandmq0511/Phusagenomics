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
        Schema::table('products', function (Blueprint $table) {
            // Số lượng tối thiểu để đặt hàng, null hoặc 0 = không bắt buộc
            $table->unsignedInteger('min_order_quantity')
                ->nullable()
                ->after('processing_deadline_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('min_order_quantity');
        });
    }
};












