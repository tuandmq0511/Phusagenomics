<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssignContactPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        echo "🚀 Gán permission contact.index cho các nhóm quyền...\n\n";
        
        // Lấy permission contact.index
        $contactPermission = DB::table('permissions')
            ->where('canonical', 'contact.index')
            ->first();
        
        if (!$contactPermission) {
            echo "❌ Permission contact.index chưa tồn tại. Vui lòng chạy migration trước.\n";
            return;
        }
        
        $permissionId = $contactPermission->id;
        
        // Danh sách các nhóm quyền cần gán permission
        $userCatalogueIds = [
            3 => 'Siêu quản trị',
            1 => 'Kinh doanh',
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
        
        echo "\n✨ Hoàn thành!\n";
    }
}
