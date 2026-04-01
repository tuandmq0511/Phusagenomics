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
        echo "🧹 BẮT ĐẦU XÓA PERMISSIONS KHÔNG HỢP LỆ...\n\n";
        
        // 3 permissions không đúng format (chỉ có tên module, không có action)
        // Không được sử dụng trong Gate check hay $this->authorize()
        $invalidPermissions = ['attribute', 'order', 'product'];
        
        foreach ($invalidPermissions as $canonical) {
            $permission = DB::table('permissions')
                ->where('canonical', $canonical)
                ->first();
            
            if ($permission) {
                echo "🗑️  Xóa permission: {$canonical} (ID: {$permission->id})\n";
                
                // 1. Xóa khỏi user_catalogue_permission
                $deleted = DB::table('user_catalogue_permission')
                    ->where('permission_id', $permission->id)
                    ->delete();
                
                echo "   ✅ Xóa {$deleted} liên kết từ user_catalogue_permission\n";
                
                // 2. Xóa permission
                DB::table('permissions')
                    ->where('id', $permission->id)
                    ->delete();
                
                echo "   ✅ Đã xóa permission\n\n";
            }
        }
        
        $remainingCount = DB::table('permissions')->count();
        
        echo "══════════════════════════════════════════════════════════════\n";
        echo "✅ HOÀN TẤT XÓA PERMISSIONS KHÔNG HỢP LỆ!\n";
        echo "══════════════════════════════════════════════════════════════\n";
        echo "Permissions còn lại: {$remainingCount}\n";
        echo "══════════════════════════════════════════════════════════════\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Khôi phục lại 3 permissions đã xóa
        $permissionsToRestore = [
            ['name' => 'Quản lý thuộc tính', 'canonical' => 'attribute'],
            ['name' => 'Quản lý đơn hàng', 'canonical' => 'order'],
            ['name' => 'Quản lý sản phẩm', 'canonical' => 'product'],
        ];

        foreach ($permissionsToRestore as $permission) {
            DB::table('permissions')->insert([
                'name' => $permission['name'],
                'canonical' => $permission['canonical'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};

