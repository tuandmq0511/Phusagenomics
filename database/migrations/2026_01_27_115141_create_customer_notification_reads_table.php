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
        Schema::create('customer_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->comment('ID customer đã đọc');
            $table->string('notification_type', 50)->comment('Loại thông báo: booking, message');
            $table->string('notification_id', 255)->comment('ID của thông báo (booking_123, message_456, etc)');
            $table->timestamp('read_at')->nullable()->comment('Thời gian đọc');
            $table->timestamps();
            
            // Indexes
            $table->index(['customer_id', 'notification_type', 'notification_id'], 'idx_customer_type_id');
            $table->index('customer_id');
            $table->index('notification_type');
            
            // Unique constraint to prevent duplicate reads
            $table->unique(['customer_id', 'notification_type', 'notification_id'], 'unique_customer_notification');
            
            // Foreign key
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_notification_reads');
    }
};
