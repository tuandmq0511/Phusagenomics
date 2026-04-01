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
        Schema::table('product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('product_variants', 'specification')) {
                $table->string('specification')->nullable()->after('code');
            }
            if (!Schema::hasColumn('product_variants', 'delivery_time')) {
                $table->string('delivery_time')->nullable()->after('specification');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'specification')) {
                $table->dropColumn('specification');
            }
            if (Schema::hasColumn('product_variants', 'delivery_time')) {
                $table->dropColumn('delivery_time');
            }
        });
    }
};



