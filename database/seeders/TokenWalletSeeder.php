<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TokenPromotion;
use App\Models\User;
use App\Models\Customer;
use App\Models\TokenWallet;
use App\Models\CustomerCatalogue;
use Illuminate\Support\Facades\Hash;

class TokenWalletSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user if not exists
        $admin = User::firstOrCreate(
            ['email' => 'admin@phusa.com'],
            [
                'name' => 'Admin',
                'email' => 'admin@phusa.com',
                'password' => Hash::make('password'),
                'user_catalogue_id' => 1
            ]
        );

        // Get first available customer catalogue
        $customerCatalogue = CustomerCatalogue::first();
        if (!$customerCatalogue) {
            $this->command->error('No customer catalogue found. Please create one first.');
            return;
        }

        // Create sample customer if not exists
        $customer = Customer::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Test Customer',
                'email' => 'customer@example.com',
                'password' => Hash::make('password'),
                'phone' => '0123456789',
                'customer_catalogue_id' => $customerCatalogue->id,
                'publish' => 1
            ]
        );

        // Create wallet for customer
        $customer->getOrCreateWallet();

        // Create sample promotions
        $promotions = [
            [
                'code' => 'WELCOME2024',
                'name' => 'Khuyến mãi chào mừng',
                'description' => 'Giảm 10% cho lần nạp đầu tiên',
                'type' => 'percentage',
                'value' => 10,
                'min_amount' => 50000,
                'max_discount' => 100000,
                'max_usage' => 1,
                'start_date' => now(),
                'end_date' => now()->addMonths(6),
                'is_active' => true,
                'created_by' => $admin->id
            ],
            [
                'code' => 'BONUS50K',
                'name' => 'Thưởng 50K',
                'description' => 'Thưởng cố định 50,000 VNĐ khi nạp từ 200,000 VNĐ',
                'type' => 'fixed',
                'value' => 50000,
                'min_amount' => 200000,
                'max_discount' => null,
                'max_usage' => 5,
                'start_date' => now(),
                'end_date' => now()->addMonths(3),
                'is_active' => true,
                'created_by' => $admin->id
            ],
            [
                'code' => 'SUMMER2024',
                'name' => 'Khuyến mãi mùa hè',
                'description' => 'Giảm 15% cho nạp từ 100,000 VNĐ',
                'type' => 'percentage',
                'value' => 15,
                'min_amount' => 100000,
                'max_discount' => 200000,
                'max_usage' => 10,
                'start_date' => now(),
                'end_date' => now()->addMonths(2),
                'is_active' => true,
                'created_by' => $admin->id
            ]
        ];

        foreach ($promotions as $promotionData) {
            TokenPromotion::firstOrCreate(
                ['code' => $promotionData['code']],
                $promotionData
            );
        }

        $this->command->info('Token wallet seeder completed successfully!');
        $this->command->info('Admin user: admin@phusa.com / password');
        $this->command->info('Test customer: customer@example.com / password');
    }
} 