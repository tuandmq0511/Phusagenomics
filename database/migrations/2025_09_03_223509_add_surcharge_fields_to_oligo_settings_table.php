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
        Schema::table('oligo_settings', function (Blueprint $table) {
            // Thêm các trường phụ phí
            $table->json('item_surcharges')->nullable()->after('extras')->comment('Phụ phí cho từng item cụ thể');
            $table->decimal('dry_form_surcharge', 10, 2)->nullable()->after('item_surcharges')->comment('Phụ phí dạng khô (VND/oligo)');
            $table->decimal('packaging_fee', 10, 2)->nullable()->after('dry_form_surcharge')->comment('Phí đóng gói (VND)');
            $table->decimal('packaging_fee_threshold', 10, 2)->nullable()->after('packaging_fee')->comment('Ngưỡng áp dụng phí đóng gói (VND)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_settings', function (Blueprint $table) {
            $table->dropColumn(['item_surcharges', 'dry_form_surcharge', 'packaging_fee', 'packaging_fee_threshold']);
        });
    }
};
