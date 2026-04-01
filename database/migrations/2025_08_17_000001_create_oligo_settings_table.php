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
        Schema::create('oligo_settings', function (Blueprint $table) {
            $table->id();
            // e.g. premium, long, hiod, genomic, endo-exo, taqman-probe
            $table->string('product_type', 50)->unique();
            // Allowed characters for sequence input display
            $table->text('code_chars')->nullable();
            // Allowed name length range display
            $table->unsignedInteger('name_min')->default(3);
            $table->unsignedInteger('name_max')->default(15);
            // Items config as JSON: [{code:"PremiumOligo.00", label:"PremiumOligo.00", min:6, max:14, od:"1.5+", purity:"100", tat:"48", unit_price:4700}]
            $table->json('items')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oligo_settings');
    }
};


