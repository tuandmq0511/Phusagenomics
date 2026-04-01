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
        Schema::table('customer_catalogues', function (Blueprint $table) {
            $table->integer('debt_payment_days')->nullable()->default(0)->after('publish')->comment('Số ngày thanh toán công nợ (0 = không cho phép công nợ)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_catalogues', function (Blueprint $table) {
            $table->dropColumn('debt_payment_days');
        });
    }
};
