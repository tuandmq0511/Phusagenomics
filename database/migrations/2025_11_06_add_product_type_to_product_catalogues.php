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
        Schema::table('product_catalogues', function (Blueprint $table) {
            $table->enum('product_type', ['IST', 'SER', 'BIO', 'OLI'])
                  ->nullable() // Cho phép NULL (Tất Cả Sản Phẩm)
                  ->default('OLI')
                  ->after('publish')
                  ->comment('Nhóm sản phẩm: IST, SER, BIO, OLI, hoặc NULL (Tất Cả)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_catalogues', function (Blueprint $table) {
            $table->dropColumn('product_type');
        });
    }
};

