<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('product_language', 'url')) {
            Schema::table('product_language', function (Blueprint $table) {
                $table->string('url')->nullable()->after('ordering_guide');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('product_language', 'url')) {
            Schema::table('product_language', function (Blueprint $table) {
                $table->dropColumn('url');
            });
        }
    }
};
