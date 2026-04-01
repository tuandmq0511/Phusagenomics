<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssignCustomerEmployeePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Gán permission customer.employee_permission cho các nhóm quyền
     * KHÔNG gán cho nhóm "Kinh doanh" (ID: 1)
     */
    public function run(): void
    {
        echo "🚀 Gán permission customer.employee_permission cho các nhóm quyền...\n\n";
        
        // Lấy permission customer.employee_permission
        $permission = DB::table('permissions')
            ->where('canonical', 'customer.employee_permission')
            ->first();
        
        if (!$permission) {
            echo "❌ Permission customer.employee_permission chưa tồn tại. Vui lòng chạy migration trước.\n";
            return;
        }
        
        $permissionId = $permission->id;
        
        // Danh sách các nhóm quyền cần gán permission (KHÔNG bao gồm Kinh doanh ID: 1)
        $userCatalogueIds = [
            3 => 'Siêu quản trị',
            // 1 => 'Kinh doanh', // KHÔNG gán cho nhóm này
        ];
        
        foreach ($userCatalogueIds as $catalogueId => $catalogueName) {
            // Kiểm tra xem đã có permission chưa
            $exists = DB::table('user_catalogue_permission')
                ->where('user_catalogue_id', $catalogueId)
                ->where('permission_id', $permissionId)
                ->exists();
            
            if (!$exists) {
                DB::table('user_catalogue_permission')->insert([
                    'user_catalogue_id' => $catalogueId,
                    'permission_id' => $permissionId,
                ]);
                echo "✅ Đã gán permission cho nhóm: {$catalogueName} (ID: {$catalogueId})\n";
            } else {
                echo "ℹ️  Nhóm {$catalogueName} (ID: {$catalogueId}) đã có permission này\n";
            }
        }
        
        // Kiểm tra xem nhóm Kinh doanh có permission này không (nếu có thì xóa)
        $kinhDoanhId = 1;
        $hasPermission = DB::table('user_catalogue_permission')
            ->where('user_catalogue_id', $kinhDoanhId)
            ->where('permission_id', $permissionId)
            ->exists();
        
        if ($hasPermission) {
            DB::table('user_catalogue_permission')
                ->where('user_catalogue_id', $kinhDoanhId)
                ->where('permission_id', $permissionId)
                ->delete();
            echo "✅ Đã xóa permission khỏi nhóm Kinh doanh (ID: {$kinhDoanhId})\n";
        } else {
            echo "ℹ️  Nhóm Kinh doanh (ID: {$kinhDoanhId}) không có permission này\n";
        }
        
        echo "\n✨ Hoàn thành!\n";
    }
}

