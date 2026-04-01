<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FixMissingCataloguePermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        echo "🚀 BẮT ĐẦU CẬP NHẬT PERMISSIONS CÒN THIẾU...\n\n";

        // Lấy tất cả permissions
        $allPermissions = DB::table('permissions')->pluck('id', 'canonical')->toArray();

        // ==========================================
        // 1. KINH DOANH (ID: 1) - THÊM SOURCE PERMISSIONS
        // ==========================================
        echo "1️⃣  Cập nhật KINH DOANH (ID: 1)...\n";
        
        $kinhDoanhId = 1;
        $missingPerms = ['source.create', 'source.update'];
        
        $added = 0;
        foreach ($missingPerms as $perm) {
            if (isset($allPermissions[$perm])) {
                // Check nếu chưa có
                $exists = DB::table('user_catalogue_permission')
                    ->where('user_catalogue_id', $kinhDoanhId)
                    ->where('permission_id', $allPermissions[$perm])
                    ->exists();
                
                if (!$exists) {
                    DB::table('user_catalogue_permission')->insert([
                        'user_catalogue_id' => $kinhDoanhId,
                        'permission_id' => $allPermissions[$perm],
                    ]);
                    $added++;
                }
            }
        }
        
        echo "   ✅ Đã thêm {$added} permissions\n\n";

        // ==========================================
        // 2. CONTENT MANAGER (ID: 7) - THÊM WIDGET & OTHER PERMISSIONS
        // ==========================================
        echo "2️⃣  Cập nhật CONTENT MANAGER (ID: 7)...\n";
        
        $contentManagerId = 7;
        $missingPerms = [
            'post.catalogue.destroy',
            'review.destroy',
            'widget.index',
            'widget.create',
            'widget.update',
            'widget.destroy',
        ];
        
        $added = 0;
        foreach ($missingPerms as $perm) {
            if (isset($allPermissions[$perm])) {
                // Check nếu chưa có
                $exists = DB::table('user_catalogue_permission')
                    ->where('user_catalogue_id', $contentManagerId)
                    ->where('permission_id', $allPermissions[$perm])
                    ->exists();
                
                if (!$exists) {
                    DB::table('user_catalogue_permission')->insert([
                        'user_catalogue_id' => $contentManagerId,
                        'permission_id' => $allPermissions[$perm],
                    ]);
                    $added++;
                }
            }
        }
        
        echo "   ✅ Đã thêm {$added} permissions\n\n";

        // ==========================================
        // 3. XÁC NHẬN KẾT QUẢ
        // ==========================================
        echo "══════════════════════════════════════════════════════════════\n";
        echo "✅ HOÀN TẤT CẬP NHẬT!\n";
        echo "══════════════════════════════════════════════════════════════\n\n";
        
        // Show kết quả
        $catalogues = [
            1 => 'Kinh doanh',
            2 => 'Kế toán',
            3 => 'Siêu quản trị',
            5 => 'Sản xuất',
            7 => 'Content Manager',
        ];
        
        foreach ($catalogues as $id => $name) {
            $count = DB::table('user_catalogue_permission')
                ->where('user_catalogue_id', $id)
                ->count();
            
            echo "   ✅ {$name}: {$count} permissions\n";
        }
        
        echo "\n══════════════════════════════════════════════════════════════\n";
    }
}

