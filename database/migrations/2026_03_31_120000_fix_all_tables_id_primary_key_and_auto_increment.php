<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables to skip (system tables or tables already fixed / handled separately).
     */
    private array $skipTables = [
        'migrations',           // Laravel system table – do not touch
        'sessions',             // keyed by string id
        'order_product',        // already fixed in previous migration
        'orders',               // already fixed in previous migration
        'booking_slots',        // already fixed in previous migration
        'booking_logs',         // already fixed in previous migration
        'accumulated_fund_transactions', // already fixed
        'booking_group_sequences',       // already fixed
        'booking_chemical_supply',       // already fixed
        'cancelled_booking_slots',       // already fixed
        'admin_chat_messages',           // already fixed
    ];

    public function up(): void
    {
        $dbName = DB::getDatabaseName();
        $tables = DB::select('SHOW TABLES');
        $dbKey  = 'Tables_in_' . $dbName;

        foreach ($tables as $tableRow) {
            $table = $tableRow->$dbKey;

            if (in_array($table, $this->skipTables)) {
                continue;
            }

            if (!Schema::hasColumn($table, 'id')) {
                continue;
            }

            $this->fixTable($table);
        }
    }

    private function fixTable(string $table): void
    {
        // 1. Repair rows with id=0 first
        $zeroCount = (int) DB::table($table)->where('id', 0)->count();
        if ($zeroCount > 0) {
            // Use a session variable to assign sequential IDs starting after current max
            DB::statement("SET @next_id := (SELECT IFNULL(MAX(id), 0) FROM `$table` WHERE id > 0)");
            DB::statement("UPDATE `$table` SET id = (@next_id := @next_id + 1) WHERE id = 0");
        }

        // 2. Add PRIMARY KEY if missing
        $indexes  = collect(DB::select("SHOW INDEX FROM `$table`"));
        $hasPrimary = $indexes->contains(fn ($idx) => ($idx->Key_name ?? null) === 'PRIMARY');

        if (!$hasPrimary) {
            try {
                DB::statement("ALTER TABLE `$table` ADD PRIMARY KEY (`id`)");
            } catch (\Exception $e) {
                // Duplicate key value – skip gracefully
                \Illuminate\Support\Facades\Log::warning("fix_all_tables: cannot add PK to $table: " . $e->getMessage());
                return;
            }
        }

        // 3. Add AUTO_INCREMENT if missing
        $idColumn = DB::selectOne("SHOW COLUMNS FROM `$table` LIKE 'id'");
        $extra    = strtolower((string) ($idColumn->Extra ?? ''));

        if (strpos($extra, 'auto_increment') === false) {
            try {
                DB::statement("ALTER TABLE `$table` MODIFY `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT");
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("fix_all_tables: cannot add AUTO_INCREMENT to $table: " . $e->getMessage());
            }
        }
    }

    public function down(): void
    {
        // Intentionally left empty: never downgrade this safety repair.
    }
};
