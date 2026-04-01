<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            // Index for filtering messages by customer_email (used in getMessages)
            DB::statement('CREATE INDEX admin_chat_messages_customer_email_index ON admin_chat_messages (customer_email)');
        } catch (\Exception $e) {
            // Index might already exist
        }

        try {
            // Index for sender_type + created_at (used in getRecentConversations, getUnreadCount)
            DB::statement('CREATE INDEX admin_chat_messages_sender_created_index ON admin_chat_messages (sender_type, created_at)');
        } catch (\Exception $e) {}

        try {
            // Index for order_id (used in getSessionMessages with order filter)
            DB::statement('CREATE INDEX admin_chat_messages_order_id_index ON admin_chat_messages (order_id)');
        } catch (\Exception $e) {}

        try {
            // Index for is_read_admin (used in getUnreadCount for admin)
            DB::statement('CREATE INDEX admin_chat_messages_is_read_admin_index ON admin_chat_messages (is_read_admin, sender_type)');
        } catch (\Exception $e) {}

        try {
            // Index for is_read_customer (used in getUnreadCount for customer)
            DB::statement('CREATE INDEX admin_chat_messages_is_read_customer_index ON admin_chat_messages (is_read_customer, sender_type)');
        } catch (\Exception $e) {}

        try {
            // Composite index for session_id + sender_type + created_at (most common query pattern)
            DB::statement('CREATE INDEX admin_chat_messages_session_sender_created_index ON admin_chat_messages (session_id, sender_type, created_at)');
        } catch (\Exception $e) {}

        try {
            // Index for admin_id (used when filtering admin messages)
            DB::statement('CREATE INDEX admin_chat_messages_admin_id_index ON admin_chat_messages (admin_id)');
        } catch (\Exception $e) {}
        
        // ✅ Indexes for mentions query optimization (parseMentions)
        try {
            // Index on users.email for fast mention lookups
            DB::statement('CREATE INDEX users_email_index ON users (email)');
        } catch (\Exception $e) {}
        
        try {
            // Index on customers.email for fast mention lookups
            DB::statement('CREATE INDEX customers_email_index ON customers (email)');
        } catch (\Exception $e) {}
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_customer_email_index');
        } catch (\Exception $e) {}

        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_sender_created_index');
        } catch (\Exception $e) {}

        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_order_id_index');
        } catch (\Exception $e) {}

        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_is_read_admin_index');
        } catch (\Exception $e) {}

        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_is_read_customer_index');
        } catch (\Exception $e) {}

        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_session_sender_created_index');
        } catch (\Exception $e) {}

        try {
            DB::statement('DROP INDEX IF EXISTS admin_chat_messages_admin_id_index');
        } catch (\Exception $e) {}
        
        try {
            DB::statement('DROP INDEX IF EXISTS users_email_index');
        } catch (\Exception $e) {}
        
        try {
            DB::statement('DROP INDEX IF EXISTS customers_email_index');
        } catch (\Exception $e) {}
    }
};

