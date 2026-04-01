<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tạo 15 permissions còn thiếu mà sidebar yêu cầu
        $missingPermissions = [
            ['name' => 'Quản lý quỹ tích lũy', 'canonical' => 'accumulated_fund.index'],
            ['name' => 'Khuyến mãi quỹ tích lũy', 'canonical' => 'accumulated_fund.promotion'],
            ['name' => 'Quản lý quỹ tích lũy', 'canonical' => 'wallet.index'],
            ['name' => 'Giao dịch ví', 'canonical' => 'wallet.transaction'],
            ['name' => 'Báo cáo ví', 'canonical' => 'wallet.report'],
            ['name' => 'Khuyến mãi ví', 'canonical' => 'wallet.promotion'],
            ['name' => 'Quản lý đặt phòng', 'canonical' => 'booking.index'],
            ['name' => 'Quản lý chat admin', 'canonical' => 'chat.index'],
            ['name' => 'Quản lý hóa chất', 'canonical' => 'chemical.index'],
            ['name' => 'Quản lý thiết bị', 'canonical' => 'device.index'],
            ['name' => 'Quản lý địa điểm', 'canonical' => 'location.index'],
            ['name' => 'Cấu hình Oligo', 'canonical' => 'oligo.settings'],
            ['name' => 'Báo cáo doanh thu', 'canonical' => 'report.index'],
            ['name' => 'Cấu hình hệ thống', 'canonical' => 'system.index'],
        ];

        foreach ($missingPermissions as $permission) {
            // Check nếu chưa tồn tại
            $exists = DB::table('permissions')
                ->where('canonical', $permission['canonical'])
                ->exists();
            
            if (!$exists) {
                DB::table('permissions')->insert([
                    'name' => $permission['name'],
                    'canonical' => $permission['canonical'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionsToDelete = [
            'accumulated_fund.index',
            'accumulated_fund.promotion',
            'wallet.index',
            'wallet.transaction',
            'wallet.report',
            'wallet.promotion',
            'booking.index',
            'chat.index',
            'chemical.index',
            'device.index',
            'location.index',
            'oligo.settings',
            'report.index',
            'system.index',
        ];

        DB::table('permissions')
            ->whereIn('canonical', $permissionsToDelete)
            ->delete();
    }
};

