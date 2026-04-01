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
        Schema::create('partner_monthly_credits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->comment('ID khách hàng đối tác');
            $table->year('year')->comment('Năm');
            $table->tinyInteger('month')->comment('Tháng (1-12)');
            $table->decimal('amount', 15, 2)->default(20000000)->comment('Số tiền được cộng (VNĐ)');
            $table->decimal('balance_before', 15, 2)->comment('Số dư trước khi cộng');
            $table->decimal('balance_after', 15, 2)->comment('Số dư sau khi cộng');
            $table->timestamp('credited_at')->comment('Thời gian cộng tiền');
            $table->string('status')->default('completed')->comment('Trạng thái: completed, failed, pending');
            $table->text('notes')->nullable()->comment('Ghi chú');
            $table->timestamps();

            // Indexes
            $table->index(['customer_id', 'year', 'month'], 'partner_credit_unique');
            $table->index(['year', 'month']);
            $table->index('credited_at');
            
            // Foreign key
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            
            // Unique constraint để tránh cộng trùng
            $table->unique(['customer_id', 'year', 'month'], 'partner_monthly_credit_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_monthly_credits');
    }
};