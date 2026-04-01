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
            $table->string('shipping_company')->nullable()->after('shipping');
            $table->string('tracking_code')->nullable()->after('shipping_company');
            $table->text('shipping_note')->nullable()->after('tracking_code');
            $table->timestamp('shipping_updated_at')->nullable()->after('shipping_note');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_company', 'tracking_code', 'shipping_note', 'shipping_updated_at']);
        });
    }
};