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
        if (!Schema::hasTable('booking_slots')) {
            return;
        }
        
        Schema::table('booking_slots', function (Blueprint $table) {
            if (Schema::hasColumn('booking_slots', 'token_transaction_id')) {
                $table->unsignedBigInteger('accumulated_fund_transaction_id')->nullable()->after('token_transaction_id');
            } else {
                $table->unsignedBigInteger('accumulated_fund_transaction_id')->nullable();
            }
            $table->foreign('accumulated_fund_transaction_id')->references('id')->on('accumulated_fund_transactions')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking_slots', function (Blueprint $table) {
            $table->dropForeign(['accumulated_fund_transaction_id']);
            $table->dropColumn('accumulated_fund_transaction_id');
        });
    }
};
