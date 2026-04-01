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
        // Check if table already exists
        if (!Schema::hasTable('device_lab')) {
            Schema::create('device_lab', function (Blueprint $table) {
                $table->id();
                $table->foreignId('device_id')->constrained()->onDelete('cascade');
                $table->foreignId('lab_id')->constrained()->onDelete('cascade');
                $table->timestamps();
                
                // Ensure a device can only be assigned to a lab once
                $table->unique(['device_id', 'lab_id']);
            });

            // Migrate existing data from devices.lab_id to pivot table
            $devices = DB::table('devices')->whereNotNull('lab_id')->where('lab_id', '!=', 0)->get();
            foreach ($devices as $device) {
                // Check if relationship doesn't already exist
                $exists = DB::table('device_lab')
                    ->where('device_id', $device->id)
                    ->where('lab_id', $device->lab_id)
                    ->exists();
                    
                if (!$exists) {
                    DB::table('device_lab')->insert([
                        'device_id' => $device->id,
                        'lab_id' => $device->lab_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_lab');
    }
};
