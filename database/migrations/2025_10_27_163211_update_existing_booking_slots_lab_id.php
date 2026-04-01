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
        if (!Schema::hasTable('booking_slots') || !Schema::hasColumn('booking_slots', 'lab_id')) {
            return;
        }
        
        // Update existing bookings without lab_id
        DB::table('booking_slots')->whereNull('lab_id')->get()->each(function($booking) {
            $firstLab = DB::table('device_lab')
                ->where('device_id', $booking->device_id)
                ->first();
            
            if ($firstLab) {
                DB::table('booking_slots')
                    ->where('id', $booking->id)
                    ->update(['lab_id' => $firstLab->lab_id]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse
    }
};
