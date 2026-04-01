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
        if (!Schema::hasTable('accumulated_fund_transactions') || !Schema::hasColumn('accumulated_fund_transactions', 'id')) {
            return;
        }

        // Ensure primary key id can auto-increment for transaction rows.
        DB::statement('ALTER TABLE accumulated_fund_transactions MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('accumulated_fund_transactions') || !Schema::hasColumn('accumulated_fund_transactions', 'id')) {
            return;
        }

        DB::statement('ALTER TABLE accumulated_fund_transactions MODIFY id BIGINT UNSIGNED NOT NULL');
    }
};

