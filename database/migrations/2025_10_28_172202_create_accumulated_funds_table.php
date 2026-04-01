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
        Schema::create('accumulated_funds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->decimal('balance', 15, 2)->default(0); // Số dư quỹ tích lũy (VNĐ)
            $table->decimal('total_deposited', 15, 2)->default(0); // Tổng tiền đã nạp
            $table->decimal('total_spent', 15, 2)->default(0); // Tổng tiền đã chi tiêu
            $table->decimal('total_bonus', 15, 2)->default(0); // Tổng tiền thưởng
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique('customer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accumulated_funds');
    }
};
