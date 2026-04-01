<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\ProductCatalogue;

class UpdateProductCatalogueTypeSeeder extends Seeder
{
    /**
     * Seed product_type cho các catalogues hiện có
     */
    public function run(): void
    {
        echo "\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "🔄 CẬP NHẬT PRODUCT_TYPE CHO CATALOGUES HIỆN CÓ\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "\n";

        // Mapping từ logic cũ (đã verify tồn tại trong DB)
        $mapping = [
            // OLI - Oligo/Primer
            36 => 'OLI',
            37 => 'OLI',
            38 => 'OLI',
            39 => 'OLI',
            31 => null, // ✅ SPECIAL: "Tất Cả Sản Phẩm" → null (nhận TẤT CẢ)
            
            // BIO - Sinh phẩm
            34 => 'BIO',
            35 => 'BIO',
            
            // IST - Thiết bị
            32 => 'IST',
        ];

        $updated = 0;
        $notFound = 0;

        foreach ($mapping as $catalogueId => $productType) {
            $catalogue = ProductCatalogue::find($catalogueId);
            
            if ($catalogue) {
                $catalogue->update(['product_type' => $productType]);
                
                $name = $catalogue->product_catalogue_language->first()->name ?? "ID {$catalogueId}";
                $displayType = $productType === null ? 'NULL (Tất Cả)' : $productType;
                echo "✅ ID {$catalogueId}: {$name} → {$displayType}\n";
                $updated++;
            } else {
                echo "⚠️  ID {$catalogueId}: NOT FOUND (mapping → {$productType})\n";
                $notFound++;
            }
        }

        echo "\n";
        echo "───────────────────────────────────────────────────────────────\n";
        echo "AUTO-DETECT: Cập nhật các catalogues chưa có product_type\n";
        echo "───────────────────────────────────────────────────────────────\n";
        echo "\n";

        // Auto-detect cho các catalogues chưa có product_type
        $cataloguesWithoutType = ProductCatalogue::where('product_type', 'OLI') // Default value
            ->whereNotIn('id', array_keys($mapping))
            ->with('product_catalogue_language')
            ->get();

        $autoUpdated = 0;

        foreach ($cataloguesWithoutType as $catalogue) {
            $name = $catalogue->product_catalogue_language->first()->name ?? '';
            $nameLower = mb_strtolower($name, 'UTF-8');
            
            $detectedType = null;
            
            // Auto-detect dựa trên tên
            if (strpos($nameLower, 'thiết bị') !== false || 
                strpos($nameLower, 'equipment') !== false ||
                strpos($nameLower, 'máy') !== false ||
                strpos($nameLower, 'device') !== false) {
                $detectedType = 'IST';
            }
            elseif (strpos($nameLower, 'dịch vụ') !== false || 
                    strpos($nameLower, 'service') !== false ||
                    strpos($nameLower, 'xét nghiệm') !== false ||
                    strpos($nameLower, 'giáo dục') !== false ||
                    strpos($nameLower, 'hỗ trợ') !== false) {
                $detectedType = 'SER';
            }
            elseif (strpos($nameLower, 'sinh phẩm') !== false || 
                    strpos($nameLower, 'bio') !== false ||
                    strpos($nameLower, 'kit') !== false ||
                    strpos($nameLower, 'hóa chất') !== false ||
                    strpos($nameLower, 'enzyme') !== false ||
                    strpos($nameLower, 'reagent') !== false ||
                    strpos($nameLower, 'nông nghiệp') !== false ||
                    strpos($nameLower, 'khoa học') !== false) {
                $detectedType = 'BIO';
            }
            elseif (strpos($nameLower, 'oligo') !== false || 
                    strpos($nameLower, 'primer') !== false ||
                    strpos($nameLower, 'probe') !== false ||
                    strpos($nameLower, 'taqman') !== false) {
                $detectedType = 'OLI';
            }
            
            if ($detectedType && $detectedType != 'OLI') {
                $catalogue->update(['product_type' => $detectedType]);
                echo "🔍 Auto-detect ID {$catalogue->id}: {$name} → {$detectedType}\n";
                $autoUpdated++;
            }
        }

        echo "\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "✅ HOÀN TẤT!\n";
        echo "═══════════════════════════════════════════════════════════════\n";
        echo "\n";
        echo "• Đã cập nhật mapping: {$updated}\n";
        echo "• Auto-detect: {$autoUpdated}\n";
        echo "• Không tìm thấy: {$notFound}\n";
        echo "• Còn lại dùng default (OLI): " . ($cataloguesWithoutType->count() - $autoUpdated) . "\n";
        echo "\n";
        echo "📝 Từ giờ khi thêm Product Catalogue mới:\n";
        echo "   → Chọn Product Type (IST, SER, BIO, OLI) trong form\n";
        echo "   → Hệ thống tự động hiểu mà KHÔNG CẦN sửa code!\n";
        echo "\n";
    }
}

