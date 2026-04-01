<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('price_quotes', 'order_id')) {
            Schema::table('price_quotes', function (Blueprint $table) {
                $table->unsignedBigInteger('order_id')->nullable()->after('excel_file_path');
            });
        }

        if (!Schema::hasColumn('price_quotes', 'converted_at')) {
            Schema::table('price_quotes', function (Blueprint $table) {
                $table->timestamp('converted_at')->nullable()->after('order_id');
            });
        }

        // Ensure referenced column is indexed before adding FK (legacy schema may miss this).
        if (!$this->indexExists('orders', 'orders_id_index')) {
            DB::statement('ALTER TABLE `orders` ADD INDEX `orders_id_index` (`id`)');
        }

        if (!$this->foreignKeyExists('price_quotes', 'price_quotes_order_id_foreign')) {
            Schema::table('price_quotes', function (Blueprint $table) {
                $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if ($this->foreignKeyExists('price_quotes', 'price_quotes_order_id_foreign')) {
            Schema::table('price_quotes', function (Blueprint $table) {
                $table->dropForeign(['order_id']);
            });
        }
        Schema::table('price_quotes', function (Blueprint $table) {
            if (Schema::hasColumn('price_quotes', 'order_id')) {
                $table->dropColumn('order_id');
            }
            if (Schema::hasColumn('price_quotes', 'converted_at')) {
                $table->dropColumn('converted_at');
            }
        });
    }

    private function foreignKeyExists(string $table, string $foreignKeyName): bool
    {
        $databaseName = DB::getDatabaseName();

        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $databaseName)
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $foreignKeyName)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $databaseName = DB::getDatabaseName();

        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $databaseName)
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $indexName)
            ->exists();
    }
};
