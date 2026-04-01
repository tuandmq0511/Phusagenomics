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
            if (Schema::hasColumn('oligo_sequences', 'po_code')) {
                $table->dropColumn('po_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oligo_sequences', function (Blueprint $table) {
            $table->string('po_code')->nullable();
        });
    }
};
