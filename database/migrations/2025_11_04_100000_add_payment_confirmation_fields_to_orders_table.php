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
        Schema::table('orders', function (Blueprint $table) {
            // Timestamp khi user confirm đã thanh toán (cho online payment)
            $table->timestamp('payment_confirmed_at')->nullable()->after('payment')
                ->comment('Thời điểm khách hàng xác nhận đã thanh toán online');
            
            // Chi tiết phương thức thanh toán (bank_transfer, vnpay, momo, etc.)
            $table->string('payment_method_detail', 50)->nullable()->after('method')
                ->comment('Chi tiết phương thức thanh toán cụ thể');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_confirmed_at', 'payment_method_detail']);
        });
    }
};

