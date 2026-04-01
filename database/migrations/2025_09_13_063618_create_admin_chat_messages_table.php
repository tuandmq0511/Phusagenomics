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
        Schema::create('admin_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->string('session_id'); // Session ID của khách hàng
            $table->string('customer_name')->nullable(); // Tên khách hàng
            $table->string('customer_email')->nullable(); // Email khách hàng
            $table->string('customer_phone')->nullable(); // Số điện thoại
            $table->text('message'); // Nội dung tin nhắn
            $table->enum('sender_type', ['customer', 'admin']); // Loại người gửi
            $table->unsignedBigInteger('admin_id')->nullable(); // ID admin trả lời
            $table->boolean('is_read')->default(false); // Đã đọc chưa
            $table->timestamp('read_at')->nullable(); // Thời gian đọc
            $table->json('metadata')->nullable(); // Dữ liệu bổ sung
            $table->timestamps();
            
            $table->index(['session_id', 'created_at']);
            $table->index(['is_read', 'sender_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_chat_messages');
    }
};
