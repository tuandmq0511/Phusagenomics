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
        Schema::table('promotional_account_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('related_transaction_id')->nullable()->after('order_id');
            $table->index('related_transaction_id');
            $table->foreign('related_transaction_id')->references('id')->on('accumulated_fund_transactions')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promotional_account_transactions', function (Blueprint $table) {
            $table->dropForeign(['related_transaction_id']);
            $table->dropIndex(['related_transaction_id']);
            $table->dropColumn('related_transaction_id');
        });
    }
};
