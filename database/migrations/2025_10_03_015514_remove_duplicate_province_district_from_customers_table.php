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
        // Migrate data from 'province' and 'district' to 'province_id' and 'district_id' if needed
        DB::statement("UPDATE customers SET province_id = province WHERE province IS NOT NULL AND province != '' AND (province_id IS NULL OR province_id = '')");
        DB::statement("UPDATE customers SET district_id = district WHERE district IS NOT NULL AND district != '' AND (district_id IS NULL OR district_id = '')");
        
        Schema::table('customers', function (Blueprint $table) {
            // Remove duplicate columns
            $table->dropColumn(['province', 'district']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Restore the columns if needed for rollback
            $table->string('province')->nullable()->after('tax_address');
            $table->string('district')->nullable()->after('province');
        });
    }
};
