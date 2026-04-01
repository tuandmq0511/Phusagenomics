<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportCustomersFromOldUsersSql extends Command
{
    /**
     * Import customers from old dump: database/phusa_genomics.sql (table users in old system)
     *
     * Usage:
     *  php artisan customers:import-from-old-users-sql --file=database/phusa_genomics.sql --yes
     */
    protected $signature = 'customers:import-from-old-users-sql
                            {--file=database/phusa_genomics.sql : Path to old SQL dump}
                            {--yes : Run without confirmation}
                            {--customer_catalogue_id=1 : Default customer_catalogue_id}';

    protected $description = 'Import customers from old users in phusa_genomics.sql into current customers table; skip existing emails; default password 123456';

    public function handle(): int
    {
        $filePath = (string) $this->option('file');
        $fullPath = base_path($filePath);
        $defaultCatalogueId = (int) $this->option('customer_catalogue_id');

        if (!file_exists($fullPath)) {
            $this->error("File không tồn tại: {$fullPath}");
            return 1;
        }

        $this->info("Đang đọc file SQL: {$fullPath}");

        // Preload existing customer emails (lowercased) for fast skip
        $existingEmails = DB::table('customers')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->pluck('email')
            ->map(fn($e) => mb_strtolower(trim((string) $e)))
            ->toArray();
        $existingEmailSet = array_fill_keys($existingEmails, true);

        [$headers, $rowsIterable] = $this->iterateUsersRowsFromSql($fullPath);
        if (empty($headers)) {
            $this->error('Không tìm thấy header REPLACE INTO `users` (...) VALUES trong file SQL.');
            return 1;
        }

        $this->info('Đã phát hiện cột users (old): ' . implode(', ', $headers));

        if (!$this->option('yes')) {
            if (!$this->confirm('Bạn có muốn import khách hàng vào bảng customers hiện tại không?')) {
                $this->info('Đã hủy import.');
                return 0;
            }
        }

        $defaultPassword = Hash::make('123456');

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        DB::beginTransaction();
        try {
            foreach ($rowsIterable as $rowValues) {
                try {
                    $old = $this->mapRowToAssoc($headers, $rowValues);
                    $emailLower = $this->normEmail($old['email'] ?? null);
                    if (!$emailLower) {
                        $skipped++;
                        continue;
                    }
                    if (isset($existingEmailSet[$emailLower])) {
                        $skipped++;
                        continue;
                    }

                    // Double-check in DB
                    if (DB::table('customers')->whereRaw('LOWER(email) = ?', [$emailLower])->exists()) {
                        $existingEmailSet[$emailLower] = true;
                        $skipped++;
                        continue;
                    }

                    $payload = $this->mapOldUserToCustomer($old, $defaultPassword, $defaultCatalogueId);

                    // code is required in current schema, generate after insert from new id
                    $newId = DB::table('customers')->insertGetId($payload);
                    $code = str_pad((string) $newId, 5, '0', STR_PAD_LEFT);
                    DB::table('customers')->where('id', $newId)->update(['code' => $code]);
                    $existingEmailSet[$emailLower] = true;
                    $imported++;
                } catch (\Throwable $e) {
                    $errors++;
                    $this->newLine();
                    $this->error('Lỗi import 1 customer: ' . $e->getMessage());
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Import thất bại (rollback): ' . $e->getMessage());
            return 1;
        }

        $this->newLine();
        $this->info('✅ Hoàn thành!');
        $this->info("   - Đã import: {$imported}");
        $this->info("   - Đã bỏ qua (email rỗng/trùng): {$skipped}");
        $this->info("   - Lỗi: {$errors}");

        return 0;
    }

    private function iterateUsersRowsFromSql(string $fullPath): array
    {
        $fh = fopen($fullPath, 'rb');
        if (!$fh) {
            return [[], (function () { if (false) yield []; })()];
        }

        $headers = [];
        $inUsers = false;

        while (($line = fgets($fh)) !== false) {
            if (strpos($line, "REPLACE INTO `users`") !== false) {
                if (preg_match('/REPLACE INTO `users`\\s*\\((.*?)\\)\\s*VALUES/i', $line, $m)) {
                    $headers = array_map(function ($h) {
                        $h = trim((string) $h);
                        return trim($h, '`');
                    }, explode(',', $m[1]));
                    $inUsers = true;
                    break;
                }
            }
        }

        $gen = function () use ($fh, &$inUsers) {
            while (($line = fgets($fh)) !== false) {
                if (preg_match('/^--\\s+Dumping\\s+structure/i', $line)) {
                    break;
                }
                if (!$inUsers) continue;

                $trimmed = trim($line);
                if ($trimmed === '' || $trimmed === ';') continue;

                if (preg_match('/^\\((.+)\\),?\\s*$/', $trimmed, $m)) {
                    yield $this->parseSqlRowValues($m[1]);
                }
            }
            fclose($fh);
        };

        return [$headers, $gen()];
    }

    private function mapRowToAssoc(array $headers, array $values): array
    {
        $hCount = count($headers);
        $vCount = count($values);
        if ($vCount < $hCount) {
            $values = array_merge($values, array_fill(0, $hCount - $vCount, null));
        } elseif ($vCount > $hCount) {
            $values = array_slice($values, 0, $hCount);
        }
        return array_combine($headers, $values) ?: [];
    }

    private function parseSqlRowValues(string $row): array
    {
        $values = [];
        $buf = '';
        $inQuotes = false;
        $len = strlen($row);

        for ($i = 0; $i < $len; $i++) {
            $ch = $row[$i];
            if ($inQuotes) {
                if ($ch === "'") {
                    if ($i + 1 < $len && $row[$i + 1] === "'") {
                        $buf .= "'";
                        $i++;
                        continue;
                    }
                    $inQuotes = false;
                    continue;
                }
                if ($ch === "\\") {
                    if ($i + 1 < $len) {
                        $buf .= $row[$i + 1];
                        $i++;
                        continue;
                    }
                }
                $buf .= $ch;
                continue;
            }

            if ($ch === "'") {
                $inQuotes = true;
                continue;
            }

            if ($ch === ',') {
                $values[] = $this->normalizeScalar(trim($buf));
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }

        $values[] = $this->normalizeScalar(trim($buf));
        return $values;
    }

    private function normalizeScalar(?string $raw)
    {
        if ($raw === null) return null;
        $raw = trim($raw);
        if ($raw === '' || strtoupper($raw) === 'NULL') return null;
        if (is_numeric($raw)) {
            if (preg_match('/^-?\\d+$/', $raw)) return (int) $raw;
            return (float) $raw;
        }
        return $raw;
    }

    private function normEmail($email): ?string
    {
        if ($email === null) return null;
        $email = trim((string) $email);
        if ($email === '') return null;
        return mb_strtolower($email);
    }

    private function toNullableString($v): ?string
    {
        if ($v === null) return null;
        $s = trim((string) $v);
        return $s === '' ? null : $s;
    }

    private function mapOldUserToCustomer(array $old, string $defaultPassword, int $defaultCatalogueId): array
    {
        $name = $this->toNullableString($old['name'] ?? null) ?? 'No name';
        $email = $this->toNullableString($old['email'] ?? null);

        // birthday: old date -> datetime
        $birthday = $this->toNullableString($old['birthday'] ?? null);
        if ($birthday && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $birthday)) {
            $birthday .= ' 00:00:00';
        }

        $image = $this->toNullableString($old['avatar'] ?? null);

        // description: keep organ + note + tax fields if present
        $descriptionParts = [];
        $organ = $this->toNullableString($old['organ'] ?? null);
        if ($organ) $descriptionParts[] = $organ;
        $note = $this->toNullableString($old['note'] ?? null);
        if ($note) $descriptionParts[] = "NOTE: {$note}";
        $taxName = $this->toNullableString($old['tax_payer_name'] ?? null);
        $taxId = $this->toNullableString($old['tax_identification_number'] ?? null);
        $taxAddr = $this->toNullableString($old['tax_office_address'] ?? null);
        if ($taxName || $taxId || $taxAddr) {
            $descriptionParts[] = trim("TAX: {$taxName} {$taxId} {$taxAddr}");
        }
        $description = empty($descriptionParts) ? null : implode(' | ', $descriptionParts);

        // phone limited to 20
        $phoneRaw = $this->toNullableString($old['phone'] ?? null);
        $phone = $phoneRaw;
        if ($phoneRaw !== null && mb_strlen($phoneRaw) > 20) {
            $phone = mb_substr($phoneRaw, 0, 20);
            $description = $description
                ? ($description . ' | PHONE_RAW: ' . $phoneRaw)
                : ('PHONE_RAW: ' . $phoneRaw);
        }

        // publish mapping from old status: 1 active -> 2, else 0
        $status = $old['status'] ?? null;
        $publish = ((int) $status === 1) ? 2 : 0;

        $createdAt = $this->toNullableString($old['created_at'] ?? null) ?? now()->toDateTimeString();
        $updatedAt = $this->toNullableString($old['updated_at'] ?? null) ?? now()->toDateTimeString();
        $emailVerifiedAt = $this->toNullableString($old['email_verified_at'] ?? null);

        $provinceId = $old['province_id'] ?? null;
        $wardId = $old['ward_id'] ?? null;

        $customerType = $this->determineCustomerType($organ);
        $vatCompany = null;
        if ($organ && $customerType !== 'personal') {
            $vatCompany = $organ;
        }
        $taxId = $this->toNullableString($old['tax_identification_number'] ?? null);
        $taxAddress = $this->toNullableString($old['tax_office_address'] ?? null);

        return [
            'customer_catalogue_id' => $defaultCatalogueId,
            // `code` will be set after insert based on new id
            'customer_type' => $customerType,
            'user_catalogue_id' => null,
            'name' => $name,
            'phone' => $phone,
            'province_id' => $provinceId === null ? null : (string) $provinceId,
            'ward_id' => $wardId === null ? null : (string) $wardId,
            'address' => $this->toNullableString($old['address'] ?? null),
            'birthday' => $birthday,
            'image' => $image,
            'description' => $description,
            'vat_company' => $vatCompany,
            'tax_id' => $taxId,
            'tax_address' => $taxAddress,
            'user_agent' => null,
            'ip' => null,
            'email' => $email,
            'email_verified_at' => $emailVerifiedAt,
            'verification_token' => null,
            'password' => $defaultPassword,
            'publish' => $publish,
            'deleted_at' => null,
            'remember_token' => Str::random(60),
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            // source_id is NOT NULL in current DB; default to 3 if unknown (same as other imports)
            'source_id' => 3,
        ];
    }

    private function determineCustomerType(?string $organ): string
    {
        if (!$organ) {
            return 'personal';
        }
        $s = mb_strtolower($organ, 'UTF-8');
        if (preg_match('/trường\\s+đại\\s+học|university|college|đại\\s+học/u', $s)) {
            return 'university';
        }
        if (preg_match('/viện\\s+nghiên\\s+cứu|institute|research/u', $s)) {
            return 'research_institute';
        }
        if (preg_match('/công\\s+ty|company|co\\.|ltd|corporation|corp/u', $s)) {
            return 'company';
        }
        return 'personal';
    }
}


