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
        if (!Schema::hasTable('labs')) {
            return;
        }
        
        Schema::table('labs', function (Blueprint $table) {
            if (!Schema::hasColumn('labs', 'address')) {
                $table->string('address')->nullable()->after('description');
            }
            if (!Schema::hasColumn('labs', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->after('address');
            }
            if (!Schema::hasColumn('labs', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('labs', 'google_maps_url')) {
                $table->text('google_maps_url')->nullable()->after('longitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('labs', function (Blueprint $table) {
            $table->dropColumn(['address', 'latitude', 'longitude', 'google_maps_url']);
        });
    }
}; 