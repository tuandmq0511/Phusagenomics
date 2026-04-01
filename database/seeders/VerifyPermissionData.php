<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Customer;

class VerifyPermissionData extends Seeder
{
    /**
     * Verify test permission data
     */
    public function run(): void
    {
        echo "\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "🔍 VERIFY PERMISSION DATA\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "\n";

        $testEmails = [
            'test.full@phusagenomics.com',
            'test.cantho@phusagenomics.com',
            'test.oligo@phusagenomics.com',
            'test.hanoi@phusagenomics.com',
        ];

        $customers = Customer::whereIn('email', $testEmails)
            ->with(['user_catalogues.permissions', 'distributions', 'product_catalogues.product_catalogue_language'])
            ->get();

        if ($customers->isEmpty()) {
            echo "❌ KHÔNG TÌM THẤY TÀI KHOẢN TEST!\n";
            echo "   Hãy chạy: php artisan db:seed --class=TestPermissionSeeder\n\n";
            return;
        }

        echo "✅ Tìm thấy {$customers->count()} tài khoản test\n\n";

        foreach ($customers as $customer) {
            echo "───────────────────────────────────────────────────────────────\n";
            echo "👤 {$customer->name} (ID: {$customer->id})\n";
            echo "   📧 {$customer->email}\n";
            echo "───────────────────────────────────────────────────────────────\n";

            // 1. User Catalogues (Nhóm Quyền)
            echo "\n📋 NHÓM QUYỀN:\n";
            if ($customer->user_catalogues->isEmpty()) {
                echo "   ⚠️  KHÔNG CÓ\n";
            } else {
                foreach ($customer->user_catalogues as $catalogue) {
                    echo "   ✅ {$catalogue->name} (ID: {$catalogue->id})\n";
                    
                    // Permissions
                    if ($catalogue->permissions->isEmpty()) {
                        echo "      └─ ⚠️  Không có permissions\n";
                    } else {
                        echo "      └─ Permissions:\n";
                        foreach ($catalogue->permissions as $perm) {
                            echo "         • {$perm->name} ({$perm->canonical})\n";
                        }
                    }
                }
            }

            // 2. Distributions (Vùng KV)
            echo "\n🏢 Vùng KV:\n";
            if ($customer->distributions->isEmpty()) {
                echo "   ⚠️  KHÔNG GÁN (xem TẤT CẢ orders)\n";
            } else {
                foreach ($customer->distributions as $dist) {
                    echo "   ✅ {$dist->name} (ID: {$dist->id})\n";
                }
            }

            // 3. Product Catalogues (Nhóm Sản Phẩm)
            echo "\n📦 NHÓM SẢN PHẨM:\n";
            if ($customer->product_catalogues->isEmpty()) {
                echo "   ⚠️  KHÔNG GÁN (xem TẤT CẢ productions)\n";
            } else {
                foreach ($customer->product_catalogues as $pc) {
                    $name = $pc->product_catalogue_language->first()->name ?? 'N/A';
                    echo "   ✅ {$name} (ID: {$pc->id})\n";
                }
            }

            echo "\n";
        }

        // Summary
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "📊 SUMMARY\n";
        echo "═══════════════════════════════════════════════════════════════\n";

        // Count relationships
        $totalUserCatalogues = DB::table('customer_user_catalogue')
            ->whereIn('customer_id', $customers->pluck('id'))
            ->count();
        
        $totalDistributions = DB::table('customer_distribution')
            ->whereIn('customer_id', $customers->pluck('id'))
            ->count();
        
        $totalProductCatalogues = DB::table('customer_product_catalogue')
            ->whereIn('customer_id', $customers->pluck('id'))
            ->count();

        echo "• Test Customers: {$customers->count()}\n";
        echo "• User Catalogues Assigned: {$totalUserCatalogues}\n";
        echo "• Distributions Assigned: {$totalDistributions}\n";
        echo "• Product Catalogues Assigned: {$totalProductCatalogues}\n";
        echo "\n";

        // Test specific scenarios
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "🧪 TEST SCENARIOS\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "\n";

        $fullCustomer = $customers->firstWhere('email', 'test.full@phusagenomics.com');
        if ($fullCustomer) {
            echo "1️⃣  FULL PERMISSION:\n";
            echo "   ✓ Distributions: " . ($fullCustomer->distributions->isEmpty() ? 'EMPTY (see ALL)' : $fullCustomer->distributions->count()) . "\n";
            echo "   ✓ Product Catalogues: " . ($fullCustomer->product_catalogues->isEmpty() ? 'EMPTY (see ALL)' : $fullCustomer->product_catalogues->count()) . "\n";
            echo "   ✓ Total Permissions: " . $fullCustomer->user_catalogues->pluck('permissions')->flatten()->unique('id')->count() . "\n\n";
        }

        $canthoCustomer = $customers->firstWhere('email', 'test.cantho@phusagenomics.com');
        if ($canthoCustomer) {
            echo "2️⃣  CẦN THƠ ONLY:\n";
            echo "   ✓ Distributions: " . $canthoCustomer->distributions->count() . " (CHỈ Cần Thơ)\n";
            echo "   ✓ Product Catalogues: " . ($canthoCustomer->product_catalogues->isEmpty() ? 'EMPTY (see ALL)' : $canthoCustomer->product_catalogues->count()) . "\n\n";
        }

        $oligoCustomer = $customers->firstWhere('email', 'test.oligo@phusagenomics.com');
        if ($oligoCustomer) {
            echo "3️⃣  OLIGO SPECIALIST:\n";
            echo "   ✓ Distributions: " . $oligoCustomer->distributions->count() . " (Cần Thơ + Hà Nội)\n";
            echo "   ✓ Product Catalogues: " . $oligoCustomer->product_catalogues->count() . " (CHỈ Oligo)\n\n";
        }

        $hanoiCustomer = $customers->firstWhere('email', 'test.hanoi@phusagenomics.com');
        if ($hanoiCustomer) {
            echo "4️⃣  HÀ NỘI MULTI:\n";
            echo "   ✓ Distributions: " . $hanoiCustomer->distributions->count() . " (CHỈ Hà Nội)\n";
            echo "   ✓ Product Catalogues: " . $hanoiCustomer->product_catalogues->count() . " (Oligo + Bio)\n\n";
        }

        echo "═══════════════════════════════════════════════════════════════\n";
        echo "✅ VERIFICATION COMPLETE!\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "\n";
        echo "📝 Next Steps:\n";
        echo "1. Login với các tài khoản test (password: password123)\n";
        echo "2. Kiểm tra sidebar có nút 'Trang quản trị'\n";
        echo "3. Test filter orders theo Vùng KV\n";
        echo "4. Test filter productions theo nhóm sản phẩm\n";
        echo "\n";
        echo "📖 Chi tiết: Xem TEST_PERMISSION_GUIDE.md\n\n";
    }
}

