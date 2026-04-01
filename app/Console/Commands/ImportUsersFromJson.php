<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportUsersFromJson extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:import-from-json {file=customers_funds_data.json}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import users from JSON file (extracted from SQL), skip existing emails, set default password 123456';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');
        $fullPath = base_path($filePath);

        if (!file_exists($fullPath)) {
            $this->error("File không tồn tại: {$fullPath}");
            return 1;
        }

        $this->info("Đang đọc file JSON: {$fullPath}");
        
        // Đọc file JSON
        $jsonContent = file_get_contents($fullPath);
        $customers = json_decode($jsonContent, true);

        if (!$customers || !is_array($customers)) {
            $this->error("Không thể parse file JSON hoặc file không chứa dữ liệu hợp lệ");
            return 1;
        }

        $this->info("Tìm thấy " . count($customers) . " khách hàng trong file JSON");
        
        // Lấy danh sách email đã tồn tại
        $this->info("Đang kiểm tra email đã tồn tại...");
        $existingEmails = DB::table('users')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->pluck('email')
            ->map(function($email) {
                return mb_strtolower(trim($email));
            })
            ->toArray();
        
        $this->info("Tìm thấy " . count($existingEmails) . " email đã tồn tại trong database");
        
        // Lọc các khách hàng có email hợp lệ và chưa tồn tại
        $customersToImport = [];
        foreach ($customers as $customer) {
            $email = $customer['email'] ?? null;
            if ($email && trim($email) !== '') {
                $emailLower = mb_strtolower(trim($email));
                if (!in_array($emailLower, $existingEmails)) {
                    $customersToImport[] = $customer;
                }
            }
        }

        $this->info("Sẽ import " . count($customersToImport) . " khách hàng mới (đã loại bỏ " . (count($customers) - count($customersToImport)) . " email trùng)");
        
        if (count($customersToImport) === 0) {
            $this->warn("Không có khách hàng nào để import!");
            return 0;
        }

        // Xác nhận
        if (!$this->confirm('Bạn có muốn tiếp tục import không?')) {
            $this->info("Đã hủy import");
            return 0;
        }

        // Import vào database
        $this->info("Đang import dữ liệu...");
        $bar = $this->output->createProgressBar(count($customersToImport));
        $bar->start();

        $imported = 0;
        $skipped = 0;
        $errors = 0;
        $defaultPassword = Hash::make('123456');

        DB::beginTransaction();
        
        try {
            foreach ($customersToImport as $customerData) {
                try {
                    $result = $this->importUser($customerData, $defaultPassword);
                    if ($result === 'imported') {
                        $imported++;
                    } elseif ($result === 'skipped') {
                        $skipped++;
                    } else {
                        $errors++;
                    }
                } catch (\Exception $e) {
                    $this->newLine();
                    $this->error("Lỗi khi import user ID {$customerData['id']}: " . $e->getMessage());
                    $errors++;
                }
                $bar->advance();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $this->newLine();
            $this->error("Lỗi khi import: " . $e->getMessage());
            return 1;
        }

        $bar->finish();
        $this->newLine(2);
        
        $this->info("✅ Hoàn thành!");
        $this->info("   - Đã import: {$imported}");
        $this->info("   - Đã bỏ qua: {$skipped}");
        $this->info("   - Lỗi: {$errors}");

        return 0;
    }

    /**
     * Import một user vào database
     */
    private function importUser($customerData, $defaultPassword)
    {
        $email = trim($customerData['email'] ?? '');
        
        if (empty($email)) {
            return 'skipped';
        }

        // Kiểm tra lại email đã tồn tại (double check)
        if (DB::table('users')->where('email', $email)->exists()) {
            return 'skipped';
        }

        // Chuẩn bị dữ liệu
        $userData = [
            'user_code' => $customerData['user_code'] ?? null,
            'name' => $customerData['name'] ?? null,
            'email' => $email,
            'phone' => $customerData['phone'] ?? null,
            'address' => $customerData['address'] ?? null,
            'password' => $defaultPassword,
            'accumulation' => intval($customerData['accumulation'] ?? 0),
            'sub_accumulation' => intval($customerData['sub_accumulation'] ?? 0),
            'organ' => $customerData['organ'] ?? null,
            'status' => $customerData['status'] ?? 1,
            'level' => 1, // Mặc định level 1 cho khách hàng
            'created_at' => $customerData['created_at'] ?? now(),
            'updated_at' => $customerData['updated_at'] ?? now(),
        ];

        // Xử lý province_id, district_id, ward_id nếu có trong dữ liệu gốc
        // (Có thể cần map từ dữ liệu SQL gốc)
        
        // Insert vào database
        DB::table('users')->insert($userData);

        return 'imported';
    }
}












