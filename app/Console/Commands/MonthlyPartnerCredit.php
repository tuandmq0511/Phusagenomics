<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use App\Models\TokenWallet;
use App\Models\TokenTransaction;
use App\Models\PartnerMonthlyCredit;
use App\Models\PartnerCreditSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MonthlyPartnerCredit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'partner:monthly-credit 
                            {--year= : Năm cần cộng tiền (mặc định: năm hiện tại)}
                            {--month= : Tháng cần cộng tiền (mặc định: tháng hiện tại)}
                            {--amount=20000000 : Số tiền cộng cho mỗi đối tác (VNĐ)}
                            {--dry-run : Chạy thử không thực hiện cộng tiền}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cộng tiền hàng tháng cho tài khoản đối tác (20.000.000 VNĐ mỗi tháng - KHÔNG CỘNG DỒN)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Kiểm tra xem chức năng có được bật không
        if (!PartnerCreditSetting::isCreditEnabled()) {
            $this->info('❌ Chức năng cộng tiền đối tác đã bị tắt trong cấu hình admin.');
            return;
        }

        $year = $this->option('year') ?? date('Y');
        $month = $this->option('month') ?? date('n');
        
        // Lấy số tiền từ cấu hình admin thay vì option
        $amount = $this->option('amount') ? (float) $this->option('amount') : PartnerCreditSetting::getMonthlyCreditAmount();
        $dryRun = $this->option('dry-run');

        $this->info("=== CỘNG TIỀN HÀNG THÁNG CHO ĐỐI TÁC ===");
        $this->info("Tháng: {$month}/{$year}");
        $this->info("Số tiền: " . number_format($amount, 0, ',', '.') . " VNĐ");
        $this->info("Chế độ: " . ($dryRun ? 'THỬ NGHIỆM (không thực hiện)' : 'THỰC THI'));
        $this->line('');

        try {
            // Lấy danh sách đối tác chưa được cộng tiền
            $uncreditedPartnerIds = PartnerMonthlyCredit::getUncreditedPartners($year, $month);

            if ($uncreditedPartnerIds->isEmpty()) {
                $this->info('✅ Không có đối tác nào cần cộng tiền trong tháng này.');
                return;
            }

            $this->info("📋 Tìm thấy {$uncreditedPartnerIds->count()} đối tác cần cộng tiền:");

            $successCount = 0;
            $failCount = 0;

            foreach ($uncreditedPartnerIds as $customerId) {
                $customer = Customer::find($customerId);
                if (!$customer) {
                    $this->error("❌ Không tìm thấy khách hàng ID: {$customerId}");
                    $failCount++;
                    continue;
                }

                $this->info("  🔄 Đang xử lý: {$customer->name} (ID: {$customerId})");

                if ($dryRun) {
                    $this->line("    💰 [THỬ NGHIỆM] Sẽ cộng " . number_format($amount, 0, ',', '.') . " VNĐ");
                    $successCount++;
                } else {
                    $result = $this->creditPartner($customer, $amount, $year, $month);
                    if ($result['success']) {
                        $this->info("    ✅ Thành công: Cộng " . number_format($amount, 0, ',', '.') . " VNĐ");
                        $successCount++;
                    } else {
                        $this->error("    ❌ Thất bại: {$result['error']}");
                        $failCount++;
                    }
                }
            }

            $this->line('');
            $this->info("=== KẾT QUẢ ===");
            $this->info("✅ Thành công: {$successCount}");
            $this->info("❌ Thất bại: {$failCount}");
            $this->info("📊 Tổng cộng: " . ($successCount + $failCount));

            if (!$dryRun && $successCount > 0) {
                $this->info("💰 Tổng tiền đã cộng: " . number_format($successCount * $amount, 0, ',', '.') . " VNĐ");
            }

        } catch (\Exception $e) {
            $this->error("💥 Lỗi hệ thống: " . $e->getMessage());
            Log::error('MonthlyPartnerCredit command error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'year' => $year,
                'month' => $month,
                'amount' => $amount
            ]);
        }
    }

    /**
     * Cộng tiền cho một đối tác
     */
    private function creditPartner($customer, $amount, $year, $month)
    {
        try {
            DB::beginTransaction();

            // Tìm hoặc tạo TokenWallet
            $wallet = TokenWallet::where('customer_id', $customer->id)
                                ->where('is_deleted', false)
                                ->first();
            
            if (!$wallet) {
                $wallet = TokenWallet::create([
                    'customer_id' => $customer->id,
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'total_bonus' => 0,
                ]);
            }

            $balanceBefore = $wallet->balance;
            // KHÔNG CỘNG DỒN: Set cố định số tiền mỗi tháng
            $balanceAfter = $amount;

            // Cập nhật wallet - Set cố định tất cả giá trị (KHÔNG CỘNG DỒN)
            $wallet->update([
                'balance' => $balanceAfter, // Không cộng dồn, set cố định
                'total_deposited' => $amount, // Không cộng dồn, set cố định số tiền tháng hiện tại
                'total_bonus' => $amount, // Không cộng dồn, set cố định số tiền tháng hiện tại
            ]);

            // Tạo transaction record
            TokenTransaction::create([
                'customer_id' => $customer->id,
                'transaction_code' => TokenTransaction::generateTransactionCode(),
                'type' => 'partner_monthly_credit',
                'amount' => $amount,
                'status' => 'completed',
                'description' => "Cộng tiền hàng tháng đối tác - {$month}/{$year} (KHÔNG CỘNG DỒN)",
                'reference_type' => 'partner_monthly_credit',
                'reference_id' => null,
                'admin_note' => "Tự động cộng tiền hàng tháng cho đối tác - Set cố định số tiền",
            ]);

            // Tạo record lịch sử cộng tiền
            PartnerMonthlyCredit::create([
                'customer_id' => $customer->id,
                'year' => $year,
                'month' => $month,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'credited_at' => now(),
                'status' => 'completed',
                'notes' => "Tự động cộng tiền hàng tháng - Set cố định số tiền (KHÔNG CỘNG DỒN)",
            ]);

            DB::commit();

            Log::info('Partner monthly credit successful', [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'amount' => $amount,
                'year' => $year,
                'month' => $month,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
            ]);

            return ['success' => true];

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Partner monthly credit failed', [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'amount' => $amount,
                'year' => $year,
                'month' => $month,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}