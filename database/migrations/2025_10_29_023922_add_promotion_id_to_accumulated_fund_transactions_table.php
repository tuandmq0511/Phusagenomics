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
        Schema::table('accumulated_fund_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('promotion_id')->nullable()->after('order_id');
            $table->foreign('promotion_id')->references('id')->on('accumulated_fund_promotions')->onDelete('set null');
            $table->index('promotion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accumulated_fund_transactions', function (Blueprint $table) {
            $table->dropForeign(['promotion_id']);
            $table->dropIndex(['promotion_id']);
            $table->dropColumn('promotion_id');
        });
    }
};
