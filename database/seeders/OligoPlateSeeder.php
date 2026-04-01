<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductCatalogue;
use App\Models\Language;

class OligoPlateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tạo danh mục Oligo Plate nếu chưa có
        $oligoPlateCatalogue = ProductCatalogue::firstOrCreate(
            ['id' => 102], // ID cố định để dễ tìm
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

        // Tạo sản phẩm Oligo Plate mẫu
        $oligoPlateProducts = [
            [
                'name' => 'Genomic Oligoᴳᴬ Plate 6-14 base',
                'code' => 'GENOMIC-PLATE-01',
                'price' => 5200,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Genomic Oligoᴳᴬ Plate với độ dài 6-14 base, phụ phí 100.000₫/plate',
            ],
            [
                'name' => 'Genomic Oligoᴳᴬ Plate 15-35 base',
                'code' => 'GENOMIC-PLATE-02',
                'price' => 5200,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Genomic Oligoᴳᴬ Plate với độ dài 15-35 base, phụ phí 100.000₫/plate',
            ],
            [
                'name' => 'Genomic Oligoᴳᴬ Plate 36-50 base',
                'code' => 'GENOMIC-PLATE-03',
                'price' => 5700,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Genomic Oligoᴳᴬ Plate với độ dài 36-50 base, phụ phí 100.000₫/plate',
            ],
            [
                'name' => 'Genomic Oligoᴳᴬ Plate 51-80 base',
                'code' => 'GENOMIC-PLATE-04',
                'price' => 6000,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Genomic Oligoᴳᴬ Plate với độ dài 51-80 base, phụ phí 100.000₫/plate',
            ],
        ];

        foreach ($oligoPlateProducts as $productData) {
            $product = Product::firstOrCreate(
                ['code' => $productData['code']],
                [
                    'product_catalogue_id' => $oligoPlateCatalogue->id,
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

        // Tạo thông tin ngôn ngữ cho danh mục Oligo Plate
        $oligoPlateCatalogue->languages()->syncWithoutDetaching([
            $language->id => [
                'name' => 'Oligo Plate',
                'canonical' => 'oligo-plate',
                'description' => 'Danh mục sản phẩm Oligo Plate',
                'meta_title' => 'Oligo Plate - PHUSA Genomics',
                'meta_description' => 'Sản phẩm Oligo Plate chất lượng cao',
            ]
        ]);
    }
} 