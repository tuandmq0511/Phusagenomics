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
        if (!Schema::hasTable('booking_slots') || !Schema::hasColumn('booking_slots', 'lab_id')) {
            return;
        }
        
        // First, add new unique constraint including lab_id with a temporary name
        DB::statement('CREATE UNIQUE INDEX booking_slots_device_lab_date_slot_unique ON booking_slots (device_id, lab_id, booking_date, time_slot_id)');
        
        // Then drop the old constraint
        DB::statement('ALTER TABLE booking_slots DROP INDEX booking_slots_device_id_booking_date_time_slot_id_unique');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add old constraint back
        DB::statement('CREATE UNIQUE INDEX booking_slots_device_id_booking_date_time_slot_id_unique ON booking_slots (device_id, booking_date, time_slot_id)');
        
        // Drop new constraint
        DB::statement('ALTER TABLE booking_slots DROP INDEX booking_slots_device_lab_date_slot_unique');
    }
};
