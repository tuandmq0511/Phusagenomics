<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        // Repair bad legacy rows where id=0 before enforcing primary key/auto increment.
        $zeroIdRows = (int) DB::table('orders')->where('id', 0)->count();
        if ($zeroIdRows > 0) {
            DB::statement('SET @next_id := (SELECT IFNULL(MAX(id), 0) FROM orders)');
            DB::statement('UPDATE orders SET id = (@next_id := @next_id + 1) WHERE id = 0 ORDER BY created_at ASC');
        }

        $indexes = collect(DB::select('SHOW INDEX FROM orders'));
        $hasPrimary = $indexes->contains(fn ($idx) => ($idx->Key_name ?? null) === 'PRIMARY');
        if (!$hasPrimary) {
            DB::statement('ALTER TABLE orders ADD PRIMARY KEY (id)');
        }

        $idColumn = DB::selectOne("SHOW COLUMNS FROM orders LIKE 'id'");
        $extra = strtolower((string) ($idColumn->Extra ?? ''));
        if (strpos($extra, 'auto_increment') === false) {
            DB::statement('ALTER TABLE orders MODIFY id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT');
        }
    }

    public function down(): void
    {
        // Intentionally left empty: never downgrade this safety repair.
    }
};

