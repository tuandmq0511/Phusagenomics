<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_chat_messages', function (Blueprint $table) {
            // Per-recipient read flags so both admin and customer can have unread notifications in backend.
            $table->boolean('is_read_admin')->default(false)->after('is_read');
            $table->timestamp('read_at_admin')->nullable()->after('read_at');

            $table->boolean('is_read_customer')->default(false)->after('is_read_admin');
            $table->timestamp('read_at_customer')->nullable()->after('read_at_admin');

            $table->index(['is_read_admin', 'sender_type']);
            $table->index(['is_read_customer', 'sender_type']);
        });
    }

    public function down(): void
    {
        Schema::table('admin_chat_messages', function (Blueprint $table) {
            $table->dropIndex(['is_read_admin', 'sender_type']);
            $table->dropIndex(['is_read_customer', 'sender_type']);
            $table->dropColumn(['is_read_admin', 'read_at_admin', 'is_read_customer', 'read_at_customer']);
        });
    }
};

















