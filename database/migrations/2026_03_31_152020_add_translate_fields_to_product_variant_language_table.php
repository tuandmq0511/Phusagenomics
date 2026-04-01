<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variant_language', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
            $table->string('specification')->nullable()->after('code');
            $table->string('delivery_time')->nullable()->after('specification');
        });
    }

    public function down(): void
    {
        Schema::table('product_variant_language', function (Blueprint $table) {
            $table->dropColumn(['code', 'specification', 'delivery_time']);
        });
    }
};
