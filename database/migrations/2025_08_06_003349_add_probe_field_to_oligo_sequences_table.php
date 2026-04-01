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
            $table->string('probe', 100)->nullable()->after('oligo_type')->comment('Taqman Probe type (e.g., 5\'FAM-3\'BHQ1)');
            $table->string('fluorescent_range', 50)->nullable()->after('probe')->comment('Fluorescent dye range in nm');
            $table->string('quenching_range', 50)->nullable()->after('fluorescent_range')->comment('Quencher range in nm');
            $table->string('output_amount', 50)->nullable()->after('quenching_range')->comment('Output amount (e.g., 10nmol, 250 reactions)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_sequences', function (Blueprint $table) {
            $table->dropColumn(['probe', 'fluorescent_range', 'quenching_range', 'output_amount']);
        });
    }
};
