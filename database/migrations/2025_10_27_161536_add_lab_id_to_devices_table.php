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
        // Check if column already exists
        if (Schema::hasColumn('devices', 'lab_id')) {
            return;
        }
        
        // First, add the column as nullable
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('lab_id')->after('price')->nullable();
        });

        // Assign all existing devices to the first lab (or update as needed)
        $firstLab = \App\Models\Lab::first();
        if ($firstLab) {
            \DB::table('devices')->whereNull('lab_id')->update(['lab_id' => $firstLab->id]);
        }

        // Now make it non-nullable and add foreign key constraint
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('lab_id')->nullable(false)->change();
            $table->foreign('lab_id')->references('id')->on('labs')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['lab_id']);
            $table->dropColumn('lab_id');
        });
    }
};
