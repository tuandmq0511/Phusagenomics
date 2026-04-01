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
            if (!Schema::hasColumn('orders', 'ward_id')) {
                $positionColumn = Schema::hasColumn('orders', 'district_id') ? 'district_id' : 'province_id';
                $table->string('ward_id', 10)->nullable()->after($positionColumn);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'ward_id')) {
                $table->dropColumn('ward_id');
            }
        });
    }
};

