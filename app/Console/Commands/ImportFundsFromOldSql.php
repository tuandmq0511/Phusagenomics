<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\AccumulatedFund;
use App\Models\PromotionalAccount;
use App\Models\AccumulatedFundTransaction;
use App\Models\PromotionalAccountTransaction;

class ImportFundsFromOldSql extends Command
{
    /**
     * Import accumulated fund & promotional balances from old phusa_genomics.sql
     *
     * Gốc: bảng `funds_transaction` (user_id, amount, sub_amount, *_after ...)
     * Mới: bảng `accumulated_funds` & `promotional_accounts` (customer-based).
     *
     * Chiến lược:
     *  - Đọc `users` cũ để map: old_user_id -> email
     *  - Dùng email (lower) map sang `customers.email` hiện tại -> customer_id
     *  - Với mỗi hàng `funds_transaction`:
     *      + Gộp theo customer_id
     *      + main: dùng amount / balance_after
     *      + promo: dùng sub_amount / sub_after
     *  - Kết quả:
     *      + accumulated_funds: balance, total_deposited, total_spent, total_bonus=0
     *      + promotional_accounts: balance, total_deposited, total_spent, total_bonus=0
     */
    protected $signature = 'funds:import-from-old-sql
                            {--file=database/phusa_genomics.sql : Path to old SQL dump}
                            {--yes : Run without confirmation}
                            {--with-transactions : Also import detailed transaction history into accumulated_fund_transactions & promotional_account_transactions (will reset existing transactions for affected customers)}';

    protected $description = 'Import accumulated fund & promotional account balances (and optionally full transaction history) from old phusa_genomics.sql into current tables';

    public function handle(): int
    {
        $filePath = (string) $this->option('file');
        $fullPath = base_path($filePath);

        if (!file_exists($fullPath)) {
            $this->error("File không tồn tại: {$fullPath}");
            return 1;
        }

        $this->info("Đang đọc file SQL: {$fullPath}");

        // 1. Map old user_id -> email từ users trong dump cũ
        [$userHeaders, $userRows] = $this->iterateInsertRows($fullPath, 'users');
        if (empty($userHeaders)) {
            $this->error('Không tìm thấy REPLACE INTO `users` trong file SQL.');
            return 1;
        }

        $idIndex = array_search('id', $userHeaders);
        $emailIndex = array_search('email', $userHeaders);
        if ($idIndex === false || $emailIndex === false) {
            $this->error('Header users cũ không chứa id/email như mong đợi.');
            return 1;
        }

        $this->info('Đang build map old_user_id -> email...');
        $oldUserIdToEmail = [];
        foreach ($userRows as $vals) {
            if (!isset($vals[$idIndex])) continue;
            $oldId = (int) $this->normalizeScalar($vals[$idIndex]);
            $emailRaw = $vals[$emailIndex] ?? null;
            $email = $this->normEmail($emailRaw);
            if ($oldId && $email) {
                $oldUserIdToEmail[$oldId] = $email;
            }
        }
        $this->info('Đã map ' . count($oldUserIdToEmail) . ' user_id -> email.');

        // 2. Map email -> customer_id trong DB hiện tại
        $this->info('Đang build map email -> customer_id hiện tại...');
        $emailToCustomerId = DB::table('customers')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->select('id', 'email')
            ->get()
            ->reduce(function ($carry, $row) {
                $email = $this->normEmail($row->email);
                if ($email) {
                    $carry[$email] = (int) $row->id;
                }
                return $carry;
            }, []);
        $this->info('Đã map ' . count($emailToCustomerId) . ' email -> customer_id.');

        if (!$this->option('yes')) {
            if (!$this->confirm('Tiếp tục import quỹ tích lũy & khuyến mãi từ dump cũ?')) {
                $this->info('Đã hủy import.');
                return 0;
            }
        }

        // 3. Đọc funds_transaction và gộp theo customer_id
        [$fundHeaders, $fundRows] = $this->iterateInsertRows($fullPath, 'funds_transaction');
        if (empty($fundHeaders)) {
            $this->error('Không tìm thấy REPLACE INTO `funds_transaction` trong file SQL.');
            return 1;
        }

        $userIdIdx    = array_search('user_id', $fundHeaders);
        $amountIdx    = array_search('amount', $fundHeaders);
        $balBeforeIdx = array_search('balance_before', $fundHeaders);
        $balAfterIdx  = array_search('balance_after', $fundHeaders);
        $subAmountIdx = array_search('sub_amount', $fundHeaders);
        $subBeforeIdx = array_search('sub_before', $fundHeaders);
        $subAfterIdx  = array_search('sub_after', $fundHeaders);
        $reasonIdx    = array_search('reason', $fundHeaders);
        $statusIdx    = array_search('status', $fundHeaders);
        $createdIdx   = array_search('created_at', $fundHeaders);
        $updatedIdx   = array_search('updated_at', $fundHeaders);

        $this->info('Đang gộp dữ liệu quỹ theo customer...');

        $agg = []; // customer_id => ['main' => [...], 'promo' => [...], 'rows' => [...]]
        $linkedCount = 0;
        $skippedNoCustomer = 0;

        foreach ($fundRows as $vals) {
            if ($userIdIdx === false || !isset($vals[$userIdIdx])) continue;

            $oldUserId = (int) $this->normalizeScalar($vals[$userIdIdx]);
            if (!$oldUserId || !isset($oldUserIdToEmail[$oldUserId])) {
                $skippedNoCustomer++;
                continue;
            }

            $email = $oldUserIdToEmail[$oldUserId];
            if (!isset($emailToCustomerId[$email])) {
                $skippedNoCustomer++;
                continue;
            }

            $customerId = $emailToCustomerId[$email];
            if (!isset($agg[$customerId])) {
                $agg[$customerId] = [
                    'main' => [
                        'balance' => 0,
                        'total_deposited' => 0,
                        'total_spent' => 0,
                        'total_bonus' => 0,
                    ],
                    'promo' => [
                        'balance' => 0,
                        'total_deposited' => 0,
                        'total_spent' => 0,
                        'total_bonus' => 0,
                    ],
                    'rows' => [], // lưu toàn bộ dòng gốc để import transaction sau
                ];
            }

            $main  = &$agg[$customerId]['main'];
            $promo = &$agg[$customerId]['promo'];

            // main amount & balance
            $amount = $amountIdx !== false && isset($vals[$amountIdx])
                ? (float) $this->normalizeScalar($vals[$amountIdx])
                : 0.0;
            $balAfter = $balAfterIdx !== false && isset($vals[$balAfterIdx])
                ? (float) $this->normalizeScalar($vals[$balAfterIdx])
                : $main['balance'];

            if ($amount > 0) {
                $main['total_deposited'] += $amount;
            } elseif ($amount < 0) {
                $main['total_spent'] += abs($amount);
            }
            $main['balance'] = $balAfter;

            // promo amount & balance
            $subAmount = $subAmountIdx !== false && isset($vals[$subAmountIdx])
                ? (float) $this->normalizeScalar($vals[$subAmountIdx])
                : 0.0;
            $subAfter = $subAfterIdx !== false && isset($vals[$subAfterIdx])
                ? (float) $this->normalizeScalar($vals[$subAfterIdx])
                : $promo['balance'];

            if ($subAmount > 0) {
                $promo['total_deposited'] += $subAmount;
            } elseif ($subAmount < 0) {
                $promo['total_spent'] += abs($subAmount);
            }
            $promo['balance'] = $subAfter;

            // Lưu lại dòng gốc cho bước import transaction chi tiết
            $agg[$customerId]['rows'][] = $vals;

            $linkedCount++;
        }

        $this->info('Tổng giao dịch có thể gán về customer: ' . $linkedCount);
        $this->info('Giao dịch bỏ qua (không tìm thấy customer tương ứng): ' . $skippedNoCustomer);
        $this->info('Số customer có quỹ cần import: ' . count($agg));

        if (empty($agg)) {
            $this->warn('Không có dữ liệu quỹ nào để import.');
            return 0;
        }

        if (!$this->option('yes')) {
            if (!$this->confirm('Ghi đè/khởi tạo số dư quỹ tích lũy & khuyến mãi cho ' . count($agg) . ' khách hàng?')) {
                $this->info('Đã hủy import.');
                return 0;
            }
        }

        // 4. Ghi vào DB (funds & accounts, và optional: transactions)
        DB::beginTransaction();
        try {
            $importedFunds = 0;
            $importedPromo = 0;
            $importedFundTx = 0;
            $importedPromoTx = 0;

            $withTransactions = (bool) $this->option('with-transactions');

            if ($withTransactions) {
                // Xóa transaction cũ cho các customer bị ảnh hưởng (soft delete)
                $customerIds = array_keys($agg);
                AccumulatedFundTransaction::whereIn('customer_id', $customerIds)->delete();
                PromotionalAccountTransaction::whereIn('customer_id', $customerIds)->delete();
            }

            foreach ($agg as $customerId => $data) {
                $main  = $data['main'];
                $promo = $data['promo'];

                // accumulated_funds (tổng hợp)
                if ($main['balance'] != 0 || $main['total_deposited'] != 0 || $main['total_spent'] != 0) {
                    AccumulatedFund::updateOrCreate(
                        ['customer_id' => $customerId],
                        [
                            'balance' => $main['balance'],
                            'total_deposited' => $main['total_deposited'],
                            'total_spent' => $main['total_spent'],
                            'total_bonus' => $main['total_bonus'],
                        ]
                    );
                    $importedFunds++;
                }

                // promotional_accounts (tổng hợp)
                if ($promo['balance'] != 0 || $promo['total_deposited'] != 0 || $promo['total_spent'] != 0) {
                    PromotionalAccount::updateOrCreate(
                        ['customer_id' => $customerId],
                        [
                            'balance' => $promo['balance'],
                            'total_deposited' => $promo['total_deposited'],
                            'total_spent' => $promo['total_spent'],
                            'total_bonus' => $promo['total_bonus'],
                        ]
                    );
                    $importedPromo++;
                }

                // Import lịch sử giao dịch chi tiết
                if ($withTransactions && !empty($data['rows'])) {
                    foreach ($data['rows'] as $row) {
                        // Lấy lại các trường đã parse index ở trên
                        $amount = $amountIdx !== false && isset($row[$amountIdx])
                            ? (float) $this->normalizeScalar($row[$amountIdx])
                            : 0.0;
                        $balanceBefore = $balBeforeIdx !== false && isset($row[$balBeforeIdx])
                            ? (float) $this->normalizeScalar($row[$balBeforeIdx])
                            : 0.0;
                        $balanceAfter = $balAfterIdx !== false && isset($row[$balAfterIdx])
                            ? (float) $this->normalizeScalar($row[$balAfterIdx])
                            : $balanceBefore + $amount;
                        $subAmountTx = $subAmountIdx !== false && isset($row[$subAmountIdx])
                            ? (float) $this->normalizeScalar($row[$subAmountIdx])
                            : 0.0;
                        $subBefore = $subBeforeIdx !== false && isset($row[$subBeforeIdx])
                            ? (float) $this->normalizeScalar($row[$subBeforeIdx])
                            : 0.0;
                        $subAfter = $subAfterIdx !== false && isset($row[$subAfterIdx])
                            ? (float) $this->normalizeScalar($row[$subAfterIdx])
                            : $subBefore + $subAmountTx;
                        $reason = $reasonIdx !== false && isset($row[$reasonIdx])
                            ? (string) $this->normalizeScalar($row[$reasonIdx])
                            : '';
                        $statusInt = $statusIdx !== false && isset($row[$statusIdx])
                            ? (int) $this->normalizeScalar($row[$statusIdx])
                            : 2;
                        $status = $this->mapStatus($statusInt);
                        $createdAt = $createdIdx !== false && isset($row[$createdIdx])
                            ? (string) $this->normalizeScalar($row[$createdIdx])
                            : now()->toDateTimeString();
                        $updatedAt = $updatedIdx !== false && isset($row[$updatedIdx])
                            ? (string) $this->normalizeScalar($row[$updatedIdx])
                            : $createdAt;

                        // Main fund transaction
                        if ($amount != 0.0) {
                            AccumulatedFundTransaction::create([
                                'customer_id'     => $customerId,
                                'transaction_code'=> AccumulatedFundTransaction::generateTransactionCode(),
                                'type'            => $this->mapTypeFromAmount($amount, $reason),
                                'amount'          => $amount,
                                'balance_before'  => $balanceBefore,
                                'balance_after'   => $balanceAfter,
                                'status'          => $status,
                                'description'     => $reason,
                                'order_id'        => null,
                                'approved_by'     => null,
                                'approved_at'     => null,
                                'admin_note'      => 'Imported from funds_transaction (old system)',
                                'created_at'      => $createdAt,
                                'updated_at'      => $updatedAt,
                            ]);
                            $importedFundTx++;
                        }

                        // Promotional account transaction
                        if ($subAmountTx != 0.0) {
                            PromotionalAccountTransaction::create([
                                'customer_id'     => $customerId,
                                'transaction_code'=> PromotionalAccountTransaction::generateTransactionCode(),
                                'type'            => $this->mapPromoTypeFromAmount($subAmountTx, $reason),
                                'amount'          => $subAmountTx,
                                'balance_before'  => $subBefore,
                                'balance_after'   => $subAfter,
                                'status'          => $status,
                                'description'     => $reason,
                                'order_id'        => null,
                                'approved_by'     => null,
                                'approved_at'     => null,
                                'admin_note'      => 'Imported from funds_transaction (old system)',
                                'created_at'      => $createdAt,
                                'updated_at'      => $updatedAt,
                            ]);
                            $importedPromoTx++;
                        }
                    }
                }
            }

            DB::commit();

            $this->info('✅ Hoàn thành import quỹ!');
            $this->info('   - Khách hàng có quỹ tích lũy được set: ' . $importedFunds);
            $this->info('   - Khách hàng có quỹ khuyến mãi được set: ' . $importedPromo);
            if ($withTransactions) {
                $this->info('   - Giao dịch quỹ tích lũy (transactions) được import: ' . $importedFundTx);
                $this->info('   - Giao dịch tài khoản khuyến mãi được import: ' . $importedPromoTx);
            }

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Lỗi khi ghi dữ liệu quỹ: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Đọc các dòng REPLACE INTO `{table}` (...) VALUES ... từ file SQL.
     * Trả về: [headers, iterableRows]
     */
    private function iterateInsertRows(string $fullPath, string $table): array
    {
        $fh = fopen($fullPath, 'rb');
        if (!$fh) {
            return [[], (function () { if (false) yield []; })()];
        }

        $headers = [];
        $inSection = false;

        while (($line = fgets($fh)) !== false) {
            if (strpos($line, "REPLACE INTO `{$table}`") !== false) {
                if (preg_match('/REPLACE INTO `' . preg_quote($table, '/') . '`\\s*\\((.*?)\\)\\s*VALUES/i', $line, $m)) {
                    $headers = array_map(function ($h) {
                        $h = trim((string) $h);
                        $h = trim($h, '`');
                        return $h;
                    }, explode(',', $m[1]));
                    $inSection = true;
                    break;
                }
            }
        }

        $gen = function () use ($fh, $table, &$inSection) {
            while (($line = fgets($fh)) !== false) {
                if (preg_match('/^--\\s+Dumping\\s+structure/i', $line)) {
                    break;
                }
                if (!$inSection) {
                    continue;
                }
                $trimmed = trim($line);
                if ($trimmed === '' || $trimmed === ';') {
                    continue;
                }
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

    /**
     * Parser giống ImportUsersFromOldSql: tách 1 dòng VALUES thành mảng giá trị.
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

    private function mapStatus(int $statusInt): string
    {
        // ước lượng mapping: 2=completed, 1=pending, 0=cancelled
        return match ($statusInt) {
            2 => 'completed',
            1 => 'pending',
            0 => 'cancelled',
            default => 'completed',
        };
    }

    private function mapTypeFromAmount(float $amount, string $reason): string
    {
        if ($amount > 0) {
            // Nạp tiền
            if (stripos($reason, 'thưởng') !== false) {
                return 'bonus';
            }
            return 'deposit';
        }
        if ($amount < 0) {
            // Thanh toán / hoàn tiền
            if (stripos($reason, 'hoàn') !== false) {
                return 'refund';
            }
            return 'payment';
        }
        return 'deposit';
    }

    private function mapPromoTypeFromAmount(float $amount, string $reason): string
    {
        // Quỹ khuyến mãi: dương = được cộng/bonus, âm = chi tiêu
        if ($amount > 0) {
            return 'bonus';
        }
        if ($amount < 0) {
            return 'payment';
        }
        return 'bonus';
    }
}


