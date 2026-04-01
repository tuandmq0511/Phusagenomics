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
        Schema::create('admin_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('ID admin user đã đọc');
            $table->string('notification_type', 50)->comment('Loại thông báo: order, booking, contact, chat');
            $table->unsignedBigInteger('notification_id')->comment('ID của đối tượng (order_id, booking_id, contact_id, chat_session_id)');
            $table->timestamp('read_at')->nullable()->comment('Thời gian đọc');
            $table->timestamps();
            
            // Indexes
            $table->index(['user_id', 'notification_type', 'notification_id'], 'idx_user_type_id');
            $table->index('user_id');
            $table->index('notification_type');
            
            // Unique constraint to prevent duplicate reads
            $table->unique(['user_id', 'notification_type', 'notification_id'], 'unique_user_notification');
            
            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_notification_reads');
    }
};
