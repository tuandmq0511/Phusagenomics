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
        // Tạo 2 permissions cuối cùng còn thiếu
        $missingPermissions = [
            ['name' => 'Tạo đơn hàng', 'canonical' => 'order.create'],
            ['name' => 'Cập nhật đơn hàng', 'canonical' => 'order.update'],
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
        
        // Gán cho các user catalogues cần thiết
        $permissionIds = DB::table('permissions')
            ->whereIn('canonical', ['order.create', 'order.update'])
            ->pluck('id', 'canonical')
            ->toArray();
        
        if (!empty($permissionIds)) {
            // 1. Siêu quản trị (ID: 3) - nên có TẤT CẢ
            $superAdminId = 3;
            $superAdminExists = DB::table('user_catalogues')->where('id', $superAdminId)->exists();
            if ($superAdminExists) {
                foreach ($permissionIds as $permId) {
                    $exists = DB::table('user_catalogue_permission')
                        ->where('user_catalogue_id', $superAdminId)
                        ->where('permission_id', $permId)
                        ->exists();
                    
                    if (!$exists) {
                        DB::table('user_catalogue_permission')->insert([
                            'user_catalogue_id' => $superAdminId,
                            'permission_id' => $permId,
                        ]);
                    }
                }
            }
            
            // 2. Kinh doanh (ID: 1) - có thể cần tạo/cập nhật orders
            $kinhDoanhId = 1;
            $kinhDoanhExists = DB::table('user_catalogues')->where('id', $kinhDoanhId)->exists();
            if ($kinhDoanhExists) {
                foreach ($permissionIds as $permId) {
                    $exists = DB::table('user_catalogue_permission')
                        ->where('user_catalogue_id', $kinhDoanhId)
                        ->where('permission_id', $permId)
                        ->exists();
                    
                    if (!$exists) {
                        DB::table('user_catalogue_permission')->insert([
                            'user_catalogue_id' => $kinhDoanhId,
                            'permission_id' => $permId,
                        ]);
                    }
                }
            }
            
            // 3. Sản xuất (ID: 5) - có thể cần cập nhật orders
            $sanXuatId = 5;
            $sanXuatExists = DB::table('user_catalogues')->where('id', $sanXuatId)->exists();
            if ($sanXuatExists && isset($permissionIds['order.update'])) {
                $exists = DB::table('user_catalogue_permission')
                    ->where('user_catalogue_id', $sanXuatId)
                    ->where('permission_id', $permissionIds['order.update'])
                    ->exists();
                
                if (!$exists) {
                    DB::table('user_catalogue_permission')->insert([
                        'user_catalogue_id' => $sanXuatId,
                        'permission_id' => $permissionIds['order.update'],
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
        $permissionsToDelete = ['order.create', 'order.update'];

        DB::table('permissions')
            ->whereIn('canonical', $permissionsToDelete)
            ->delete();
    }
};

