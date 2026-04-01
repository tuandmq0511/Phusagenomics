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
        Schema::create('accumulated_fund_promotions', function (Blueprint $table) {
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
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accumulated_fund_promotions');
    }
};
