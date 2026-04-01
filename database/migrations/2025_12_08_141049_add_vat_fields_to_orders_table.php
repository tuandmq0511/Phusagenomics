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
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'vat_amount')) {
                $table->decimal('vat_amount', 15, 2)->default(0)->after('shipping');
            }
            if (!Schema::hasColumn('orders', 'vat_rate')) {
                $table->decimal('vat_rate', 5, 2)->default(10)->after('vat_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'vat_amount')) {
                $table->dropColumn('vat_amount');
            }
            if (Schema::hasColumn('orders', 'vat_rate')) {
                $table->dropColumn('vat_rate');
            }
        });
    }
};
