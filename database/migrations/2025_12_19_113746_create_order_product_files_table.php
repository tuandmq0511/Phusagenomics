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
        Schema::create('order_product_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_product_id');
            $table->string('file_type')->default('excel'); // excel, pdf, document, etc.
            $table->string('file_name'); // Tên file gốc
            $table->string('file_path'); // Đường dẫn trong storage
            $table->string('file_size')->nullable(); // Kích thước file (bytes)
            $table->string('mime_type')->nullable(); // application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
            $table->unsignedBigInteger('uploaded_by')->nullable(); // User ID người upload
            $table->timestamps();
            
            // Indexes
            $table->index('order_id');
            $table->index('order_product_id');
            $table->index('file_type');
            
            // Foreign keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('order_product_id')->references('id')->on('order_product')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_product_files');
    }
};
