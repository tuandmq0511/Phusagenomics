<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportUsersFromOldSql extends Command
{
    /**
     * Import users from old dump: database/phusa_genomics.sql
     *
     * Usage:
     *  php artisan users:import-from-old-sql --file=database/phusa_genomics.sql --yes
     */
    protected $signature = 'users:import-from-old-sql
                            {--file=database/phusa_genomics.sql : Path to old SQL dump}
                            {--yes : Run without confirmation}';

    protected $description = 'Import users from old phusa_genomics.sql into current users table; skip existing emails; default password 123456';

    public function handle(): int
    {
        $filePath = (string) $this->option('file');
        $fullPath = base_path($filePath);

        if (!file_exists($fullPath)) {
            $this->error("File không tồn tại: {$fullPath}");
            return 1;
        }

        $this->info("Đang đọc file SQL: {$fullPath}");

        // Preload existing emails (lowercased) for fast skip
        $existingEmails = DB::table('users')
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
            if (!$this->confirm('Bạn có muốn tiếp tục import vào bảng users hiện tại không?')) {
                $this->info('Đã hủy import.');
                return 0;
            }
        }

        $defaultPassword = Hash::make('123456');

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        $this->info('Đang import...');

        DB::beginTransaction();
        try {
            foreach ($rowsIterable as $rowValues) {
                try {
                    $old = $this->mapRowToAssoc($headers, $rowValues);
                    $email = $this->normEmail($old['email'] ?? null);

                    if (!$email) {
                        $skipped++;
                        continue;
                    }
                    if (isset($existingEmailSet[$email])) {
                        $skipped++;
                        continue;
                    }

                    // Double-check in DB (avoid race / case mismatch)
                    if (DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                        $existingEmailSet[$email] = true;
                        $skipped++;
                        continue;
                    }

                    $payload = $this->mapOldUserToCurrentUsersTable($old, $defaultPassword);

                    DB::table('users')->insert($payload);
                    $existingEmailSet[$email] = true;
                    $imported++;
                } catch (\Throwable $e) {
                    $errors++;
                    // Keep going; report minimal info
                    $this->newLine();
                    $this->error('Lỗi import 1 user: ' . $e->getMessage());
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

    /**
     * Return [headers, iterableRows]
     * - headers: array of column names in old dump users insert
     * - iterableRows: generator yielding array of parsed values per row (same order as headers)
     */
    private function iterateUsersRowsFromSql(string $fullPath): array
    {
        $fh = fopen($fullPath, 'rb');
        if (!$fh) {
            return [[], (function () { if (false) yield []; })()];
        }

        $headers = [];
        $inUsers = false;

        // Find header line
        while (($line = fgets($fh)) !== false) {
            if (strpos($line, "REPLACE INTO `users`") !== false) {
                if (preg_match('/REPLACE INTO `users`\\s*\\((.*?)\\)\\s*VALUES/i', $line, $m)) {
                    $headers = array_map(function ($h) {
                        $h = trim((string) $h);
                        $h = trim($h, '`');
                        return $h;
                    }, explode(',', $m[1]));
                    $inUsers = true;
                    break;
                }
            }
        }

        $gen = function () use ($fh, &$inUsers) {
            while (($line = fgets($fh)) !== false) {
                // End at next dump section
                if (preg_match('/^--\\s+Dumping\\s+structure/i', $line)) {
                    break;
                }

                if (!$inUsers) {
                    continue;
                }

                $trimmed = trim($line);
                if ($trimmed === '' || $trimmed === ';') {
                    continue;
                }

                // Data lines look like: (1, '001', ...),
                if (preg_match('/^\\((.+)\\),?\\s*$/', $trimmed, $m)) {
                    $rowStr = $m[1];
                    $values = $this->parseSqlRowValues($rowStr);
                    yield $values;
                }
            }

            fclose($fh);
        };

        return [$headers, $gen()];
    }

    private function mapRowToAssoc(array $headers, array $values): array
    {
        // pad/truncate to match header count
        $hCount = count($headers);
        $vCount = count($values);
        if ($vCount < $hCount) {
            $values = array_merge($values, array_fill(0, $hCount - $vCount, null));
        } elseif ($vCount > $hCount) {
            $values = array_slice($values, 0, $hCount);
        }

        return array_combine($headers, $values) ?: [];
    }

    /**
     * Robust-enough parser for a single VALUES row content (without outer parentheses).
     * Handles:
     * - strings in single quotes with escaped '' and backslash escapes
     * - NULL
     * - numeric values
     */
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
                    // escaped quote ''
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
                $values[] = $this->normalizeSqlScalar(trim($buf));
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        // last value
        $values[] = $this->normalizeSqlScalar(trim($buf));

        return $values;
    }

    private function normalizeSqlScalar(?string $raw)
    {
        if ($raw === null) return null;
        if ($raw === '' || strtoupper($raw) === 'NULL') return null;

        // numeric (keep as string for id fields? we can safely keep as raw; DB will cast)
        if (is_numeric($raw)) {
            // Keep integers as int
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

    private function mapOldUserToCurrentUsersTable(array $old, string $defaultPassword): array
    {
        // Current schema (base migration): name, phone, province_id, district_id, ward_id, address,
        // birthday (datetime), image, description, user_agent, ip, email, email_verified_at, password, remember_token, created_at, updated_at

        $name = $this->toNullableString($old['name'] ?? null) ?? 'No name';
        $email = $this->toNullableString($old['email'] ?? null);

        // Birthday: old is date -> new datetime
        $birthday = $this->toNullableString($old['birthday'] ?? null);
        if ($birthday) {
            // Normalize to "Y-m-d 00:00:00" if date-only
            if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $birthday)) {
                $birthday .= ' 00:00:00';
            }
        }

        // image: map from avatar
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
            $taxLine = trim("TAX: {$taxName} {$taxId} {$taxAddr}");
            $descriptionParts[] = $taxLine;
        }
        $description = empty($descriptionParts) ? null : implode(' | ', $descriptionParts);

        // phone: current schema is varchar(20). Keep first 20 chars; store full in description if longer.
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

        // location IDs are bigint in old, string in current migration; cast to string
        $provinceId = $old['province_id'] ?? null;
        $districtId = $old['district_id'] ?? null;
        $wardId = $old['ward_id'] ?? null;

        $payload = [
            'name' => $name,
            'phone' => $phone,
            'province_id' => $provinceId === null ? null : (string) $provinceId,
            'district_id' => $districtId === null ? null : (string) $districtId,
            'ward_id' => $wardId === null ? null : (string) $wardId,
            'address' => $this->toNullableString($old['address'] ?? null),
            'birthday' => $birthday,
            'image' => $image,
            'description' => $description,
            'user_agent' => null,
            'ip' => null,
            'email' => $email,
            'email_verified_at' => $emailVerifiedAt,
            'password' => $defaultPassword,
            'remember_token' => Str::random(60),
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ];

        // Optional columns that might exist in current DB (from other migrations)
        if ($this->columnExists('users', 'publish')) {
            $payload['publish'] = $publish;
        }
        // IMPORTANT: do NOT set user_catalogue_id/distribution_id explicitly.
        // - user_catalogue_id may be NOT NULL with a DB default (e.g. default 2)
        // - distribution_id is nullable; omit to keep DB default/null

        return $payload;
    }

    private function columnExists(string $table, string $column): bool
    {
        static $cache = [];
        $key = "{$table}.{$column}";
        if (array_key_exists($key, $cache)) return $cache[$key];
        $exists = DB::getSchemaBuilder()->hasColumn($table, $column);
        $cache[$key] = $exists;
        return $exists;
    }
}


