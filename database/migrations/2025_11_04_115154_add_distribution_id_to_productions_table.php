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
        if (!Schema::hasTable('productions')) {
            return;
        }
        
        Schema::table('productions', function (Blueprint $table) {
            $table->unsignedBigInteger('distribution_id')->nullable()->after('branch');
            
            // Add foreign key constraint
            $table->foreign('distribution_id')->references('id')->on('distributions')->onDelete('set null');
            
            // Add index
            $table->index('distribution_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->dropForeign(['distribution_id']);
            $table->dropColumn('distribution_id');
        });
    }
};
