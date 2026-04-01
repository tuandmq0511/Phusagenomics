<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('booking_logs') || !Schema::hasColumn('booking_logs', 'id')) {
            return;
        }

        // Ensure primary key id can auto-increment for log rows.
        DB::statement('ALTER TABLE booking_logs MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('booking_logs') || !Schema::hasColumn('booking_logs', 'id')) {
            return;
        }

        DB::statement('ALTER TABLE booking_logs MODIFY id BIGINT UNSIGNED NOT NULL');
    }
};

