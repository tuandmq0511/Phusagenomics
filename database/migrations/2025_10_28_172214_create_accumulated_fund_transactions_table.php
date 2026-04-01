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
        Schema::create('accumulated_fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->string('transaction_code')->unique(); // Mã giao dịch
            $table->enum('type', ['deposit', 'payment', 'bonus', 'refund']); // Loại giao dịch
            $table->decimal('amount', 15, 2); // Số tiền VNĐ
            $table->decimal('balance_before', 15, 2); // Số dư trước giao dịch
            $table->decimal('balance_after', 15, 2); // Số dư sau giao dịch
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->text('description')->nullable(); // Mô tả giao dịch
            $table->unsignedBigInteger('order_id')->nullable(); // Liên kết với đơn hàng nếu là thanh toán
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');
            $table->unsignedBigInteger('approved_by')->nullable(); // Admin phê duyệt
            $table->timestamp('approved_at')->nullable(); // Thời gian phê duyệt
            $table->text('admin_note')->nullable(); // Ghi chú của admin
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('customer_id');
            $table->index('order_id');
            $table->index('type');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accumulated_fund_transactions');
    }
};
