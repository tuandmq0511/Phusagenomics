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
        // MySQL may fail auto_increment conversion if id=0 exists.
        // Move any legacy id=0 row(s) to a safe positive id first.
        DB::statement('SET @next_admin_chat_message_id := (SELECT COALESCE(MAX(`id`), 0) + 1 FROM `admin_chat_messages`)');
        DB::statement('UPDATE `admin_chat_messages` SET `id` = @next_admin_chat_message_id WHERE `id` = 0');
        DB::statement('ALTER TABLE `admin_chat_messages` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE `admin_chat_messages` MODIFY `id` BIGINT UNSIGNED NOT NULL');
    }
};
