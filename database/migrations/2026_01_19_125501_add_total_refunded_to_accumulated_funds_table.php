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
        Schema::table('accumulated_funds', function (Blueprint $table) {
            $table->decimal('total_refunded', 15, 2)->default(0)->after('total_bonus')->comment('Tổng tiền đã hoàn trả');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accumulated_funds', function (Blueprint $table) {
            $table->dropColumn('total_refunded');
        });
    }
};
