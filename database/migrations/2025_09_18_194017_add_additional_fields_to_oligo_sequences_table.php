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
            // Thêm các cột mới để lưu thông tin chi tiết oligo
            $table->text('sequence_with_s')->nullable()->after('sequence')->comment('Sequence with modification markers');
            $table->string('five_prime_mod')->nullable()->after('probe')->comment('5 prime modification');
            $table->string('three_prime_mod')->nullable()->after('five_prime_mod')->comment('3 prime modification');
            $table->integer('s_count')->default(0)->after('three_prime_mod')->comment('Number of S modifications');
            $table->string('od')->nullable()->after('s_count')->comment('OD value');
            $table->string('customization')->nullable()->after('od')->comment('Customization option');
            $table->integer('base_price')->default(0)->after('customization')->comment('Base price without modifications');
            $table->integer('sequence_price')->default(0)->after('base_price')->comment('Sequence price');
            $table->integer('modified_price')->default(0)->after('sequence_price')->comment('Modification price');
            $table->string('product_type')->nullable()->after('modified_price')->comment('Product type classification');
            $table->string('session_id')->nullable()->after('product_type')->comment('Session ID for tracking');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_sequences', function (Blueprint $table) {
            // Xóa các cột đã thêm
            $table->dropColumn([
                'sequence_with_s',
                'five_prime_mod',
                'three_prime_mod',
                's_count',
                'od',
                'customization',
                'base_price',
                'sequence_price',
                'modified_price',
                'product_type',
                'session_id'
            ]);
        });
    }
};
