<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductCatalogue;
use App\Models\Language;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Tạo danh mục Oligo nếu chưa có
        $oligoCatalogue = ProductCatalogue::firstOrCreate(
            ['id' => 100], // ID cố định để dễ tìm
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

        // Tạo sản phẩm Oligo mẫu
        $oligoProducts = [
            [
                'name' => 'SF027F (no_custom)',
                'code' => 'SF027F',
                'price' => 94000,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Sản phẩm Oligo Premium cho ứng dụng nghiên cứu',
            ],
            [
                'name' => 'Premium Oligo 15-35 base',
                'code' => 'PREMIUM-01',
                'price' => 4700,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'Premium Oligo với độ dài 15-35 base',
            ],
            [
                'name' => 'HiOD Oligo 30 OD',
                'code' => 'HIOD-30',
                'price' => 17300,
                'image' => '/frontend/resources/img/placeholder.jpg',
                'description' => 'HiOD Oligo với nồng độ cao 30 OD',
            ],
        ];

        foreach ($oligoProducts as $productData) {
            $product = Product::firstOrCreate(
                ['code' => $productData['code']],
                [
                    'product_catalogue_id' => $oligoCatalogue->id,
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

        // Tạo thông tin ngôn ngữ cho danh mục Oligo
        $oligoCatalogue->languages()->syncWithoutDetaching([
            $language->id => [
                'name' => 'Oligo/Primer',
                'canonical' => 'oligo-tubes',
                'description' => 'Danh mục sản phẩm Oligo và Primer',
                'meta_title' => 'Oligo/Primer - PHUSA Genomics',
                'meta_description' => 'Sản phẩm Oligo và Primer chất lượng cao',
            ]
        ]);

        $this->call([
            LabBookingSeeder::class,
            LabBookingSeederNew::class,
            OligoModificationSeeder::class,
            OligoPlateSeeder::class,
        ]);
    }
}