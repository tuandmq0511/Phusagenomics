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
        Schema::table('oligo_sequences', function (Blueprint $table) {
            // Thêm các cột chi tiết phụ phí để hiển thị trong cart
            $table->integer('dry_form_surcharge')->nullable()->after('surcharge')->comment('Phụ phí dạng khô (VND)');
            $table->integer('item_surcharge')->nullable()->after('dry_form_surcharge')->comment('Phụ phí cơ bản (VND)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_sequences', function (Blueprint $table) {
            $table->dropColumn(['dry_form_surcharge', 'item_surcharge']);
        });
    }
};