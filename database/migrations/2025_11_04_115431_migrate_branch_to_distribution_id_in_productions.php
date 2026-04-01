<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('productions')) {
            return;
        }
        
        // Migrate existing branch text data to distribution_id
        
        // Get the first active distribution
        $defaultDistribution = DB::table('distributions')
            ->where('publish', 2)
            ->orderBy('id', 'ASC')
            ->first();
        
        if ($defaultDistribution) {
            // Update all productions without distribution_id to use the default distribution
            DB::table('productions')
                ->whereNull('distribution_id')
                ->update(['distribution_id' => $defaultDistribution->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Set branch back to 'main' for records that might have been migrated
        DB::table('productions')
            ->whereNotNull('distribution_id')
            ->update(['branch' => 'main']);
        
        // Clear distribution_id
        DB::table('productions')->update(['distribution_id' => null]);
    }
};
