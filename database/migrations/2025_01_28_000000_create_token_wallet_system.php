<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bảng ví token của khách hàng
        Schema::create('token_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->decimal('balance', 15, 2)->default(0); // Số dư token (1000 VNĐ = 1 token)
            $table->decimal('total_deposited', 15, 2)->default(0); // Tổng tiền đã nạp
            $table->decimal('total_spent', 15, 2)->default(0); // Tổng tiền đã chi tiêu
            $table->decimal('total_bonus', 15, 2)->default(0); // Tổng tiền thưởng
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique('customer_id');
        });

        // Bảng giao dịch token
        Schema::create('token_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->string('transaction_code')->unique(); // Mã giao dịch
            $table->enum('type', ['deposit', 'payment', 'bonus', 'refund', 'expired']); // Loại giao dịch
            $table->decimal('amount', 15, 2); // Số tiền VNĐ
            $table->decimal('token_amount', 15, 2); // Số lượng token
            $table->decimal('balance_before', 15, 2); // Số dư trước giao dịch
            $table->decimal('balance_after', 15, 2); // Số dư sau giao dịch
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->text('description')->nullable(); // Mô tả giao dịch
            $table->text('payment_proof')->nullable(); // Ảnh chứng minh thanh toán
            $table->unsignedBigInteger('booking_group')->nullable(); // Liên kết với booking nếu là thanh toán
            $table->unsignedBigInteger('promotion_id')->nullable(); // Liên kết với khuyến mãi nếu có
            $table->unsignedBigInteger('approved_by')->nullable(); // Admin phê duyệt
            $table->timestamp('approved_at')->nullable(); // Thời gian phê duyệt
            $table->text('admin_note')->nullable(); // Ghi chú của admin
            $table->timestamps();
            $table->softDeletes();
        });

        // Bảng khuyến mãi Nạp VNĐ
        Schema::create('token_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // Mã khuyến mãi
            $table->string('name'); // Tên khuyến mãi
            $table->text('description')->nullable(); // Mô tả
            $table->enum('type', ['percentage', 'fixed']); // Loại khuyến mãi: phần trăm hoặc cố định
            $table->decimal('value', 15, 2); // Giá trị khuyến mãi
            $table->decimal('min_amount', 15, 2)->default(0); // Số tiền tối thiểu để áp dụng
            $table->decimal('max_discount', 15, 2)->nullable(); // Giảm giá tối đa (cho loại percentage)
            $table->integer('max_usage')->nullable(); // Số lần sử dụng tối đa
            $table->integer('used_count')->default(0); // Số lần đã sử dụng
            $table->timestamp('start_date')->nullable(); // Ngày bắt đầu
            $table->timestamp('end_date')->nullable(); // Ngày kết thúc
            $table->boolean('is_active')->default(true); // Trạng thái hoạt động
            $table->unsignedBigInteger('created_by'); // Admin tạo
            $table->timestamps();
            $table->softDeletes();
        });

        // Bảng lịch sử sử dụng khuyến mãi
        Schema::create('token_promotion_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->unsignedBigInteger('promotion_id');
            $table->foreign('promotion_id')->references('id')->on('token_promotions')->onDelete('cascade');
            $table->unsignedBigInteger('transaction_id');
            $table->foreign('transaction_id')->references('id')->on('token_transactions')->onDelete('cascade');
            $table->decimal('discount_amount', 15, 2); // Số tiền được giảm
            $table->decimal('bonus_tokens', 15, 2); // Số token thưởng
            $table->timestamps();
        });

        // Thêm cột payment_method vào bảng booking_slots
        if (Schema::hasTable('booking_slots')) {
            Schema::table('booking_slots', function (Blueprint $table) {
                $table->enum('payment_method', ['bank_transfer', 'token_wallet'])->nullable()->after('status');
                $table->unsignedBigInteger('token_transaction_id')->nullable()->after('payment_method');
                $table->foreign('token_transaction_id')->references('id')->on('token_transactions')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::table('booking_slots', function (Blueprint $table) {
            $table->dropForeign(['token_transaction_id']);
            $table->dropColumn(['payment_method', 'token_transaction_id']);
        });

        Schema::dropIfExists('token_promotion_usage');
        Schema::dropIfExists('token_promotions');
        Schema::dropIfExists('token_transactions');
        Schema::dropIfExists('token_wallets');
    }
}; 