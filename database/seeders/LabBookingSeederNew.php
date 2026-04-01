<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LabBookingSeederNew extends Seeder
{
    public function run(): void
    {
        // Seed Locations
        $locations = ['Hà Nội', 'Đà Nẵng', 'TP.HCM'];
        foreach ($locations as $locationName) {
            DB::table('locations')->insert([
                'name' => $locationName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Seed Labs
        $labs = [];
        foreach (DB::table('locations')->get() as $location) {
            $labs[] = DB::table('labs')->insertGetId([
                'name' => 'Lab tại ' . $location->name,
                'location_id' => $location->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Seed Devices (3 per lab)
        $devices = [];
        foreach ($labs as $labId) {
            for ($i = 1; $i <= 3; $i++) {
                $devices[] = DB::table('devices')->insertGetId([
                    'name' => "Máy $i",
                    'price' => rand(100000, 300000),
                    'lab_id' => $labId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Seed Time Slots
        $slotTimes = [
            ['08:00:00', '09:30:00'],
            ['09:30:00', '11:00:00'],
            ['11:00:00', '12:30:00'],
            ['12:30:00', '14:00:00'],
            ['14:00:00', '15:30:00'],
            ['15:30:00', '17:00:00'],
            ['17:00:00', '18:30:00'],
            ['18:30:00', '20:00:00'],
        ];
        
        foreach ($slotTimes as $index => [$start, $end]) {
            DB::table('time_slots')->insert([
                'start_time' => $start,
                'end_time' => $end,
                'slot_index' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Seed Booking Slots (slot booking for devices)
        foreach ($devices as $deviceId) {
            DB::table('booking_slots')->insert([
                'name' => 'Nguyễn Văn A',
                'email' => 'a@example.com',
                'phone' => '0123456789',
                'device_id' => $deviceId,
                'booking_date' => now()->toDateString(),
                'time_slot_id' => 1,
                'status' => 'confirmed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Seed Booking Logs
        DB::table('booking_logs')->insert([
            'booking_slot_id' => 1,
            'action' => 'created',
            'performed_by' => 'admin@example.com',
            'created_at' => now(),
        ]);

        // Seed Free Time Bookings (non-slot)
        foreach ($devices as $deviceId) {
            DB::table('bookings')->insert([
                'name' => 'Trần Thị B',
                'email' => 'b@example.com',
                'phone' => '0987654321',
                'device_id' => $deviceId,
                'start_time' => Carbon::now()->addHours(2),
                'end_time' => Carbon::now()->addHours(3),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}