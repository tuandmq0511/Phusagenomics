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
            // Attachments: JSON array chứa thông tin file đính kèm
            // Format: [{"type": "image", "url": "...", "name": "...", "size": 123456}, ...]
            $table->json('attachments')->nullable()->after('message');
            
            // Is pinned: Đánh dấu tin nhắn được ghim
            $table->boolean('is_pinned')->default(false)->after('attachments');
            
            // Mentions: JSON array chứa danh sách người được mention (@tag)
            // Format: [{"type": "admin", "id": 1, "name": "..."}, {"type": "customer", "id": 2, "name": "..."}]
            $table->json('mentions')->nullable()->after('is_pinned');
            
            // Index cho pinned messages để query nhanh
            $table->index('is_pinned');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_chat_messages', function (Blueprint $table) {
            $table->dropIndex(['is_pinned']);
            $table->dropColumn(['attachments', 'is_pinned', 'mentions']);
        });
    }
};
