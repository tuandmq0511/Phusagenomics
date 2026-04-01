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
            // Thêm trường số ngày deadline xử lý cho sản phẩm
            $table->integer('processing_deadline_days')->nullable()->after('require_express_delivery')->comment('Số ngày deadline xử lý sản phẩm (tính từ khi bắt đầu xử lý + 1 ngày)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('processing_deadline_days');
        });
    }
};
