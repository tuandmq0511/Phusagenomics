<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompleteUserCataloguePermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        echo "🚀 BẮT ĐẦU CẬP NHẬT PERMISSIONS CHO USER CATALOGUES...\n\n";

        // Lấy tất cả permissions
        $allPermissions = DB::table('permissions')->pluck('id', 'canonical')->toArray();

        // ==========================================
        // 1. SIÊU QUẢN TRỊ (ID: 3) - NÊN CÓ TẤT CẢ PERMISSIONS
        // ==========================================
        echo "1️⃣  Cập nhật SIÊU QUẢN TRỊ (ID: 3)...\n";
        
        $superAdminId = 3;
        
        // Xóa permissions cũ
        DB::table('user_catalogue_permission')
            ->where('user_catalogue_id', $superAdminId)
            ->delete();
        
        // Thêm TẤT CẢ permissions
        $insertData = [];
        foreach ($allPermissions as $canonical => $permId) {
            $insertData[] = [
                'user_catalogue_id' => $superAdminId,
                'permission_id' => $permId,
            ];
        }
        
        if (!empty($insertData)) {
            DB::table('user_catalogue_permission')->insert($insertData);
            echo "   ✅ Đã gán " . count($insertData) . " permissions\n\n";
        }

        // ==========================================
        // 2. KINH DOANH (ID: 1) - THÊM PERMISSIONS CÒN THIẾU
        // ==========================================
        echo "2️⃣  Cập nhật KINH DOANH (ID: 1)...\n";
        
        $kinhDoanhId = 1;
        $kinhDoanhPermissions = [
            // System
            'system.access',
            
            // Order
            'order.index',
            'order.detail',
            
            // Customer
            'customer.index',
            'customer.detail',
            'customer.create',
            'customer.update',
            'customer.catalogue.index',
            
            // Product
            'product.index',
            'product.detail',
            'product.catalogue.index',
            
            // Promotion
            'promotion.index',
            'promotion.detail',
            'promotion.create',
            'promotion.update',
            
            // Post
            'post.index',
            'post.detail',
            'post.create',
            'post.update',
            
            // Review
            'review.index',
            'review.detail',
            'review.create',
            
            // Source
            'source.index',
        ];
        
        // Xóa permissions cũ
        DB::table('user_catalogue_permission')
            ->where('user_catalogue_id', $kinhDoanhId)
            ->delete();
        
        // Thêm permissions mới
        $insertData = [];
        foreach ($kinhDoanhPermissions as $canonical) {
            if (isset($allPermissions[$canonical])) {
                $insertData[] = [
                    'user_catalogue_id' => $kinhDoanhId,
                    'permission_id' => $allPermissions[$canonical],
                ];
            }
        }
        
        if (!empty($insertData)) {
            DB::table('user_catalogue_permission')->insert($insertData);
            echo "   ✅ Đã gán " . count($insertData) . " permissions\n\n";
        }

        // ==========================================
        // 3. KẾ TOÁN (ID: 2) - THÊM PERMISSIONS CÒN THIẾU
        // ==========================================
        echo "3️⃣  Cập nhật KẾ TOÁN (ID: 2)...\n";
        
        $keToanId = 2;
        $keToanPermissions = [
            // System
            'system.access',
            
            // Order
            'order.index',
            'order.detail',
            'order.change_payment',
            
            // Payment
            'payment.index',
            'payment.detail',
            'payment.create',
            'payment.update',
            
            // Token Wallet (OLD - giữ lại nếu có)
            'token_wallet.index',
            'token_wallet.detail',
            'token_wallet.create',
            'token_wallet.update',
            'token_wallet.approve',
            
            // Wallet (NEW)
            'wallet.index',
            'wallet.transaction',
            'wallet.report',
            'wallet.promotion',
            
            // Accumulated Fund
            'accumulated_fund.index',
            'accumulated_fund.promotion',
            
            // Report
            'report.index',
        ];
        
        // Xóa permissions cũ
        DB::table('user_catalogue_permission')
            ->where('user_catalogue_id', $keToanId)
            ->delete();
        
        // Thêm permissions mới
        $insertData = [];
        foreach ($keToanPermissions as $canonical) {
            if (isset($allPermissions[$canonical])) {
                $insertData[] = [
                    'user_catalogue_id' => $keToanId,
                    'permission_id' => $allPermissions[$canonical],
                ];
            }
        }
        
        if (!empty($insertData)) {
            DB::table('user_catalogue_permission')->insert($insertData);
            echo "   ✅ Đã gán " . count($insertData) . " permissions\n\n";
        }

        // ==========================================
        // 4. SẢN XUẤT (ID: 5) - ĐẢM BẢO ĐẦY ĐỦ
        // ==========================================
        echo "4️⃣  Cập nhật SẢN XUẤT (ID: 5)...\n";
        
        $sanXuatId = 5;
        $sanXuatPermissions = [
            // System
            'system.access',
            
            // Order
            'order.index',
            'order.detail',
            'order.cancel',
            'order.change_payment',
            'order.destroy',
            
            // Production
            'production.index',
            'production.detail',
            'production.process',
            'production.update',
            
            // Distribution
            'distribution.index',
            'distribution.detail',
            'distribution.create',
            'distribution.update',
            'distribution.destroy',
            
            // Delivery
            'delivery.index',
            'delivery.detail',
            'delivery.process',
        ];
        
        // Xóa permissions cũ
        DB::table('user_catalogue_permission')
            ->where('user_catalogue_id', $sanXuatId)
            ->delete();
        
        // Thêm permissions mới
        $insertData = [];
        foreach ($sanXuatPermissions as $canonical) {
            if (isset($allPermissions[$canonical])) {
                $insertData[] = [
                    'user_catalogue_id' => $sanXuatId,
                    'permission_id' => $allPermissions[$canonical],
                ];
            }
        }
        
        if (!empty($insertData)) {
            DB::table('user_catalogue_permission')->insert($insertData);
            echo "   ✅ Đã gán " . count($insertData) . " permissions\n\n";
        }

        // ==========================================
        // 5. CONTENT MANAGER (ID: 7) - BỔ SUNG
        // ==========================================
        echo "5️⃣  Cập nhật CONTENT MANAGER (ID: 7)...\n";
        
        $contentManagerId = 7;
        $contentManagerPermissions = [
            // System
            'system.access',
            
            // Post
            'post.index',
            'post.detail',
            'post.create',
            'post.update',
            'post.destroy',
            'post.catalogue.index',
            'post.catalogue.create',
            'post.catalogue.update',
            
            // Promotion
            'promotion.index',
            'promotion.detail',
            'promotion.create',
            'promotion.update',
            'promotion.destroy',
            'promotion.disable',
            
            // Review
            'review.index',
            'review.detail',
            'review.create',
            'review.update',
            
            // User (limited)
            'user.index',
            'user.detail',
            'user.create',
            'user.update',
            'user.lock',
            'user.catalogue.index',
            
            // Gallery
            'gallery.index',
            'gallery.create',
            'gallery.update',
            'gallery.destroy',
            
            // Slide
            'slide.index',
            'slide.create',
            'slide.update',
            'slide.destroy',
            
            // Menu
            'menu.index',
            'menu.create',
            'menu.update',
            'menu.destroy',
        ];
        
        // Xóa permissions cũ
        DB::table('user_catalogue_permission')
            ->where('user_catalogue_id', $contentManagerId)
            ->delete();
        
        // Thêm permissions mới
        $insertData = [];
        foreach ($contentManagerPermissions as $canonical) {
            if (isset($allPermissions[$canonical])) {
                $insertData[] = [
                    'user_catalogue_id' => $contentManagerId,
                    'permission_id' => $allPermissions[$canonical],
                ];
            }
        }
        
        if (!empty($insertData)) {
            DB::table('user_catalogue_permission')->insert($insertData);
            echo "   ✅ Đã gán " . count($insertData) . " permissions\n\n";
        }

        // ==========================================
        // 6. XÓA DUPLICATE "SIÊU QUẢN TRỊ" (ID: 8)
        // ==========================================
        echo "6️⃣  Xóa duplicate SIÊU QUẢN TRỊ (ID: 8)...\n";
        
        $duplicateId = 8;
        
        // Kiểm tra có user nào dùng catalogue này không
        $usersCount = DB::table('users')->where('user_catalogue_id', $duplicateId)->count();
        $customersCount = DB::table('customer_user_catalogue')->where('user_catalogue_id', $duplicateId)->count();
        
        if ($usersCount == 0 && $customersCount == 0) {
            // Xóa permissions
            DB::table('user_catalogue_permission')
                ->where('user_catalogue_id', $duplicateId)
                ->delete();
            
            // Xóa user catalogue
            DB::table('user_catalogues')
                ->where('id', $duplicateId)
                ->delete();
            
            echo "   ✅ Đã xóa duplicate\n\n";
        } else {
            echo "   ⚠️  KHÔNG xóa vì còn {$usersCount} users và {$customersCount} customers đang dùng\n\n";
        }

        echo "══════════════════════════════════════════════════════════════\n";
        echo "✅ HOÀN TẤT CẬP NHẬT PERMISSIONS!\n";
        echo "══════════════════════════════════════════════════════════════\n";
    }
}

