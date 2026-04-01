<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_product')) {
            return;
        }

        // Repair bad legacy rows where id=0 before enforcing primary key/auto increment.
        $zeroIdRows = (int) DB::table('order_product')->where('id', 0)->count();
        if ($zeroIdRows > 0) {
            DB::statement('SET @next_id := (SELECT IFNULL(MAX(id), 0) FROM order_product WHERE id > 0)');
            DB::statement('UPDATE order_product SET id = (@next_id := @next_id + 1) WHERE id = 0 ORDER BY order_id ASC, product_id ASC');
        }

        $indexes = collect(DB::select('SHOW INDEX FROM order_product'));
        $hasPrimary = $indexes->contains(fn ($idx) => ($idx->Key_name ?? null) === 'PRIMARY');
        if (!$hasPrimary) {
            DB::statement('ALTER TABLE order_product ADD PRIMARY KEY (id)');
        }

        $idColumn = DB::selectOne("SHOW COLUMNS FROM order_product LIKE 'id'");
        $extra = strtolower((string) ($idColumn->Extra ?? ''));
        if (strpos($extra, 'auto_increment') === false) {
            DB::statement('ALTER TABLE order_product MODIFY id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT');
        }
    }

    public function down(): void
    {
        // Intentionally left empty: never downgrade this safety repair.
    }
};
