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
        if (!Schema::hasTable('booking_chemical_supply') || !Schema::hasColumn('booking_chemical_supply', 'id')) {
            return;
        }

        // Ensure primary key id can auto-increment for supply rows.
        DB::statement('ALTER TABLE booking_chemical_supply MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('booking_chemical_supply') || !Schema::hasColumn('booking_chemical_supply', 'id')) {
            return;
        }

        DB::statement('ALTER TABLE booking_chemical_supply MODIFY id BIGINT UNSIGNED NOT NULL');
    }
};

