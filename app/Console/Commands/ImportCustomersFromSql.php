<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportCustomersFromSql extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'customers:import-from-sql {file=database/phusagenomics (2).sql}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import customers from SQL file and map to current database structure';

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

        $this->info("Đang đọc file SQL: {$fullPath}");
        
        // Đọc file SQL
        $content = file_get_contents($fullPath);
        
        // Tìm phần INSERT INTO customers
        if (!preg_match('/INSERT INTO `customers`[^;]+;/s', $content, $matches)) {
            $this->error("Không tìm thấy dữ liệu customers trong file SQL");
            return 1;
        }

        $insertStatement = $matches[0];
        
        // Parse các dòng dữ liệu
        $this->info("Đang parse dữ liệu...");
        
        // Tìm tất cả các dòng VALUES
        preg_match_all('/\(([^)]+)\)/', $insertStatement, $valueMatches);
        
        $customers = [];
        foreach ($valueMatches[1] as $row) {
            $values = $this->parseSqlValues($row);
            if (count($values) >= 23) {
                $customers[] = $values;
            }
        }

        $this->info("Tìm thấy " . count($customers) . " khách hàng trong file SQL");
        
        // Import vào database
        $this->info("Đang import dữ liệu...");
        $bar = $this->output->createProgressBar(count($customers));
        $bar->start();

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($customers as $customerData) {
            try {
                $result = $this->importCustomer($customerData);
                if ($result === 'imported') {
                    $imported++;
                } elseif ($result === 'skipped') {
                    $skipped++;
                } else {
                    $errors++;
                }
            } catch (\Exception $e) {
                $this->newLine();
                $this->error("Lỗi khi import: " . $e->getMessage());
                $errors++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        
        $this->info("✅ Hoàn thành!");
        $this->info("   - Đã import: {$imported}");
        $this->info("   - Đã bỏ qua (đã tồn tại): {$skipped}");
        $this->info("   - Lỗi: {$errors}");

        return 0;
    }

    /**
     * Parse SQL values từ chuỗi
     */
    private function parseSqlValues($row)
    {
        $values = [];
        $current = '';
        $inQuotes = false;
        $quoteChar = null;
        
        for ($i = 0; $i < strlen($row); $i++) {
            $char = $row[$i];
            
            if (($char === '"' || $char === "'") && ($i === 0 || $row[$i-1] !== '\\')) {
                if (!$inQuotes) {
                    $inQuotes = true;
                    $quoteChar = $char;
                } elseif ($char === $quoteChar) {
                    $inQuotes = false;
                    $quoteChar = null;
                }
                $current .= $char;
            } elseif ($char === ',' && !$inQuotes) {
                $values[] = trim($current);
                $current = '';
            } else {
                $current .= $char;
            }
        }
        
        if ($current !== '') {
            $values[] = trim($current);
        }
        
        return $values;
    }

    /**
     * Import một customer vào database
     */
    private function importCustomer($data)
    {
        // Map các giá trị từ SQL
        // Format: id, customer_catalogue_id, code, name, phone, province_id, district_id, ward_id, 
        // address, birthday, image, description, user_agent, ip, email, email_verified_at, 
        // password, publish, deleted_at, remember_token, created_at, updated_at, source_id
        
        $id = $this->parseValue($data[0]);
        $customerCatalogueId = $this->parseValue($data[1]);
        $code = $this->parseValue($data[2]);
        $name = $this->parseValue($data[3]);
        $phone = $this->parseValue($data[4]);
        $provinceId = $this->parseValue($data[5]);
        $districtId = $this->parseValue($data[6]);
        $wardId = $this->parseValue($data[7]);
        $address = $this->parseValue($data[8]);
        $birthday = $this->parseValue($data[9]);
        $image = $this->parseValue($data[10]);
        $description = $this->parseValue($data[11]);
        $userAgent = $this->parseValue($data[12]);
        $ip = $this->parseValue($data[13]);
        $email = $this->parseValue($data[14]);
        $emailVerifiedAt = $this->parseValue($data[15]);
        $password = $this->parseValue($data[16]);
        $publish = $this->parseValue($data[17]);
        $deletedAt = $this->parseValue($data[18]);
        $rememberToken = $this->parseValue($data[19]);
        $createdAt = $this->parseValue($data[20]);
        $updatedAt = $this->parseValue($data[21]);
        $sourceId = $this->parseValue($data[22]);

        // Kiểm tra email đã tồn tại chưa
        if ($email && Customer::where('email', $email)->exists()) {
            return 'skipped';
        }

        // Xác định customer_type dựa trên description
        $customerType = $this->determineCustomerType($description);
        
        // Map description sang vat_company nếu phù hợp
        $vatCompany = null;
        if ($description && $customerType !== 'personal') {
            // Nếu description có vẻ là tên công ty/tổ chức
            $vatCompany = $description;
        }

        // Tạo code nếu rỗng
        if (empty($code)) {
            $code = (string)$id;
        }

        // Chuẩn bị dữ liệu
        $customerData = [
            'customer_catalogue_id' => $customerCatalogueId ?: 1,
            'code' => $code,
            'name' => $name,
            'phone' => $phone,
            'province_id' => $provinceId,
            'ward_id' => $wardId,
            'address' => $address,
            'birthday' => $birthday && $birthday !== 'NULL' ? $birthday : null,
            'image' => $image,
            'description' => $description,
            'user_agent' => $userAgent,
            'ip' => $ip,
            'email' => $email,
            'email_verified_at' => $emailVerifiedAt && $emailVerifiedAt !== 'NULL' ? $emailVerifiedAt : null,
            'password' => $password,
            'publish' => $publish ?: 2,
            'deleted_at' => $deletedAt && $deletedAt !== 'NULL' ? $deletedAt : null,
            'remember_token' => $rememberToken && $rememberToken !== 'NULL' ? $rememberToken : null,
            'source_id' => $sourceId ?: 3,
            'customer_type' => $customerType,
            'vat_company' => $vatCompany,
            'user_catalogue_id' => null,
            'tax_id' => null,
            'tax_address' => null,
            'verification_token' => null,
        ];

        // Xử lý timestamps
        if ($createdAt && $createdAt !== 'NULL') {
            $customerData['created_at'] = $createdAt;
        }
        if ($updatedAt && $updatedAt !== 'NULL') {
            $customerData['updated_at'] = $updatedAt;
        }

        // Insert vào database
        DB::table('customers')->insert($customerData);

        return 'imported';
    }

    /**
     * Parse giá trị từ SQL (xử lý NULL, quotes, etc.)
     */
    private function parseValue($value)
    {
        $value = trim($value);
        
        if ($value === 'NULL' || $value === '') {
            return null;
        }
        
        // Xóa quotes nếu có
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }
        
        // Unescape
        $value = str_replace("\\'", "'", $value);
        $value = str_replace('\\"', '"', $value);
        
        return $value;
    }

    /**
     * Xác định customer_type dựa trên description
     */
    private function determineCustomerType($description)
    {
        if (!$description || $description === 'NULL') {
            return 'personal';
        }

        $descriptionLower = mb_strtolower($description, 'UTF-8');

        // Kiểm tra trường đại học
        if (preg_match('/trường\s+đại\s+học|university|college|đại học/i', $description)) {
            return 'university';
        }

        // Kiểm tra viện nghiên cứu
        if (preg_match('/viện\s+nghiên\s+cứu|institute|research/i', $description)) {
            return 'research_institute';
        }

        // Kiểm tra công ty
        if (preg_match('/công\s+ty|company|co\.|ltd|corporation|corp/i', $description)) {
            return 'company';
        }

        return 'personal';
    }
}
