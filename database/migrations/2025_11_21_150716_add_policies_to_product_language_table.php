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
        Schema::table('product_language', function (Blueprint $table) {
            if (Schema::hasColumn('product_language', 'ordering_guide')) {
                $table->longText('policies')->nullable()->after('ordering_guide');
            } else {
                $table->longText('policies')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_language', function (Blueprint $table) {
            $table->dropColumn('policies');
        });
    }
};
