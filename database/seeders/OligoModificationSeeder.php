<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductCatalogue;
use App\Models\Language;

class OligoModificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tạo danh mục Oligo Modification nếu chưa có
        $oligoModificationCatalogue = ProductCatalogue::firstOrCreate(
            ['id' => 101], // ID cố định để dễ tìm
            [
                'parent_id' => 0,
                'lft' => 1,
                'rgt' => 2,
                'level' => 0,
                'publish' => 2,
                'follow' => 1,
                'order' => 0,
                'user_id' => 1,
                'check' => 0,
            ]
        );

        // Tạo ngôn ngữ nếu chưa có
        $language = Language::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Tiếng Việt',
                'canonical' => 'vi',
                'description' => 'Tiếng Việt',
                'publish' => 1,
                'user_id' => 1,
            ]
        );

        // Tạo sản phẩm Oligo Modification mẫu
        $oligoModificationProducts = [
            [
                'name' => 'Taqman Probe Oligo',
                'code' => 'TAQMAN-01',
                'price' => 9700,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Taqman Probe Oligo với phụ phí modification 50.000₫/oligo',
            ],
            [
                'name' => 'Endo-Exo Modification Oligo',
                'code' => 'ENDOEXO-01',
                'price' => 9700,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Endo-Exo Modification Oligo với phụ phí modification 75.000₫/oligo',
            ],
            [
                'name' => 'Single Fluorescence Modification Oligo',
                'code' => 'SINGLEFLUOR-01',
                'price' => 9700,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Single Fluorescence Modification Oligo với phụ phí modification 60.000₫/oligo',
            ],
        ];

        foreach ($oligoModificationProducts as $productData) {
            $product = Product::firstOrCreate(
                ['code' => $productData['code']],
                [
                    'product_catalogue_id' => $oligoModificationCatalogue->id,
                    'image' => $productData['image'],
                    'publish' => 1,
                    'follow' => 1,
                    'order' => 0,
                    'user_id' => 1,
                    'price' => $productData['price'],
                    'check' => 0,
                    'iframe' => '',
                ]
            );

            // Tạo thông tin ngôn ngữ cho sản phẩm
            $product->languages()->syncWithoutDetaching([
                $language->id => [
                    'name' => $productData['name'],
                    'canonical' => strtolower(str_replace(' ', '-', $productData['name'])),
                    'description' => $productData['description'],
                    'meta_title' => $productData['name'],
                    'meta_description' => $productData['description'],
                ]
            ]);
        }

        // Tạo thông tin ngôn ngữ cho danh mục Oligo Modification
        $oligoModificationCatalogue->languages()->syncWithoutDetaching([
            $language->id => [
                'name' => 'Oligo Modification',
                'canonical' => 'oligo-modification',
                'description' => 'Danh mục sản phẩm Oligo Modification',
                'meta_title' => 'Oligo Modification - PHUSA Genomics',
                'meta_description' => 'Sản phẩm Oligo Modification chất lượng cao',
            ]
        ]);
    }
} 