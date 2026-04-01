<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_notification_reads', function (Blueprint $table) {
            // Bỏ FK constraint vì customer (CSKH) không thuộc bảng users
            $table->dropForeign(['user_id']);

            // Bỏ unique constraint cũ để tạo lại với user_type
            $table->dropUnique('unique_user_notification');

            // Thêm cột user_type để phân biệt user (web guard) và customer (customer guard)
            $table->string('user_type', 20)->default('user')->after('user_id')
                  ->comment('Loại tài khoản: user hoặc customer');

            // Tạo lại unique constraint bao gồm user_type
            $table->unique(['user_id', 'user_type', 'notification_type', 'notification_id'], 'unique_user_type_notification');
        });
    }

    public function down(): void
    {
        Schema::table('admin_notification_reads', function (Blueprint $table) {
            $table->dropUnique('unique_user_type_notification');
            $table->dropColumn('user_type');
            $table->unique(['user_id', 'notification_type', 'notification_id'], 'unique_user_notification');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
