<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Thêm trường user_catalogue_id vào bảng customers
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('user_catalogue_id')->nullable()->after('customer_catalogue_id');
            
            // Foreign key (không bắt buộc vì có thể null)
            $table->foreign('user_catalogue_id')->references('id')->on('user_catalogues')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['user_catalogue_id']);
            $table->dropColumn('user_catalogue_id');
        });
    }
};

