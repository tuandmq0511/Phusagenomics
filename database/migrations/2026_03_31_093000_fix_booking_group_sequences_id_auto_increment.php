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
        if (!Schema::hasTable('booking_group_sequences') || !Schema::hasColumn('booking_group_sequences', 'id')) {
            return;
        }

        // Ensure sequence table id can auto-increment when inserting empty rows.
        DB::statement('ALTER TABLE booking_group_sequences MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('booking_group_sequences') || !Schema::hasColumn('booking_group_sequences', 'id')) {
            return;
        }

        DB::statement('ALTER TABLE booking_group_sequences MODIFY id BIGINT UNSIGNED NOT NULL');
    }
};

