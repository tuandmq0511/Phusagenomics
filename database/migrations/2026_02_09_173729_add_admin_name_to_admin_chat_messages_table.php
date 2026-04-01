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
        Schema::table('admin_chat_messages', function (Blueprint $table) {
            // Thêm cột admin_name để lưu tên admin trực tiếp (denormalize)
            // Giúp hiển thị tên ngay cả khi reload trang mà không cần join với bảng users
            $table->string('admin_name')->nullable()->after('admin_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_chat_messages', function (Blueprint $table) {
            $table->dropColumn('admin_name');
        });
    }
};
